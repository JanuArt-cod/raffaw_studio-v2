<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_definitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')
                ->constrained('services')
                ->cascadeOnDelete();
            $table->string('name', 160);
            $table->unsignedInteger('version')->default(1);
            $table->string('version_label', 20)->default('v1.0');
            $table->string('change_summary', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['service_id', 'version']);
            $table->index(['service_id', 'is_active']);
        });

        Schema::create('workflow_stages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')
                ->constrained('workflow_definitions')
                ->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('description', 255)->nullable();
            $table->unsignedSmallInteger('estimated_days')->nullable();
            $table->unsignedInteger('sort_order')->default(1);
            $table->boolean('is_start')->default(false);
            $table->boolean('is_final')->default(false);
            $table->timestamps();

            $table->index(['workflow_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_stages');
        Schema::dropIfExists('workflow_definitions');
    }
};