<?php

use Symfony\Component\Finder\Finder;

/**
 * @return array<int, string> "file:line" of every line matching the pattern
 */
function testRuleOffenders(string $pattern, ?string $exclude = null): array
{
    $offenders = [];

    foreach (Finder::create()->files()->name('*.php')->in(base_path('tests/Feature/Linear')) as $file) {
        if ($file->getFilename() === $exclude) {
            continue;
        }

        foreach (preg_split('/\R/', $file->getContents()) as $number => $line) {
            if (preg_match($pattern, $line)) {
                $offenders[] = $file->getRelativePathname().':'.($number + 1);
            }
        }
    }

    return $offenders;
}

it('fakes Linear HTTP only through the shared helpers', function () {
    expect(testRuleOffenders('/Http::fake\(\[/', 'Helpers.php'))->toBe([]);
});

it('does not assert cache TTL config values', function () {
    expect(testRuleOffenders('/(assertEquals|expect)\(config\([\'"]cache\.ttl/'))->toBe([]);
});
