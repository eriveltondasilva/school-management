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
        Schema::create('classroom_subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('classroom_id');
            $table->unsignedBigInteger('subject_id');
            // Copied from the grade level matrix, so later changes there do not affect this classroom.
            $table->boolean('counts_for_approval')->default(true);
            $table->unsignedSmallInteger('annual_hours');
            $table->timestampsTz();

            $table->foreign(['team_id', 'classroom_id'])
                ->references(['team_id', 'id'])
                ->on('classrooms')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'subject_id'])
                ->references(['team_id', 'id'])
                ->on('subjects')
                ->restrictOnDelete();

            // Also the target of the composite foreign keys that point to a classroom subject.
            $table->unique(['team_id', 'classroom_id', 'subject_id']);
            $table->index(['team_id', 'subject_id']);
        });

        DB::statement('ALTER TABLE classroom_subjects ADD CONSTRAINT classroom_subjects_annual_hours_check CHECK (annual_hours > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('classroom_subjects');
    }
};
