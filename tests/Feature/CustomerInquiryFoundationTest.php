<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Inquiry;
use App\Models\InquiryAnswer;
use App\Models\InquiryStatusHistory;
use App\Models\Service;
use Database\Seeders\ServiceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerInquiryFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_whatsapp_normalization_and_duplicate_candidate_lookup_do_not_auto_merge(): void
    {
        $this->assertSame('6281234567890', Customer::normalizeWhatsapp('0812-3456-7890'));
        $this->assertSame('6281234567890', Customer::normalizeWhatsapp('+62 812 3456 7890'));
        $this->assertSame('6281234567890', Customer::normalizeWhatsapp('81234567890'));

        $existing = Customer::create([
            'customer_code' => Customer::generateNextCode(),
            'customer_type' => Customer::TYPE_SCHOOL,
            'name' => 'Budi Santoso',
            'organization_name' => 'SMA Negeri 1 Bogor',
            'whatsapp' => '0812-3456-7890',
            'whatsapp_normalized' => Customer::normalizeWhatsapp('0812-3456-7890'),
            'email' => 'admin@sman1bogor.sch.id',
            'status' => 'active',
        ]);

        $waCandidates = Customer::findDuplicateCandidates('+62 812 3456 7890', null);
        $this->assertCount(1, $waCandidates);
        $this->assertSame($existing->id, $waCandidates->first()->id);

        $emailCandidates = Customer::findDuplicateCandidates('089900001111', 'ADMIN@SMAN1BOGOR.SCH.ID');
        $this->assertCount(1, $emailCandidates);
        $this->assertSame($existing->id, $emailCandidates->first()->id);
    }

    public function test_inquiry_generates_unique_reference_number_and_preserves_answer_snapshots(): void
    {
        $this->seed(ServiceCatalogSeeder::class);

        $service = Service::with('formFields')->where('code', 'SYS-01')->firstOrFail();
        $firstField = $service->formFields->firstOrFail();

        $ref1 = Inquiry::generateNextReferenceNumber();
        $this->assertMatchesRegularExpression('/^INQ-\d{6}-0001$/', $ref1);

        $inquiry = Inquiry::create([
            'reference_number' => $ref1,
            'customer_id' => null,
            'customer_match_status' => Inquiry::MATCH_UNLINKED,
            'service_id' => $service->id,
            'service_name_snapshot' => $service->name,
            'submitted_customer_type' => Customer::TYPE_COMPANY,
            'submitted_name' => 'Rina Kartika',
            'submitted_organization_name' => 'PT Maju Bersama',
            'submitted_whatsapp' => '081398765432',
            'submitted_whatsapp_normalized' => Customer::normalizeWhatsapp('081398765432'),
            'submitted_email' => 'rina@majubersama.co.id',
            'status' => Inquiry::STATUS_BARU,
            'message' => 'Membutuhkan sistem informasi manajemen inventaris gudang.',
        ]);

        $ref2 = Inquiry::generateNextReferenceNumber();
        $this->assertMatchesRegularExpression('/^INQ-\d{6}-0002$/', $ref2);

        $answer = InquiryAnswer::create([
            'inquiry_id' => $inquiry->id,
            'field_id' => $firstField->id,
            'field_label_snapshot' => $firstField->label,
            'field_type_snapshot' => $firstField->field_type,
            'answer_value' => 'Profil Perusahaan / Company Profile',
            'sort_order' => 1,
        ]);

        InquiryStatusHistory::create([
            'inquiry_id' => $inquiry->id,
            'old_status' => null,
            'new_status' => Inquiry::STATUS_BARU,
            'note' => 'Pengajuan diterima melalui formulir website publik.',
            'changed_at' => now(),
        ]);

        $originalLabel = $firstField->label;
        $firstField->update(['label' => 'Label Baru Setelah Diubah Admin']);

        $this->assertSame($originalLabel, $answer->fresh()->field_label_snapshot);
        $this->assertCount(1, $inquiry->fresh()->statusHistories);
    }
}