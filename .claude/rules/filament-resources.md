---
paths:
  - "app/Filament/**"
  - "tests/Feature/Filament/**"
---

# Filament resources

Form schemas and table definitions live on the Resource class, never on the pages.

## The pattern

- Define `public static function form(Schema $schema): Schema` and `public static function table(Table $table): Table` on the Resource. `CreateX`, `EditX` and `ViewX` inherit them. Do not override `form()` on a page.
- One field definition serves create and edit. Handle the differences inside the field, not by copying it:
  - Edit-only fields and actions: `->hiddenOn('create')` (or `->visibleOn('edit')`).
  - Behaviour that differs per operation: inject `string $operation` into the closure, e.g. `->required(fn (string $operation): bool => $operation === 'create')`.
  - Closures that read `$record` must accept `?Model` and cope with `null`, because the record is null on create.
- Repeated field shapes get a `protected static` helper on the Resource (for example `secretInput()` on `AccountResource` for masked tokens that keep their stored value when left blank on edit). Add a service section by calling the helper, never by pasting a field block.
- Pages hold behaviour only: `handleRecordCreation()`, `mutateFormDataBeforeSave()`, `getHeaderActions()`, `afterCreate()` and similar hooks. If a page file contains `->components([`, that is a breach.
- Every Resource change needs a test in `tests/Feature/Filament/` or beside the feature, covering both the create and the edit operation.

## Example

```php
class AccountResource extends Resource
{
    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Linear')->schema([
                Toggle::make('linear_used')->live(),
                static::secretInput('linear_api_token', 'linear_used', 'token'),
            ]),
        ]);
    }
}
```

## Existing code is not a licence

If the code you are mirroring breaks a rule in `.claude/rules/`, do not copy it. Follow the rule, and tell the user the old code needs fixing.
