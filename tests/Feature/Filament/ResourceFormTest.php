<?php

use App\Filament\Resources\AccessTokenResource\Pages\CreateAccessToken;
use App\Filament\Resources\AccountResource\Pages\CreateAccount;
use App\Filament\Resources\AccountResource\Pages\EditAccount;
use App\Models\Account;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('resource pages inherit their form from the resource', function (string $page) {
    $method = new ReflectionMethod($page, 'form');

    expect($method->getDeclaringClass()->getName())->not->toBe($page);
})->with([
    CreateAccount::class,
    EditAccount::class,
    CreateAccessToken::class,
]);

test('no filament create or edit page overrides form()', function () {
    $pages = collect(glob(app_path('Filament/Resources/*/Pages/*.php')))
        ->map(fn (string $path): string => 'App\\'.str_replace(['/', '.php'], ['\\', ''], substr($path, strlen(app_path()) + 1)))
        ->filter(fn (string $class): bool => is_subclass_of($class, CreateRecord::class) || is_subclass_of($class, EditRecord::class));

    expect($pages)->not->toBeEmpty();

    foreach ($pages as $class) {
        expect((new ReflectionMethod($class, 'form'))->getDeclaringClass()->getName())
            ->not->toBe($class, "{$class} must not define form(); use the resource.");
    }
});

test('edit-only fields are hidden on create and shown on edit', function () {
    $user = User::factory()->create();
    $account = Account::factory()->create(['user_id' => $user->id, 'mail_used' => true, 'slack_used' => true]);
    $this->actingAs($user);

    Livewire::test(CreateAccount::class)
        ->fillForm(['mail_used' => true, 'slack_used' => true])
        ->assertFormFieldHidden('mail_read')
        ->assertFormFieldHidden('slack_write');

    Livewire::test(EditAccount::class, ['record' => $account->id])
        ->assertFormFieldVisible('mail_read')
        ->assertFormFieldVisible('slack_write');
});

test('secret fields keep their stored value when left blank on edit and need a value on create', function (string $used, string $secret) {
    $user = User::factory()->create();
    $account = Account::factory()->create(['user_id' => $user->id, $used => true, $secret => 'stored-secret']);
    $this->actingAs($user);

    Livewire::test(CreateAccount::class)
        ->fillForm(['name' => 'New', 'mail_used' => false, $used => true, $secret => ''])
        ->call('create')
        ->assertHasFormErrors([$secret]);

    Livewire::test(EditAccount::class, ['record' => $account->id])
        ->fillForm([$secret => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($account->fresh()->{$secret})->toBe('stored-secret');
})->with([
    'github' => ['github_used', 'github_pat'],
    'laravel cloud' => ['laravel_cloud_used', 'laravel_cloud_api_token'],
    'linear' => ['linear_used', 'linear_api_token'],
]);

test('the mail password is optional on create and kept when blank on edit', function () {
    $user = User::factory()->create();
    $account = Account::factory()->create(['user_id' => $user->id, 'mail_used' => true, 'mail_password' => 'stored-mail']);
    $this->actingAs($user);

    Livewire::test(CreateAccount::class)
        ->fillForm(['name' => 'Mail', 'mail_used' => true, 'mail_password' => ''])
        ->call('create')
        ->assertHasNoFormErrors();

    Livewire::test(EditAccount::class, ['record' => $account->id])
        ->fillForm(['mail_password' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($account->fresh()->mail_password)->toBe('stored-mail');
});
