<?php

declare(strict_types=1);

namespace EvolutionCMS\eMCP\Middleware;

use Closure;
use EvolutionCMS\eMCP\Services\ExtrasAdmin;
use EvolutionCMS\eMCP\Services\OAuthBridge;
use EvolutionCMS\eMCP\Services\ScopePolicy;
use EvolutionCMS\eMCP\Support\JsonRpcPayload;
use EvolutionCMS\eMCP\Support\TransportError;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnsureMcpScopes
{
    public function __construct(
        private readonly ScopePolicy $scopePolicy
    ) {
    }

    public function handle(Request $request, Closure $next)
    {
        if ($this->authModeIsNone()) {
            return $next($request);
        }

        $oauth = $request->attributes->get('emcp.auth.mode') === 'oauth';
        if (!$oauth && !(bool)config('cms.settings.eMCP.auth.require_scopes', true)) {
            return $next($request);
        }

        if (!$this->hasAuthContext($request)) {
            return TransportError::response($request, 401, 'unauthenticated', 'Unauthenticated');
        }

        $serverHandle = trim((string)$request->route('server', ''));
        $method = $this->scopePolicy->resolveRequestedMethod($request);
        if ($method === null) {
            return $next($request);
        }

        $requiredScope = $this->scopePolicy->resolveRequiredScope(
            $serverHandle !== '' ? $serverHandle : null,
            $method
        );

        // Deny by default: unknown methods require admin scope unless explicitly mapped.
        $requiredScope = $requiredScope ?? 'mcp:admin';

        $toolName = JsonRpcPayload::toolName($request);
        $toolScopes = $toolName === null ? [] : $this->scopePolicy->resolveToolScopes($toolName, JsonRpcPayload::toolArguments($request));
        // ExtrasAdmin checks these again; asking for all of them now lets an OAuth client get them in one approval.
        // Tokens keep its answer, which lists them all, and its audit log.
        if ($oauth && ExtrasAdmin::handles($method)) {
            $toolScopes = [...$toolScopes, ...$this->scopePolicy->resolveExtrasScopes(substr($method, strlen('admin/extras/')))];
        }
        $missing = array_values(array_filter(array_unique([$requiredScope, ...$toolScopes]),
            fn(string $scope): bool => !$this->scopePolicy->requestHasScope($request, $scope)));
        if ($missing !== []) {
            return $this->denied($request, $missing, $oauth);
        }
        $request->attributes->set('emcp.required_scope', $requiredScope);

        return $next($request);
    }

    /**
     * @param  non-empty-array<int, string>  $missing
     */
    private function denied(Request $request, array $missing, bool $oauth): JsonResponse
    {
        $headers = $oauth ? OAuthBridge::insufficientScope($request, $missing) : [];

        return TransportError::response($request, 403, 'scope_denied', "Scope denied: this call requires the [{$missing[0]}] scope.", $headers);
    }

    private function hasAuthContext(Request $request): bool
    {
        if ($request->attributes->has('emcp.auth.user_id')) {
            return true;
        }

        if ($request->attributes->has('sapi.jwt.payload')) {
            return true;
        }

        if ($request->attributes->has('sapi.jwt.user_id')) {
            return true;
        }

        if ($request->attributes->has('sapi.jwt.sub')) {
            return true;
        }

        return false;
    }

    private function authModeIsNone(): bool
    {
        $mode = strtolower(trim((string)config('cms.settings.eMCP.auth.mode', 'sapi_jwt')));

        return $mode === 'none';
    }
}
