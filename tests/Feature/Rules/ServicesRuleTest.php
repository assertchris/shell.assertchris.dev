<?php

use Symfony\Component\Finder\Finder;

it('keeps HTTP concerns out of the service layer', function () {
    $files = Finder::create()->files()->name('*.php')->in(base_path('app/Services'));

    $pattern = '/(?<![\w>:$])(abort|abort_if|abort_unless|response|request|redirect|back)\(|\bHttpException\b|\bNotFoundHttpException\b/';

    $offenders = [];

    foreach ($files as $file) {
        foreach (preg_split('/\R/', $file->getContents()) as $number => $line) {
            if (preg_match($pattern, $line)) {
                $offenders[] = $file->getRelativePathname().':'.($number + 1);
            }
        }
    }

    expect($offenders)->toBe([]);
});

it('has no sibling-variation methods in services', function () {
    $files = Finder::create()->files()->name('*.php')->in(base_path('app/Services'));

    $offenders = [];

    foreach ($files as $file) {
        if (preg_match('/function (listAll|listPage|listBy\w*)\(/', $file->getContents(), $match)) {
            $offenders[] = $file->getRelativePathname().': '.$match[1];
        }
    }

    expect($offenders)->toBe([]);
});
