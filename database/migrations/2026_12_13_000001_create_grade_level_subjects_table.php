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
        Schema::create('grade_level_subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->foreignId('grade_level_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('subject_id');
            $table->unsignedSmallInteger('annual_hours');
            $table->timestampsTz();

            $table->foreign(['team_id', 'subject_id'])
                ->references(['team_id', 'id'])
                ->on('subjects')
                ->restrictOnDelete();

            $table->unique(['team_id', 'grade_level_id', 'subject_id']);
            $table->index(['team_id', 'subject_id']);
            $table->index('grade_level_id');
        });

        DB::statement('ALTER TABLE grade_level_subjects ADD CONSTRAINT grade_level_subjects_annual_hours_check CHECK (annual_hours > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_level_subjects');
    }
};
