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
        Schema::create('lesson_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->string('shift', 20);
            $table->unsignedSmallInteger('lesson_number');
            // Wall-clock times of the school: no date and no time zone.
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestampsTz();

            // One timetable frame per shift. Also the index of the team_id foreign key.
            $table->unique(['team_id', 'shift', 'lesson_number']);
            // Target of the composite foreign key of timetable_entries.
            $table->unique(['team_id', 'id']);
        });

        $checks = [
            'shift' => "shift IN ('morning', 'afternoon', 'evening', 'full_time')",
            'lesson_number' => 'lesson_number >= 1',
            'times' => 'starts_at < ends_at',
        ];

        foreach ($checks as $name => $expression) {
            DB::statement("ALTER TABLE lesson_slots ADD CONSTRAINT lesson_slots_{$name}_check CHECK ({$expression})");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('lesson_slots');
    }
};
