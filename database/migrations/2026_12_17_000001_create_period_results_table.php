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
        Schema::create('period_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('academic_period_id');
            $table->string('source', 20);
            // Provenance of a carried over row, kept across successive classroom changes.
            $table->string('original_source', 20)->nullable();
            $table->decimal('average', 5, 2)->nullable();
            $table->decimal('recovery_score', 5, 2)->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->unsignedBigInteger('concept_id')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('imported_by')->nullable()->constrained('users')->restrictOnDelete();
            // Null while it is the teacher's concept draft.
            $table->timestampTz('closed_at')->nullable();
            $table->timestampsTz();

            $table->foreign(['team_id', 'enrollment_id'])
                ->references(['team_id', 'id'])
                ->on('enrollments')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'subject_id'])
                ->references(['team_id', 'id'])
                ->on('subjects')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'academic_period_id'])
                ->references(['team_id', 'id'])
                ->on('academic_periods')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'concept_id'])
                ->references(['team_id', 'id'])
                ->on('grading_scheme_concepts')
                ->restrictOnDelete();

            // Explicit name (63 characters limit). Also the index of the enrollment foreign key.
            $table->unique(['team_id', 'enrollment_id', 'subject_id', 'academic_period_id'], 'period_results_student_subject_period_unique');
            $table->index(['team_id', 'subject_id']);
            $table->index(['team_id', 'academic_period_id']);
            $table->index(['team_id', 'concept_id']);
            $table->index('recorded_by');
            $table->index('imported_by');
        });

        $origin = 'COALESCE(original_source, source)';

        $checks = [
            'source' => "source IN ('calculated', 'imported', 'carried_over', 'exempt')",
            'original_source' => "original_source IN ('calculated', 'imported', 'exempt')",
            'carried_over' => "(source = 'carried_over') = (original_source IS NOT NULL)",
            'result' => "CASE WHEN {$origin} = 'exempt'
                THEN num_nonnulls(average, recovery_score, score, concept_id) = 0
                ELSE num_nonnulls(score, concept_id) = 1 END",
            'calculated_average' => "{$origin} <> 'calculated' OR (average IS NULL) = (score IS NULL)",
            'imported_values' => "{$origin} <> 'imported' OR num_nonnulls(average, recovery_score) = 0",
            'imported_by' => "({$origin} = 'imported') = (imported_by IS NOT NULL)",
            'recovery' => 'recovery_score IS NULL OR average IS NOT NULL',
            'concept_author' => "concept_id IS NULL OR {$origin} <> 'calculated' OR recorded_by IS NOT NULL",
            'draft' => "closed_at IS NOT NULL OR (source = 'calculated' AND concept_id IS NOT NULL)",
        ];

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE period_results ADD CONSTRAINT period_results_{$name}_check CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('period_results');
    }
};
