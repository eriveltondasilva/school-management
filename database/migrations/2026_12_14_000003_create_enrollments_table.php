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
        Schema::create('enrollments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('classroom_id');
            // Denormalized from the classroom; the composite foreign key below keeps it in sync.
            $table->unsignedBigInteger('academic_year_id');
            $table->string('status', 20)->default('active');
            $table->date('enrolled_on');
            $table->date('left_on')->nullable();
            // Year result, frozen when the year closes: `outcome` is the effective one,
            // `calculated_outcome` is what the rules produced (kept when the admin overrides).
            $table->string('outcome', 20)->nullable();
            $table->string('calculated_outcome', 20)->nullable();
            $table->string('failure_reason', 20)->nullable();
            $table->text('outcome_override_reason')->nullable();
            $table->foreignId('outcome_override_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestampTz('outcome_override_at')->nullable();
            $table->decimal('final_attendance_percentage', 5, 2)->nullable();
            // Attendance from the previous school, in the unit of the current classroom (days or lessons).
            $table->unsignedSmallInteger('imported_attendance_present')->nullable();
            $table->unsignedSmallInteger('imported_attendance_total')->nullable();
            $table->string('origin_school_name')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->foreign(['team_id', 'student_id'])
                ->references(['team_id', 'id'])
                ->on('students')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'academic_year_id', 'classroom_id'])
                ->references(['team_id', 'academic_year_id', 'id'])
                ->on('classrooms')
                ->restrictOnDelete();

            // Targets of composite foreign keys: by school (result tables), by school and classroom
            // (attendances and assessment_results), and by school and student (issued_documents).
            $table->unique(['team_id', 'id']);
            $table->unique(['team_id', 'classroom_id', 'id']);
            $table->unique(['team_id', 'student_id', 'id']);
            // A student's enrollments in a year; also the index of the student foreign key.
            $table->index(['team_id', 'student_id', 'academic_year_id']);
            // Active students of a classroom; also the index of the classroom foreign key.
            $table->index(['team_id', 'classroom_id', 'status']);
            $table->index('outcome_override_by');
        });

        $checks = [
            'status' => "status IN ('active', 'transferred', 'dropped', 'changed_classroom')",
            'outcome' => "outcome IN ('approved', 'failed', 'pending')",
            'calculated_outcome' => "calculated_outcome IN ('approved', 'failed', 'pending')",
            'failure_reason' => "failure_reason IN ('attendance', 'grades', 'both')",
            'dates' => 'left_on IS NULL OR left_on >= enrolled_on',
            'status_left_on' => "(status = 'active') = (left_on IS NULL)",
            'result_only_when_active' => "status = 'active'
                OR (outcome IS NULL AND calculated_outcome IS NULL AND failure_reason IS NULL)",
            'outcome_override' => '(outcome_override_reason IS NULL) = (outcome_override_by IS NULL)
                AND (outcome_override_by IS NULL) = (outcome_override_at IS NULL)',
            'final_attendance' => 'final_attendance_percentage BETWEEN 0 AND 100',
            'imported_attendance_pair' => '(imported_attendance_present IS NULL) = (imported_attendance_total IS NULL)',
            'imported_attendance_range' => 'imported_attendance_present BETWEEN 0 AND imported_attendance_total',
        ];

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE enrollments ADD CONSTRAINT enrollments_{$name}_check CHECK ({$expression})");
        }

        // One active enrollment per student and year. Soft-deleted rows do not count.
        DB::statement("CREATE UNIQUE INDEX enrollments_active_student_year_unique ON enrollments (student_id, academic_year_id) WHERE status = 'active' AND deleted_at IS NULL");
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
