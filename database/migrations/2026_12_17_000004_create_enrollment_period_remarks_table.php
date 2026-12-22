<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollment_period_remarks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('enrollment_id');
            $table->unsignedBigInteger('academic_period_id');
            $table->text('text');
            $table->foreignId('written_by')->constrained('users')->restrictOnDelete();
            $table->timestampsTz();

            $table->foreign(['team_id', 'enrollment_id'])
                ->references(['team_id', 'id'])
                ->on('enrollments')
                ->restrictOnDelete();
            $table->foreign(['team_id', 'academic_period_id'])
                ->references(['team_id', 'id'])
                ->on('academic_periods')
                ->restrictOnDelete();

            // One general remark per student and period. Also the index of the enrollment foreign key.
            $table->unique(['team_id', 'enrollment_id', 'academic_period_id'], 'enrollment_period_remarks_period_unique');
            $table->index(['team_id', 'academic_period_id']);
            $table->index('written_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_period_remarks');
    }
};
