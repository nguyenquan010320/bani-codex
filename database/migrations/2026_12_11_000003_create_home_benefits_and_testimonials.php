<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_benefits', function (Blueprint $table): void {
            $table->string('slot', 24)->primary();
            $table->unsignedTinyInteger('position');
            $table->string('title', 100);
            $table->text('description');
            $table->foreignId('image_id')->nullable()->constrained('media_files')->restrictOnDelete();
            $table->string('image_alt')->nullable();
        });

        Schema::create('home_testimonials', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('position');
            $table->string('name', 120);
            $table->string('role', 160)->nullable();
            $table->text('quote');
            $table->foreignId('avatar_id')->nullable()->constrained('media_files')->restrictOnDelete();
            $table->boolean('is_published')->default(false);
            $table->index(['is_published', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_testimonials');
        Schema::dropIfExists('home_benefits');
    }
};
