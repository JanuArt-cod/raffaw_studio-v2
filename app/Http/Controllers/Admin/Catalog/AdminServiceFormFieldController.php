<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Models\FormFieldOption;
use App\Models\Service;
use App\Models\ServiceFormField;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminServiceFormFieldController extends Controller
{
    public function store(Request $request, Service $service): RedirectResponse
    {
        $validated = $this->validateField($request);

        DB::transaction(function () use ($service, $validated): void {
            $nextOrder = ((int) $service->formFields()->max('sort_order')) + 1;

            $field = ServiceFormField::create([
                'service_id' => $service->id,
                'label' => trim($validated['label']),
                'field_type' => $validated['field_type'],
                'placeholder' => isset($validated['placeholder']) ? trim((string) $validated['placeholder']) : null,
                'help_text' => isset($validated['help_text']) ? trim((string) $validated['help_text']) : null,
                'is_required' => (bool) ($validated['is_required'] ?? false),
                'sort_order' => $nextOrder,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            $this->syncFieldOptions($field, $validated['options']);
        });

        return redirect()
            ->route('admin.services.index', ['service' => $service->id])
            ->with('status', 'Pertanyaan formulir baru berhasil ditambahkan.');
    }

    public function update(Request $request, Service $service, ServiceFormField $field): RedirectResponse
    {
        abort_unless($field->service_id === $service->id, 404);

        $validated = $this->validateField($request);

        DB::transaction(function () use ($field, $validated): void {
            $field->update([
                'label' => trim($validated['label']),
                'field_type' => $validated['field_type'],
                'placeholder' => isset($validated['placeholder']) ? trim((string) $validated['placeholder']) : null,
                'help_text' => isset($validated['help_text']) ? trim((string) $validated['help_text']) : null,
                'is_required' => (bool) ($validated['is_required'] ?? false),
                'is_active' => (bool) ($validated['is_active'] ?? $field->is_active),
            ]);

            $this->syncFieldOptions($field, $validated['options']);
        });

        return redirect()
            ->route('admin.services.index', ['service' => $service->id])
            ->with('status', 'Pertanyaan formulir berhasil diperbarui.');
    }

    public function reorder(Request $request, Service $service, ServiceFormField $field): RedirectResponse
    {
        abort_unless($field->service_id === $service->id, 404);

        $validated = $request->validate([
            'direction' => ['required', 'string', Rule::in(['up', 'down'])],
        ]);

        DB::transaction(function () use ($service, $field, $validated): void {
            $fields = $service->formFields()->get()->values();
            $currentIndex = $fields->search(fn (ServiceFormField $item): bool => $item->id === $field->id);

            if ($currentIndex === false) {
                return;
            }

            $targetIndex = $validated['direction'] === 'up' ? $currentIndex - 1 : $currentIndex + 1;

            if ($targetIndex >= 0 && $targetIndex < $fields->count()) {
                $currentItem = $fields->get($currentIndex);
                $targetItem = $fields->get($targetIndex);
                $fields->put($currentIndex, $targetItem);
                $fields->put($targetIndex, $currentItem);
            }

            foreach ($fields as $index => $item) {
                $item->update(['sort_order' => $index + 1]);
            }
        });

        return redirect()
            ->route('admin.services.index', ['service' => $service->id])
            ->with('status', 'Urutan pertanyaan formulir diperbarui.');
    }

    public function destroy(Service $service, ServiceFormField $field): RedirectResponse
    {
        abort_unless($field->service_id === $service->id, 404);

        DB::transaction(function () use ($service, $field): void {
            $field->delete();

            $remaining = $service->formFields()->get()->values();
            foreach ($remaining as $index => $item) {
                $item->update(['sort_order' => $index + 1]);
            }
        });

        return redirect()
            ->route('admin.services.index', ['service' => $service->id])
            ->with('status', 'Pertanyaan formulir berhasil dihapus.');
    }

    /**
     * @return array{label: string, field_type: string, placeholder: ?string, help_text: ?string, is_required: bool, is_active: bool, options: list<string>}
     */
    private function validateField(Request $request): array
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:200'],
            'field_type' => ['required', 'string', Rule::in(ServiceFormField::FIELD_TYPES)],
            'placeholder' => ['nullable', 'string', 'max:200'],
            'help_text' => ['nullable', 'string', 'max:255'],
            'is_required' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'options' => ['nullable', 'array'],
            'options.*' => ['nullable', 'string', 'max:160'],
        ], [
            'label.required' => 'Label pertanyaan wajib diisi.',
            'field_type.required' => 'Tipe field pertanyaan wajib dipilih.',
            'field_type.in' => 'Tipe field pertanyaan tidak didukung.',
        ]);

        $requiresOptions = in_array($validated['field_type'], ServiceFormField::OPTION_FIELD_TYPES, true);
        $cleanOptions = [];

        if ($requiresOptions) {
            $rawOptions = $validated['options'] ?? [];
            foreach ($rawOptions as $option) {
                $trimmed = trim((string) $option);
                if ($trimmed !== '' && ! in_array($trimmed, $cleanOptions, true)) {
                    $cleanOptions[] = $trimmed;
                }
            }

            if (count($cleanOptions) < 2) {
                throw ValidationException::withMessages([
                    'options' => 'Minimal 2 pilihan jawaban berbeda wajib diisi untuk tipe pertanyaan pilihan.',
                ]);
            }
        }

        return [
            'label' => $validated['label'],
            'field_type' => $validated['field_type'],
            'placeholder' => $validated['placeholder'] ?? null,
            'help_text' => $validated['help_text'] ?? null,
            'is_required' => (bool) ($validated['is_required'] ?? false),
            'is_active' => (bool) ($validated['is_active'] ?? true),
            'options' => $cleanOptions,
        ];
    }

    /**
     * @param  list<string>  $options
     */
    private function syncFieldOptions(ServiceFormField $field, array $options): void
    {
        $field->options()->delete();

        if (! $field->requiresOptions()) {
            return;
        }

        foreach ($options as $index => $optionLabel) {
            FormFieldOption::create([
                'field_id' => $field->id,
                'label' => $optionLabel,
                'value' => Str::slug($optionLabel, '_') ?: ('opsi_' . ($index + 1)),
                'sort_order' => $index + 1,
            ]);
        }
    }
}