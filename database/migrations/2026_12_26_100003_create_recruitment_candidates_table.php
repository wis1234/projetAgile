<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recruitment_candidates', function (Blueprint $table) {
            $table->id();
            $table->string('candidate_code', 40)->unique();
            $table->string('full_name', 180);
            $table->string('whatsapp_phone', 40)->nullable();
            $table->string('normalized_phone', 30)->nullable()->index();
            $table->string('email', 180)->nullable()->index();
            $table->string('gender', 30)->nullable();
            $table->date('application_date')->nullable()->index();

            // Geographical classification — kept strictly separate
            $table->string('commune_residence', 120)->nullable()->index();
            $table->string('department', 100)->nullable()->index();
            $table->foreignId('commune_id')->nullable()->constrained('recruitment_communes')->nullOnDelete();
            $table->foreignId('preferred_zone_id')->nullable()->constrained('recruitment_zones')->nullOnDelete();
            $table->string('preferred_zone_text', 150)->nullable();
            $table->foreignId('assigned_zone_id')->nullable()->constrained('recruitment_zones')->nullOnDelete();
            $table->boolean('geo_verification_needed')->default(false)->index();
            $table->string('geo_verification_note', 255)->nullable();

            // Academic & professional profile
            $table->string('education_level', 120)->nullable()->index();
            $table->string('field_of_study', 180)->nullable();
            $table->text('professional_experience')->nullable();
            $table->unsignedTinyInteger('experience_years')->nullable();
            $table->text('survey_experience')->nullable();
            $table->boolean('has_survey_experience')->default(false)->index();
            $table->json('languages_spoken')->nullable();

            // Original message & metadata
            $table->text('original_whatsapp_message')->nullable();
            $table->string('source', 40)->default('manual')->index(); // manual, whatsapp, web

            // Status & review flags (never auto-rejected)
            $table->string('application_status', 40)->default('new')->index();
            $table->string('validation_status', 40)->default('pending')->index();
            $table->text('internal_comments')->nullable();

            // Duplicate tracking (non-destructive flag only)
            $table->foreignId('potential_duplicate_of_id')->nullable()->constrained('recruitment_candidates')->nullOnDelete();
            $table->boolean('is_flagged_duplicate')->default(false)->index();
            $table->string('duplicate_reason', 255)->nullable();

            // Ownership & verification tracking
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['assigned_zone_id', 'application_status'], 'rc_zone_status_idx');
            $table->index(['department', 'commune_residence'], 'rc_dept_commune_idx');
            $table->index(['created_at', 'source'], 'rc_created_source_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recruitment_candidates');
    }
};
