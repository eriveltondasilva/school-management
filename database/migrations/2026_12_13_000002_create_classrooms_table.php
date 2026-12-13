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
        Schema::create('classrooms', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('academic_year_id');
            $table->foreignId('grade_level_id')->constrained()->restrictOnDelete();
            $table->string('name', 60);
            $table->string('shift', 20);
            $table->unsignedBigInteger('grading_scheme_id');
            $table->string('attendance_mode', 20);
            $table->foreignId('homeroom_teacher_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->foreign(['team_id', 'academic_year_id'])
                ->references(['team_id', 'id'])
                ->on('academic_years')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'grading_scheme_id'])
                ->references(['team_id', 'id'])
                ->on('grading_schemes')
                ->restrictOnDelete();

            $table->unique(['team_id', 'academic_year_id', 'name']);
            // Targets of composite foreign keys: by school, and by school and year.
            $table->unique(['team_id', 'id']);
            $table->unique(['team_id', 'academic_year_id', 'id']);

            $table->index(['team_id', 'grading_scheme_id']);
            $table->index(['team_id', 'homeroom_teacher_id']);
            $table->index('grade_level_id');
            $table->index('closed_by');
        });

        $checks = [
            'shift' => "shift IN ('morning', 'afternoon', 'evening', 'full_time')",
            'attendance_mode' => "attendance_mode IN ('daily', 'per_lesson')",
            'homeroom_teacher' => "attendance_mode <> 'daily' OR homeroom_teacher_id IS NOT NULL",
            'closed' => '(closed_at IS NULL) = (closed_by IS NULL)',
        ];

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE classrooms ADD CONSTRAINT classrooms_{$name}_check CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('classrooms');
    }
};
