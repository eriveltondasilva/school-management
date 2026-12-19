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
        Schema::create('grading_schemes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('type');
            $table->decimal('scale_min', 5, 2)->nullable();
            $table->decimal('scale_max', 5, 2)->nullable();
            $table->decimal('passing_score', 5, 2)->nullable();
            // Calculation rules exist only for numeric schemes. The defaults serve those, and a
            // concept scheme must null them explicitly (the calculation CHECK refuses the rest).
            $table->string('averaging_method')->nullable()->default('arithmetic');
            $table->string('annual_method')->nullable()->default('simple_average');
            $table->unsignedSmallInteger('decimal_places')->nullable()->default(1);
            $table->unsignedSmallInteger('minimum_attendance_percentage')->default(75);
            $table->boolean('justified_absences_count_as_absence')->default(true);
            $table->boolean('period_recovery_enabled')->default(false);
            $table->boolean('final_recovery_enabled')->default(false);
            $table->string('period_recovery_method')->nullable();
            $table->string('final_recovery_method')->nullable();
            $table->timestampsTz();

            $table->unique(['team_id', 'name']);
            // Target of composite foreign keys, so a child row cannot point to another school.
            $table->unique(['team_id', 'id']);
        });

        $checks = [
            'type' => "type IN ('numeric', 'concept')",
            'averaging_method' => "averaging_method IN ('arithmetic', 'weighted')",
            'annual_method' => "annual_method IN ('simple_average', 'weighted_average')",
            'period_recovery_method' => "period_recovery_method IN ('replace_if_higher', 'average', 'replace')",
            'final_recovery_method' => "final_recovery_method IN ('replace_if_higher', 'average', 'replace')",
            'decimal_places' => 'decimal_places BETWEEN 0 AND 2',
            'minimum_attendance' => 'minimum_attendance_percentage BETWEEN 0 AND 100',
            'scale' => "(type = 'concept' AND scale_min IS NULL AND scale_max IS NULL AND passing_score IS NULL)
                OR (type = 'numeric' AND scale_min IS NOT NULL AND scale_max IS NOT NULL AND passing_score IS NOT NULL
                    AND scale_min < scale_max AND passing_score BETWEEN scale_min AND scale_max)",
            'calculation' => "(type = 'concept' AND averaging_method IS NULL AND annual_method IS NULL AND decimal_places IS NULL)
                OR (type = 'numeric' AND averaging_method IS NOT NULL AND annual_method IS NOT NULL AND decimal_places IS NOT NULL)",
            'recovery_required' => "type <> 'numeric'
                OR ((NOT period_recovery_enabled OR period_recovery_method IS NOT NULL)
                    AND (NOT final_recovery_enabled OR final_recovery_method IS NOT NULL))",
            'concept_without_recovery' => "type <> 'concept'
                OR (NOT period_recovery_enabled AND NOT final_recovery_enabled
                    AND period_recovery_method IS NULL AND final_recovery_method IS NULL)",
        ];

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE grading_schemes ADD CONSTRAINT grading_schemes_{$name}_check CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_schemes');
    }
};
