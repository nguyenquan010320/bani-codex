<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_areas', function (Blueprint $table): void {
            $table->foreignId('cover_file_id')->nullable()->constrained('media_files')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('business_areas', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('cover_file_id');
        });
    }
};
