<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            // Shared by both composite foreign keys, so the assessment and the enrollment are of the same classroom.
            $table->unsignedBigInteger('classroom_id');
            $table->unsignedBigInteger('assessment_id');
            $table->unsignedBigInteger('enrollment_id');
            $table->decimal('score', 5, 2)->nullable();
            $table->unsignedBigInteger('concept_id')->nullable();
            $table->boolean('excused')->default(false);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->foreign(['team_id', 'classroom_id', 'assessment_id'])
                ->references(['team_id', 'classroom_id', 'id'])
                ->on('assessments')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'classroom_id', 'enrollment_id'])
                ->references(['team_id', 'classroom_id', 'id'])
                ->on('enrollments')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'concept_id'])
                ->references(['team_id', 'id'])
                ->on('grading_scheme_concepts')
                ->restrictOnDelete();

            $table->unique(['assessment_id', 'enrollment_id']);
            $table->index(['team_id', 'enrollment_id']);
            $table->index(['team_id', 'concept_id']);
            $table->index('recorded_by');
        });

        DB::statement('ALTER TABLE assessment_results ADD CONSTRAINT assessment_results_score_or_concept_check CHECK (score IS NULL OR concept_id IS NULL)');
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_results');
    }
};
