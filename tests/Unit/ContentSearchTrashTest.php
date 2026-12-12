<?php

declare(strict_types=1);

/**
 * evo.content.search with deleted=true must lift SiteContent's SoftDeletes scope, which
 * otherwise adds `deleted = 0` to every query and makes `deleted = 1` match nothing.
 * The builder below records conditions and models that scope the way Evo applies it.
 */

namespace Illuminate\Database\Eloquent {
    if (!class_exists(Builder::class, false)) {
        class Builder
        {
            /** @var array<int, array{0: string, 1: string, 2: mixed}> */
            public array $wheres = [];

            public bool $softDeleteScope = true;

            public function select(mixed ...$columns): static
            {
                return $this;
            }

            public function where(mixed $column, mixed $operator = null, mixed $value = null): static
            {
                if ($column instanceof \Closure) {
                    return $this;
                }
                if (func_num_args() === 2) {
                    [$operator, $value] = ['=', $operator];
                }
                $this->wheres[] = [(string)$column, (string)$operator, $value];

                return $this;
            }

            public function onlyTrashed(): static
            {
                $this->softDeleteScope = false;
                $this->wheres[] = ['site_content.deleted', '!=', 0];

                return $this;
            }

            public function orderBy(string $column, string $direction = 'asc'): static
            {
                return $this;
            }

            public function limit(int $limit): static
            {
                return $this;
            }

            public function offset(int $offset): static
            {
                return $this;
            }

            /** @return array<int, array{0: string, 1: string, 2: mixed}> */
            public function get(): array
            {
                return $this->softDeleteScope
                    ? [...$this->wheres, ['site_content.deleted', '=', 0]]
                    : $this->wheres;
            }
        }
    }
}

namespace EvolutionCMS\Models {
    if (!class_exists(SiteContent::class, false)) {
        class SiteContent
        {
            public static function query(): \Illuminate\Database\Eloquent\Builder
            {
                return new \Illuminate\Database\Eloquent\Builder();
            }
        }
    }
}

namespace {
    use EvolutionCMS\eMCP\Contracts\ToolArguments\ContentSearchArgs;
    use EvolutionCMS\eMCP\Contracts\ToolArguments\PagingArgs;
    use EvolutionCMS\eMCP\Tools\Content\ContentSearchTool;

    require (getenv('EMCP_TEST_AUTOLOAD') ?: dirname(__DIR__, 2) . '/vendor/autoload.php');

    function assertTrue(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    /** @return array<int, array{0: string, 1: string, 2: mixed}> */
    function deletedConditions(?bool $deleted): array
    {
        $args = new ContentSearchArgs(
            new PagingArgs(10, 0), null, null, $deleted, null, null, null, [], [], [], [], null, null, null, null
        );
        $query = new ReflectionMethod(ContentSearchTool::class, 'queryStage');
        $conditions = $query->invoke(new ContentSearchTool(), ['args' => $args]);

        return array_values(array_filter(
            $conditions,
            static fn(array $where): bool => in_array($where[0], ['deleted', 'site_content.deleted'], true)
        ));
    }

    /** True when some row with the given deleted value satisfies every condition. */
    function matchesDeleted(array $conditions, int $value): bool
    {
        foreach ($conditions as [, $operator, $expected]) {
            $pass = match ($operator) {
                '=' => $value === (int)$expected,
                '!=' => $value !== (int)$expected,
                default => throw new RuntimeException("Unexpected operator {$operator}"),
            };
            if (!$pass) {
                return false;
            }
        }

        return true;
    }

    $trash = deletedConditions(true);
    assertTrue(matchesDeleted($trash, 1), 'deleted=true must match trashed documents');
    assertTrue(!matchesDeleted($trash, 0), 'deleted=true must not match live documents');

    foreach ([false, null] as $flag) {
        $live = deletedConditions($flag);
        assertTrue(matchesDeleted($live, 0), 'deleted=false/omitted must match live documents');
        assertTrue(!matchesDeleted($live, 1), 'deleted=false/omitted must not match trashed documents');
    }

    echo "Content search trash checks passed.\n";
}
