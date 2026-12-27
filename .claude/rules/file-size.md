---
paths:
  - "app/**"
  - "tests/**"
---

# File size

A file should have one reason to change.

- A PHP class file past about 300 lines is split by resource or responsibility, never into arbitrary halves.
- A test file past about 300 lines is split by operation group (read, create, update, state changes), with shared helpers in one helper file loaded from `tests/Pest.php`.
- Traits share helpers. They do not hide a god class. Prefer one small trait or collaborator class per resource (issues, comments, labels, attachments, history), with the shared plumbing (query, cache, pagination) in a clearly named base.
- Generated files and config are exempt.

## Example

`LinearService` composes `ManagesIssues`, `ManagesIssueMutations`, `ManagesComments`, `ManagesLabels`, `ManagesSubIssues`, `ManagesAttachments` and `ManagesIssueHistory`. The shared connection reader lives in `ManagesIssueRelations`.

## Enforced

`tests/Feature/Rules/FileSizeRuleTest.php` fails on any PHP file under `app/` or `tests/` over 350 lines. Skipped files go in its allow-list with a reason.
