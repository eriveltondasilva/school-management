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
        Schema::create('timetable_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('timetable_id');
            // Denormalized from the timetable; the composite foreign key keeps it in sync and
            // lets the subject foreign key check that the subject belongs to this classroom.
            $table->unsignedBigInteger('classroom_id');
            // ISO weekday: 1 (Monday) to 7 (Sunday).
            $table->unsignedSmallInteger('weekday');
            $table->unsignedBigInteger('lesson_slot_id');
            $table->unsignedBigInteger('subject_id');
            $table->timestampsTz();

            $table->foreign(['team_id', 'classroom_id', 'timetable_id'])
                ->references(['team_id', 'classroom_id', 'id'])
                ->on('classroom_timetables')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'lesson_slot_id'])
                ->references(['team_id', 'id'])
                ->on('lesson_slots')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'classroom_id', 'subject_id'])
                ->references(['team_id', 'classroom_id', 'subject_id'])
                ->on('classroom_subjects')
                ->restrictOnDelete();

            // One subject per weekday and lesson. Also the index of the timetable foreign key (timetable_id leads).
            $table->unique(['timetable_id', 'weekday', 'lesson_slot_id']);
            // Also the index of the team_id foreign key.
            $table->index(['team_id', 'lesson_slot_id']);
            $table->index(['team_id', 'classroom_id', 'subject_id']);
        });

        DB::statement('ALTER TABLE timetable_entries ADD CONSTRAINT timetable_entries_weekday_check CHECK (weekday BETWEEN 1 AND 7)');
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_entries');
    }
};
