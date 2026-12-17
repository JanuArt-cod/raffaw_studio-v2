<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\ServiceFormField;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminServiceCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_view_create_update_and_toggle_services(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $category = ServiceCategory::where('slug', 'desain-grafis')->firstOrFail();

        $indexResponse = $this->actingAs($owner)->get('/admin/services');
        $indexResponse->assertStatus(200);
        $indexResponse->assertInertia(fn (Assert $page) => $page
            ->component('admin/Services')
            ->has('categories', 4)
            ->has('services', 5)
        );

        $createResponse = $this->actingAs($owner)->post('/admin/services', [
            'category_id' => $category->id,
            'code' => 'DES-09',
            'name' => 'Desain Kemasan Premium',
            'description' => 'Desain struktural dan grafis kemasan produk retail.',
            'pricing_mode' => Service::PRICING_STARTING_FROM,
            'price_amount' => 2500000,
            'target_audiences' => ['UMKM', 'Perusahaan'],
            'show_drive_link_field' => true,
            'is_active' => true,
        ]);

        $createResponse->assertSessionHasNoErrors();
        $created = Service::where('code', 'DES-09')->firstOrFail();
        $this->assertDatabaseHas('service_pricing', [
            'service_id' => $created->id,
            'amount' => 2500000,
        ]);

        $updateResponse = $this->actingAs($owner)->put("/admin/services/{$created->id}", [
            'category_id' => $category->id,
            'code' => 'DES-09',
            'name' => 'Desain Kemasan & Label Eksklusif',
            'description' => 'Revisi deskripsi layanan.',
            'pricing_mode' => Service::PRICING_HIDE,
            'price_amount' => null,
            'target_audiences' => ['Perusahaan'],
            'show_drive_link_field' => false,
            'is_active' => true,
        ]);

        $updateResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('services', [
            'id' => $created->id,
            'name' => 'Desain Kemasan & Label Eksklusif',
            'pricing_mode' => Service::PRICING_HIDE,
            'show_drive_link_field' => false,
        ]);
        $this->assertDatabaseHas('service_pricing', [
            'service_id' => $created->id,
            'amount' => null,
        ]);

        $toggleResponse = $this->actingAs($owner)->patch("/admin/services/{$created->id}/toggle-status");
        $toggleResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('services', [
            'id' => $created->id,
            'is_active' => false,
        ]);
    }

    public function test_super_admin_can_manage_and_reorder_dynamic_form_fields(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();
        $service = Service::where('code', 'PRT-04')->firstOrFail();

        $invalidResponse = $this->actingAs($owner)->post("/admin/services/{$service->id}/fields", [
            'label' => 'Ukuran Kertas',
            'field_type' => ServiceFormField::TYPE_DROPDOWN,
            'is_required' => true,
            'options' => ['Hanya Satu Opsi'],
        ]);
        $invalidResponse->assertSessionHasErrors('options');

        $storeResponse = $this->actingAs($owner)->post("/admin/services/{$service->id}/fields", [
            'label' => 'Jenis Finishing Kalender',
            'field_type' => ServiceFormField::TYPE_DROPDOWN,
            'is_required' => true,
            'options' => ['Laminasi Doff', 'Laminasi Glossy', 'Spot UV'],
        ]);
        $storeResponse->assertSessionHasNoErrors();

        $newField = ServiceFormField::where('service_id', $service->id)
            ->where('label', 'Jenis Finishing Kalender')
            ->firstOrFail();
        $this->assertSame(2, $newField->sort_order);
        $this->assertSame(3, $newField->options()->count());

        $reorderResponse = $this->actingAs($owner)->patch("/admin/services/{$service->id}/fields/{$newField->id}/reorder", [
            'direction' => 'up',
        ]);
        $reorderResponse->assertSessionHasNoErrors();
        $this->assertSame(1, $newField->fresh()->sort_order);

        $updateFieldResponse = $this->actingAs($owner)->put("/admin/services/{$service->id}/fields/{$newField->id}", [
            'label' => 'Catatan Tambahan Finishing',
            'field_type' => ServiceFormField::TYPE_SHORT_TEXT,
            'placeholder' => 'Tulis detail finishing...',
            'is_required' => false,
            'options' => [],
        ]);
        $updateFieldResponse->assertSessionHasNoErrors();
        $this->assertSame(0, $newField->fresh()->options()->count());
        $this->assertDatabaseMissing('form_field_options', ['field_id' => $newField->id]);

        $deleteResponse = $this->actingAs($owner)->delete("/admin/services/{$service->id}/fields/{$newField->id}");
        $deleteResponse->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('service_form_fields', ['id' => $newField->id]);
    }

    public function test_super_admin_can_create_and_update_service_categories(): void
    {
        $this->seed(RbacSeeder::class);
        $this->seed(ServiceCatalogSeeder::class);

        $owner = User::where('email', 'owner@raffawstudio.local')->firstOrFail();

        $createResponse = $this->actingAs($owner)->post('/admin/service-categories', [
            'name' => 'Konsultasi Branding',
            'description' => 'Pendampingan strategi visual dan komunikasi merek.',
            'is_active' => true,
        ]);

        $createResponse->assertSessionHasNoErrors();
        $category = ServiceCategory::where('slug', 'konsultasi-branding')->firstOrFail();
        $this->assertSame('Konsultasi Branding', $category->name);

        $duplicateResponse = $this->actingAs($owner)->post('/admin/service-categories', [
            'name' => 'Konsultasi Branding',
        ]);
        $duplicateResponse->assertSessionHasErrors('name');

        $updateResponse = $this->actingAs($owner)->put("/admin/service-categories/{$category->id}", [
            'name' => 'Konsultasi & Strategi Merek',
            'description' => 'Pembaruan deskripsi kategori.',
            'is_active' => false,
        ]);

        $updateResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('service_categories', [
            'id' => $category->id,
            'name' => 'Konsultasi & Strategi Merek',
            'slug' => 'konsultasi-strategi-merek',
            'is_active' => false,
        ]);
    }

    public function test_staff_without_services_permission_gets_forbidden_response(): void
    {
        $this->seed(RbacSeeder::class);
        $staffRole = Role::where('slug', 'staf-operasional')->firstOrFail();

        $staff = User::factory()->create([
            'status' => 'active',
            'is_super_admin' => false,
        ]);
        $staff->roles()->attach($staffRole->id);

        $this->actingAs($staff)->get('/admin/services')->assertStatus(403);
        $this->actingAs($staff)->post('/admin/services', [])->assertStatus(403);
    }
}