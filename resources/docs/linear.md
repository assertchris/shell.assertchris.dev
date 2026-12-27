# Linear

All endpoints require authentication. See [Authentication](/docs/authentication) for details.

Every request should include these headers:

```
Authorization: Bearer YOUR_API_TOKEN
Accept: application/vnd.api+json
```

A Linear personal API key must be added via the admin panel (Accounts → Edit → Linear section). Enable the **Linear** toggle and paste your API key. To create a key, log in to [linear.app](https://linear.app), open **Settings → Account → Security & access**, and create a new personal API key.

Every key, in requests and responses, is snake_case (`team_id`, `priority_label`, `created_at`). Dates are ISO 8601 strings.

All Linear endpoints are prefixed with `/api/{account}/linear/` where `{account}` is your account ID. Responses are JSON, and the payload is always in a `data` envelope.

## Special Behaviour

**List endpoints are cursor paginated.** They accept `first` (page size, default `50`, maximum `100`) and `after` (a cursor). The response adds `meta: {next_cursor, has_next_page}`. While `has_next_page` is `true`, pass `meta.next_cursor` as `after` to fetch the next page. Values of `first` above `100` are clamped to `100`.

**Issue responses are trimmed.** Issue payloads include `id`, `identifier`, `title`, `url`, `priority`, `priority_label`, `state`, `team` and the timestamps by default. Add `?include=description,labels,assignee,cycle,project,parent` to embed more. Create, update, move, assign and archive responses always include every extra. Some JSON examples below show these extras for illustration.

**Issues can be addressed two ways.** Any `{identifier}` accepts either the human identifier (`ENG-123`) or the issue UUID.

**Caching.** Issue data (issues, comments, children, attachments, history) is cached for 60 seconds. Static data (viewer, teams, workflow states, users, labels) is cached for 15 minutes. Any write endpoint flushes the cached data for that account, so a read straight after a write is always fresh.

**Docs are cached.** This page is cached with `Cache::rememberForever('docs.linear')`. After changing the docs, clear the `docs.linear` cache key as part of deploying.

## Global Errors

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated, your shell API token is missing or invalid |
| 403 | The account does not belong to you |
| 404 | Account not found, Linear is not connected, or the requested resource does not exist |
| 429 | Linear rate limit exceeded, check the `Retry-After` header |
| 502 | Upstream Linear API error |

---

## GET /api/{account}/linear/viewer

Returns the user that owns the connected API key, including their teams. Cached for 15 minutes.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |

```bash
curl -s "https://your-domain.com/api/1/linear/viewer" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": {
    "id": "c3d4e5f6-0000-4000-8000-000000000003",
    "name": "Chris Pitt",
    "email": "chris@example.com",
    "active": true,
    "teams": [
      {
        "id": "b2c3d4e5-0000-4000-8000-000000000002",
        "key": "ENG",
        "name": "Engineering"
      }
    ]
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected |
| 502 | Upstream Linear API error |

---

## GET /api/{account}/linear/teams

Returns the teams in the workspace. Cached for 15 minutes.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `q` | string | Optional. Filter by team name or key |
| `first` | integer | Page size. Default `50`, maximum `100` |
| `after` | string | Cursor from a previous `meta.next_cursor` |

```bash
curl -s "https://your-domain.com/api/1/linear/teams?q=eng" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": [
    {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    }
  ],
  "meta": {
    "next_cursor": "eyJhZnRlciI6IjEyMyJ9",
    "has_next_page": true
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected |
| 502 | Upstream Linear API error |

---

## GET /api/{account}/linear/teams/{team}/states

Returns the workflow states for a team. Use these names or IDs with `move` and when creating issues. Cached for 15 minutes.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `team` | string | Team ID (UUID) |

```bash
curl -s "https://your-domain.com/api/1/linear/teams/b2c3d4e5-0000-4000-8000-000000000002/states" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": [
    {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started",
      "position": 2
    }
  ]
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## GET /api/{account}/linear/users

Returns workspace members. Use these IDs as `assignee_id`. Cached for 15 minutes.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `q` | string | Optional. Filter by name or email |
| `first` | integer | Page size. Default `50`, maximum `100` |
| `after` | string | Cursor from a previous `meta.next_cursor` |

```bash
curl -s "https://your-domain.com/api/1/linear/users?q=chris" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": [
    {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt",
      "email": "chris@example.com",
      "active": true
    }
  ],
  "meta": {
    "next_cursor": "eyJhZnRlciI6IjEyMyJ9",
    "has_next_page": true
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected |
| 502 | Upstream Linear API error |

---

## GET /api/{account}/linear/issues

Returns the issues assigned to the key's owner. By default only issues in the `backlog`, `unstarted` and `started` state types are returned. Cached for 60 seconds.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `state_types[]` | string | Optional, repeatable. One of `triage`, `backlog`, `unstarted`, `started`, `completed`, `canceled`. Replaces the default |
| `team` | string | Optional. Team key or ID |
| `priority` | integer | Optional. `0` none, `1` urgent, `2` high, `3` medium, `4` low |
| `include` | string | Optional. Comma separated extras to embed: `description`, `labels`, `assignee`, `cycle`, `project`, `parent` |
| `first` | integer | Page size. Default `50`, maximum `100` |
| `after` | string | Cursor from a previous `meta.next_cursor` |

```bash
curl -s "https://your-domain.com/api/1/linear/issues?state_types[]=started&first=25" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": [
    {
      "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
      "identifier": "ENG-123",
      "title": "Fix login redirect",
      "description": "Users land on a blank page after login.",
      "priority": 2,
      "priority_label": "High",
      "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
      "state": {
        "id": "a1b2c3d4-0000-4000-8000-000000000001",
        "name": "In Progress",
        "type": "started"
      },
      "team": {
        "id": "b2c3d4e5-0000-4000-8000-000000000002",
        "key": "ENG",
        "name": "Engineering"
      },
      "assignee": {
        "id": "c3d4e5f6-0000-4000-8000-000000000003",
        "name": "Chris Pitt"
      },
      "labels": [
        {
          "id": "d4e5f6a7-0000-4000-8000-000000000004",
          "name": "bug",
          "color": "#eb5757"
        }
      ],
      "created_at": "2026-12-20T09:00:00Z",
      "updated_at": "2026-12-24T14:30:00Z",
      "archived_at": null
    }
  ],
  "meta": {
    "next_cursor": "eyJhZnRlciI6IjEyMyJ9",
    "has_next_page": true
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected |
| 502 | Upstream Linear API error |

---

## GET /api/{account}/linear/issues/search

Searches issues across the workspace. Every filter is optional and filters combine with AND. Cached for 60 seconds.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `q` | string | Free text matched against title and description |
| `team` | string | Team key or ID |
| `assignee` | string | User ID |
| `state` | string | State name or ID |
| `label` | string | Label name or ID |
| `priority` | integer | `0` to `4` |
| `cycle` | string | Cycle ID |
| `project` | string | Project ID |
| `first` | integer | Page size. Default `50`, maximum `100` |
| `after` | string | Cursor from a previous `meta.next_cursor` |

```bash
curl -s "https://your-domain.com/api/1/linear/issues/search?q=login&team=ENG" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": [
    {
      "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
      "identifier": "ENG-123",
      "title": "Fix login redirect",
      "description": "Users land on a blank page after login.",
      "priority": 2,
      "priority_label": "High",
      "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
      "state": {
        "id": "a1b2c3d4-0000-4000-8000-000000000001",
        "name": "In Progress",
        "type": "started"
      },
      "team": {
        "id": "b2c3d4e5-0000-4000-8000-000000000002",
        "key": "ENG",
        "name": "Engineering"
      },
      "assignee": {
        "id": "c3d4e5f6-0000-4000-8000-000000000003",
        "name": "Chris Pitt"
      },
      "labels": [
        {
          "id": "d4e5f6a7-0000-4000-8000-000000000004",
          "name": "bug",
          "color": "#eb5757"
        }
      ],
      "created_at": "2026-12-20T09:00:00Z",
      "updated_at": "2026-12-24T14:30:00Z",
      "archived_at": null
    }
  ],
  "meta": {
    "next_cursor": "eyJhZnRlciI6IjEyMyJ9",
    "has_next_page": true
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected |
| 502 | Upstream Linear API error |

---

## GET /api/{account}/linear/issues/{identifier}

Returns a single issue. Cached for 60 seconds.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |

```bash
curl -s "https://your-domain.com/api/1/linear/issues/ENG-123" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-123",
    "title": "Fix login redirect",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": null
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## POST /api/{account}/linear/issues

Creates an issue. Flushes cached issue data for the account.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `team_id` | string | Required unless the key's owner belongs to exactly one team |
| `title` | string | Required |
| `description` | string | Optional. Markdown |
| `assignee_id` | string | Optional. User ID |
| `state_id` | string | Optional. Workflow state ID |
| `priority` | integer | Optional. `0` to `4` |
| `label_ids` | array | Optional. Label IDs |
| `cycle_id` | string | Optional |
| `project_id` | string | Optional |
| `parent_id` | string | Optional. Parent issue ID, creates a sub-issue |

```bash
curl -s -X POST "https://your-domain.com/api/1/linear/issues" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{"team_id": "b2c3d4e5-0000-4000-8000-000000000002", "title": "Fix login redirect", "priority": 2}'
```

### Success Response (201)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-123",
    "title": "Fix login redirect",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": null
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected |
| 502 | Upstream Linear API error |

---

## PATCH /api/{account}/linear/issues/{identifier}

Updates an issue. Send only the fields you want to change. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |
| `title` | string | Optional |
| `description` | string | Optional |
| `assignee_id` | string | Optional |
| `state_id` | string | Optional |
| `priority` | integer | Optional. `0` to `4` |
| `label_ids` | array | Optional. Replaces the labels on the issue |
| `cycle_id` | string | Optional |
| `project_id` | string | Optional |

```bash
curl -s -X PATCH "https://your-domain.com/api/1/linear/issues/ENG-123" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{"title": "Fix login redirect loop", "priority": 1}'
```

### Success Response (200)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-123",
    "title": "Fix login redirect",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": null
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## POST /api/{account}/linear/issues/{identifier}/move

Moves an issue to another workflow state. Send either `state` or `state_id`. A state name is resolved against the issue's team. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |
| `state` | string | State name, e.g. `In Progress`. Required unless `state_id` is sent |
| `state_id` | string | State ID. Required unless `state` is sent |

```bash
curl -s -X POST "https://your-domain.com/api/1/linear/issues/ENG-123/move" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{"state": "In Progress"}'
```

### Success Response (200)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-123",
    "title": "Fix login redirect",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": null
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## POST /api/{account}/linear/issues/{identifier}/assign

Assigns an issue to a user. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |
| `assignee_id` | string | Required. User ID |

```bash
curl -s -X POST "https://your-domain.com/api/1/linear/issues/ENG-123/assign" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{"assignee_id": "c3d4e5f6-0000-4000-8000-000000000003"}'
```

### Success Response (200)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-123",
    "title": "Fix login redirect",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": null
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## POST /api/{account}/linear/issues/{identifier}/unassign

Clears the assignee. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |

```bash
curl -s -X POST "https://your-domain.com/api/1/linear/issues/ENG-123/unassign" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{}'
```

### Success Response (200)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-123",
    "title": "Fix login redirect",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": null,
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": null
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## POST /api/{account}/linear/issues/{identifier}/assign-to-me

Assigns an issue to the owner of the connected API key. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |

```bash
curl -s -X POST "https://your-domain.com/api/1/linear/issues/ENG-123/assign-to-me" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{}'
```

### Success Response (200)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-123",
    "title": "Fix login redirect",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": null
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## POST /api/{account}/linear/issues/{identifier}/archive

Archives an issue. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |

```bash
curl -s -X POST "https://your-domain.com/api/1/linear/issues/ENG-123/archive" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{}'
```

### Success Response (200)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-123",
    "title": "Fix login redirect",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": "2026-12-26T10:00:00Z"
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## POST /api/{account}/linear/issues/{identifier}/unarchive

Restores an archived issue. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |

```bash
curl -s -X POST "https://your-domain.com/api/1/linear/issues/ENG-123/unarchive" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{}'
```

### Success Response (200)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-123",
    "title": "Fix login redirect",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": null
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## GET /api/{account}/linear/issues/{identifier}/comments

Returns the comments on an issue. Cached for 60 seconds.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |
| `first` | integer | Page size. Default `50`, maximum `100` |
| `after` | string | Cursor from a previous `meta.next_cursor` |

```bash
curl -s "https://your-domain.com/api/1/linear/issues/ENG-123/comments" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": [
    {
      "id": "e5f6a7b8-0000-4000-8000-000000000005",
      "body": "Reproduced on staging.",
      "user": {
        "id": "c3d4e5f6-0000-4000-8000-000000000003",
        "name": "Chris Pitt"
      },
      "parent_id": null,
      "created_at": "2026-12-24T15:00:00Z",
      "updated_at": "2026-12-24T15:00:00Z"
    }
  ],
  "meta": {
    "next_cursor": "eyJhZnRlciI6IjEyMyJ9",
    "has_next_page": true
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## POST /api/{account}/linear/issues/{identifier}/comments

Adds a comment to an issue. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |
| `body` | string | Required. Markdown |
| `parent_id` | string | Optional. Comment ID to reply to |

```bash
curl -s -X POST "https://your-domain.com/api/1/linear/issues/ENG-123/comments" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{"body": "Reproduced on staging."}'
```

### Success Response (201)

```json
{
  "data": {
    "id": "e5f6a7b8-0000-4000-8000-000000000005",
    "body": "Reproduced on staging.",
    "user": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "parent_id": null,
    "created_at": "2026-12-24T15:00:00Z",
    "updated_at": "2026-12-24T15:00:00Z"
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## PATCH /api/{account}/linear/comments/{comment}

Edits a comment. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `comment` | string | Comment ID (UUID) |
| `body` | string | Required. Markdown |

```bash
curl -s -X PATCH "https://your-domain.com/api/1/linear/comments/e5f6a7b8-0000-4000-8000-000000000005" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{"body": "Reproduced on staging and production."}'
```

### Success Response (200)

```json
{
  "data": {
    "id": "e5f6a7b8-0000-4000-8000-000000000005",
    "body": "Reproduced on staging.",
    "user": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "parent_id": null,
    "created_at": "2026-12-24T15:00:00Z",
    "updated_at": "2026-12-24T15:00:00Z"
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## DELETE /api/{account}/linear/comments/{comment}

Deletes a comment. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `comment` | string | Comment ID (UUID) |

```bash
curl -s -X DELETE "https://your-domain.com/api/1/linear/comments/e5f6a7b8-0000-4000-8000-000000000005" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (204)

An empty body with status `204`.

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## GET /api/{account}/linear/labels

Returns issue labels. Cached for 15 minutes.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `team_id` | string | Optional. Only labels available to this team |
| `first` | integer | Page size. Default `50`, maximum `100` |
| `after` | string | Cursor from a previous `meta.next_cursor` |

```bash
curl -s "https://your-domain.com/api/1/linear/labels?team_id=b2c3d4e5-0000-4000-8000-000000000002" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": [
    {
      "id": "d4e5f6a7-0000-4000-8000-000000000004",
      "name": "bug",
      "color": "#eb5757",
      "team_id": "b2c3d4e5-0000-4000-8000-000000000002"
    }
  ],
  "meta": {
    "next_cursor": "eyJhZnRlciI6IjEyMyJ9",
    "has_next_page": true
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected |
| 502 | Upstream Linear API error |

---

## POST /api/{account}/linear/labels

Creates a label. Flushes cached label data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `name` | string | Required |
| `team_id` | string | Optional. Omit for a workspace label |
| `color` | string | Optional. Hex colour, e.g. `#eb5757` |

```bash
curl -s -X POST "https://your-domain.com/api/1/linear/labels" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{"name": "bug", "team_id": "b2c3d4e5-0000-4000-8000-000000000002", "color": "#eb5757"}'
```

### Success Response (201)

```json
{
  "data": {
    "id": "d4e5f6a7-0000-4000-8000-000000000004",
    "name": "bug",
    "color": "#eb5757",
    "team_id": "b2c3d4e5-0000-4000-8000-000000000002"
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected |
| 502 | Upstream Linear API error |

---

## POST /api/{account}/linear/issues/{identifier}/labels

Adds a label to an issue. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |
| `label_id` | string | Required. Label ID |

```bash
curl -s -X POST "https://your-domain.com/api/1/linear/issues/ENG-123/labels" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{"label_id": "d4e5f6a7-0000-4000-8000-000000000004"}'
```

### Success Response (200)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-123",
    "title": "Fix login redirect",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": null
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## DELETE /api/{account}/linear/issues/{identifier}/labels/{label}

Removes a label from an issue. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |
| `label` | string | Label ID (UUID) |

```bash
curl -s -X DELETE "https://your-domain.com/api/1/linear/issues/ENG-123/labels/d4e5f6a7-0000-4000-8000-000000000004" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-123",
    "title": "Fix login redirect",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": null
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## GET /api/{account}/linear/issues/{identifier}/children

Returns the sub-issues of an issue. Cached for 60 seconds.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |
| `first` | integer | Page size. Default `50`, maximum `100` |
| `after` | string | Cursor from a previous `meta.next_cursor` |

```bash
curl -s "https://your-domain.com/api/1/linear/issues/ENG-123/children" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": [
    {
      "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
      "identifier": "ENG-124",
      "number": 124,
      "title": "Add redirect test",
      "description": "Users land on a blank page after login.",
      "priority": 2,
      "priority_label": "High",
      "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
      "state": {
        "id": "a1b2c3d4-0000-4000-8000-000000000001",
        "name": "In Progress",
        "type": "started"
      },
      "team": {
        "id": "b2c3d4e5-0000-4000-8000-000000000002",
        "key": "ENG",
        "name": "Engineering"
      },
      "assignee": {
        "id": "c3d4e5f6-0000-4000-8000-000000000003",
        "name": "Chris Pitt"
      },
      "labels": [
        {
          "id": "d4e5f6a7-0000-4000-8000-000000000004",
          "name": "bug",
          "color": "#eb5757"
        }
      ],
      "created_at": "2026-12-20T09:00:00Z",
      "updated_at": "2026-12-24T14:30:00Z",
      "archived_at": null,
      "parent_id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10"
    }
  ],
  "meta": {
    "next_cursor": "eyJhZnRlciI6IjEyMyJ9",
    "has_next_page": true
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## POST /api/{account}/linear/issues/{identifier}/children

Creates a sub-issue in the parent's team. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |
| `title` | string | Required |
| `description` | string | Optional. Markdown |
| `assignee_id` | string | Optional |
| `priority` | integer | Optional. `0` to `4` |

```bash
curl -s -X POST "https://your-domain.com/api/1/linear/issues/ENG-123/children" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{"title": "Add redirect test"}'
```

### Success Response (201)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-124",
    "number": 124,
    "title": "Add redirect test",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": null,
    "parent_id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10"
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## PUT /api/{account}/linear/issues/{identifier}/parent

Sets the parent of an issue, replacing any existing parent. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |
| `parent_id` | string | Required. Parent issue ID |

```bash
curl -s -X PUT "https://your-domain.com/api/1/linear/issues/ENG-123/parent" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{"parent_id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10"}'
```

### Success Response (200)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-124",
    "number": 124,
    "title": "Add redirect test",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": null,
    "parent_id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10"
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## DELETE /api/{account}/linear/issues/{identifier}/parent

Detaches an issue from its parent. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |

```bash
curl -s -X DELETE "https://your-domain.com/api/1/linear/issues/ENG-123/parent" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": {
    "id": "3f1c2a9e-1b7d-4c55-9a0e-6d2f8b7c1a10",
    "identifier": "ENG-123",
    "title": "Fix login redirect",
    "description": "Users land on a blank page after login.",
    "priority": 2,
    "priority_label": "High",
    "url": "https://linear.app/acme/issue/ENG-123/fix-login-redirect",
    "state": {
      "id": "a1b2c3d4-0000-4000-8000-000000000001",
      "name": "In Progress",
      "type": "started"
    },
    "team": {
      "id": "b2c3d4e5-0000-4000-8000-000000000002",
      "key": "ENG",
      "name": "Engineering"
    },
    "assignee": {
      "id": "c3d4e5f6-0000-4000-8000-000000000003",
      "name": "Chris Pitt"
    },
    "labels": [
      {
        "id": "d4e5f6a7-0000-4000-8000-000000000004",
        "name": "bug",
        "color": "#eb5757"
      }
    ],
    "created_at": "2026-12-20T09:00:00Z",
    "updated_at": "2026-12-24T14:30:00Z",
    "archived_at": null,
    "parent_id": null
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## GET /api/{account}/linear/issues/{identifier}/attachments

Returns the attachments on an issue. Cached for 60 seconds.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |
| `first` | integer | Page size. Default `50`, maximum `100` |
| `after` | string | Cursor from a previous `meta.next_cursor` |

```bash
curl -s "https://your-domain.com/api/1/linear/issues/ENG-123/attachments" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": [
    {
      "id": "f6a7b8c9-0000-4000-8000-000000000006",
      "title": "Design spec",
      "url": "https://example.com/spec",
      "created_at": "2026-12-24T15:00:00Z"
    }
  ],
  "meta": {
    "next_cursor": "eyJhZnRlciI6IjEyMyJ9",
    "has_next_page": true
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## POST /api/{account}/linear/issues/{identifier}/attachments

Links a URL to an issue. Flushes cached issue data.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |
| `url` | string | Required. A valid URL |
| `title` | string | Required |

```bash
curl -s -X POST "https://your-domain.com/api/1/linear/issues/ENG-123/attachments" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json" \
  -H "Content-Type: application/json" \
  -d '{"url": "https://example.com/spec", "title": "Design spec"}'
```

### Success Response (201)

```json
{
  "data": {
    "id": "f6a7b8c9-0000-4000-8000-000000000006",
    "title": "Design spec",
    "url": "https://example.com/spec",
    "created_at": "2026-12-24T15:00:00Z"
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 422 | Validation failed |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |

---

## GET /api/{account}/linear/issues/{identifier}/history

Returns the change history of an issue, newest first. Cached for 60 seconds.

| Parameter | Type | Description |
|-----------|------|-------------|
| `account` | integer | Account ID |
| `identifier` | string | Issue identifier (e.g. `ENG-123`) or issue UUID |
| `first` | integer | Page size. Default `50`, maximum `100` |
| `after` | string | Cursor from a previous `meta.next_cursor` |

```bash
curl -s "https://your-domain.com/api/1/linear/issues/ENG-123/history" \
  -H "Authorization: Bearer YOUR_API_TOKEN" \
  -H "Accept: application/vnd.api+json"
```

### Success Response (200)

```json
{
  "data": [
    {
      "id": "a7b8c9d0-0000-4000-8000-000000000007",
      "created_at": "2026-12-24T14:30:00Z",
      "updated_at": "2026-12-24T14:30:00Z",
      "archived": false,
      "actor": {
        "id": "c3d4e5f6-0000-4000-8000-000000000003",
        "name": "Chris Pitt",
        "display_name": "chris",
        "email": "chris@example.com",
        "active": true
      },
      "from_state": {
        "id": "x",
        "name": "Todo",
        "type": "unstarted"
      },
      "to_state": {
        "id": "a1b2c3d4-0000-4000-8000-000000000001",
        "name": "In Progress",
        "type": "started"
      },
      "from_assignee": null,
      "to_assignee": null,
      "from_parent": null,
      "to_parent": null,
      "from_priority": null,
      "to_priority": null,
      "from_title": null,
      "to_title": null,
      "added_labels": [
        {
          "id": "d4e5f6a7-0000-4000-8000-000000000004",
          "name": "bug",
          "color": "#eb5757"
        }
      ],
      "removed_labels": []
    }
  ],
  "meta": {
    "next_cursor": "eyJhZnRlciI6IjEyMyJ9",
    "has_next_page": true
  }
}
```

### Error Responses

| Status | Reason |
|--------|--------|
| 401 | Unauthenticated |
| 404 | Account not found, Linear not connected, or the resource does not exist |
| 502 | Upstream Linear API error |
