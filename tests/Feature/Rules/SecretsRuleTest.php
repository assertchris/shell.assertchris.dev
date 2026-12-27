<?php

use App\Http\Resources\AccountResource;
use App\Models\Account;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

function secretColumns(): array
{
    $account = new Account;
    $columns = Schema::getColumnListing($account->getTable());

    $named = array_filter($columns, fn (string $column): bool => preg_match('/(token|password|secret|pat)$/', $column) === 1);
    $encrypted = array_keys(array_filter(
        $account->getCasts(),
        fn (string $cast): bool => str_starts_with($cast, 'encrypted'),
    ));

    return array_values(array_unique([...$named, ...$encrypted]));
}

function accountWithSecrets(): Account
{
    $values = [];
    foreach (secretColumns() as $column) {
        $values[$column] = 'secret-value-'.$column;
    }

    return Account::factory()->withLinear()->create($values);
}

it('hides every credential column on Account', function () {
    expect(secretColumns())->not->toBeEmpty();

    foreach (secretColumns() as $column) {
        expect((new Account)->getHidden())->toContain($column);
    }
});

it('does not expose credentials through toArray, toJson or AccountResource', function () {
    $account = accountWithSecrets();

    foreach (secretColumns() as $column) {
        expect($account->toArray())->not->toHaveKey($column);
        expect((new AccountResource($account))->toArray(request()))->not->toHaveKey($column);
        expect($account->toJson())->not->toContain('secret-value-'.$column);
        expect(json_encode((new AccountResource($account))->toArray(request())))->not->toContain('secret-value-'.$column);
    }
});

it('still reads credentials through attribute access', function () {
    $account = accountWithSecrets()->fresh();

    expect($account->linear_api_token)->toBe('secret-value-linear_api_token');
});
