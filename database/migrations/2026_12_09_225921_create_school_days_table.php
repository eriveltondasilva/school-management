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
        Schema::create('school_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('academic_year_id');
            // The foreign key is added once the classrooms table exists.
            $table->unsignedBigInteger('classroom_id')->nullable();
            $table->foreignId('calendar_event_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('date');
            $table->boolean('is_instructional');
            $table->string('description', 150)->nullable();
            $table->unsignedSmallInteger('follows_weekday')->nullable();
            $table->timestampsTz();

            $table->foreign(['team_id', 'academic_year_id'])
                ->references(['team_id', 'id'])
                ->on('academic_years')
                ->restrictOnDelete();

            // Covers the school, academic year and classroom foreign keys, for every row.
            $table->index(['team_id', 'academic_year_id', 'classroom_id']);
            $table->index('calendar_event_id');
        });

        DB::statement('ALTER TABLE school_days ADD CONSTRAINT school_days_follows_weekday_check CHECK (follows_weekday BETWEEN 1 AND 7)');
        DB::statement('CREATE UNIQUE INDEX school_days_school_date_unique ON school_days (team_id, academic_year_id, date) WHERE classroom_id IS NULL');
        DB::statement('CREATE UNIQUE INDEX school_days_classroom_date_unique ON school_days (classroom_id, date) WHERE classroom_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('school_days');
    }
};
