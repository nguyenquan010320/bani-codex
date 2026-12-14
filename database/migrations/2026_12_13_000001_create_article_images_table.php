<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_images', function (Blueprint $table): void {
            $table->morphs('article');
            $table->foreignId('media_file_id')->constrained()->restrictOnDelete();
            $table->unique(['article_type', 'article_id', 'media_file_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_images');
    }
};
