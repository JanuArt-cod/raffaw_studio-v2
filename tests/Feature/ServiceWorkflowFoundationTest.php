<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\WorkflowDefinition;
use Database\Seeders\ServiceWorkflowSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ServiceWorkflowFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_service_workflow_seeder_seeds_versioned_workflows_and_is_idempotent(): void
    {
        $this->seed(ServiceWorkflowSeeder::class);
        $this->seed(ServiceWorkflowSeeder::class);

        $this->assertDatabaseCount('workflow_definitions', 7);

        $webService = Service::with(['workflows', 'activeWorkflow.stages'])
            ->where('code', 'SYS-01')
            ->firstOrFail();

        $this->assertCount(3, $webService->workflows);
        $this->assertNotNull($webService->activeWorkflow);
        $this->assertSame('v2.1', $webService->activeWorkflow->version_label);
        $this->assertSame('v2.2', $webService->activeWorkflow->nextMinorVersionLabel());

        $stages = $webService->activeWorkflow->stages;
        $this->assertCount(5, $stages);
        $this->assertTrue($stages->first()->is_start);
        $this->assertFalse($stages->first()->is_final);
        $this->assertTrue($stages->last()->is_final);
        $this->assertFalse($stages->last()->is_start);

        $archivedCount = WorkflowDefinition::where('service_id', $webService->id)
            ->where('is_active', false)
            ->count();
        $this->assertSame(2, $archivedCount);
    }
}