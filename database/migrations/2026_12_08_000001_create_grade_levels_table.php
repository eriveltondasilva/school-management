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
        Schema::create('grade_levels', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            // Follows the school year number, so earlier years can be added later without renumbering.
            $table->unsignedSmallInteger('position')->unique();
            $table->string('stage');
            $table->timestampsTz();
        });

        DB::statement("ALTER TABLE grade_levels ADD CONSTRAINT grade_levels_stage_check CHECK (stage IN ('early', 'final'))");

        // Reference data shared by every school. Seeded here so any environment, including the test database, has it.
        $now = now();

        DB::table('grade_levels')->insert([
            ['name' => '4º ano', 'position' => 4, 'stage' => 'early', 'created_at' => $now, 'updated_at' => $now],
            ['name' => '5º ano', 'position' => 5, 'stage' => 'early', 'created_at' => $now, 'updated_at' => $now],
            ['name' => '6º ano', 'position' => 6, 'stage' => 'final', 'created_at' => $now, 'updated_at' => $now],
            ['name' => '7º ano', 'position' => 7, 'stage' => 'final', 'created_at' => $now, 'updated_at' => $now],
            ['name' => '8º ano', 'position' => 8, 'stage' => 'final', 'created_at' => $now, 'updated_at' => $now],
            ['name' => '9º ano', 'position' => 9, 'stage' => 'final', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_levels');
    }
};
