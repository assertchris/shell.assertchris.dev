<?php

use Symfony\Component\Finder\Finder;

it('has no banner comments in app, routes or tests', function () {
    $files = Finder::create()
        ->files()
        ->name('*.php')
        ->in([base_path('app'), base_path('routes'), base_path('tests')])
        ->notPath('Feature/Rules');

    $offenders = [];

    foreach ($files as $file) {
        foreach (preg_split('/\R/', $file->getContents()) as $number => $line) {
            if (preg_match('/^\s*\/\/\s*(-{3,}|={3,}|─)/u', $line) || preg_match('/\/\/\s*---.*---/', $line)) {
                $offenders[] = $file->getRelativePathname().':'.($number + 1);
            }
        }
    }

    expect($offenders)->toBe([]);
});
