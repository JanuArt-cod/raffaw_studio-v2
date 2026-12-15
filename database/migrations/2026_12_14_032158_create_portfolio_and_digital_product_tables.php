<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('portfolio_items', function (Blueprint $table) {
            $table->id();
            $table->string('title', 180);
            $table->string('slug', 200)->unique();
            $table->string('category', 100)->index();
            $table->string('client_type', 100)->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('project_year')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->boolean('is_featured')->default(false)->index();
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();

            $table->index(['is_published', 'sort_order']);
        });

        Schema::create('portfolio_media', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_item_id')
                ->constrained('portfolio_items')
                ->cascadeOnDelete();
            $table->string('storage_path', 255);
            $table->string('alt_text', 180)->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['portfolio_item_id', 'sort_order']);
        });

        Schema::create('digital_products', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 180);
            $table->string('slug', 200)->unique();
            $table->string('category', 100)->default('Kit Desain');
            $table->string('format_label', 120)->nullable();
            $table->text('description')->nullable();
            $table->string('thumbnail_path', 255)->nullable();
            $table->unsignedBigInteger('price_amount')->nullable();
            $table->string('price_label', 100)->nullable();
            $table->string('currency', 10)->default('IDR');
            $table->unsignedInteger('sort_order')->default(1);
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();

            $table->index(['is_published', 'sort_order']);
        });

        Schema::create('digital_product_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('digital_product_id')
                ->constrained('digital_products')
                ->cascadeOnDelete();
            $table->string('feature_text', 255);
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['digital_product_id', 'sort_order']);
        });

        Schema::create('digital_product_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('digital_product_id')
                ->constrained('digital_products')
                ->cascadeOnDelete();
            $table->string('label', 100)->default('Beli di Lynk.id');
            $table->string('platform', 60)->default('lynk.id');
            $table->string('url', 500);
            $table->boolean('is_primary')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['digital_product_id', 'is_active', 'is_primary'], 'dpl_product_active_primary_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('digital_product_links');
        Schema::dropIfExists('digital_product_features');
        Schema::dropIfExists('digital_products');
        Schema::dropIfExists('portfolio_media');
        Schema::dropIfExists('portfolio_items');
    }
};