<?php

use App\Filament\Resources\AccountResource\Pages\CreateAccount;
use App\Filament\Resources\AccountResource\Pages\EditAccount;
use App\Filament\Resources\AccountResource\Pages\ListAccounts;
use App\Models\Account;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('admin can create an account with linear enabled and a token', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(CreateAccount::class)
        ->fillForm(['name' => 'Linear Account', 'mail_used' => false, 'linear_used' => true, 'linear_api_token' => 'lin_api_123'])
        ->call('create')
        ->assertHasNoFormErrors();

    $account = Account::where('name', 'Linear Account')->first();

    expect($account->linear_used)->toBeTrue()
        ->and($account->linear_api_token)->toBe('lin_api_123');
});

test('creating an account with linear enabled requires a token', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(CreateAccount::class)
        ->fillForm(['name' => 'Linear Account', 'mail_used' => false, 'linear_used' => true, 'linear_api_token' => ''])
        ->call('create')
        ->assertHasFormErrors(['linear_api_token']);
});

test('admin can edit an account and leave the linear token blank to preserve it', function () {
    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->create(['user_id' => $user->id, 'linear_api_token' => 'original-token']);

    $this->actingAs($user);

    Livewire::test(EditAccount::class, ['record' => $account->id])
        ->fillForm(['linear_used' => true, 'linear_api_token' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($account->fresh()->linear_api_token)->toBe('original-token');
    expect($account->fresh()->getRawOriginal('linear_api_token'))->not->toBe('original-token');
});

test('admin can edit an account and supply a new linear token', function () {
    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->create(['user_id' => $user->id, 'linear_api_token' => 'old-token']);

    $this->actingAs($user);

    Livewire::test(EditAccount::class, ['record' => $account->id])
        ->fillForm(['linear_used' => true, 'linear_api_token' => 'new-token'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($account->fresh()->linear_api_token)->toBe('new-token');
});

test('the account list shows the linear column', function () {
    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->create(['user_id' => $user->id]);

    $this->actingAs($user);

    Livewire::test(ListAccounts::class)
        ->assertTableColumnExists('linear_used')
        ->assertTableColumnStateSet('linear_used', true, record: $account);
});

test('changing the linear token or enabled flag flushes the cached linear data', function (array $updates) {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['viewer' => ['id' => 'u1', 'teams' => ['nodes' => []]]]], 200)]);
    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->for($user)->create();
    $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];

    $this->getJson("/api/{$account->id}/linear/viewer", $headers)->assertOk();
    $this->getJson("/api/{$account->id}/linear/viewer", $headers)->assertOk();
    Http::assertSentCount(1);

    foreach ($updates as $changes) {
        $account->fresh()->update($changes);
    }

    $this->getJson("/api/{$account->id}/linear/viewer", $headers)->assertOk();
    Http::assertSentCount(2);
})->with([
    'token changed' => [[['linear_api_token' => 'rotated-token']]],
    'toggled off and on' => [[['linear_used' => false], ['linear_used' => true]]],
]);

test('saving unrelated account fields does not flush the cached linear data', function () {
    Http::fake(['https://api.linear.app/*' => Http::response(['data' => ['viewer' => ['id' => 'u1', 'teams' => ['nodes' => []]]]], 200)]);
    $user = User::factory()->create();
    $account = Account::factory()->withLinear()->for($user)->create();
    $headers = ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];

    $this->getJson("/api/{$account->id}/linear/viewer", $headers)->assertOk();
    $account->fresh()->update(['name' => 'Renamed']);
    $this->getJson("/api/{$account->id}/linear/viewer", $headers)->assertOk();

    Http::assertSentCount(1);
});
