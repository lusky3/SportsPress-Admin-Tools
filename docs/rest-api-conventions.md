# REST API Conventions

This document codifies the response shape every plugin's REST endpoints share. The
React dashboard (`sportspress-league-manager/src/dashboard`) and any other client
that consumes these endpoints relies on these shapes — keep them consistent.

Namespaces in use:

- `splm/v1` — shared across `sportspress-league-manager`, `sportspress-events-manager`,
  and `sportspress-player-tools`. Path collisions are forbidden; see the existing
  module comments in `class-rest-api.php`.
- `spsg/v1` — `sportspress-schedule-generator`.
- `spet/v1` — `sportspress-etransfer-automation` (webhook only).
- `spss/v1` — `sportspress-score-sheets`: `/ingest`, `/twilio` and `/whatsapp` (HMAC-, Twilio- and WhatsApp-signed
  senders) plus the review-dashboard routes (`/sheets`, `/events`), gated by `manage_sportspress`.
- `spat/v1` — `sportspress-freescout-bridge`: the `freescout/*` routes, which authenticate in
  `SPFB_REST::guard()` (HMAC + timestamp window) rather than by cookie. The routes were served by
  `sportspress-admin-tools` up to 1.2.x; the namespace is kept so FreeScout needs no change.
- `sppa/v1` — `sportspress-player-app`: the player-scoped API behind the Player App ("My ARL", at `/my-arl/` by default). Every route
  requires a logged-in user, and cookie requests must send `X-WP-Nonce`; the `/ops/*` routes
  (and reopening a game) additionally require `manage_sportspress`, and the live-scorekeeping routes (`/keep/*`, the game log)
  require a timekeeper (`sppa_keep_time`, `edit_others_sp_events` or `manage_sportspress`). Lists use the wrapped shape below, writes return
  `{ "success": true, ... }`, and a full or closed spare call answers `409`. A logged-in user with no
  linked player gets `GET /me` with `"linked": false` (200), not an error.

## Response shapes

### Single resource

A `GET /thing/{id}` returns the resource directly as a JSON object:

```json
{ "id": 42, "name": "...", "...": "..." }
```

### List endpoint

A `GET /things` (no ID in the path, returns a collection) is **always** wrapped:

```json
{
  "data": [ { "id": 1, ... }, { "id": 2, ... } ],
  "total": 27,
  "page": 1,
  "total_pages": 1
}
```

Rules:

- `data` is the array of items (never `games`, `items`, `results`, or any other
  custom key — older bare-array and `{games, total}` shapes were standardized
  away during the 2026-05 audit).
- `total` is the total number of items across all pages.
- `page` is the 1-indexed current page.
- `total_pages` is `ceil( total / per_page )`. For non-paginated endpoints it
  equals `1` and `total === count(data)`.
- Endpoints that do not paginate still wrap (so the client never has to
  branch on shape).

PHP helper: `splm_rest_list_response( array $items, $total = null, $page = 1, $per_page = 0 )`
in `sportspress-league-manager/includes/class-rest-api.php` builds this shape.
Sibling plugins call it via `function_exists('splm_rest_list_response')`; when SPLM is not active they fall
back to the same shape inline.

### Aggregate / report resource

Endpoints that compute a single aggregate object (a health report, a season
summary, a team comparison) return the object directly — they are not lists.
Example: `GET /splm/v1/health` returns
`{ "teams_without_players": [...], "players_without_email": [...], ... }`.

### Write operations

Mutation endpoints (`POST`, `PUT`, `DELETE`) keep their existing shape:

```json
{ "success": true, "...": "..." }
```

Do not retrofit writes to the list shape.

### Errors

Errors are returned as a `WP_Error`, which WordPress serializes to:

```json
{ "code": "invalid_input", "message": "...", "data": { "status": 400 } }
```

Status codes:

| Code | Use                                              |
|------|--------------------------------------------------|
| 400  | Malformed input (missing field, bad type, etc.)  |
| 403  | Capability check denied                          |
| 404  | Resource not found                               |
| 409  | Conflict (lock contention, double-write, etc.)   |
| 413  | Payload too large (chunked import limits)        |
| 503  | Required dependency / module unavailable         |

## Client-side handling

`sportspress-league-manager/src/dashboard/lib/api.js` unwraps `.data` for every
list endpoint. Clients of those functions receive a plain array. Do not add
defensive `Array.isArray( data ) ? data : data?.foo` shims — if you find one,
the server is wrong. Fix the server.
