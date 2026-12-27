<?php

use App\Models\Account;
use App\Services\GitHubService;
use App\Services\LaravelCloudService;
use App\Services\LinearService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Finder\Finder;

uses(RefreshDatabase::class);

it('constructs services only inside the Account accessors', function () {
    $files = Finder::create()->files()->name('*.php')->in(base_path('app'))->notName('Account.php');

    $offenders = [];

    foreach ($files as $file) {
        foreach (preg_split('/\R/', $file->getContents()) as $number => $line) {
            if (preg_match('/\bnew\s+[A-Za-z]*Service\s*\(/', $line)) {
                $offenders[] = $file->getRelativePathname().':'.($number + 1);
            }
        }
    }

    expect($offenders)->toBe([]);
});

it('resolves each service bound to its account', function (string $accessor, string $class) {
    $account = Account::factory()->create();

    $service = $account->{$accessor}();

    expect($service)->toBeInstanceOf($class);

    $property = (new ReflectionClass($class))->getProperty('account');

    expect($property->getValue($service)->is($account))->toBeTrue();
})->with([
    ['github', GitHubService::class],
    ['laravelCloud', LaravelCloudService::class],
    ['linear', LinearService::class],
]);

it('respects swapped container bindings', function (string $accessor, string $class) {
    $account = Account::factory()->create();
    $fake = Mockery::mock($class);

    $this->app->bind($class, fn () => $fake);

    expect($account->{$accessor}())->toBe($fake);
})->with([
    ['github', GitHubService::class],
    ['laravelCloud', LaravelCloudService::class],
    ['linear', LinearService::class],
]);
