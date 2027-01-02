<?php

declare(strict_types=1);

$bundles = [
    'actions.txt' => 'app/Actions',
    'controllers.txt' => 'app/Http/Controllers',
    'enums.txt' => 'app/Enums',
    'factories.txt' => 'database/factories',
    'migrations.txt' => 'database/migrations',
    'models.txt' => 'app/Models',
    'tests.txt' => 'tests',
];

$outputDirectory = '.scripts/outputs';

if (! is_dir($outputDirectory)) {
    mkdir($outputDirectory, recursive: true);
}

// A renamed or removed bundle would otherwise leave a stale file to be reviewed.
foreach (glob("{$outputDirectory}/*.txt") as $staleFile) {
    unlink($staleFile);
}

foreach ($bundles as $output => $directory) {
    if (! is_dir($directory)) {
        fwrite(STDERR, "Directory not found: {$directory}".PHP_EOL);
        exit(1);
    }

    $paths = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        if ($file->getExtension() === 'php') {
            $paths[] = str_replace('\\', '/', $file->getPathname());
        }
    }

    sort($paths);

    $content = '';

    foreach ($paths as $path) {
        $content .= "===== {$path} =====".PHP_EOL.file_get_contents($path).PHP_EOL;
    }

    $output = $outputDirectory.'/'.$output;

    file_put_contents($output, $content);

    echo $output.': '.count($paths).' files'.PHP_EOL;
}
