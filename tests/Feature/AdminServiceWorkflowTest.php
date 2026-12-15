<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkflowDefinition;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ServiceWorkflowSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminServiceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_and_publish_new_workflow_version_preserving_old_versions(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceWorkflowSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $service = Service::where('code', 'SYS-01')->firstOrFail();
        $previousActive = $service->activeWorkflow()->with('stages')->firstOrFail();
        $previousStageCount = $previousActive->stages->count();

        $indexResponse = $this->actingAs($owner)->get('/admin/workflows');
        $indexResponse->assertStatus(200);
        $indexResponse->assertInertia(fn (Assert $page) => $page
            ->component('admin/Workflows')
            ->has('services', 5)
            ->where('selectedServiceId', $service->id)
        );

        $publishResponse = $this->actingAs($owner)->post("/admin/services/{$service->id}/workflows", [
            'change_summary' => 'Penambahan tahap Audit Keamanan Sebelum Go-Live',
            'stages' => [
                [
                    'name' => 'Analisis & Spesifikasi Sistem',
                    'description' => 'Dokumen kebutuhan fungsional',
                    'estimated_days' => 3,
                ],
                [
                    'name' => 'Pengembangan & Integrasi Modul',
                    'description' => 'Implementasi fitur inti',
                    'estimated_days' => 10,
                ],
                [
                    'name' => 'Audit Keamanan & UAT Klien',
                    'description' => 'Pengujian menyeluruh dan validasi',
                    'estimated_days' => 4,
                ],
                [
                    'name' => 'Deployment & Serah Terima',
                    'description' => 'Peluncuran ke server produksi',
                    'estimated_days' => 2,
                ],
            ],
        ]);

        $publishResponse->assertSessionHasNoErrors();

        $newActive = $service->fresh()->activeWorkflow()->with('stages')->firstOrFail();
        $this->assertSame(4, $newActive->version);
        $this->assertSame('v2.2', $newActive->version_label);
        $this->assertTrue($newActive->is_active);
        $this->assertCount(4, $newActive->stages);
        $this->assertTrue($newActive->stages->first()->is_start);
        $this->assertTrue($newActive->stages->last()->is_final);

        $archivedPrevious = WorkflowDefinition::with('stages')->findOrFail($previousActive->id);
        $this->assertFalse($archivedPrevious->is_active);
        $this->assertCount($previousStageCount, $archivedPrevious->stages);
    }

    public function test_workflow_publish_requires_at_least_two_stages(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceWorkflowSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $service = Service::where('code', 'DES-01')->firstOrFail();

        $response = $this->actingAs($owner)->post("/admin/services/{$service->id}/workflows", [
            'change_summary' => 'Percobaan 1 tahap',
            'stages' => [
                [
                    'name' => 'Satu Tahap Saja',
                    'estimated_days' => 2,
                ],
            ],
        ]);

        $response->assertSessionHasErrors('stages');
    }

    public function test_staff_without_workflows_permission_gets_forbidden_response(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceWorkflowSeeder::class);

        $staffRole = Role::where('slug', 'staf-operasional')->firstOrFail();
        $service = Service::where('code', 'SYS-01')->firstOrFail();

        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($staffRole->id);

        $this->actingAs($staff)->get('/admin/workflows')->assertStatus(403);
        $this->actingAs($staff)->post("/admin/services/{$service->id}/workflows", [])->assertStatus(403);
    }
}