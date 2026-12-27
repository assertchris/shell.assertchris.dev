---
paths:
  - "app/Services/**"
  - "app/Http/Responders/**"
  - "tests/**"
---

# Services

The service layer knows nothing about HTTP.

- Services, clients and their traits never call `abort()`, `abort_if()`, `abort_unless()`, `response()`, `request()`, `redirect()` or `back()`, and never throw `HttpException` or `NotFoundHttpException`.
- They throw typed domain exceptions from `app/Exceptions/<Integration>/`, rendered in `bootstrap/app.php` (see `errors.md`). Not found is `<Integration>NotFoundException` (404), an upstream failure or a mutation that returned no entity is `<Integration>ClientException` (502).
- Only the integration's Client class makes HTTP calls to the upstream API.
- Responders do no business logic, build no upstream payloads, and call exactly one service method.
- One service method per operation. Variations are parameters (a typed array or a small params object), never `listAll`, `listPage` or `listByX` siblings.

## Example

```php
$teamId = $parent['issue']['team']['id'] ?? throw new LinearNotFoundException;
```

## Enforced

`tests/Feature/Rules/ServicesRuleTest.php` fails on the forbidden calls and exception classes anywhere under `app/Services`, and on `listAll`, `listPage` and `listBy*` methods there.
