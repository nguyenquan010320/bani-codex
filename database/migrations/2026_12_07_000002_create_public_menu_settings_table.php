<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_menu_settings', function (Blueprint $table): void {
            $table->unsignedTinyInteger('id')->primary();
            $table->json('groups')->nullable();
        });

        DB::table('public_menu_settings')->insert(['id' => 1, 'groups' => null]);
    }

    public function down(): void
    {
        Schema::dropIfExists('public_menu_settings');
    }
};
