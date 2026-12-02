<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_page_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->string('banner_title', 120)->nullable();
            $table->text('banner_description')->nullable();
            $table->foreignId('banner_image_id')->nullable()->constrained('media_files')->restrictOnDelete();
            $table->string('banner_image_alt', 255)->nullable();
            $table->string('about_mode', 12)->default('logo');
            $table->foreignId('about_image_id')->nullable()->constrained('media_files')->restrictOnDelete();
            $table->string('about_image_alt', 255)->nullable();
            $table->string('about_video_id', 11)->nullable();
            $table->timestamps();
        });

        DB::table('home_page_settings')->insert(['id' => 1]);
    }

    public function down(): void
    {
        Schema::dropIfExists('home_page_settings');
    }
};
