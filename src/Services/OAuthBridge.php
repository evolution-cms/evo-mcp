<?php

declare(strict_types=1);

namespace EvolutionCMS\eMCP\Services;

use EvolutionCMS\eOpenAuthServer\ClientRegistry;
use EvolutionCMS\eOpenAuthServer\Credentials;
use EvolutionCMS\eOpenAuthServer\Issuer;
use EvolutionCMS\eOpenAuthServer\ResourceRegistry;
use EvolutionCMS\Models\User;
use Illuminate\Http\Request;

final class OAuthBridge
{
    public static function register(ServerRegistry $servers): void
    {
        if (!self::enabled()) {
            return;
        }

        $registry = app(ResourceRegistry::class);
        $scopes = TokenService::scopeLabels();
        foreach ($servers->allEnabled() as $server) {
            if ($server['transport'] === 'web' && preg_match('~^[A-Za-z0-9_-]+$~D', $server['handle'])) {
                $handle = $server['handle'];
                $registry->register(self::path($handle), 'Evolution CMS MCP · ' . $handle, $scopes, TokenService::DEFAULT_SCOPES,
                    static fn(int $userId): array => self::mayUse($userId, $handle) ? array_keys($scopes) : []);
            }
        }
    }

    public static function authenticate(Request $request, string $token): bool
    {
        $resource = self::resource($request);
        if ($resource === null) {
            return false;
        }
        [$origin, $path, $registration] = $resource;
        $credential = app(Credentials::class)->access($token, $origin . $path);
        if ($credential === null || app(ClientRegistry::class)->find($credential->client_id) === null) {
            return false;
        }
        $userId = (int)$credential->user_id;
        // Unknown names are dropped first: normalizeScopes() throws on them.
        $granted = array_intersect(explode(' ', $credential->scopes), TokenService::KNOWN_SCOPES);
        $scopes = array_values(array_intersect(
            app(TokenService::class)->normalizeScopes($granted), ($registration['allowedScopes'])($userId),
        ));
        if ($scopes === []) {
            return false;
        }

        $request->attributes->set('emcp.auth.mode', 'oauth');
        $request->attributes->set('emcp.auth.token_id', 'oauth:' . $credential->digest);
        $request->attributes->set('emcp.auth.user_id', $userId);
        $request->attributes->set('emcp.auth.scopes', $scopes);

        return true;
    }

    /** Challenge for a 401: names every scope of the resource. */
    public static function headers(Request $request, ?string $error = null): array
    {
        $resource = self::resource($request);

        return $resource === null ? [] : self::challenge($resource, array_keys($resource[2]['scopes']), $error);
    }

    /**
     * Challenge for a 403 to an OAuth client: the granted scopes plus the missing ones, since a
     * client replaces its grant with what it asks for next. Empty when a missing scope is not
     * registered (a renamed one), as asking again could not help.
     *
     * @param  array<int, string>  $missing
     */
    public static function insufficientScope(Request $request, array $missing): array
    {
        $resource = self::resource($request);
        if ($resource === null) {
            return [];
        }
        $registered = array_keys($resource[2]['scopes']);
        if (array_diff($missing, $registered) !== []) {
            return [];
        }
        $granted = array_intersect((array)$request->attributes->get('emcp.auth.scopes', []), $registered);

        return self::challenge($resource, array_unique([...$granted, ...$missing]), 'insufficient_scope');
    }

    private static function challenge(array $resource, array $scopes, ?string $error): array
    {
        [$origin, $path] = $resource;
        $metadata = $origin . '/.well-known/oauth-protected-resource' . $path;
        $challenge = 'Bearer resource_metadata="' . $metadata . '", scope="' . implode(' ', $scopes) . '"';
        if ($error !== null) {
            $challenge .= ', error="' . $error . '"';
        }

        return ['WWW-Authenticate' => $challenge, 'Access-Control-Expose-Headers' => 'WWW-Authenticate'];
    }

    private static function mayUse(int $userId, string $handle): bool
    {
        $user = User::query()->with('attributes')->find($userId);
        $identity = app(ManagerIdentity::class);
        if ($user === null || $identity->refusalReason($user) !== null || !app(SecurityPolicy::class)->isServerAllowed($handle)) {
            return false;
        }

        return $identity->runAs($user, static fn(): bool => (bool)evo()->hasPermission(
            (string)config('cms.settings.eMCP.acl.permission', 'emcp'), 'mgr',
        ));
    }

    private static function enabled(): bool
    {
        return config('cms.settings.eMCP.enable', true) && config('cms.settings.eMCP.mode.api', true)
            && strtolower(trim((string)config('cms.settings.eMCP.auth.mode', 'pat'))) === 'pat'
            && config('cms.settings.eMCP.auth.oauth.enabled', true)
            && class_exists(ResourceRegistry::class) && app()->bound(ResourceRegistry::class);
    }

    private static function resource(Request $request): ?array
    {
        if (!self::enabled()) {
            return null;
        }
        $issuer = app(Issuer::class);
        if (!$issuer->matches($request)) {
            return null;
        }
        $path = self::path((string)$request->route('server', ''));
        $registration = app(ResourceRegistry::class)->find($path);

        return $registration === null || $request->getPathInfo() !== $path ? null : [$issuer->origin(), $path, $registration];
    }

    private static function path(string $handle): string
    {
        return '/' . trim((string)config('cms.settings.eMCP.route.api_prefix', 'mcp'), '/') . '/' . $handle;
    }
}
