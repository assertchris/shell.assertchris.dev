---
paths:
  - "app/Http/Responders/**"
  - "app/Http/Requests/**"
  - "tests/**"
---

# Validation

Input is validated in a Form Request, never in a responder.

## The pattern

- Put the Form Request in `app/Http/Requests/<Integration>/` (`Linear`, `GitHub`, `Slack`, `LaravelCloud`, `Calendar`, `Mail`).
- Rules are arrays (`['required', 'string']`), not pipe strings, matching `app/Http/Requests/Linear/`.
- Add a `messages()` entry for every rule a client can plausibly hit.
- Rules shared by several requests (pagination, state filters) live on an abstract base for the integration, such as `LinearRequest` or `GitHubRequest`. Reuse them; do not repeat them.
- Responders type-hint the Form Request and read only `$request->validated()`. They never call `$request->validate()` or `Validator::make()`, and never read `input()` or `query()` for a field that needs validation (page, limit, cursor, search text, etc.).
- Defaults for absent optional fields are applied in the responder after `validated()`.
- Every Form Request has a test covering its failure responses: a 422 and the failing field.

## Example

```php
class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['text' => ['required', 'string']];
    }

    public function messages(): array
    {
        return ['text.required' => 'The text field is required.'];
    }
}

public function __invoke(SendMessageRequest $request, Account $account): JsonResponse
{
    $text = $request->validated('text');
}
```

## Enforced

`tests/Feature/Rules/ValidationRuleTest.php` fails if any file in `app/Http/Responders` contains `->validate(` or `Validator::make(`.
