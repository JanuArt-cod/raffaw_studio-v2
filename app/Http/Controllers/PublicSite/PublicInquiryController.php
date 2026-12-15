<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\InquiryAnswer;
use App\Models\InquiryStatusHistory;
use App\Models\Service;
use App\Models\ServiceFormField;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PublicInquiryController extends Controller
{
    public function create(Request $request): Response
    {
        $services = Service::query()
            ->where('is_active', true)
            ->whereHas('category', fn ($q) => $q->where('is_active', true))
            ->with([
                'category',
                'formFields' => fn ($q) => $q->orderBy('sort_order')->orderBy('id'),
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Service $service): array => [
                'id' => $service->id,
                'code' => $service->code,
                'name' => $service->name,
                'slug' => $service->slug,
                'category_name' => $service->category?->name ?? 'Layanan',
                'summary' => (string) (data_get($service, 'summary') ?? data_get($service, 'short_description') ?? data_get($service, 'description') ?? ''),
                'formatted_price' => $service->formatted_price,
                'form_fields' => $service->formFields
                    ->map(fn (ServiceFormField $field): array => [
                        'id' => $field->id,
                        'field_key' => $field->field_key,
                        'label' => $field->label,
                        'field_type' => $field->field_type,
                        'placeholder' => $field->placeholder ?? '',
                        'help_text' => $field->help_text ?? '',
                        'options' => is_array($field->options) ? $field->options : [],
                        'is_required' => (bool) $field->is_required,
                        'sort_order' => (int) $field->sort_order,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();

        $customerTypes = collect(Customer::typeLabels())
            ->map(fn (string $label, string $value): array => [
                'value' => $value,
                'label' => $label,
                'requires_organization' => Customer::requiresOrganizationName($value),
            ])
            ->values()
            ->all();

        return Inertia::render('public/InquiryCreate', [
            'services' => $services,
            'selectedServiceSlug' => trim((string) $request->query('service', '')),
            'customerTypes' => $customerTypes,
            'submittedInquiry' => fn () => $request->session()->get('submitted_inquiry'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customerType = (string) $request->input('customer_type', Customer::TYPE_INDIVIDUAL);

        $validator = Validator::make($request->all(), [
            'service_id' => [
                'required',
                'integer',
                Rule::exists('services', 'id')->where('is_active', true),
            ],
            'customer_type' => [
                'required',
                'string',
                Rule::in(array_keys(Customer::typeLabels())),
            ],
            'name' => ['required', 'string', 'max:160'],
            'organization_name' => [
                Rule::requiredIf(fn (): bool => Customer::requiresOrganizationName($customerType)),
                'nullable',
                'string',
                'max:180',
            ],
            'whatsapp' => ['required', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:160'],
            'address' => ['nullable', 'string', 'max:1000'],
            'message' => ['nullable', 'string', 'max:4000'],
            'drive_url' => ['nullable', 'url:http,https', 'max:500'],
            'answers' => ['nullable', 'array'],
        ], [
            'service_id.required' => 'Silakan pilih satu layanan yang ingin diajukan.',
            'service_id.exists' => 'Layanan yang dipilih tidak tersedia atau sedang tidak aktif.',
            'customer_type.required' => 'Jenis pelanggan wajib dipilih.',
            'customer_type.in' => 'Jenis pelanggan tidak valid.',
            'name.required' => 'Nama lengkap atau nama PIC wajib diisi.',
            'organization_name.required' => 'Nama sekolah, perusahaan, atau organisasi wajib diisi untuk jenis pelanggan ini.',
            'whatsapp.required' => 'Nomor WhatsApp aktif wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'drive_url.url' => 'Tautan Google Drive / cloud harus berupa URL http:// atau https:// yang valid.',
        ]);

        $validator->after(function ($validator) use ($request): void {
            $normalizedWa = Customer::normalizeWhatsapp((string) $request->input('whatsapp', ''));
            if (strlen($normalizedWa) < 9 || strlen($normalizedWa) > 16) {
                $validator->errors()->add(
                    'whatsapp',
                    'Nomor WhatsApp harus berisi 9 hingga 16 digit angka yang valid (contoh: 081234567890).'
                );
            }
        });

        $validated = $validator->validate();

        /** @var Service $service */
        $service = Service::query()
            ->with(['formFields' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->findOrFail((int) $validated['service_id']);

        $rawAnswers = is_array($validated['answers'] ?? null) ? $validated['answers'] : [];
        $preparedAnswers = $this->validateAndPrepareDynamicAnswers($service, $rawAnswers);

        $normalizedWa = Customer::normalizeWhatsapp($validated['whatsapp']);
        $normalizedEmail = Customer::normalizeEmail($validated['email'] ?? null);

        $inquiry = DB::transaction(function () use (
            $request,
            $service,
            $validated,
            $normalizedWa,
            $normalizedEmail,
            $preparedAnswers
        ): Inquiry {
            $candidates = Customer::findDuplicateCandidates($normalizedWa, $normalizedEmail);
            $matchStatus = $candidates->isNotEmpty()
                ? Inquiry::MATCH_NEEDS_REVIEW
                : Inquiry::MATCH_UNLINKED;

            $referenceNumber = Inquiry::generateNextReferenceNumber();

            $inquiry = Inquiry::create([
                'reference_number' => $referenceNumber,
                'customer_id' => null,
                'customer_match_status' => $matchStatus,
                'service_id' => $service->id,
                'service_name_snapshot' => $service->name,
                'submitted_customer_type' => $validated['customer_type'],
                'submitted_name' => trim($validated['name']),
                'submitted_organization_name' => isset($validated['organization_name']) && trim((string) $validated['organization_name']) !== ''
                    ? trim((string) $validated['organization_name'])
                    : null,
                'submitted_whatsapp' => trim($validated['whatsapp']),
                'submitted_whatsapp_normalized' => $normalizedWa,
                'submitted_email' => $normalizedEmail,
                'submitted_address' => isset($validated['address']) && trim((string) $validated['address']) !== ''
                    ? trim((string) $validated['address'])
                    : null,
                'status' => Inquiry::STATUS_BARU,
                'message' => isset($validated['message']) && trim((string) $validated['message']) !== ''
                    ? trim((string) $validated['message'])
                    : null,
                'drive_url' => isset($validated['drive_url']) && trim((string) $validated['drive_url']) !== ''
                    ? trim((string) $validated['drive_url'])
                    : null,
                'submitted_ip' => $request->ip(),
            ]);

            foreach ($preparedAnswers as $item) {
                InquiryAnswer::create([
                    'inquiry_id' => $inquiry->id,
                    'field_id' => $item['field_id'],
                    'field_label_snapshot' => $item['field_label_snapshot'],
                    'field_type_snapshot' => $item['field_type_snapshot'],
                    'field_options_snapshot' => $item['field_options_snapshot'],
                    'answer_value' => $item['answer_value'],
                    'sort_order' => $item['sort_order'],
                ]);
            }

            InquiryStatusHistory::create([
                'inquiry_id' => $inquiry->id,
                'old_status' => null,
                'new_status' => Inquiry::STATUS_BARU,
                'note' => 'Pengajuan layanan diterima melalui formulir website publik.',
                'changed_by' => null,
                'changed_at' => now(),
            ]);

            return $inquiry;
        });

        return redirect()
            ->route('public.inquiries.create', ['service' => $service->slug])
            ->with('status', "Pengajuan layanan berhasil dikirim dengan nomor referensi {$inquiry->reference_number}.")
            ->with('submitted_inquiry', [
                'reference_number' => $inquiry->reference_number,
                'service_name' => $service->name,
                'service_code' => $service->code,
                'submitted_name' => $inquiry->submitted_name,
                'submitted_organization_name' => $inquiry->submitted_organization_name,
                'submitted_whatsapp' => $inquiry->submitted_whatsapp,
                'submitted_at' => $inquiry->created_at?->format('d M Y, H:i'),
            ]);
    }

    /**
     * @param  array<string|int, mixed>  $rawAnswers
     * @return array<int, array<string, mixed>>
     *
     * @throws ValidationException
     */
    private function validateAndPrepareDynamicAnswers(Service $service, array $rawAnswers): array
    {
        $errors = [];
        $prepared = [];

        foreach ($service->formFields as $field) {
            $rawValue = $rawAnswers[$field->id]
                ?? $rawAnswers[(string) $field->id]
                ?? $rawAnswers[$field->field_key]
                ?? null;

            $errorKey = "answers.{$field->id}";
            $allowedOptions = is_array($field->options)
                ? array_values(array_filter(array_map('strval', $field->options), fn (string $v): bool => trim($v) !== ''))
                : [];

            if ($field->field_type === 'multiple_choice') {
                $selected = is_array($rawValue)
                    ? array_values(array_filter(array_map('strval', $rawValue), fn (string $v): bool => trim($v) !== ''))
                    : [];

                if ($field->is_required && count($selected) === 0) {
                    $errors[$errorKey] = "Pertanyaan \"{$field->label}\" wajib dipilih minimal satu opsi.";
                    continue;
                }

                if (count($allowedOptions) > 0) {
                    foreach ($selected as $choice) {
                        if (! in_array($choice, $allowedOptions, true)) {
                            $errors[$errorKey] = "Pilihan pada \"{$field->label}\" tidak valid.";
                            continue 2;
                        }
                    }
                }

                $storedValue = count($selected) > 0
                    ? json_encode($selected, JSON_UNESCAPED_UNICODE)
                    : null;
            } else {
                $scalar = is_scalar($rawValue) ? trim((string) $rawValue) : '';

                if ($field->is_required && $scalar === '') {
                    $errors[$errorKey] = "Pertanyaan \"{$field->label}\" wajib diisi.";
                    continue;
                }

                if ($scalar !== '') {
                    if ($field->field_type === 'number' && ! is_numeric($scalar)) {
                        $errors[$errorKey] = "Pertanyaan \"{$field->label}\" harus berupa angka.";
                        continue;
                    }

                    if ($field->field_type === 'date' && strtotime($scalar) === false) {
                        $errors[$errorKey] = "Pertanyaan \"{$field->label}\" harus berupa tanggal yang valid.";
                        continue;
                    }

                    if (
                        $field->field_type === 'single_choice' &&
                        count($allowedOptions) > 0 &&
                        ! in_array($scalar, $allowedOptions, true)
                    ) {
                        $errors[$errorKey] = "Pilihan pada \"{$field->label}\" tidak valid.";
                        continue;
                    }

                    if (mb_strlen($scalar) > 2000) {
                        $errors[$errorKey] = "Jawaban pada \"{$field->label}\" maksimal 2000 karakter.";
                        continue;
                    }
                }

                $storedValue = $scalar !== '' ? $scalar : null;
            }

            $prepared[] = [
                'field_id' => $field->id,
                'field_label_snapshot' => $field->label,
                'field_type_snapshot' => $field->field_type,
                'field_options_snapshot' => count($allowedOptions) > 0 ? $allowedOptions : null,
                'answer_value' => $storedValue,
                'sort_order' => (int) $field->sort_order,
            ];
        }

        if (count($errors) > 0) {
            throw ValidationException::withMessages($errors);
        }

        return $prepared;
    }
}