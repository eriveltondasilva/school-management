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
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('team_id')->constrained()->restrictOnDelete();
            // Null when a job or command made the change.
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->ipAddress('ip_address')->nullable();
            // No foreign key: the log outlives the audited row.
            $table->string('auditable_type', 60);
            $table->unsignedBigInteger('auditable_id');
            $table->string('action', 60);
            $table->jsonb('before')->nullable();
            $table->jsonb('after')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['team_id', 'auditable_type', 'auditable_id']);
            $table->index(['team_id', 'created_at']);
            $table->index(['team_id', 'user_id']);
            $table->index('user_id');
        });

        $actions = [
            'school_created', 'school_invitation_resent', 'member_role_changed', 'member_removed',
            'student_updated', 'public_token_regenerated', 'document_issued', 'grading_scheme_changed',
            'timetable_version_created', 'calendar_event_created', 'calendar_event_updated',
            'calendar_event_deleted', 'lesson_cancelled', 'lesson_substituted', 'closed_attendance_updated',
            'reopened_score_updated', 'period_reopened', 'year_reopened', 'outcome_overridden',
        ];
        $allowed = "'".implode("', '", $actions)."'";

        DB::statement("ALTER TABLE audit_logs ADD CONSTRAINT audit_logs_action_check CHECK (action IN ({$allowed}))");

        // Append-only for every role, including the table owner and superusers.
        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION reject_audit_log_change() RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                RAISE EXCEPTION 'audit_logs is append-only' USING ERRCODE = 'restrict_violation';
            END
            $$
            SQL);
        DB::statement(<<<'SQL'
            CREATE TRIGGER audit_logs_append_only
            BEFORE UPDATE OR DELETE OR TRUNCATE ON audit_logs
            FOR EACH STATEMENT EXECUTE FUNCTION reject_audit_log_change()
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        DB::statement('DROP FUNCTION IF EXISTS reject_audit_log_change()');
    }
};
