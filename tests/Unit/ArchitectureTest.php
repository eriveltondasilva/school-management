<?php

declare(strict_types=1);

use App\Models\Concerns\BelongsToTeam;
use Symfony\Component\Finder\Finder;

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

arch('actions não dependem da camada HTTP nem do Inertia', function (): void {
    expect('App\Actions')
        ->not->toUse(['App\Http', 'Illuminate\Http', 'Inertia'])
        ->ignoring('App\Actions\Fortify');
});

arch('models não dependem de actions, da camada HTTP nem do Inertia', function (): void {
    expect('App\Models')
        ->not->toUse(['App\Actions', 'App\Http', 'Illuminate\Http', 'Inertia']);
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

// ---

// The plan forbids float in grade math: only brick/math, rounding at the end.
arch('classes de cálculo não usam float nem arredondamento nativo', function (): void {
    expect('App\Services')
        ->not->toUse(['floatval', 'doubleval', 'round', 'floor', 'ceil']);
});

// TODO: refactor controllers to use actions, so we can enforce this rule.
// arch('controllers não consultam o banco direto', function () {
//     expect('App\Http\Controllers')
//         ->not->toUse([
//             'Illuminate\Support\Facades\DB',
//             'Illuminate\Database\Eloquent\Builder',
//         ]);
// })->skip('Controladores ainda não foram refatorados para usar ações.');

// Arch tests cannot detect method calls, so this one scans the source files.
test('withoutGlobalScopes só aparece em arquivos autorizados', function (): void {
    $allowedFiles = [
        // Paths from the project root, with forward slashes.
        // Add the public student route controller and batch jobs when they exist.
    ];

    $root = str_replace('\\', '/', dirname(__DIR__, 2)).'/';
    $directories = array_map(fn (string $directory): string => $root.$directory, ['app', 'bootstrap', 'database', 'routes']);

    $offenders = [];

    foreach (Finder::create()->files()->in($directories)->name('*.php') as $file) {
        $path = str_replace($root, '', str_replace('\\', '/', $file->getPathname()));

        $skipsTeamScope = preg_match('/withoutGlobalScope|newQueryWithoutScope/i', $file->getContents()) === 1;

        if ($skipsTeamScope && ! in_array($path, $allowedFiles, true)) {
            $offenders[] = $path;
        }
    }

    expect($offenders)->toBe([]);
});
