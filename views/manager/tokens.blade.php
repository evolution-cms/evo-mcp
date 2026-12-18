<!DOCTYPE html>
<html lang="en" class="{{ $darkTheme ? 'dark' : '' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>MCP access tokens</title>
<style>
    :root { --bg:#f5f6f8; --card:#fff; --text:#1f2937; --muted:#6b7280; --line:#e5e7eb; --accent:#2563eb; --accent-text:#fff; --ok-bg:#ecfdf5; --ok-text:#065f46; --err-bg:#fef2f2; --err-text:#991b1b; --code-bg:#f3f4f6; --danger:#b91c1c; --link:oklch(62.5% 0.174 249); }
    html.dark { --bg:#1b1f27; --card:#232833; --text:#e5e7eb; --muted:#9ca3af; --line:#374151; --accent:#3b82f6; --ok-bg:#064e3b; --ok-text:#d1fae5; --err-bg:#7f1d1d; --err-text:#fee2e2; --code-bg:#111827; --danger:#f87171; --link:oklch(62.5% 0.174 249); }
    * { box-sizing:border-box; }
    a { color:var(--link); }
    body { margin:0; padding:20px; background:var(--bg); color:var(--text); font:14px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif; }
    h1 { font-size:20px; margin:0 0 4px; }
    h2 { font-size:15px; margin:0 0 12px; }
    p { margin:0 0 10px; }
    .muted { color:var(--muted); }
    .grid { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.4fr); gap:18px; margin-top:18px; }
    @media (max-width:900px) { .grid { grid-template-columns:1fr; } }
    .card { background:var(--card); border:1px solid var(--line); border-radius:10px; padding:18px; }
    .notice { border-radius:8px; padding:10px 12px; margin-top:14px; }
    .notice.ok { background:var(--ok-bg); color:var(--ok-text); }
    .notice.err { background:var(--err-bg); color:var(--err-text); }
    code, .token { font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace; font-size:13px; }
    .token { display:block; background:var(--code-bg); border:1px solid var(--line); border-radius:6px; padding:10px; word-break:break-all; margin-top:8px; user-select:all; }
    label { display:block; font-weight:600; margin:12px 0 4px; }
    input[type=text], select { width:100%; padding:8px 10px; border:1px solid var(--line); border-radius:6px; background:var(--card); color:var(--text); }
    .scopes label { font-weight:400; margin:4px 0; display:flex; gap:8px; align-items:baseline; }
    .btn { display:inline-block; border:0; border-radius:6px; padding:8px 14px; font-weight:600; cursor:pointer; background:var(--accent); color:var(--accent-text); margin-top:14px; }
    .btn.link { background:transparent; color:var(--danger); padding:0; margin:0; font-weight:500; }
    table { width:100%; border-collapse:collapse; }
    th, td { text-align:left; padding:8px 6px; border-bottom:1px solid var(--line); vertical-align:top; }
    th { font-size:12px; text-transform:uppercase; letter-spacing:.04em; color:var(--muted); }
    .pill { display:inline-block; border:1px solid var(--line); border-radius:999px; padding:1px 8px; font-size:12px; margin:0 4px 4px 0; }
    .revoked { opacity:.55; }
    .copyable [data-copy-source] { cursor:copy; }
    .btn.copy { margin-top:6px; padding:4px 12px; font-weight:500; }
    .top-links { float:right; display:flex; gap:14px; }
    pre { background:var(--code-bg); border:1px solid var(--line); border-radius:6px; padding:10px; overflow:auto; font-size:12px; }
</style>
</head>
<body>
@if ($settingsUrl !== '' || $accessUrl !== '')
    <nav class="top-links">
        @if ($accessUrl !== '')
            <a href="{{ $accessUrl }}">{{ __('eMCP::global.connections.access_link') }}</a>
        @endif
        @if ($settingsUrl !== '')
            <a href="{{ $settingsUrl }}">{{ __('eMCP::global.menu_settings') }}</a>
        @endif
    </nav>
@endif
<h1>MCP access tokens</h1>
<p class="muted">Tokens let an AI agent (Claude Code, Codex, ...) act on this site <strong>as you</strong>, limited to your role, your document groups and the scopes you pick here. Revoke a token the moment you stop using it.</p>

@if ($error !== '')
    <div class="notice err">{{ $error }}</div>
@endif
@if ($message !== '')
    <div class="notice ok">
        {{ $message }}
        @if ($plaintext !== '')
            <div class="copyable"><span class="token" data-copy-source>{{ $plaintext }}</span> <button type="button" class="btn copy" data-copied="{{ __('eMCP::global.copied') }}">{{ __('eMCP::global.copy') }}</button></div>
        @endif
    </div>
@endif

@if ($authMode !== 'pat')
    <div class="notice err">The API is currently configured for <code>auth.mode = {{ $authMode }}</code>. Set <code>auth.mode</code> to <code>pat</code> in <code>core/custom/config/cms/settings/eMCP.php</code> for these tokens to be accepted.</div>
@endif

@if ($chatAddresses !== [])
<section class="card" style="margin-top:18px">
    <h2>{{ __('eMCP::global.connections.agent_title') }}</h2>
    <p class="muted">{{ __('eMCP::global.connections.agent_hint') }}</p>
    @foreach ($chatAddresses as $address => $name)
        <div class="copyable"><span class="token" data-copy-source title="{{ $name }}">{{ $address }}</span> <button type="button" class="btn copy" data-copied="{{ __('eMCP::global.copied') }}">{{ __('eMCP::global.copy') }}</button></div>
    @endforeach
</section>
@endif

<div class="grid">
    <section class="card">
        <h2>Create a token</h2>
        <form method="post" action="{{ $createUrl }}">
            {!! csrf_field() !!}
            <label for="emcp-name">Name</label>
            <input type="text" id="emcp-name" name="name" maxlength="100" placeholder="e.g. Claude Code on my laptop" required>

            <label>Scopes</label>
            <div class="scopes">
                @foreach ($scopes as $scope => $label)
                    <label>
                        <input type="checkbox" name="scopes[]" value="{{ $scope }}" {{ in_array($scope, $defaultScopes, true) ? 'checked' : '' }}>
                        <span><code>{{ $scope }}</code> — {{ $label }}</span>
                    </label>
                @endforeach
            </div>

            <label for="emcp-expires">Expires</label>
            <select id="emcp-expires" name="expires">
                @foreach ($expiryChoices as $choice)
                    <option value="{{ $choice }}" {{ $choice === '90' ? 'selected' : '' }}>{{ $choice === 'never' ? 'Never' : 'In ' . $choice . ' days' }}</option>
                @endforeach
            </select>

            <button class="btn" type="submit">Create token</button>
        </form>
    </section>

    <section class="card">
        <h2>Your tokens</h2>
        @if ($tokens->isEmpty())
            <p class="muted">No tokens yet.</p>
        @else
            <table>
                <thead>
                <tr><th>Name</th><th>Prefix</th><th>Scopes</th><th>Last used</th><th>Expires</th><th></th></tr>
                </thead>
                <tbody>
                @foreach ($tokens as $token)
                    <tr class="{{ $token->isUsable() ? '' : 'revoked' }}">
                        <td>{{ $token->name }}</td>
                        <td><code>{{ $token->token_prefix }}…</code></td>
                        <td>@foreach ($token->scopeList() as $scope)<span class="pill">{{ $scope }}</span>@endforeach</td>
                        <td>{{ $token->last_used_at ? $token->last_used_at->diffForHumans() : 'never' }}</td>
                        <td>
                            @if ($token->isRevoked()) revoked
                            @elseif ($token->expires_at === null) never
                            @elseif ($token->isExpired()) expired
                            @else {{ $token->expires_at->toDateString() }}
                            @endif
                        </td>
                        <td>
                            @if ($token->isUsable())
                                <form method="post" action="{{ $revokeBaseUrl }}/{{ $token->id }}/revoke" onsubmit="return confirm('Revoke this token?');">
                                    {!! csrf_field() !!}
                                    <button class="btn link" type="submit">Revoke</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        @endif

        <h2 style="margin-top:22px">Connect an agent</h2>
        <p class="muted">Endpoint: <code>{{ $endpointUrl }}</code></p>
        <p class="muted" style="margin-top:14px">Claude Code:</p>
        <div class="copyable">
<pre data-copy-source>claude mcp add --transport http --scope user {{ $connectionName }} {{ $endpointUrl }} \
  --header "Authorization: Bearer &lt;token&gt;"</pre>
            <button type="button" class="btn copy" data-copied="{{ __('eMCP::global.copied') }}">{{ __('eMCP::global.copy') }}</button>
        </div>
        <p class="muted">Codex (<code>~/.codex/config.toml</code>):</p>
        <div class="copyable">
<pre data-copy-source>[mcp_servers.{{ $connectionName }}]
url = "{{ $endpointUrl }}"
bearer_token_env_var = "{{ $tokenEnvVar }}"</pre>
            <button type="button" class="btn copy" data-copied="{{ __('eMCP::global.copied') }}">{{ __('eMCP::global.copy') }}</button>
        </div>
    </section>
</div>

@if ($oauth)
<section class="card" style="margin-top:18px">
    <h2>{{ __('eMCP::global.connections.title') }}</h2>
    <p class="muted">{{ __('eMCP::global.connections.intro') }}</p>
    @if ($connections === null)
        <div class="notice err">{{ __('eMCP::global.connections.errors.unavailable') }}</div>
    @elseif ($connections === [])
        <p class="muted">{{ __('eMCP::global.connections.none') }}</p>
    @else
        <table>
            <thead>
            <tr><th>{{ __('eMCP::global.connections.app') }}</th><th>{{ __('eMCP::global.connections.host') }}</th><th>{{ __('eMCP::global.connections.scopes') }}</th><th>{{ __('eMCP::global.connections.connected') }}</th><th>{{ __('eMCP::global.connections.used') }}</th><th></th></tr>
            </thead>
            <tbody>
            @foreach ($connections as $connection)
                <tr>
                    <td>{{ $connection['app_name'] }}</td>
                    <td>{{ $connection['host'] }}</td>
                    <td>@foreach ($connection['scopes'] as $scope)<span class="pill">{{ $scope }}</span>@endforeach</td>
                    <td>{{ date('Y-m-d H:i', (int)$connection['connected_at']) }}</td>
                    <td>{{ $connection['last_used_at'] ? date('Y-m-d H:i', (int)$connection['last_used_at']) : __('eMCP::global.connections.never') }}</td>
                    <td>
                        <form method="post" action="{{ $revokeBaseUrl }}/connections/{{ $connection['family'] }}/revoke" onsubmit="return confirm({{ json_encode(__('eMCP::global.connections.confirm')) }});">
                            {!! csrf_field() !!}
                            <button class="btn link" type="submit">{{ __('eMCP::global.connections.disconnect') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif

    <h2 style="margin-top:22px">{{ __('eMCP::global.connections.client_title') }}</h2>
    <p class="muted">{{ __('eMCP::global.connections.client_intro') }}</p>
    @if ($newClient['id'] !== '')
        <div class="notice ok">
            {{ __('eMCP::global.connections.client_id') }}: <div class="copyable"><span class="token" data-copy-source>{{ $newClient['id'] }}</span> <button type="button" class="btn copy" data-copied="{{ __('eMCP::global.copied') }}">{{ __('eMCP::global.copy') }}</button></div>
            {{ __('eMCP::global.connections.client_secret') }}: <div class="copyable"><span class="token" data-copy-source>{{ $newClient['secret'] }}</span> <button type="button" class="btn copy" data-copied="{{ __('eMCP::global.copied') }}">{{ __('eMCP::global.copy') }}</button></div>
        </div>
    @endif
    @if ($manualApps !== [])
        <form method="post" action="{{ $revokeBaseUrl }}/clients">
            {!! csrf_field() !!}
            <label for="emcp-client-app">{{ __('eMCP::global.connections.client_app') }}</label>
            <select id="emcp-client-app" name="app">
                @foreach ($manualApps as $app)
                    <option value="{{ $app['key'] }}">{{ $app['name'] }}</option>
                @endforeach
            </select>
            <label for="emcp-client-callback">{{ __('eMCP::global.connections.client_callback') }}</label>
            <input type="text" id="emcp-client-callback" name="callback" maxlength="2000" placeholder="https://">
            <p class="muted">{{ __('eMCP::global.connections.client_callback_hint') }}</p>
            <label for="emcp-client-name">{{ __('eMCP::global.connections.client_name') }}</label>
            <input type="text" id="emcp-client-name" name="name" maxlength="100">
            <button class="btn" type="submit">{{ __('eMCP::global.connections.client_create') }}</button>
        </form>
    @endif
    @if ($manualClients === null)
        <div class="notice err" style="margin-top:14px">{{ __('eMCP::global.connections.client_list_unavailable') }}</div>
    @elseif ($manualClients === [])
        <p class="muted" style="margin-top:14px">{{ __('eMCP::global.connections.client_none') }}</p>
    @else
        <table style="margin-top:14px">
            <thead>
            <tr><th>{{ __('eMCP::global.connections.client_id') }}</th><th>{{ __('eMCP::global.connections.app') }}</th><th>{{ __('eMCP::global.connections.client_name') }}</th><th>{{ __('eMCP::global.connections.used') }}</th><th></th></tr>
            </thead>
            <tbody>
            @foreach ($manualClients as $client)
                <tr>
                    <td><code>{{ $client['client_id'] }}</code></td>
                    <td>{{ $client['app_name'] }}</td>
                    <td>{{ $client['name'] }}</td>
                    <td>{{ $client['last_used_at'] ? date('Y-m-d H:i', (int)$client['last_used_at']) : __('eMCP::global.connections.never') }}</td>
                    <td>
                        <form method="post" action="{{ $revokeBaseUrl }}/clients/delete" onsubmit="return confirm({{ json_encode(__('eMCP::global.connections.client_delete_confirm')) }});">
                            {!! csrf_field() !!}
                            <input type="hidden" name="client_id" value="{{ $client['client_id'] }}">
                            <button class="btn link" type="submit">{{ __('eMCP::global.connections.client_delete') }}</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</section>
@endif
<script>
    document.addEventListener('click', async event => {
        const box = event.target.closest('.copyable');
        if (!box || !event.target.closest('button.copy, [data-copy-source]')) {
            return;
        }
        const source = box.querySelector('[data-copy-source]');
        const button = box.querySelector('button.copy');
        try {
            await navigator.clipboard.writeText(source.textContent.trim().replace(/\r\n?/g, '\n'));
        } catch {
            // No clipboard access (plain http): select the text for Ctrl+C.
            getSelection().selectAllChildren(source);
            return;
        }
        const label = button.dataset.label ??= button.textContent;
        button.textContent = button.dataset.copied;
        clearTimeout(button.reset);
        button.reset = setTimeout(() => button.textContent = label, 2000);
    });
</script>
</body>
</html>
