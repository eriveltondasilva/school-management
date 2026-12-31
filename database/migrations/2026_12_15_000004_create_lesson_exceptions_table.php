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
        Schema::create('lesson_exceptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('classroom_id');
            $table->date('date');
            $table->unsignedBigInteger('subject_id');
            // No foreign key: the number must exist in the lesson_slots of the classroom shift,
            // which depends on the classroom and is checked by the Action.
            $table->unsignedSmallInteger('lesson_number');
            $table->string('type', 20);
            $table->foreignId('substitute_user_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            // Also checks that the classroom belongs to the school and has the subject.
            $table->foreign(['team_id', 'classroom_id', 'subject_id'])
                ->references(['team_id', 'classroom_id', 'subject_id'])
                ->on('classroom_subjects')
                ->restrictOnDelete();

            // Explicit name: the generated one is longer than the 63 characters PostgreSQL keeps.
            $table->unique(['classroom_id', 'date', 'subject_id', 'lesson_number'], 'lesson_exceptions_lesson_unique');
            // Exceptions of a classroom by date; also the index of the team_id foreign key.
            $table->index(['team_id', 'classroom_id', 'date']);
            $table->index(['team_id', 'classroom_id', 'subject_id']);
            // Access of a substitute teacher to the lesson of that day.
            $table->index(['team_id', 'substitute_user_id', 'date']);
            $table->index('substitute_user_id');
            $table->index('created_by');
        });

        $checks = [
            'type' => "type IN ('cancelled', 'substituted', 'extra')",
            'lesson_number' => 'lesson_number >= 1',
            // Both directions: a substitute gets access to the classroom on that date.
            'substitute' => "(type = 'substituted') = (substitute_user_id IS NOT NULL)",
        ];

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE lesson_exceptions ADD CONSTRAINT lesson_exceptions_{$name}_check CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_exceptions');
    }
};
