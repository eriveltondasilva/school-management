<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classroom_period_closures', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('classroom_id');
            $table->unsignedBigInteger('academic_period_id');
            $table->timestampTz('closed_at');
            $table->foreignId('closed_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->foreign(['team_id', 'classroom_id'])
                ->references(['team_id', 'id'])
                ->on('classrooms')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'academic_period_id'])
                ->references(['team_id', 'id'])
                ->on('academic_periods')
                ->restrictOnDelete();

            // One closure per classroom and period. Also the index of the classroom foreign key.
            $table->unique(['team_id', 'classroom_id', 'academic_period_id'], 'classroom_period_closures_period_unique');
            $table->index(['team_id', 'academic_period_id']);
            $table->index('closed_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('classroom_period_closures');
    }
};
