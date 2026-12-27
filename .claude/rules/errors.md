---
paths:
  - "app/Http/Responders/**"
  - "app/Services/**"
  - "app/Exceptions/**"
  - "bootstrap/app.php"
  - "tests/**"
---

# Errors

One error path. A failure never looks like success, an empty list or "not found". Only an upstream 404 means not found.

- Services and clients throw typed exceptions from `app/Exceptions/<Integration>/`: `Auth` is 401, `RateLimit` is 429 with `Retry-After`, `NotFound` is 404, `Client` or `Unavailable` (any other upstream failure) is 502 or 503.
- `bootstrap/app.php` renders every one of them with `$exceptions->renderable()` into the standard shape `{"error": "<message>"}`. A new exception class is not done until it is registered there.
- Responders do not wrap service calls in `try`/`catch`, and never build their own error JSON. Keep a `catch` only for a `finally`, a retry, or mapping one specific exception to a different result.
- Throw at the place the failure starts (the service or client), not in the responder.
- Messages sent to clients are ours: fixed, generic and safe. Never send a raw exception message, library message or upstream body. Log the original with `Log::warning()` at the throw site, without secrets (see `secrets.md`).
- Never fall back to another user's account or token. Report that this user has none.

## Example

```php
if (! $response->json('ok')) {
    Log::warning('Slack API returned an error.', ['error' => $response->json('error')]);

    throw new SlackUnavailableException($response->json('error'));
}
```

```php
$exceptions->renderable(function (SlackUnavailableException $e): JsonResponse {
    return response()->json(['error' => 'Slack API unavailable.'], 503);
});
```

## Enforced

`tests/Feature/Rules/ErrorsRuleTest.php` fails on `catch (\Throwable`, `catch (Throwable` and `catch (Exception` in responders, on `response()->json(['error'` in responders, and on any class under `app/Exceptions` with no renderable in `bootstrap/app.php`.
