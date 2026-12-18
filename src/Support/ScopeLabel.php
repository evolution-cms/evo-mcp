<?php

declare(strict_types=1);

namespace EvolutionCMS\eMCP\Support;

use Stringable;

/**
 * A scope label translated when it is printed, not when it is registered. Resources are registered
 * while the providers boot, before eOAuth2Server switches to the manager's language for its pages.
 */
final class ScopeLabel implements Stringable
{
    public function __construct(private readonly string $scope)
    {
    }

    public function __toString(): string
    {
        return (string)__('eMCP::global.scopes.' . substr($this->scope, strlen('mcp:')));
    }
}
