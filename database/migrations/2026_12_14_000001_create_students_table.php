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
        Schema::create('students', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            $table->string('registration_number', 30);
            // Unique across schools because the public QR route has no team context.
            $table->uuid('public_token')->unique();
            $table->string('full_name');
            $table->date('birth_date');
            $table->string('birthplace_city')->nullable();
            $table->char('birthplace_state', 2)->nullable();
            $table->string('nationality', 60)->nullable();
            // Encrypted by the model cast, so these are text: no search and no unique.
            $table->text('birth_certificate_number')->nullable();
            $table->text('cpf')->nullable();
            // HMAC of the CPF: the only way to enforce one CPF per school over encrypted data.
            $table->char('cpf_hash', 64)->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->unique(['team_id', 'registration_number']);
            // Target of composite foreign keys, so a child row cannot point to another school.
            $table->unique(['team_id', 'id']);
            $table->index(['team_id', 'full_name']);
        });

        DB::statement('ALTER TABLE students ADD CONSTRAINT students_cpf_hash_check CHECK ((cpf IS NULL) = (cpf_hash IS NULL))');
        DB::statement('CREATE UNIQUE INDEX students_team_id_cpf_hash_unique ON students (team_id, cpf_hash) WHERE cpf_hash IS NOT NULL');

        // unaccent() is only STABLE, and Postgres refuses it in an index expression: this wrapper pins the dictionary.
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION immutable_unaccent(text) RETURNS text
            LANGUAGE sql IMMUTABLE PARALLEL SAFE STRICT
            AS $$ SELECT public.unaccent('public.unaccent', $1) $$
            SQL);
        // Queries must use the same expression: immutable_unaccent(full_name) ILIKE immutable_unaccent(?).
        DB::statement('CREATE INDEX students_full_name_search_index ON students USING gin (immutable_unaccent(full_name) gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
        DB::statement('DROP FUNCTION IF EXISTS immutable_unaccent(text)');
    }
};
