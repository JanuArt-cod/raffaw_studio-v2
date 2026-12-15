<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->string('quotation_number', 32)->unique();
            $table->foreignId('inquiry_id')
                ->constrained('inquiries')
                ->restrictOnDelete();
            $table->foreignId('customer_id')
                ->nullable()
                ->constrained('customers')
                ->nullOnDelete();
            $table->foreignId('parent_quotation_id')
                ->nullable()
                ->constrained('quotations')
                ->nullOnDelete();
            $table->unsignedInteger('revision_number')->default(1);
            $table->string('service_name_snapshot', 180);
            $table->string('customer_name_snapshot', 160);
            $table->string('customer_organization_snapshot', 180)->nullable();
            $table->string('customer_whatsapp_snapshot', 32);
            $table->string('customer_email_snapshot', 160)->nullable();
            $table->text('customer_address_snapshot')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->date('issued_at')->nullable();
            $table->date('valid_until')->nullable();
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->text('notes')->nullable();
            $table->text('terms_notes')->nullable();
            $table->text('status_note')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['inquiry_id', 'revision_number']);
        });

        Schema::create('quotation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')
                ->constrained('quotations')
                ->cascadeOnDelete();
            $table->string('item_name', 180);
            $table->text('description')->nullable();
            $table->string('unit_label', 40)->default('Paket');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('unit_price')->default(0);
            $table->unsignedBigInteger('line_total')->default(0);
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['quotation_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
    }
};