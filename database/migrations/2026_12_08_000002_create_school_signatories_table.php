<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_signatories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->string('position');
            $table->string('name');
            $table->string('registration_number')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            // Also serves as the index of the team_id foreign key.
            $table->index(['team_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_signatories');
    }
};
