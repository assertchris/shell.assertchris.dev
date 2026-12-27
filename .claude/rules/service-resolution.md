---
paths:
  - "app/Http/Responders/**"
  - "app/Models/**"
  - "app/Services/**"
  - "tests/**"
---

# Service resolution

Nothing outside the container and `Account` constructs an integration service.

- Responders, models, jobs and commands get an account-bound service from the account: `$account->linear()`, `$account->github()`, `$account->laravelCloud()`.
- Each integration has exactly one accessor on `Account`, which resolves through the container (`app()->make(LinearService::class, ['account' => $this])`) so tests can swap it with `$this->app->bind()` or `instance()`.
- Never write `new XService($account)` outside that accessor. A new integration adds one accessor, not a construction per call site.
- Account-less services (Slack, Calendar, Mailbox) are injected through the constructor.

## Example

```php
$data = $account->linear()->getViewer();
```

## Enforced

`tests/Feature/Rules/ServiceResolutionRuleTest.php` fails on `new <Name>Service(` anywhere under `app/` except `app/Models/Account.php`.
