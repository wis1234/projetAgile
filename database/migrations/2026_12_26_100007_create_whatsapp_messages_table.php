<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->string('wa_message_id', 160)->unique();
            $table->foreignId('webhook_event_id')->nullable()->constrained('whatsapp_webhook_events')->nullOnDelete();
            $table->foreignId('candidate_id')->nullable()->constrained('recruitment_candidates')->nullOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('recruitment_intake_applications')->nullOnDelete();
            $table->foreignId('document_id')->nullable()->constrained('recruitment_documents')->nullOnDelete();

            $table->string('direction', 20)->default('inbound'); // inbound, outbound
            $table->string('sender_phone', 40)->index();
            $table->string('normalized_phone', 30)->nullable()->index();
            $table->string('sender_name', 180)->nullable();
            $table->string('message_type', 40)->default('text')->index(); // text, document, image, audio, video, location, other
            $table->longText('body')->nullable();

            // Media metadata from Meta Cloud API
            $table->string('media_id', 160)->nullable();
            $table->string('media_mime_type', 120)->nullable();
            $table->string('media_filename', 255)->nullable();
            $table->string('media_sha256', 128)->nullable();
            $table->string('media_download_status', 40)->nullable(); // pending, downloaded, awaiting_token, failed

            $table->string('processing_status', 40)->default('received')->index(); // received, pending_link, processed, ignored, failed
            $table->text('processing_error')->nullable();
            $table->timestamp('received_at')->nullable()->index();
            $table->timestamp('processed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['normalized_phone', 'received_at'], 'wm_phone_received_idx');
            $table->index(['processing_status', 'received_at'], 'wm_status_received_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
    }
};
