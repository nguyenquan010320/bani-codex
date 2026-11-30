<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_areas', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 160)->unique();
            $table->text('summary')->nullable();
            $table->mediumText('body')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $this->publication($table);
        });
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 180);
            $table->string('slug', 190)->unique();
            $table->text('summary')->nullable();
            $table->text('bani_scope')->nullable();
            $table->mediumText('body')->nullable();
            $table->string('location', 160)->nullable();
            $this->publication($table);
            $table->index(['status', 'published_at', 'id']);
        });
        Schema::create('project_business_areas', function (Blueprint $table): void {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_area_id')->constrained()->cascadeOnDelete();
            $table->primary(['project_id', 'business_area_id']);
            $table->index(['business_area_id', 'project_id']);
        });
        Schema::create('project_products', function (Blueprint $table): void {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['project_id', 'product_id']);
        });
        Schema::create('project_images', function (Blueprint $table): void {
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('media_file_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('caption')->nullable();
            $table->primary(['project_id', 'media_file_id']);
        });
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 180);
            $table->string('slug', 190)->unique();
            $table->text('summary')->nullable();
            $table->mediumText('body')->nullable();
            $table->foreignId('cover_file_id')->nullable()->constrained('media_files')->restrictOnDelete();
            $this->publication($table);
            $table->index(['status', 'published_at', 'id']);
        });
        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 160)->unique();
            $table->string('title', 180);
            $table->mediumText('body')->nullable();
            $this->publication($table);
        });
        Schema::create('site_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('brand_name', 150);
            $table->foreignId('logo_file_id')->nullable()->constrained('media_files')->restrictOnDelete();
            $table->string('public_phone', 32)->nullable();
            $table->string('public_email', 254)->nullable();
            $table->text('address')->nullable();
            $this->times($table);
        });
    }

    public function down(): void
    {
        foreach (['site_settings', 'pages', 'posts', 'project_images', 'project_products', 'project_business_areas', 'projects', 'business_areas'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function publication(Blueprint $table): void
    {
        $table->string('status', 16)->default('draft');
        $table->dateTime('published_at')->nullable();
        $this->times($table);
    }

    private function times(Blueprint $table): void
    {
        $table->dateTime('created_at');
        $table->dateTime('updated_at');
    }
};
