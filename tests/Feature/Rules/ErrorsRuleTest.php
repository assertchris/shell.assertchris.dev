<?php

use Symfony\Component\Finder\Finder;

it('has no broad catch blocks in responders', function () {
    $files = Finder::create()->files()->name('*.php')->in(base_path('app/Http/Responders'));

    $offenders = [];

    foreach ($files as $file) {
        if (preg_match('/catch \(\s*\\\\?(Throwable|Exception)\b/', $file->getContents())) {
            $offenders[] = $file->getRelativePathname();
        }
    }

    expect($offenders)->toBe([]);
});

it('builds no error JSON in responders', function () {
    $files = Finder::create()->files()->name('*.php')->in(base_path('app/Http/Responders'));

    $offenders = [];

    foreach ($files as $file) {
        if (preg_match('/response\(\)->json\(\s*\[\s*[\'"]error[\'"]/', $file->getContents())) {
            $offenders[] = $file->getRelativePathname();
        }
    }

    expect($offenders)->toBe([]);
});

it('registers a renderable for every exception class', function () {
    $bootstrap = file_get_contents(base_path('bootstrap/app.php'));
    $files = Finder::create()->files()->name('*.php')->in(base_path('app/Exceptions'));

    $missing = [];

    foreach ($files as $file) {
        $class = pathinfo($file->getFilename(), PATHINFO_FILENAME);

        if (! preg_match('/renderable\(function \('.preg_quote($class, '/').' \$e\)/', $bootstrap)) {
            $missing[] = $class;
        }
    }

    expect($missing)->toBe([]);
});
