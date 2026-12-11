<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_banner_slides', function (Blueprint $table): void {
            $table->string('slot', 16)->primary();
            $table->unsignedTinyInteger('position');
            $table->foreignId('desktop_image_id')->nullable()->constrained('media_files')->restrictOnDelete();
            $table->foreignId('mobile_image_id')->nullable()->constrained('media_files')->restrictOnDelete();
            $table->string('image_alt', 255)->nullable();
        });

        $legacy = DB::table('home_page_settings')->where('id', 1)->first();
        DB::table('home_banner_slides')->insert([
            [
                'slot' => 'aac', 'position' => 1,
                'desktop_image_id' => $legacy?->banner_image_id,
                'mobile_image_id' => $legacy?->banner_image_id,
                'image_alt' => $legacy?->banner_image_alt,
            ],
            ['slot' => 'interior', 'position' => 2, 'desktop_image_id' => null, 'mobile_image_id' => null, 'image_alt' => null],
            ['slot' => 'art', 'position' => 3, 'desktop_image_id' => null, 'mobile_image_id' => null, 'image_alt' => null],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('home_banner_slides');
    }
};
