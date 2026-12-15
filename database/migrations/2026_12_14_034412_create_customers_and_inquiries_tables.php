<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('customer_code', 32)->unique();
            $table->string('customer_type', 40)->default('individual')->index();
            $table->string('name', 160);
            $table->string('organization_name', 180)->nullable();
            $table->string('whatsapp', 32);
            $table->string('whatsapp_normalized', 32)->index();
            $table->string('email', 160)->nullable()->index();
            $table->text('address')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('reference_number', 32)->unique();
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->nullOnDelete();
            $table->string('customer_match_status', 30)->default('unlinked')->index();
            $table->foreignId('service_id')
                ->constrained('services')
                ->restrictOnDelete();
            $table->string('service_name_snapshot', 180);
            $table->string('submitted_customer_type', 40);
            $table->string('submitted_name', 160);
            $table->string('submitted_organization_name', 180)->nullable();
            $table->string('submitted_whatsapp', 32);
            $table->string('submitted_whatsapp_normalized', 32)->index();
            $table->string('submitted_email', 160)->nullable()->index();
            $table->text('submitted_address')->nullable();
            $table->string('status', 40)->default('baru')->index();
            $table->text('message')->nullable();
            $table->string('drive_url', 500)->nullable();
            $table->text('closed_reason')->nullable();
            $table->string('submitted_ip', 45)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('inquiry_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquiry_id')
                ->constrained('inquiries')
                ->cascadeOnDelete();
            $table->foreignId('field_id')
                ->nullable()
                ->constrained('service_form_fields')
                ->nullOnDelete();
            $table->string('field_label_snapshot', 180);
            $table->string('field_type_snapshot', 40);
            $table->json('field_options_snapshot')->nullable();
            $table->text('answer_value')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['inquiry_id', 'sort_order']);
        });

        Schema::create('inquiry_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquiry_id')
                ->constrained('inquiries')
                ->cascadeOnDelete();
            $table->string('old_status', 40)->nullable();
            $table->string('new_status', 40);
            $table->text('note')->nullable();
            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('changed_at');
            $table->timestamps();

            $table->index(['inquiry_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_status_history');
        Schema::dropIfExists('inquiry_answers');
        Schema::dropIfExists('inquiries');
        Schema::dropIfExists('customers');
    }
};