# Commands

## Artisan Commands
From Laravel MCP (available via eMCP adapter):

```bash
php artisan make:mcp-server ContentServer
php artisan make:mcp-tool ListResourcesTool
php artisan make:mcp-resource DocsResource
php artisan make:mcp-prompt SummaryPrompt
php artisan mcp:start content-local
```

For `mcp:start content-local`, first enable `content-local` in `core/custom/config/mcp.php` and disable conflicting server entries if they expose identical tool names.

[![Token and server commands](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/16-artisan-token-commands.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/16-artisan-token-commands.mp4)

[![Scaffolding a custom MCP server](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/17-scaffold-custom-server.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/17-scaffold-custom-server.mp4)

### Third-party servers

Register project-specific tools on a separate `Laravel\Mcp\Server` class and add
that class as its own entry in `core/custom/config/mcp.php`. Third-party tool
names must not use the reserved `evo.*` namespace. Do not subclass the package
`ContentServer` only to append project tools, because the inherited `evo.*`
toolset is package-owned and the registry will reject that external server.

`php artisan emcp:test --server=<handle>` runs generic `initialize` and
`tools/list` checks for third-party servers. When the selected class is the
canonical eMCP `ContentServer`, it also verifies the required Evolution toolset.
Add `--expect-tool=<name>` (repeatable) to fail when a tool an Extra contributes
is missing; [EXTRA_CI.md](../EXTRA_CI.md) wires this into a reusable workflow.
Tools are listed as the first active administrator, so those that declare
`RequiresPermission` are included; `--user=<username>` lists them as another manager.
Use `php artisan emcp:list-servers` to see both accepted servers and concrete
reasons why configured entries were rejected.

eMCP operational commands:
- `php artisan emcp:test`
- `php artisan emcp:list-servers`
- `php artisan emcp:sync-workers`
- `composer run governance:update-lock`
- `composer run ci:check`
- `composer run benchmark:run`
- `composer run benchmark:leaderboard`
- `composer run test:integration:clean-install`

[![The custom tool in an MCP client](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/18-custom-tool-in-inspector.webp)](https://raw.githubusercontent.com/elcreator/videoassets/main/evo-mcp/18-custom-tool-in-inspector.mp4)
