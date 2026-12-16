<?php

declare(strict_types=1);

function appBasePath(): string
{
    $scriptDirectory = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
    $scriptDirectory = rtrim($scriptDirectory, '/');

    if (in_array(basename($scriptDirectory), ['api', 'auth', 'config', 'dashboard'], true)) {
        $scriptDirectory = str_replace('\\', '/', dirname($scriptDirectory));
        $scriptDirectory = rtrim($scriptDirectory, '/');
    }

    return $scriptDirectory === '.' || $scriptDirectory === '' ? '' : $scriptDirectory;
}

function appUrl(string $path): string
{
    return appBasePath() . '/' . ltrim($path, '/');
}
