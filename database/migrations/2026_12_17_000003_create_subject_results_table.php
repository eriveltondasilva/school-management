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
        Schema::create('subject_results', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('subject_id');
            $table->decimal('annual_average', 5, 2)->nullable();
            $table->decimal('final_recovery_score', 5, 2)->nullable();
            $table->decimal('final_score', 5, 2)->nullable();
            $table->unsignedBigInteger('concept_id')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->restrictOnDelete();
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
            $table->foreign(['team_id', 'concept_id'])
                ->references(['team_id', 'id'])
                ->on('grading_scheme_concepts')
                ->restrictOnDelete();

            // Also the index of the enrollment foreign key.
            $table->unique(['team_id', 'enrollment_id', 'subject_id'], 'subject_results_student_subject_unique');
            $table->index(['team_id', 'subject_id']);
            $table->index(['team_id', 'concept_id']);
            $table->index('recorded_by');
        });

        $checks = [
            'result' => 'num_nonnulls(final_score, concept_id) = 1',
            'average' => '(annual_average IS NULL) = (final_score IS NULL)',
            'recovery' => 'final_recovery_score IS NULL OR annual_average IS NOT NULL',
            'concept_author' => 'concept_id IS NULL OR recorded_by IS NOT NULL',
            'draft' => 'closed_at IS NOT NULL OR concept_id IS NOT NULL',
        ];

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE subject_results ADD CONSTRAINT subject_results_{$name}_check CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_results');
    }
};
