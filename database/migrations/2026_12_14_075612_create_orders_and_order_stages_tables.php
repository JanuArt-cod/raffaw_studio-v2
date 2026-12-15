<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 40)->unique();
            $table->foreignId('inquiry_id')
                ->constrained('inquiries')
                ->restrictOnDelete();
            $table->foreignId('quotation_id')
                ->nullable()
                ->constrained('quotations')
                ->nullOnDelete();
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->nullOnDelete();
            $table->foreignId('service_id')
                ->constrained('services')
                ->restrictOnDelete();
            $table->foreignId('workflow_id')
                ->nullable()
                ->constrained('workflow_definitions')
                ->nullOnDelete();
            $table->foreignId('previous_order_id')
                ->nullable()
                ->constrained('orders')
                ->nullOnDelete();

            // Snapshot data layanan, versi alur kerja, dan pelanggan saat order dibuat
            $table->string('service_name_snapshot', 180);
            $table->string('workflow_version_label_snapshot', 30)->nullable();
            $table->string('customer_name_snapshot', 160);
            $table->string('customer_organization_snapshot', 160)->nullable();
            $table->string('customer_whatsapp_snapshot', 40);
            $table->string('customer_email_snapshot', 160)->nullable();
            $table->text('customer_address_snapshot')->nullable();

            // Status operasional terpisah dari status pembayaran
            $table->string('status', 30)->default('baru')->index();
            $table->string('payment_status', 30)->default('belum_dibayar')->index();
            $table->unsignedBigInteger('total_amount')->default(0);
            $table->unsignedBigInteger('paid_amount')->default(0);

            // Masa layanan & rantai perpanjangan (untuk layanan berulang)
            $table->date('service_period_start')->nullable();
            $table->date('service_period_end')->nullable();
            $table->date('next_renewal_date')->nullable();

            $table->text('notes')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'created_at']);
            $table->index(['service_id', 'status']);
        });

        Schema::create('order_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();
            $table->foreignId('workflow_stage_id')
                ->nullable()
                ->constrained('workflow_stages')
                ->nullOnDelete();
            $table->string('name', 160);
            $table->string('description', 255)->nullable();
            $table->unsignedSmallInteger('estimated_days')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->boolean('is_start')->default(false);
            $table->boolean('is_final')->default(false);
            $table->string('status', 25)->default('pending'); // pending, in_progress, completed
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->foreignId('completed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['order_id', 'sort_order']);
            $table->index(['order_id', 'status']);
        });

        Schema::create('order_stage_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();
            $table->foreignId('order_stage_id')
                ->nullable()
                ->constrained('order_stages')
                ->nullOnDelete();
            $table->string('stage_name_snapshot', 160)->nullable();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('note')->nullable();
            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('changed_at');
            $table->timestamps();

            $table->index(['order_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_stage_history');
        Schema::dropIfExists('order_stages');
        Schema::dropIfExists('orders');
    }
};