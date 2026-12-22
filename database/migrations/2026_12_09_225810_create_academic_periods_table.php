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
        Schema::create('academic_periods', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('academic_year_id');
            $table->string('name', 60);
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('position');
            $table->decimal('weight', 5, 2)->default(1);
            $table->timestampsTz();

            $table->foreign(['team_id', 'academic_year_id'])
                ->references(['team_id', 'id'])
                ->on('academic_years')
                ->restrictOnDelete();

            $table->unique(['academic_year_id', 'position']);
            // Target of the composite foreign keys that point to a period.
            $table->unique(['team_id', 'id']);
            $table->index(['team_id', 'academic_year_id']);
        });

        DB::statement('ALTER TABLE academic_periods ADD CONSTRAINT academic_periods_dates_check CHECK (end_date >= start_date)');
        DB::statement('ALTER TABLE academic_periods ADD CONSTRAINT academic_periods_weight_check CHECK (weight > 0)');
        DB::statement(<<<'SQL'
            ALTER TABLE academic_periods ADD CONSTRAINT academic_periods_no_overlap
            EXCLUDE USING gist (academic_year_id WITH =, daterange(start_date, end_date, '[]') WITH &&)
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_periods');
    }
};
