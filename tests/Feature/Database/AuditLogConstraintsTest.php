<?php

declare(strict_types=1);

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Team;
use App\Support\CurrentTeam;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;

function insertAuditLog(?int $teamId, array $overrides = []): int
{
    return DB::table('audit_logs')->insertGetId([
        'team_id' => $teamId,
        'auditable_type' => 'team',
        'auditable_id' => $teamId ?? 1,
        'action' => 'school_created',
        ...$overrides,
    ]);
}

test('o log de auditoria não pode ser alterado, apagado nem truncado', function (): void {
    $id = insertAuditLog(Team::factory()->create()->id);

    expectRestrictViolation(fn () => DB::table('audit_logs')->where('id', $id)->update(['action' => 'member_removed']));
    expectRestrictViolation(fn () => DB::table('audit_logs')->where('id', $id)->delete());
    expectRestrictViolation(fn () => DB::statement('TRUNCATE audit_logs'));

    expect(DB::table('audit_logs')->where('id', $id)->value('action'))->toBe('school_created');
});

test('o banco aceita todas as ações do enum', function (): void {
    $teamId = Team::factory()->create()->id;

    foreach (AuditAction::cases() as $action) {
        insertAuditLog($teamId, ['action' => $action->value]);
    }

    expect(DB::table('audit_logs')->count())->toBe(count(AuditAction::cases()));
});

test('o banco recusa ação desconhecida', function (): void {
    $teamId = Team::factory()->create()->id;

    expectCheckViolation(fn () => insertAuditLog($teamId, ['action' => 'unknown']), 'audit_logs_action_check');
});

test('o log exige uma escola', function (): void {
    expectDatabaseRejection('23502', fn () => insertAuditLog(null));
});

test('usuário com log de auditoria não pode ser apagado', function (): void {
    $userId = insertUser();
    insertAuditLog(Team::factory()->create()->id, ['user_id' => $userId]);

    expectRestrictViolation(fn () => DB::table('users')->where('id', $userId)->delete());
});

test('o model grava na escola atual e não é visto por outra', function (): void {
    $team = Team::factory()->create();
    $otherTeam = Team::factory()->create();
    $currentTeam = app(CurrentTeam::class);

    $log = $currentTeam->runAs($team, fn () => AuditLog::create([
        'auditable_type' => $team->getMorphClass(),
        'auditable_id' => $team->id,
        'action' => AuditAction::SchoolCreated,
        'after' => ['name' => $team->name],
    ])->refresh());

    expect($log->team_id)->toBe($team->id)
        ->and($log->auditable_type)->toBe('team')
        ->and($log->after)->toBe(['name' => $team->name])
        ->and($log->created_at)->not->toBeNull()
        ->and($currentTeam->runAs($otherTeam, fn () => AuditLog::query()->count()))->toBe(0);
});

test('todo model da aplicação está no morph map', function (): void {
    $mapped = array_values(Relation::morphMap());

    foreach (glob(app_path('Models/*.php')) ?: [] as $file) {
        expect($mapped)->toContain('App\\Models\\'.basename($file, '.php'));
    }
});
