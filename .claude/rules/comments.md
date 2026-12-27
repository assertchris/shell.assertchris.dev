---
paths:
  - "app/**"
  - "routes/**"
  - "database/**"
  - "tests/**"
  - "config/**"
---

# Comments

Keep comments light. CLAUDE.md prefers PHPDoc and no inline comments; this spells out when a comment is still worth keeping. When unsure, leave it out.

## Keep a comment when it

- Explains code that is tricky or hard to read, such as what a regex matches.
- Warns about an edge case or an invariant: what must not change, or what breaks if it does. State the edge case only, not which bug found it.
- Gives a non-obvious reason for a surprising choice: why it is safe, why the order matters, why an error is swallowed.

## Never write a comment that

- Restates the code next to it (`// Warm the cache`, `// Create the user`).
- Is a banner or section label: `// -----`, `// --- Foo ---`, `// Step 1`, `// Linear` above a group of imports or routes.
- Narrates history or phases ("added in Phase 3", "batch B").
- Names a person, or contains an email or ID. Describe the role instead.
- Is commented-out code.

## PHPDoc

- Add a docblock only when it says more than the name and types: array shapes, units, a gotcha. Boilerplate such as "Handle an incoming request." goes.
- Keep `@return array<string, mixed>`-style shapes and generics that static analysis needs.

## Tests

- No section-label comments. Group related tests with Pest `describe()` blocks or split the file.
- A comment is fine for non-obvious setup, such as why a fake is global. Do not narrate assertions.

## Enforced

`tests/Feature/Rules/CommentsRuleTest.php` fails on banner comments in `app/`, `routes/` and `tests/`.
