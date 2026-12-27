---
paths:
  - "tests/**"
---

# Tests

A test earns its place by failing for a plausible bug. If no realistic change would break it, delete or merge it (with approval; never drop coverage).

- Test behaviour in the lowest layer that owns it (service or client). A feature test covers only what the HTTP layer adds: auth, validation, status codes, resource shape.
- Assert returned values, stored state or sent requests (`Http::assertSent` with the payload that matters). Do not assert only that a mock was called with the arguments the test just passed in.
- No tests of config values or defaults. To test that code reads config, set a made-up value and assert the behaviour follows it.
- Build data with factories and their states (`withLinear()`, `withGitHub()`), never hand-built rows.
- Fake HTTP through one shared helper per integration (`fakeLinear()`, `fakeLinearOperations()` in `tests/Feature/Linear/Helpers.php`), not `Http::fake([...])` in every test.
- Group with `describe()` and datasets instead of copy-pasted tests. One file per resource or module, split past about 300 lines (see `file-size.md`).
- Cache tests live with the service that owns the cache (`tests/Feature/Linear/CacheTest.php`, `GitHub/GitHubCachingTest.php`).
- Prefer real collaborators (in-memory sqlite, `Http::fake`). A test that needs more than about 5 mocks is at the wrong layer.

## Example

```php
test('list users paging meta', function (bool $hasNext, ?string $cursor) {
    fakeLinear(Http::response(linearUsersFake($hasNext), 200));
    [$account, $headers] = linearUsersSetup();

    $this->getJson("/api/{$account->id}/linear/users", $headers)
        ->assertExactJson([...]);
})->with(['more pages' => [true, 'cursor-1'], 'last page' => [false, null]]);
```

## Enforced

`tests/Feature/Rules/TestsRuleTest.php` fails on a raw `Http::fake([` in `tests/Feature/Linear` outside `Helpers.php`, and on `assertEquals(config(` or `expect(config(` of a cache TTL literal.
