---
paths:
  - "app/Http/Resources/**"
  - "app/Http/Requests/**"
  - "app/Http/Responders/**"
  - "resources/docs/**"
  - "tests/**"
---

# API casing

Every key this API defines is snake_case, matching Laravel convention: request fields, query params, response keys, `meta` keys and error keys (`team_id`, `next_cursor`, `has_next_page`, `parent_id`).

- Upstream payloads are never passed through raw. Each API Resource maps upstream keys (camelCase GraphQL and the like) to snake_case explicitly, including nested objects and lists. No `return $this->resource;` and no raw nested arrays, with one exception: an upstream whose documented format is already snake_case (GitHub, Laravel Cloud) may be passed through. Say so in the Resource's PHPDoc.
- Upstream wire formats stay inside the Client or Service layer. Only a service sends `teamId` to Linear, and only a Resource reads `createdAt` from it.
- Query values the client sends (such as `include=...`) are snake_case too. Map them to upstream names in the service.
- Dates are ISO 8601 strings.
- Docs in `resources/docs/*.md` show the real keys, in examples and tables.

## Example

```php
return [
    'id' => $this->resource['id'],
    'display_name' => $this->resource['displayName'] ?? null,
    'created_at' => $this->resource['createdAt'] ?? null,
    'parent_id' => $this->resource['parent']['id'] ?? null,
];
```

## Enforced

`tests/Feature/Rules/ApiCasingRuleTest.php` renders every Linear resource from a camelCase upstream fixture and fails on any key that is not snake_case at any depth, and on any Form Request rule key, in any integration, that is not snake_case. It also fails on any JSON key in `resources/docs/*.md` that is not snake_case.
