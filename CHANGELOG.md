# Changelog

## Unreleased — Toolset 2.0

- `emcp:test` lists tools as the first active administrator (`--user=<username>` for another manager). It used to run without a manager, so `--expect-tool` and the reusable Extra workflow could never find a tool that declares `RequiresPermission`.
- Write tools (`evo.write.*` and `WritesSite`) are left out of `tools/list` while **Allow write tools** is off, as destructive and code tools already were; they used to stay listed and answer `403 tool_denied`. Destructive and code tools are hidden with them. `emcp:test` requires the `evo.write.*` tools only while they are on, and the reusable Extra workflow turns the switches on. The **MCP settings** page says that switches do not change the scopes already granted.
- The **MCP tokens** page has ChatGPT's current steps for adding a server (Plugins → + → Add custom MCP server; no developer mode).
- Optional OAuth bearer authentication through `evolution-cms/eoauth2server`, next to personal access tokens in `pat` mode: calls run as the manager who approved the client. OAuth clients can be granted the same six scopes as tokens (`mcp:read` and `mcp:call` by default), and the **MCP settings** switches (write, destructive and code tools, Extras mutations) apply to both. A 401 advertises the protected resource metadata and every scope; a 403 names the granted scopes plus the missing ones, for Extras all that the operation needs at once. `auth.require_scopes = false` does not lift the scopes of an OAuth grant. With an eOAuth2Server that cannot let the manager choose permissions (no `ResourceRegistry::CHOOSES_SCOPES`), only `mcp:read` and `mcp:call` are offered. A site that ran eMCP and eOAuth2Server from their main branches before this could grant chats all six scopes: after updating eOAuth2Server, disconnect those chats on the MCP tokens page and connect them again, or they get the extra scopes back. Permission names on the approval page follow the manager's language.
- **Connected apps** on the MCP tokens page (with OAuth sign-in): list and disconnect your own approvals for MCP endpoints, create, list and delete client ID and secret pairs for chats that ask for them (shown once), and the endpoint address for ChatGPT, Claude and other chats, first on the page with a **Copy** button (the agent snippets, a new token and a client secret have one too). **MCP tokens** and **MCP settings** link to eOAuth2Server's **OAuth access** page, which links back to them. Links use the manager theme's accent colour. A trailing slash on the endpoint (`/mcp/content/`) is the same resource for OAuth. A client list that cannot be read says so instead of "No clients yet".
- The **MCP tokens** and **MCP settings** pages post to and redirect to the configured `route.manager_prefix`; their forms used to post to `emcp/` and fail with another prefix. A new token or client secret is shown only to the manager who created it, not to another manager who signs in to the same browser session first.
- `403 scope_denied` now names the missing scope (`Scope denied: this call requires the [mcp:code] scope.`), so a client can tell which scope its token lacks, e.g. for a snippet save that also needs `mcp:code`.
- Requires `laravel/mcp` ^1.2.1: every 0.5.x release is covered by security advisories (PKSA-dy2g-9q4m-kp74, PKSA-5q4v-xk3h-245g) that Composer blocks by default. eMCP now issues the `MCP-Session-Id` that laravel/mcp 1.x no longer sends on `initialize`. Clients send it back as before, and the per-client tool catalog is keyed on it.
- `evo.content.search` with `deleted: true` returned no items: `SiteContent`'s soft-delete scope still added `deleted = 0`. The search now lifts that scope and lists trashed documents.
- Canonical tools: consolidated navigation into tree and siblings, with 14 Evo tools in discovery.
- The **MCP settings** and **MCP tokens** pages read the theme the way the manager does: the `EVO_themeMode` cookie (with `MODX_themeMode` from Evolution before 3.5.5 as a fallback), then `manager_theme_mode`, then core's default `dark`. Since Evolution 3.6 the `dark` mode keeps pages light, so only `darkness` turns these pages dark there. Their links no longer use the browser's default blue, which was unreadable on the dark background.
- Published input and output schemas now describe supported filters, TV projection and result envelopes.
- `evo.write.elements.save` for a chunk writes its file under `views/chunks/` (Evolution 3.5.8+ `ChunkFileStore`) before the row, as the manager does. Before, the save changed only `site_htmlsnippets.snippet` and answered `updated` while the site kept rendering the file. A rename moves the file; a file that renders but cannot be written, a new chunk whose existing file holds other code, and a name that differs from another chunk's only by case are refused before anything is saved.
- Document updates are atomic with TVs and explicitly enforce publication permissions.
- `evo.write.content.update` on sites with sLang also updates the default language's existing `s_lang_content` row (pagetitle, longtitle, description, introtext, content, menutitle) and its existing `s_lang_tmplvar_contentvalues` rows for the TVs it sets, in the same transaction. sLang renders every language from these rows, so an MCP edit of a translated page did not show before. Other languages keep their text, and no sLang row is created.

## [Unreleased]
### Added
- Personal access tokens (`auth.mode = pat`, now the default): `emcp_tokens` table, `Authorization: Bearer emcp_...` endpoint at `/{api_prefix}/{server}` without sApi, self-service **Tools → MCP tokens** manager page, `emcp:token:create|list|revoke` commands.
- API requests now impersonate the token/JWT owner (`ImpersonateManagerUser`): `evo()->isLoggedIn('mgr')`, `hasPermission()`, document groups and locks reflect that user; the `emcp` permission is required in API mode too.
- Content read tools respect document groups (`use_udperms`) and `view_unpublished`; model catalog reads require the permission of the matching manager screen.
- `evo.elements.list|get` and write tools `evo.write.content.update|create|publish`, `evo.write.elements.save`, `evo.write.cache.clear` (behind `security.enable_write_tools` and the `mcp:write` scope).
- `docker/` compose setup with a preinstalled site and smoke test.
- `core/custom/config/cms/settings/eMCP.php` is published automatically on first boot when missing (plain `composer require` never runs `vendor:publish`).
- **Tools → MCP settings** manager page (`{manager_url}/emcp/settings`, `settings` permission): checkboxes for the boolean switches, saved into that file with its comments kept.
- Extension tool contract (DOCS 7.0.1): `RequiresPermission` (checked centrally on every transport, `403 permission_denied`, tool hidden from `tools/list` without it), `DestructiveSite` (behind `security.enable_destructive_tools` and the new `mcp:destructive` scope, marked in the audit log), `Support\ToolError` for structured `{ok:false, error, message}` results, and `readOnlyHint` / `destructiveHint` annotations derived from the markers.
- `tools/list` leaves out tools matched by `deny_tools`.
- Backend code gate: `ExecutesCode` marker, `security.enable_code_tools` (off by default) and the `mcp:code` scope. `evo.write.elements.save` for snippets, plugins and TVs with `@EVAL` / `@SELECT` / `@INCLUDE` bindings, and document TV values with code bindings, now need them plus a `save_snippet` / `save_plugin` / `save_module` permission (Evo's `BackendCodePermissions`), even when the user has `save_template` or `save_document`.
### Changed
- `seiger/sapi` and `seiger/stask` have version constraints (`^1.0`, `^1.0.10 || ^2.0`) instead of `*`; `composer validate --strict` passes without warnings again.
- `ToolRegistry` follows SPEC 6.4/6.5: contributed tools in `evo.*`, with a duplicate name, or not a `Tool` are rejected (throws in debug mode, logged otherwise).
- The JSON-RPC body is decoded once per request and shared by the scope and rate-limit middleware.
- `destructiveHint` is `true` for `evo.write.content.update` and `evo.write.elements.save` (they overwrite without a revision); `WritesSite` tools no longer get `destructiveHint: false` they did not declare.
### Fixed
- A contributed tool without `#[Name]` was invisible to the write gates: it was served under its class-derived name while the policy layer looked only at the attribute. The registry now resolves names the way Laravel MCP does and rejects tools it cannot name.
- `evo.model.list|get` for `User`, `UserRole` and `Permissions` selected columns that do not exist in Evolution CMS 3.x (`isfrontend`, `frames`, ...) and failed with an SQL error; allowlists now match the 3.x schema.


All notable changes to this project will be documented in this file.

## [Unreleased]
- Added Gate C baseline async dispatch implementation (`/dispatch`, worker, idempotency, failover).
- Added minimal security hardening baseline (security policy, redactor, audit logger).
- Added governance guard tests and golden fixtures bound to `toolsetVersion`.
