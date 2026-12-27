---
paths:
  - "app/Models/**"
  - "app/Http/Resources/**"
  - "app/Filament/**"
  - "app/Services/**"
  - "tests/**"
---

# Secrets

Any attribute that holds a credential (API tokens, passwords, PATs, OAuth access and refresh tokens, client secrets) is handled the same way, everywhere.

- List it in the model's `$hidden`, so `toArray()` and `toJson()` never include it.
- Cast it `encrypted` in `casts()`.
- Never return it from an API Resource. Resources list their fields explicitly; do not spread `$this->resource->toArray()`.
- Never log it, and never put it, a request header or a raw upstream request in a log context, exception message or API error response.
- A new integration adds its secret columns to `$hidden` in the same change.
- Forms keep the stored secret when the field is left blank on edit (see `filament-resources.md`).

## Example

```php
protected $hidden = ['linear_api_token'];

protected function casts(): array
{
    return ['linear_api_token' => 'encrypted'];
}
```

## Enforced

`tests/Feature/Rules/SecretsRuleTest.php` checks that every secret column on `Account` is hidden, encrypted and absent from serialised output.
