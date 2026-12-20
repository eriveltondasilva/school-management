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
        Schema::create('guardians', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('student_id');
            $table->string('name');
            $table->string('relationship', 60);
            // Encrypted by the model cast, so these are text. No hash: the same person guards several siblings.
            $table->text('phone')->nullable();
            $table->text('cpf')->nullable();
            $table->unsignedSmallInteger('position');
            $table->boolean('is_affiliation')->default(false);
            $table->timestampsTz();

            $table->foreign(['team_id', 'student_id'])
                ->references(['team_id', 'id'])
                ->on('students')
                ->restrictOnDelete();

            // Also serves as the index of the composite foreign key.
            $table->index(['team_id', 'student_id']);
        });

        // The transcript takes the parents' names from the affiliation rows, so there are at most two (positions 1 and 2).
        DB::statement('ALTER TABLE guardians ADD CONSTRAINT guardians_affiliation_position_check CHECK (NOT is_affiliation OR position IN (1, 2))');
        DB::statement('CREATE UNIQUE INDEX guardians_affiliation_position_unique ON guardians (student_id, position) WHERE is_affiliation');
    }

    public function down(): void
    {
        Schema::dropIfExists('guardians');
    }
};
