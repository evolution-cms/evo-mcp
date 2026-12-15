# Videos

These clips were recorded with Playwright in a real Evolution CMS 3.5.12 with eMCP installed. The MCP client in every clip is the official **MCP Inspector**, connected over Streamable HTTP with a personal access token. No AI client was involved. Every token on screen belongs to a throwaway local demo site and was deleted after recording. Click a clip for the MP4. The files live in [elcreator/videoassets](https://github.com/elcreator/videoassets/tree/main/evo-mcp); [COVERAGE.md](https://github.com/elcreator/videoassets/blob/main/evo-mcp/COVERAGE.md) maps every feature to a clip.

## MCP settings
**Tools → MCP settings** holds the site-wide switches: endpoints, token scopes, write/destructive/code tools, rate limiting, audit log and streaming. They are saved straight into `core/custom/config/cms/settings/eMCP.php`.

[![MCP settings](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/01-mcp-settings.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/01-mcp-settings.mp4)

## Personal access tokens
In **Tools → MCP tokens** a manager user creates a token with scopes and an expiry. The token is shown once, then only its prefix. The page also has ready-made snippets for `claude mcp add` and Codex.

[![Create a token](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/02-create-token.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/02-create-token.mp4)

## Connecting an MCP client
The Inspector connects to `POST /mcp/content` with the token in the `Authorization` header. `initialize` answers with "eMCP Content Server", protocol 2025-11-25 and 14 tools.

[![Inspector connect](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/03-inspector-connect.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/03-inspector-connect.mp4)

## tools/list
`tools/list` returns 14 tools, each with a description and a JSON input schema. Read tools are marked read-only.

[![tools/list](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/04-tools-list.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/04-tools-list.mp4)

## Reading content
This clip calls `evo.content.tree`, `evo.content.search` (structured filters, paginated) and `evo.content.get`.

[![Read content](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/05-read-content.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/05-read-content.mp4)

## TV-aware queries and tree navigation
`with_tvs` and `tv_filters` work on template variables. `evo.content.ancestors` and `evo.content.siblings` walk the tree.

[![TVs and navigation](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/06-read-tvs-navigation.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/06-read-tvs-navigation.mp4)

## Reading elements
`evo.elements.list` and `evo.elements.get` read chunks, snippets, templates, TVs and plugins, with the edit permissions checked.

[![Read elements](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/07-read-elements.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/07-read-elements.mp4)

## Users and other models
`evo.model.list` and `evo.model.get` read allowlisted models and return only allowlisted fields.

[![Users and models](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/08-read-users-models.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/08-read-users-models.mp4)

## Writing: update a document
With write tools on and the `mcp:write` scope, `evo.write.content.update` edits a post. The change then shows in the manager tree, in the document editor, as "Saved resource via MCP" in the Manager Actions log, and on the site.

[![Update a document](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/09-write-update.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/09-write-update.mp4)

## Writing: create and publish
`evo.write.content.create` adds an unpublished post and `evo.write.content.publish` puts it live in the Journal list.

[![Create and publish](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/10-write-create-publish.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/10-write-create-publish.mp4)

## Writing: elements and cache
`evo.write.elements.save` updates a chunk and `evo.write.cache.clear` refreshes the site cache. The new opening hours appear on every page.

[![Elements and cache](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/11-write-elements-cache.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/11-write-elements-cache.mp4)

## Scope enforcement
A token with only `mcp:read` cannot call tools. A token with `mcp:read` and `mcp:call` cannot use `evo.write.*`. Both get a 403 `scope_denied`.

[![Scope enforcement](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/12-scope-enforcement.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/12-scope-enforcement.mp4)

## Write tools switched off
With the site-wide switch off, write calls are refused with 403 `tool_denied`, whatever the token's scopes.

[![Write tools disabled](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/13-write-tools-disabled.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/13-write-tools-disabled.mp4)

## Revoking a token
A token revoked in the manager stops working at once: the next connection gets 401 `invalid_token`.

[![Revoke a token](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/14-revoke-token.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/14-revoke-token.mp4)

## MCP over the manager session
`POST /manager/emcp/content` works with the manager session, the CSRF token and the `emcp` permission, so no token is needed. A small demo module calls it here.

[![Manager session route](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/15-manager-session-route.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/15-manager-session-route.mp4)

## Token and server commands
This clip runs `emcp:token:create`, `emcp:token:list`, `emcp:token:revoke`, `emcp:list-servers` and the `emcp:test` smoke check.

[![Artisan token commands](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/16-artisan-token-commands.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/16-artisan-token-commands.mp4)

## A custom MCP server
Laravel MCP's generators scaffold a project tool and server, which are then registered in `core/custom/config/mcp.php` and checked with `emcp:test --server=harbor`. The clip also shows a bug: plain `php artisan` does not list the `make:mcp-*` commands on Evolution 3.5.

[![Scaffold a custom server](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/17-scaffold-custom-server.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/17-scaffold-custom-server.mp4)

## The custom tool in a client
The Inspector lists and calls `harbor.opening_hours` on the new `/mcp/harbor` endpoint, under the same token and scope rules.

[![Custom tool in the Inspector](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/18-custom-tool-in-inspector.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/18-custom-tool-in-inspector.mp4)

## Async dispatch through sTask
`POST /mcp/content/dispatch` answers 202 with a task id. Repeating the request with the same Idempotency-Key reuses that task, and the sTask worker runs the call in the background.

[![Async dispatch](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/19-async-dispatch.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/19-async-dispatch.mp4)

## Rate limit and audit log
After 30 calls in a minute the server answers 429. Each handled call is written to the audit log with user, method, status and trace id.

[![Rate limit and audit log](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/20-rate-limit-audit-log.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/20-rate-limit-audit-log.mp4)

## On a real shop

The [evo-shop-demo](https://github.com/elcreator/evo-shop-demo) stand runs eMCP in a small shop next to the other Evolution CMS commerce packages. Its full gallery is in [the stand's docs/videos.md](https://github.com/elcreator/evo-shop-demo/blob/main/docs/videos.md).

### The stack's tools
The shop manager's token: 78 tools of aFina, aDolibarr, aVoucher and the stack, the same actions as the module.

[![MCP tools](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-shop-demo/26-mcp-tools-list.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-shop-demo/26-mcp-tools-list.mp4)

### The manager's token cannot write
A write tool with the shop manager's token: HTTP 403 `scope_denied`, nothing changed.

[![Write denied](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-shop-demo/32-mcp-manager-write-denied.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-shop-demo/32-mcp-manager-write-denied.mp4)

### No secrets for agents
Even the admin agent sees `has_credentials: true`, never the keys.

[![No secrets](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-shop-demo/35-mcp-no-secrets.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-shop-demo/35-mcp-no-secrets.mp4)

### Destructive tools need their own scope
The admin token calls a destructive tool: refused, it lacks `mcp:destructive`.

[![Destructive gate](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-shop-demo/36-mcp-destructive-gate.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-shop-demo/36-mcp-destructive-gate.mp4)
