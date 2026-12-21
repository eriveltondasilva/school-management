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
        Schema::create('classroom_timetables', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('classroom_id');
            $table->date('valid_from');
            // Null while this is the current version.
            $table->date('valid_until')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->foreign(['team_id', 'classroom_id'])
                ->references(['team_id', 'id'])
                ->on('classrooms')
                ->restrictOnDelete();

            // Target of the composite foreign key of timetable_entries. Also the index of the
            // team_id and classroom foreign keys.
            $table->unique(['team_id', 'classroom_id', 'id']);
            $table->index('created_by');
        });

        DB::statement('ALTER TABLE classroom_timetables ADD CONSTRAINT classroom_timetables_dates_check CHECK (valid_until IS NULL OR valid_until >= valid_from)');
        // Also the index of the "timetable in force on a date" lookup (classroom_id = ? AND range @> date).
        // A null valid_until makes the range open-ended, so only one version can be current.
        DB::statement(<<<'SQL'
            ALTER TABLE classroom_timetables ADD CONSTRAINT classroom_timetables_no_overlap
            EXCLUDE USING gist (classroom_id WITH =, daterange(valid_from, valid_until, '[]') WITH &&)
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('classroom_timetables');
    }
};
