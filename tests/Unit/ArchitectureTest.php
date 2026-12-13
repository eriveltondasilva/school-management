<?php

declare(strict_types=1);

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Http\Request;

// Models without team_id: kit models and global tables (see docs/plano/01-fundacao.md).
$modelsOutsideTeamScope = [
    'App\Models\Concerns',
    'App\Models\Scopes',
    // Models that are not scoped by team (global reference data).
    'App\Models\User',
    'App\Models\Team',
    'App\Models\Membership',
    'App\Models\TeamInvitation',
    'App\Models\GradeLevel',
];

arch('todo model escolar usa BelongsToTeam', function () use ($modelsOutsideTeamScope): void {
    expect('App\Models')
        ->toUseTrait(BelongsToTeam::class)
        ->ignoring($modelsOutsideTeamScope);
});

arch('actions não dependem da camada HTTP', function (): void {
    expect('App\Actions')
        ->not->toUse([Request::class, 'App\Http'])
        ->ignoring('App\Actions\Fortify');
});

arch('models não dependem de actions nem da camada HTTP', function (): void {
    expect('App\Models')
        ->not->toUse(['App\Actions', 'App\Http']);
});

arch('enums são backed por string', function (): void {
    expect('App\Enums')->toBeStringBackedEnums();
});

arch('nomes de classes seguem o sufixo da camada', function (): void {
    expect('App\Http\Controllers')->toHaveSuffix('Controller');
    expect('App\Http\Requests')->toHaveSuffix('Request');
    expect('App\Policies')->toHaveSuffix('Policy');
});

arch('sem código de depuração, eval ou env() fora de config', function (): void {
    expect(['dd', 'dump', 'ray', 'var_dump', 'print_r', 'eval', 'die', 'exit', 'env'])
        ->not->toBeUsed();
});
