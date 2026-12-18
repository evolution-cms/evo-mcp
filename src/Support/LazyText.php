<?php

declare(strict_types=1);

namespace EvolutionCMS\eMCP\Support;

use Closure;
use Stringable;

/** Text worked out when it is printed: a label in the manager's language, a URL once the config is final. */
final class LazyText implements Stringable
{
    public function __construct(private readonly Closure $text)
    {
    }

    public function __toString(): string
    {
        return (string)($this->text)();
    }
}
