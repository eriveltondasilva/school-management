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
        Schema::create('issued_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->string('type', 20);
            $table->unsignedBigInteger('student_id');
            $table->unsignedBigInteger('enrollment_id')->nullable();
            $table->unsignedBigInteger('academic_period_id')->nullable();
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->timestampTz('issued_at');
            // School and signatories as they were when the document was issued.
            $table->jsonb('snapshot');
            // Unique across schools: a verification has no school context.
            $table->char('verification_code', 12)->unique();
            $table->string('file_path');
            $table->timestampsTz();

            $table->foreign(['team_id', 'student_id'])
                ->references(['team_id', 'id'])
                ->on('students')
                ->restrictOnDelete();
            // Not checked while enrollment_id is null. Otherwise it must be of the same student.
            $table->foreign(['team_id', 'student_id', 'enrollment_id'])
                ->references(['team_id', 'student_id', 'id'])
                ->on('enrollments')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'academic_period_id'])
                ->references(['team_id', 'id'])
                ->on('academic_periods')
                ->restrictOnDelete();

            // Also the index of the student and enrollment foreign keys.
            $table->index(['team_id', 'student_id', 'enrollment_id']);
            $table->index(['team_id', 'academic_period_id']);
            $table->index('issued_by');
        });

        $checks = [
            'type' => "type IN ('report_card', 'transcript')",
            'enrollment' => "(type = 'report_card') = (enrollment_id IS NOT NULL)",
            'period' => "academic_period_id IS NULL OR type = 'report_card'",
            'verification_code' => "verification_code ~ '^[0-9A-HJKMNP-TV-Z]{12}$'",
        ];

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE issued_documents ADD CONSTRAINT issued_documents_{$name}_check CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('issued_documents');
    }
};
