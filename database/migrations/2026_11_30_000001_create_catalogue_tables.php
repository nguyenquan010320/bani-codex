<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 160)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
        });

        Schema::create('media_files', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->string('storage_path')->unique();
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('alt_text')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('category_id')->constrained('product_categories')->restrictOnDelete();
            $table->string('name', 180);
            $table->string('slug', 190)->unique();
            $table->text('summary')->nullable();
            $table->mediumText('body')->nullable();
            $table->string('unit', 40)->nullable();
            $table->foreignId('cover_file_id')->nullable()->constrained('media_files')->restrictOnDelete();
            $table->foreignId('catalogue_file_id')->nullable()->constrained('media_files')->restrictOnDelete();
            $table->string('status', 16)->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['status', 'published_at', 'id']);
            $table->index(['category_id', 'status', 'published_at', 'id'], 'products_category_listing_index');
        });

        Schema::create('product_variants', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('label', 160);
            $table->string('code', 64)->nullable();
            $table->json('specs')->nullable();
            $table->string('unit', 40)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->unique(['product_id', 'label']);
            $table->index(['product_id', 'is_active', 'sort_order', 'id'], 'product_variants_listing_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
        Schema::dropIfExists('media_files');
        Schema::dropIfExists('product_categories');
    }
};
