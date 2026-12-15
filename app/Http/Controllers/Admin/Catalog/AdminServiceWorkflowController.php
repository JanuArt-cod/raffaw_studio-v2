<?php

namespace App\Http\Controllers\Admin\Catalog;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowStage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminServiceWorkflowController extends Controller
{
    public function index(Request $request): Response
    {
        $hasOrdersTable = Schema::hasTable('orders');
        $orderCountsByWorkflow = [];

        if ($hasOrdersTable) {
            $orderCountsByWorkflow = DB::table('orders')
                ->selectRaw('workflow_id, COUNT(*) as total')
                ->whereNotNull('workflow_id')
                ->groupBy('workflow_id')
                ->pluck('total', 'workflow_id')
                ->all();
        }

        $services = Service::query()
            ->with([
                'category:id,name,slug',
                'activeWorkflow.stages',
                'workflows.stages',
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (Service $service) use ($orderCountsByWorkflow): array {
                $activeWorkflow = $service->activeWorkflow;
                $activeOrdersCount = $activeWorkflow
                    ? (int) ($orderCountsByWorkflow[$activeWorkflow->id] ?? 0)
                    : 0;

                return [
                    'id' => $service->id,
                    'code' => $service->code,
                    'name' => $service->name,
                    'category_name' => $service->category?->name ?? 'Tanpa Kategori',
                    'is_active' => (bool) $service->is_active,
                    'active_orders_count' => $activeOrdersCount,
                    'next_version_label' => $activeWorkflow?->nextMinorVersionLabel() ?? 'v1.0',
                    'active_workflow' => $activeWorkflow ? $this->serializeWorkflow($activeWorkflow, $orderCountsByWorkflow) : null,
                    'versions' => $service->workflows
                        ->map(fn (WorkflowDefinition $workflow): array => $this->serializeWorkflow($workflow, $orderCountsByWorkflow))
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();

        $requestedServiceId = (int) $request->query('service', 0);
        $validServiceIds = array_column($services, 'id');
        $selectedServiceId = in_array($requestedServiceId, $validServiceIds, true)
            ? $requestedServiceId
            : ($validServiceIds[0] ?? null);

        return Inertia::render('admin/Workflows', [
            'services' => $services,
            'selectedServiceId' => $selectedServiceId,
        ]);
    }

    public function publish(Request $request, Service $service): RedirectResponse
    {
        $validated = $request->validate([
            'version_label' => ['nullable', 'string', 'max:20'],
            'change_summary' => ['nullable', 'string', 'max:255'],
            'stages' => ['required', 'array', 'min:2', 'max:30'],
            'stages.*.name' => ['required', 'string', 'max:160'],
            'stages.*.description' => ['nullable', 'string', 'max:255'],
            'stages.*.estimated_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ], [
            'stages.required' => 'Tahapan alur kerja wajib diisi.',
            'stages.min' => 'Alur kerja minimal memiliki 2 tahapan pengerjaan.',
            'stages.*.name.required' => 'Nama setiap tahapan pengerjaan wajib diisi.',
            'stages.*.estimated_days.integer' => 'Estimasi durasi hari kerja harus berupa angka bulat.',
            'stages.*.estimated_days.min' => 'Estimasi durasi minimal 1 hari kerja.',
        ]);

        $cleanStages = [];
        foreach ($validated['stages'] as $stage) {
            $name = trim((string) ($stage['name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $cleanStages[] = [
                'name' => $name,
                'description' => isset($stage['description']) && trim((string) $stage['description']) !== ''
                    ? trim((string) $stage['description'])
                    : null,
                'estimated_days' => isset($stage['estimated_days']) && $stage['estimated_days'] !== '' && $stage['estimated_days'] !== null
                    ? (int) $stage['estimated_days']
                    : null,
            ];
        }

        if (count($cleanStages) < 2) {
            throw ValidationException::withMessages([
                'stages' => 'Minimal 2 tahapan dengan nama valid wajib diisi sebelum menerbitkan versi baru.',
            ]);
        }

        $publishedWorkflow = DB::transaction(function () use ($request, $service, $validated, $cleanStages): WorkflowDefinition {
            $currentActive = $service->activeWorkflow()->first();
            $nextVersionNumber = ((int) $service->workflows()->max('version')) + 1;

            $requestedLabel = trim((string) ($validated['version_label'] ?? ''));
            $versionLabel = $requestedLabel !== ''
                ? $requestedLabel
                : ($currentActive?->nextMinorVersionLabel() ?? 'v1.0');

            $labelExists = $service->workflows()
                ->where('version_label', $versionLabel)
                ->exists();

            if ($labelExists) {
                $versionLabel = "v{$nextVersionNumber}.0";
            }

            $service->workflows()->update(['is_active' => false]);

            $workflow = WorkflowDefinition::create([
                'service_id' => $service->id,
                'name' => $service->name,
                'version' => $nextVersionNumber,
                'version_label' => $versionLabel,
                'change_summary' => isset($validated['change_summary']) && trim((string) $validated['change_summary']) !== ''
                    ? trim((string) $validated['change_summary'])
                    : "Pembaruan alur kerja {$service->code} ({$versionLabel})",
                'is_active' => true,
                'published_at' => now(),
                'created_by' => $request->user()?->id,
            ]);

            $totalStages = count($cleanStages);
            foreach ($cleanStages as $index => $stageData) {
                WorkflowStage::create([
                    'workflow_id' => $workflow->id,
                    'name' => $stageData['name'],
                    'description' => $stageData['description'],
                    'estimated_days' => $stageData['estimated_days'],
                    'sort_order' => $index + 1,
                    'is_start' => $index === 0,
                    'is_final' => $index === ($totalStages - 1),
                ]);
            }

            return $workflow;
        });

        return redirect()
            ->route('admin.workflows.index', ['service' => $service->id])
            ->with('status', "Versi baru {$publishedWorkflow->version_label} untuk layanan {$service->code} berhasil diterbitkan.");
    }

    /**
     * @param  array<int|string, int|string>  $orderCountsByWorkflow
     * @return array<string, mixed>
     */
    private function serializeWorkflow(WorkflowDefinition $workflow, array $orderCountsByWorkflow): array
    {
        return [
            'id' => $workflow->id,
            'version' => (int) $workflow->version,
            'version_label' => $workflow->version_label,
            'change_summary' => $workflow->change_summary ?? '',
            'is_active' => (bool) $workflow->is_active,
            'published_at' => $workflow->published_at?->translatedFormat('d M Y'),
            'orders_count' => (int) ($orderCountsByWorkflow[$workflow->id] ?? 0),
            'stages' => $workflow->stages->map(fn (WorkflowStage $stage): array => [
                'id' => $stage->id,
                'name' => $stage->name,
                'description' => $stage->description ?? '',
                'estimated_days' => $stage->estimated_days,
                'sort_order' => (int) $stage->sort_order,
                'is_start' => (bool) $stage->is_start,
                'is_final' => (bool) $stage->is_final,
            ])->values()->all(),
        ];
    }
}