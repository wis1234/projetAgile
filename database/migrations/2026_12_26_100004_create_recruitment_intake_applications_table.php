<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recruitment_intake_applications', function (Blueprint $table) {
            $table->id();
            $table->string('reference_code', 40)->unique();
            $table->foreignId('candidate_id')->constrained('recruitment_candidates')->cascadeOnDelete();
            $table->foreignId('recruitment_id')->nullable()->constrained('recruitments')->nullOnDelete();
            $table->string('source', 40)->default('manual')->index(); // manual, whatsapp, web
            $table->string('external_reference', 120)->nullable()->unique(); // e.g., WhatsApp message ID
            $table->timestamp('applied_at')->nullable()->index();
            $table->string('status', 40)->default('pending_review')->index();
            $table->string('validation_status', 40)->default('pending')->index();
            $table->text('original_message')->nullable();
            $table->unsignedTinyInteger('completeness_score')->default(0);
            $table->boolean('needs_manual_review')->default(true)->index();
            $table->boolean('auto_rejected')->default(false); // Explicitly kept false by policy
            $table->text('reviewer_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['candidate_id', 'status'], 'ria_candidate_status_idx');
            $table->index(['applied_at', 'status'], 'ria_applied_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recruitment_intake_applications');
    }
};
