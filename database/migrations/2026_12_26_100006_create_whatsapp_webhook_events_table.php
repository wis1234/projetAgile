<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 40)->default('meta_whatsapp');
            $table->string('event_hash', 64)->unique(); // SHA-256 of canonical event payload/ID for idempotency
            $table->string('external_event_id', 160)->nullable()->index();
            $table->string('event_type', 60)->nullable()->index(); // message, status, unknown
            $table->boolean('signature_valid')->default(false);
            $table->json('payload');
            $table->string('status', 40)->default('received')->index(); // received, queued, processed, duplicate, failed
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_webhook_events');
    }
};
