# Installing Extras over the API

On Evo versions with the Store's system-task queue, send JSON-RPC requests to the authenticated MCP endpoint (by default `POST /mcp/content`). Use a token with `mcp:admin`. The token owner needs Evo's `exec_module` and `system_tasks.manage_packages` permissions to list, install and uninstall Extras.

Install and uninstall are disabled by default and refused with HTTP 403 `extras_mutations_disabled`. To enable install, set `security.enable_extras_mutations` and `security.enable_write_tools`, and give the token `mcp:write`. Uninstall also needs `security.enable_destructive_tools` and `mcp:destructive`. List and status depend only on the scope and permissions above.

| Method | Params | Result |
| --- | --- | --- |
| `admin/extras/list` | None | Composer names, available versions and installed versions from the Evo Extras catalog |
| `admin/extras/install` | `package` and optional exact catalog `version` | HTTP 202 and the queued task's `uuid`. Omitting `version` uses the catalog default. |
| `admin/extras/uninstall` | `package` | HTTP 202 and the queued task's `uuid`. Use the Composer name of an installed Extra from the catalog. |
| `admin/extras/status` | `uuid` | Status, step, progress, failure code and the 30 most recent task log entries, including Composer or Artisan diagnostics when available. Evo applies its system-task viewing permissions. |

```json
{"jsonrpc":"2.0","id":1,"method":"admin/extras/install","params":{"package":"vendor/package"}}
```

Use the Evo scheduler and system task worker to process the queue. The worker runs `package:installrequire`, `package:discover`, `vendor:publish` for the package's providers and applicable dependency providers, and `migrate --force`. Follow the Extra's documentation for configuration specific to that package. For a one-off worker run from `core`, use `php artisan system:task-worker --once`.

Uninstall uses Evo's Composer removal workflow and refreshes package discovery. Published assets and database data are managed separately by the Extra. Install and uninstall use the same lock in `core/storage` to serialize queue submissions. Share that directory across web workers serving the same Evo installation. An overlapping submission or an active exclusive Evo task returns HTTP 409.

On Evo versions with Composer rollback, a failed dependency update triggers restoration of the previous Composer manifest, lock file and dependencies. For failures during asset publishing or migrations, use the failing step and its log to diagnose the partial installation.

## Credentials for automated installation

Set `EMCP_EXTRAS_ENV_KEYS` in the worker's environment to the comma-separated variable names the Extra expects. Set `EMCP_EXTRAS_ENV_FILE` to an optional dotenv file readable by the worker. Nonempty process values take precedence. The worker stops before claiming a task if a selected value is missing. eMCP passes selected values to child processes through their environment. Through Evo's task diagnostics hook (`SystemTaskService::addDiagnosticsRedactor()`), it masks each value, as written and URL-encoded, before the task record, the task log, the Manager event log and the worker log receive it. On Evo versions without that hook, the worker refuses to start while `EMCP_EXTRAS_ENV_KEYS` is set. That stops every system task, including site updates from the manager. Update Evo with `php artisan make:site update` before setting the keys, or unset them for the update.

```bash
cd core
EMCP_EXTRAS_ENV_KEYS=AIMAGE_API_KEY \
EMCP_EXTRAS_ENV_FILE=/run/secrets/evo-extras.env \
php artisan system:task-worker --once
```

In the service or container that runs the Evo scheduler, configure the same environment variables and mount the dotenv file read-only. Evo also loads the site's own `core/custom/.env` or root `.env`. Use the site's runtime environment for credentials the Extra needs after installation. aIMage reads `AIMAGE_API_KEY`; Extras whose credential readers only use Manager settings need their own ENV support. Keep the values in deployment configuration or a secrets manager and send package names and versions through MCP. For Composer repository authentication, use Composer's `COMPOSER_AUTH` or its private `auth.json`.
