# OAuth sign-in for ChatGPT

Install and configure `evolution-cms/eopenauthserver` on the same Evo site to allow OAuth sign-in for the API endpoint. Register the MCP client's exact callback URL and provide the client credentials in its connection settings. Point the client at `https://your-site.example/mcp/content`. The user signs in to the Evo manager and approves the requested scopes before the client can call tools.

OAuth runs with the signed-in manager's existing eMCP permissions. Personal access tokens continue to work in `pat` mode. To permit OAuth writes, enable both `auth.oauth.allow_write` and `security.enable_write_tools` and grant the client `mcp:write` during approval.
