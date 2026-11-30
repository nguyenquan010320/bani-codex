<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->string('type', 16);
            $table->string('name', 120);
            $table->string('phone', 32)->nullable();
            $table->string('email', 254)->nullable();
            $table->text('message')->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('product_name_snapshot', 180)->nullable();
            $table->string('variant_label_snapshot', 160)->nullable();
            $table->json('variant_specs_snapshot')->nullable();
            $table->string('unit_snapshot', 40)->nullable();
            $table->string('status', 16)->default('new');
            $table->char('submission_token', 36)->unique();
            $table->char('submission_hash', 64);
            $table->string('notification_status', 16)->default('pending');
            $table->unsignedInteger('notification_attempts')->default(0);
            $table->dateTime('notification_started_at')->nullable();
            $table->dateTime('notification_sent_at')->nullable();
            $table->string('notification_last_error')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');
            $table->index(['status', 'created_at', 'id']);
            $table->index(['assignee_id', 'status', 'created_at', 'id'], 'inquiries_assignee_listing_index');
        });

        Schema::create('inquiry_events', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->id();
            $table->foreignId('inquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 16);
            $table->text('note')->nullable();
            $table->foreignId('from_assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 16)->nullable();
            $table->string('to_status', 16)->nullable();
            $table->dateTime('created_at');
            $table->index(['inquiry_id', 'created_at', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_events');
        Schema::dropIfExists('inquiries');
    }
};
