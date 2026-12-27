<?php

use Symfony\Component\Finder\Finder;

it('has no inline validation in responders', function () {
    $files = Finder::create()->files()->name('*.php')->in(base_path('app/Http/Responders'));

    $offenders = [];

    foreach ($files as $file) {
        if (preg_match('/->validate\(|Validator::make\(/', $file->getContents())) {
            $offenders[] = $file->getRelativePathname();
        }
    }

    expect($offenders)->toBe([]);
});
