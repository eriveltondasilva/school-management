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
        Schema::create('calendar_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('academic_year_id');
            // The foreign key is added once the classrooms table exists.
            $table->unsignedBigInteger('classroom_id')->nullable();
            $table->string('title', 150);
            $table->string('type', 20);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('effect', 20);
            $table->unsignedSmallInteger('follows_weekday')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->foreign(['team_id', 'academic_year_id'])
                ->references(['team_id', 'id'])
                ->on('academic_years')
                ->restrictOnDelete();

            $table->index(['team_id', 'academic_year_id', 'start_date']);
            $table->index('classroom_id');
            $table->index('created_by');
        });

        DB::statement("ALTER TABLE calendar_events ADD CONSTRAINT calendar_events_type_check CHECK (type IN ('holiday', 'recess', 'makeup_day', 'event', 'meeting'))");
        DB::statement("ALTER TABLE calendar_events ADD CONSTRAINT calendar_events_effect_check CHECK (effect IN ('none', 'non_instructional', 'instructional'))");
        DB::statement('ALTER TABLE calendar_events ADD CONSTRAINT calendar_events_dates_check CHECK (end_date >= start_date)');
        DB::statement(<<<'SQL'
            ALTER TABLE calendar_events ADD CONSTRAINT calendar_events_follows_weekday_check
            CHECK (follows_weekday IS NULL OR (follows_weekday BETWEEN 1 AND 7 AND effect = 'instructional' AND start_date = end_date))
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
