<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recruitment_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->nullable()->constrained('recruitment_candidates')->cascadeOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('recruitment_intake_applications')->nullOnDelete();
            $table->string('document_type', 40)->default('cv')->index(); // cv, diploma, certificate, id_card, cover_letter, other
            $table->string('original_filename', 255);
            $table->string('storage_disk', 40)->default('local');
            $table->string('storage_path', 500);
            $table->string('mime_type', 120)->nullable();
            $table->string('extension', 20)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('sha256_hash', 64)->nullable()->index();
            $table->boolean('is_original')->default(true);
            $table->string('source', 40)->default('manual'); // manual, whatsapp, api

            // Structured extraction & manual verification
            $table->string('extraction_status', 40)->default('pending')->index(); // pending, queued, processing, completed, failed, skipped
            $table->string('extraction_provider', 60)->nullable();
            $table->longText('extracted_text')->nullable();
            $table->json('extracted_data')->nullable();
            $table->text('extraction_error')->nullable();
            $table->timestamp('extracted_at')->nullable();

            $table->string('verification_status', 40)->default('unverified')->index(); // unverified, verified, corrected
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['candidate_id', 'document_type'], 'rd_cand_type_idx');
            $table->index(['extraction_status', 'verification_status'], 'rd_ext_ver_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recruitment_documents');
    }
};
