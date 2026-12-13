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
        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->boolean('counts_for_approval')->default(true);
            $table->string('curriculum_part');
            $table->timestampsTz();

            $table->unique(['team_id', 'name']);
            // Target of composite foreign keys, so a child row cannot point to another school.
            $table->unique(['team_id', 'id']);
        });

        DB::statement("ALTER TABLE subjects ADD CONSTRAINT subjects_curriculum_part_check CHECK (curriculum_part IN ('base_nacional', 'diversificada'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('subjects');
    }
};
