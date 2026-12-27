<?php

use Symfony\Component\Finder\Finder;

/**
 * Files deliberately left above the limit, relative to the project root. Add a
 * path here only with a reason; generated files and config are not scanned.
 *
 * @var string[]
 */
const FILE_SIZE_ALLOW_LIST = [];

it('keeps PHP files under app and tests at 350 lines or fewer', function () {
    $files = Finder::create()->files()->name('*.php')->in([base_path('app'), base_path('tests')]);

    $offenders = [];

    foreach ($files as $file) {
        $path = substr($file->getPathname(), strlen(base_path()) + 1);

        if (in_array($path, FILE_SIZE_ALLOW_LIST, true)) {
            continue;
        }

        $lines = count(preg_split('/\R/', rtrim($file->getContents())));

        if ($lines > 350) {
            $offenders[] = "{$path}: {$lines} lines";
        }
    }

    expect($offenders)->toBe([]);
});
