<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained('recruitment_candidates')->cascadeOnDelete();
            $table->foreignId('application_id')->nullable()->constrained('recruitment_intake_applications')->nullOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 60)->index(); // status_change, validation, zone_assigned, document_verified, comment, duplicate_check, manual_override
            $table->string('previous_status', 40)->nullable();
            $table->string('new_status', 40)->nullable();
            $table->string('validation_decision', 40)->nullable(); // pending, verified, needs_verification, flagged, incomplete
            $table->text('comment')->nullable();
            $table->json('changes')->nullable();
            $table->timestamps();

            $table->index(['candidate_id', 'created_at'], 'cr_candidate_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_reviews');
    }
};
