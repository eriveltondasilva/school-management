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
        Schema::create('assessments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('classroom_id');
            $table->unsignedBigInteger('subject_id');
            // Null only for the final recovery, which covers the whole year.
            $table->unsignedBigInteger('academic_period_id')->nullable();
            $table->date('date');
            $table->decimal('weight', 5, 2)->default(1);
            $table->string('type', 20)->default('regular');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->foreign(['team_id', 'classroom_id', 'subject_id'])
                ->references(['team_id', 'classroom_id', 'subject_id'])
                ->on('classroom_subjects')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'academic_period_id'])
                ->references(['team_id', 'id'])
                ->on('academic_periods')
                ->restrictOnDelete();

            // Target of the composite foreign key of assessment_results.
            $table->unique(['team_id', 'classroom_id', 'id']);
            $table->index(['team_id', 'classroom_id', 'subject_id', 'academic_period_id']);
            $table->index(['team_id', 'academic_period_id']);
            $table->index('created_by');
        });

        $checks = [
            'type' => "type IN ('regular', 'period_recovery', 'final_recovery')",
            'weight' => 'weight > 0',
            'period' => "(type = 'final_recovery') = (academic_period_id IS NULL)",
        ];

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE assessments ADD CONSTRAINT assessments_{$name}_check CHECK ({$expression})");
        }

        DB::statement("CREATE UNIQUE INDEX assessments_period_recovery_unique ON assessments (team_id, classroom_id, subject_id, academic_period_id) WHERE type = 'period_recovery'");
        DB::statement("CREATE UNIQUE INDEX assessments_final_recovery_unique ON assessments (team_id, classroom_id, subject_id) WHERE type = 'final_recovery'");
    }

    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};
