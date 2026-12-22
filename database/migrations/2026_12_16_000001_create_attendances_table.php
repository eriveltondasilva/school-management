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
        Schema::create('attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            // Denormalized from the enrollment; the composite foreign key below keeps it in sync.
            $table->unsignedBigInteger('classroom_id');
            $table->unsignedBigInteger('enrollment_id');
            $table->date('date');
            $table->string('status', 20);
            // A category only, never free text: it may reveal a child's health (LGPD).
            $table->string('justified_reason', 20)->nullable();
            // Both null in the daily roll call.
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->unsignedSmallInteger('lesson_number')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->foreign(['team_id', 'classroom_id', 'enrollment_id'])
                ->references(['team_id', 'classroom_id', 'id'])
                ->on('enrollments')
                ->restrictOnDelete();
            // Not checked while subject_id is null (daily roll call).
            $table->foreign(['team_id', 'classroom_id', 'subject_id'])
                ->references(['team_id', 'classroom_id', 'subject_id'])
                ->on('classroom_subjects')
                ->restrictOnDelete();

            $table->index(['team_id', 'classroom_id', 'date']);
            $table->index(['team_id', 'enrollment_id', 'date']);
            $table->index(['team_id', 'classroom_id', 'subject_id']);
            $table->index('recorded_by');
        });

        $checks = [
            'status' => "status IN ('present', 'absent', 'justified')",
            'justified_reason' => "justified_reason IN ('health', 'bereavement', 'religious', 'school_activity', 'family', 'other')",
            'justification' => "(status = 'justified') = (justified_reason IS NOT NULL)",
            'lesson' => '(subject_id IS NULL) = (lesson_number IS NULL)',
            'lesson_number' => 'lesson_number >= 1',
        ];

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE attendances ADD CONSTRAINT attendances_{$name}_check CHECK ({$expression})");
        }

        DB::statement('CREATE UNIQUE INDEX attendances_daily_unique ON attendances (enrollment_id, date) WHERE lesson_number IS NULL');
        DB::statement('CREATE UNIQUE INDEX attendances_lesson_unique ON attendances (enrollment_id, date, lesson_number) WHERE lesson_number IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
