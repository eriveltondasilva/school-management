<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TABLES = ['calendar_events', 'school_days'];

    private const COLUMNS = ['team_id', 'academic_year_id', 'classroom_id'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            // Not checked while classroom_id is null (whole school). Otherwise the classroom
            // must belong to the same school and academic year.
            Schema::table($name, function (Blueprint $table): void {
                $table->foreign(self::COLUMNS)
                    ->references(['team_id', 'academic_year_id', 'id'])
                    ->on('classrooms')
                    ->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropForeign(self::COLUMNS);
            });
        }
    }
};
