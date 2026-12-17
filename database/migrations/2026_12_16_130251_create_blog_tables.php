<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->string('category', 100)->index();
            $table->text('excerpt')->nullable();
            $table->longText('content');
            $table->string('cover_image_path', 255)->nullable();
            $table->string('cover_alt_text', 200)->nullable();
            $table->string('meta_title', 180)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->string('focus_keywords', 255)->nullable();
            $table->unsignedSmallInteger('reading_time_minutes')->default(3);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('blog_post_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('blog_post_id')
                ->constrained('blog_posts')
                ->cascadeOnDelete();
            $table->string('promotable_type', 30); // digital_product | service
            $table->foreignId('digital_product_id')
                ->nullable()
                ->constrained('digital_products')
                ->cascadeOnDelete();
            $table->foreignId('service_id')
                ->nullable()
                ->constrained('services')
                ->cascadeOnDelete();
            $table->string('placement', 30)->default('in_article'); // in_article | bottom_card
            $table->string('headline_override', 180)->nullable();
            $table->string('cta_label_override', 80)->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->timestamps();

            $table->index(['blog_post_id', 'placement', 'sort_order'], 'blog_promo_post_placement_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_post_promotions');
        Schema::dropIfExists('blog_posts');
    }
};