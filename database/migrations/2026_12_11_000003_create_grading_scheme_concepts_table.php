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
        Schema::create('grading_scheme_concepts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('grading_scheme_id');
            $table->string('name');
            $table->unsignedSmallInteger('position');
            $table->boolean('is_passing_threshold')->default(false);
            $table->timestampsTz();

            $table->foreign(['team_id', 'grading_scheme_id'])
                ->references(['team_id', 'id'])
                ->on('grading_schemes')
                ->restrictOnDelete();

            $table->unique(['team_id', 'grading_scheme_id', 'position']);
            $table->unique(['team_id', 'grading_scheme_id', 'name']);
            // Target of the composite foreign keys that point to a concept.
            $table->unique(['team_id', 'id']);
        });

        DB::statement('CREATE UNIQUE INDEX grading_scheme_concepts_threshold_unique ON grading_scheme_concepts (team_id, grading_scheme_id) WHERE is_passing_threshold');
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_scheme_concepts');
    }
};
