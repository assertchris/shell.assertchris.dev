# Linear Integration

- Branch: `feature/2026-12-26-linear-integration`

## Overview

The shell API has a Jira integration right now. It handles per-account credentials, about 37 responders, a doc page, and tests. Nobody uses Jira anymore, so we're going to rip it out. In its place we'll build a Linear client that covers what an individual contributor needs day to day. No PM or admin features.

We'll model the work on the Laravel Cloud integration. Each account gets an encrypted API token with a connected flag. We add a Filament form section, an arm in the service-connected middleware, and tagged caching with invalidation on writes. We also add error mapping, an API docs page, a README entry, and Pest tests with faked HTTP.

It's one branch and one PR. The Jira deletion goes in its own commit, separate from anything that adds code.

### Background / Current Behavior
- **Current behavior**: Accounts can connect Jira. `/api/{account}/jira/*` proxies to Jira with caching.
- **Problem**: Jira is dead weight, and there's no Linear support.
- **Where it happens**: `app/Services/Jira*`, `app/Http/Responders/Api/Jira/`, `app/Http/Resources/Jira/`, `app/Exceptions/Jira/`, `routes/api.php`, `app/Models/Account.php`, Filament account pages, `EnsureServiceConnected`, `bootstrap/app.php`, `config/cache.php`, docs, README.
- **Impact**: API consumers will get Linear instead of Jira. Updating the consumers themselves is handled separately, so dead Jira calls there are accepted until that happens.

### Target Outcome
We're replacing Jira with Linear. When this is done, API consumers can:
- look up the viewer, member teams, workflow states and users
- list, search, read, create, update, move, assign and archive issues
- comment, label, create sub-issues, attach PR links and read issue history

## Requirements

### Functional
- [ ] All Jira code, tests, docs, config and DB columns removed (old migrations and `features/*.md` stay untouched)
- [ ] New migration drops `jira_used`, `jira_base_url`, `jira_email`, `jira_api_token` from `accounts`
- [ ] Per-account Linear API token (encrypted) and `linear_used` flag, editable in Filament
- [ ] Viewer/me: profile and member teams
- [ ] Teams: read-only search/list limited to the viewer's member teams, searchable by name or key; workflow states per team
- [ ] Users: read-only search/list
- [ ] Issues: list my assigned issues (open work by default: backlog, unstarted, started; filters for state type, team, priority; expandable to other state types), get by identifier (e.g. `ENG-123`), search (text + team, assignee, state, label, priority, cycle, project), create, update, move between workflow states (by name or id), assign / unassign / assign to me, archive / unarchive (no hard delete)
- [ ] Create issue: team required. If it's omitted and the viewer belongs to exactly one team, we default to that team. If the viewer belongs to several, validation fails and lists the team names and ids.
- [ ] Comments: list, add, edit, delete, replies
- [ ] Labels: list (team + workspace), create (team-scoped only, team required), add/remove on an issue
- [ ] Sub-issues: create, list children, set/clear parent
- [ ] Attachments: list on an issue, attach a URL (e.g. PR link)
- [ ] Issue history: read-only activity feed
- [ ] Cycle and project ids accepted as inputs on create/update/search; no cycle or project endpoints
- [ ] Responses are trimmed, normalised API Resources by default. Callers can request more fields where practical.

### Non-Functional
- [ ] Performance: one page per call, default 50, cap 100. Each response carries a next cursor, and we never follow cursors automatically. Cache issue data for about 60s (get, lists, search, comments, history, children) and static lookups for about 15 min (teams, workflow states, labels, users). Every write busts the affected entries. Verify the TTLs against the official rate limits (2,500 requests/hr and 3,000,000 complexity points/hr per key) at https://linear.app/developers/rate-limiting
- [ ] Security/Permissions: token encrypted at rest and never returned by the API. Endpoints sit behind the existing auth, account ownership and `service.connected:linear` middleware.
- [ ] Errors: GraphQL errors can arrive inside an HTTP 200, so we have to handle them. Map auth, `RATELIMITED` and other errors to the same JSON error shapes as Laravel Cloud.
- [ ] Backwards compatibility: Jira endpoints are removed outright.

### Out of Scope
- Hard delete, issue relations, cycles and projects endpoints, notifications, subscriptions, saved views, favorites, reactions, file uploads, webhooks, workspace-wide label creation, and anything PM or admin
- Jira features with no Linear equivalent (worklogs, boards, sprints, dashboards, components, versions, JQL, ADF)
- A Linear equivalent of the Jira topic links or PR fan-out
- Any change to the API consumers' own repos
- Live verification against Linear. We don't have an API key, so tests use faked HTTP only. The work can't be proven against the real API, and we need to say that when we report done.

## Implementation Plan
> Up to 3 sub-agents in parallel. Work on the feature branch only, never main. Don't commit, push or open a PR unless Chris asks. Run `vendor/bin/pint --dirty --format agent` and the affected tests before finishing each phase.

### Phase 1: Remove Jira (commit 1, deletion only, suite green)

1. **Delete**
- `app/Exceptions/Jira/` (4), `app/Http/Resources/Jira/` (12), `app/Http/Responders/Api/Jira/` (37), `tests/Feature/Jira/` (14)
- `app/Services/JiraClient.php`, `app/Services/JiraService.php`, `resources/docs/jira.md`, `tests/Feature/JiraServiceCacheTest.php`, `tests/Unit/Services/JiraClientTest.php`

2. **Edit**
- `routes/api.php`: remove the `// Jira` import block (including the aliased `JiraGetIssueCommentsResponder`, `JiraGetIssueResponder`, `JiraSearchIssuesResponder`) and the `{account}/jira` route group. Plain-named imports such as `GetIssueResponder` also exist under GitHub, so check that the GitHub imports survive.
- `bootstrap/app.php`: remove the `JiraClientException` import and renderable
- `app/Http/Middleware/EnsureServiceConnected.php`: remove the `'jira'` arm
- `app/Models/Account.php`: remove the four `jira_*` fillable entries, the two casts, and `isJiraConnected()`
- `app/Filament/Resources/AccountResource.php`: remove the `jira_used` column
- `app/Filament/Resources/AccountResource/Pages/CreateAccount.php` and `EditAccount.php`: remove the Jira section and check that no imports are left unused
- `config/cache.php`: remove the `jira` TTL block
- `database/factories/AccountFactory.php`: remove `withJira()`
- `app/Services/DocPagesService.php`: remove the `jira` entry
- `README.md`: remove the Jira table row and the Jira example route
- `tests/Feature/ResponderCacheTest.php`: delete the 12 Jira cases (addComment, updateComment, deleteComment, addWorklog, deleteWorklog, updateWorklog, assignIssue, transitionIssue, updateIssue, createIssue, deleteIssue, moveIssuesToSprint). Change `responderAuth()` so its default service is `github`, using an explicit `github` arm with no `withJira()`. Keep the listAccounts, calendar, Slack and GitHub tests, and confirm the imports are still used.

3. **Migration**
- Create a new `database/migrations/2026_12_26_xxxxxx_drop_jira_columns_from_accounts_table.php` with `php artisan make:migration`. `up()` drops `jira_used`, `jira_base_url`, `jira_email` and `jira_api_token`. `down()` re-adds them with their original types (`boolean` default false, and three nullable `text`), using `->after('github_pat')`. Leave the old migrations alone.

4. **Verify**
- The `grep -ril jira . --exclude-dir=vendor --exclude-dir=node_modules --exclude-dir=.git --exclude-dir=features --exclude-dir=storage` command should return only the old migrations and the new drop migration.
- `php artisan test --compact` is green and pint is clean.

### Phase 2: Linear foundation (commit(s))

We'll mirror the Laravel Cloud pattern, file for file.

1. **Data model**
- Migration `add_linear_columns_to_accounts_table`: `boolean('linear_used')->default(false)` and `text('linear_api_token')->nullable()`, placed after `laravel_cloud_api_token`
- `Account`: fillable entries, casts (`linear_used` as boolean, `linear_api_token` as encrypted), `isLinearConnected()`, and `toLinearConfig()`
- `AccountFactory::withLinear()` with the token `fake-linear-token`

2. **Admin**
- `AccountResource`: a `linear_used` IconColumn labelled "Linear"
- `CreateAccount` and `EditAccount`: a Linear section with a toggle and a revealable password token field. Create uses `requiredIf`. Edit keeps the existing token when the field is blank, using `dehydrateStateUsing`, and shows helper text to say so.

3. **Middleware**
- `EnsureServiceConnected`: add `'linear' => $account->isLinearConnected()`

4. **Client and errors**
- `app/Services/LinearClient.php`: one `POST https://api.linear.app/graphql` with `{query, variables}`. The `Authorization` header holds the raw key, without `Bearer`. Map HTTP 401 to auth, 429 to rate limit (with `Retry-After` defaulting to 60), and other non-2xx responses to client errors. On a 200, inspect `errors[]`. `extensions.code` of `RATELIMITED` maps to rate limit, authentication codes map to auth, and anything else becomes a client exception with the messages joined.
- `app/Exceptions/Linear/`: `LinearAuthException`, `LinearRateLimitException`, `LinearClientException`
- `bootstrap/app.php`: renderables that map to 401, 429 (with `Retry-After`) and 502

5. **Service and config**
- `app/Services/LinearService.php`: the constructor takes an `Account`. Tags are `['linear', "linear:{$id}"]`. `getViewer()` is cached via `TaggedCache`, and we add a `flushAccountCache()` helper.
- `config/cache.php`: `ttl.linear` with `issue` => 60 and `static` => 900. Confirm both against the official rate-limit page.

6. **Viewer endpoint**
- `GetViewerResponder` and `ViewerResource` (id, name, displayName, email, and teams with id, key and name). Add a route group `{account}/linear` with `service.connected:linear`, and a `GET /viewer` route. Alias the Linear responder imports in `routes/api.php` so they don't clash with GitHub.

7. **Tests** (`tests/Feature/Linear/`, using `Http::fake(['https://api.linear.app/*' => ...])`)
- `MiddlewareTest`: unauthenticated gives 401, another user's account gives 404, not connected gives 404, a null token gives 404, and connected gives 200
- `ViewerTest`: checks the shape, and asserts the `Authorization` header equals the raw token
- `ErrorMappingTest`: a 200 with `RATELIMITED`, a 200 with an auth error, a 200 with another error, HTTP 401, and HTTP 429
- Add a Linear case to `EnsureServiceConnectedTest`

### Phase 3: Remaining Linear endpoints, caching, tests, docs (commit(s))

**Shared groundwork comes first.** Either one agent or the orchestrator does this before we fan out. It covers the pagination helper (`first` defaults to 50, caps at 100, and takes `after`). The service returns nodes plus `pageInfo`, and responders return `->additional(['meta' => ['next_cursor' => ..., 'has_next_page' => ...]])`. It also covers the identifier-to-UUID resolution helper, the per-issue cache tag helper, the shared Resources (User, Team, WorkflowState), and the `routes/api.php` layout with a marked region for each batch. Cache keys include every filter and cursor in the `context` array. Both `ENG-123` and UUID lookups are tagged under one per-issue tag.

**Cache tags:** the base is `['linear', "linear:{$id}"]`. Each issue gets `linear:{id}:issue:{uuid}`. There's an account-wide issue-list tag, and `linear:{id}:static` covers teams, states, labels and users. Issue writes flush the issue-list tag plus the issue tag. Comment, attachment and parent changes flush the issue tag. Label creation flushes `static`.

Then up to 3 agents run in parallel:

**Batch A: lookups and issues core**
- Teams: list and search (the viewer's member teams via `viewer.teams`, by name or key), and workflow states per team (static TTL)
- Users: read-only search and list (static TTL)
- Issues: list my assigned issues (default `state.type in [backlog, unstarted, started]`, with filters for state type, team and priority), get by identifier, search, create, update, move state (case-insensitive name match within the issue's team, or by id), assign / unassign / assign-to-me (uses the viewer id), archive (`issueArchive`) and unarchive (`issueUnarchive`)
- Create team default: use the cached viewer teams. One team means it's the default. Several teams means a validation error listing names and ids.
- Form Requests under `app/Http/Requests/Linear/` for create, update, list filters and search. Resources: Issue.
- Optional extra fields through a `fields` or `include` query parameter

**Batch B: issue relations**
- Comments: list, add (with `parentId` for replies), edit, delete
- Labels: list (team labels plus workspace labels), create (team required), add and remove on an issue
- Sub-issues: create (`parentId`), list children, set or clear the parent (`issueUpdate`)
- Attachments: list, and attach a URL (`attachmentLinkURL`)
- Issue history: read-only (`issue.history`)
- Resources: Comment, Label, Attachment, IssueHistory. Form Requests wherever inputs need validation.

**Batch C: docs, README, cross-cutting tests**
- `resources/docs/linear.md` follows `laravel-cloud.md`: an intro, setup, special behaviour, a global errors table, and one section per endpoint with a parameter table, a curl example and JSON
- Register `'linear' => ['title' => 'Linear', 'file' => 'linear.md']` in `DocPagesService`. Add a case to `tests/Feature/Docs/DocPagesTest.php`. Docs are cached with `Cache::rememberForever('docs.'.$slug)`, so we need to mention clearing `docs.linear` on deploy.
- README: a row in the integrations table and an API route sample
- `ResponderCacheTest`: add a `linear` arm to `responderAuth()`, a flush test for each write family (seed `TaggedCache`, fake HTTP, assert the entry is gone and unrelated entries stay), and TTL tests using `$this->travel()` for the 60s issue data and the 15-minute static data
- Pagination tests (default 50, cap 100, `next_cursor`)

**Testing per endpoint:** cover the happy path, validation failures, a cache hit (`Http::assertNothingSent()`), a cache bust on write, and error mapping. Route fixed paths such as `/issues/search` before `/issues/{identifier}`.

**Final:** run `vendor/bin/pint --dirty --format agent`, then the full suite with `php artisan test --compact`.

## Progress

### Completed
- Phase 1: Jira removed (deletion commit, migration added, suite green).
- Phase 2: Linear foundation (migration, Account/factory, Filament, middleware arm, LinearClient + exceptions, LinearService::getViewer, cache TTLs, `GET /linear/viewer`, tests). TTLs checked against the official rate-limit page (2,500 req/hr, 3,000,000 complexity/hr per key); the page has no cache guidance beyond "avoid polling", so 60s/900s are kept.
- Phase 3: shared groundwork (pagination, identifier resolution, per-issue/list/static cache tags, shared Resources, trait slots, marked route regions), Batch A (teams, states, users, issues core), Batch B (comments, labels, sub-issues, attachments, history), Batch C (docs, README, cross-cutting tests). Nothing was verified against live Linear (no API key); all tests use faked HTTP.
- Scope grilled and fixed. Research is done for all three phases.

### In Progress
- None

### Blocked
- None

### To Do
- None

## Technical Notes
- The Linear API is GraphQL only: https://linear.app/docs/api/graphql. Auth and limits are at https://linear.app/docs/api-and-webhooks and https://linear.app/developers/rate-limiting.
- A personal API key goes in the `Authorization` header with no `Bearer` prefix.
- "Viewer member teams" means `viewer { teams }`, not the top-level `teams` query.
- `features/*.md` are historical and must never change, including the Jira feature doc.
- The Jira and GitHub responders share class names, which is why `routes/api.php` aliases the imports. The Linear responders need aliases too.
- We don't have a Linear API key, so nothing can be verified live. We need to say so explicitly when we report done.

## Files Modified/Created
> Keep this updated as work proceeds.

### Database
- New: the drop-jira-columns migration and the add-linear-columns migration

### Models
- `app/Models/Account.php`: remove Jira, add Linear

### Services / Core
- Delete `JiraClient` and `JiraService`. Add `LinearClient` and `LinearService`. Edit `DocPagesService`, `EnsureServiceConnected`, `bootstrap/app.php` and `config/cache.php`.

### API / Controllers / Responders
- Delete `Api/Jira/*`. Add `Api/Linear/*`. Edit `routes/api.php`.

### Admin / CMS
- `AccountResource`, `CreateAccount`, `EditAccount`

### Factories / Seeders
- `AccountFactory`: remove `withJira()`, add `withLinear()`

### Tests
- Delete the Jira tests. Add `tests/Feature/Linear/*`. Edit `ResponderCacheTest`, `DocPagesTest` and `EnsureServiceConnectedTest`.

### Phase 3 files
- Service: `LinearService` (shared helpers), traits `app/Services/Linear/ManagesIssues.php` and `ManagesIssueRelations.php`
- Added: `app/Http/Responders/Api/Linear/*` (about 50), `app/Http/Resources/Linear/*` (User, Team, WorkflowState, Issue, SubIssue, Comment, Label, Attachment, IssueHistory), `app/Http/Requests/Linear/*`, `resources/docs/linear.md`
- Edited: `routes/api.php`, `DocPagesService`, `README.md`, `ResponderCacheTest`, `DocPagesTest`
- Tests: `tests/Feature/Linear/{Teams,Users,Issues,Comments,Labels,SubIssues,Attachments,IssueHistory}Test.php`

## Testing
Phase 3: full suite green (486 tests), all with faked HTTP. Nothing was verified against live Linear because there is no API key.
Phase 2: `tests/Feature/Linear`, `Middleware`, `LaravelCloud`, `Filament`, `Docs`, `ResponderCacheTest`, `AccountTest` pass (faked HTTP only; nothing verified against live Linear).

## Questions/Decisions Needed
- None

## Decisions Made
- **Scope**: shell repo only. Consumer repos are handled separately.
- **Columns**: drop the `jira_*` columns from `accounts` with a new migration
- **Archive only**: no hard delete
- **No topic-link equivalent**: no Linear version of the Jira topic links or PR fan-out
- **Tests**: faked HTTP, no live verification
- **Users**: minimal read-only search
- **Delivery**: one branch, one PR, with the Jira deletion in its own commit
- **Responses**: trimmed, normalised Resources, with extra fields on request where practical
- **My issues**: open work only by default, expandable
- **Caching**: about 60s for issue data and about 15 min for static lookups. Writes bust the affected entries.
- **Pagination**: one page per call, default 50, cap 100, with a next cursor and no auto-follow
- **Create issue**: team required, defaulting to the viewer's team if they have exactly one
- **Teams**: the viewer's member teams only
- **Labels**: list team and workspace labels, and create team-scoped labels only

- **Viewer cache TTL**: `getViewer()` uses the `static` (900s) TTL because teams change rarely
- **GraphQL RATELIMITED in a 200**: no Retry-After header is available, so it defaults to 60

- **Phase 3 batching**: service methods live in two traits to avoid concurrent edits to one file; `first` above 100 is clamped, not rejected
- **Issue identifier cache**: ENG-123 to UUID mapping is cached for the issue TTL (60s) under the base tags only

## Session History

### Session 1
- Brief scoped and research run across all three phases. Plan written.
