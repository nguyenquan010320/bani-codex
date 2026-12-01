<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_companies', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 160);
            $table->string('website_url', 2048)->nullable();
            $table->foreignId('logo_file_id')->nullable()->constrained('media_files')->restrictOnDelete();
            $table->boolean('is_visible')->default(false);
            $table->timestamps();
            $table->index(['is_visible', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_companies');
    }
};
