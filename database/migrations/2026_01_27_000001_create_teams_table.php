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
        Schema::create('teams', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('inep_code', 8)->nullable()->unique();
            $table->string('cnpj', 14)->nullable();
            $table->string('maintainer_name')->nullable();
            $table->string('street')->nullable();
            $table->string('number', 20)->nullable();
            $table->string('district')->nullable();
            $table->string('city')->nullable();
            $table->char('state', 2)->nullable();
            $table->string('zip_code', 8)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->text('authorization_act')->nullable();
            $table->string('logo_path')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();
        });

        Schema::create('team_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->timestampsTz();

            $table->unique(['team_id', 'user_id']);
            $table->index('user_id');
        });

        Schema::create('team_invitations', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 64)->unique();
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('role');
            $table->foreignId('invited_by')->constrained('users')->cascadeOnDelete();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('accepted_at')->nullable();
            $table->timestampsTz();

            $table->index('team_id');
            $table->index('invited_by');
            $table->index('email');
        });

        DB::statement("ALTER TABLE team_members ADD CONSTRAINT team_members_role_check CHECK (role IN ('admin', 'teacher'))");
        DB::statement("ALTER TABLE team_invitations ADD CONSTRAINT team_invitations_role_check CHECK (role IN ('admin', 'teacher'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('team_invitations');
        Schema::dropIfExists('team_members');
        Schema::dropIfExists('teams');
    }
};
