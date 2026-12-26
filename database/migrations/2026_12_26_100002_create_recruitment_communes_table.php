<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recruitment_communes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->nullable()->constrained('recruitment_zones')->nullOnDelete();
            $table->string('department', 100);
            $table->string('name', 120);
            $table->string('slug', 140)->unique();
            $table->json('aliases')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['department', 'name']);
            $table->index(['department', 'is_active']);
            $table->index(['zone_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recruitment_communes');
    }
};
