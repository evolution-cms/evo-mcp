<?php

declare(strict_types=1);

namespace Illuminate\Console {
    if (!class_exists(Command::class, false)) {
        /**
         * Minimal console command surface required to load the smoke-test command.
         */
        abstract class Command
        {
            public const SUCCESS = 0;
            public const FAILURE = 1;
        }
    }
}

namespace EvolutionCMS\Models {
    /** One manager account, and its own query builder. */
    final class User
    {
        /** @var array<int, User> */
        public static array $users = [];

        public object $attributes;

        public function __construct(public string $username = '', int $role = 0, int $blocked = 0)
        {
            $this->attributes = (object)['role' => $role, 'blocked' => $blocked];
        }

        public static function query(): object
        {
            return new class (self::$users) {
                public function __construct(private array $users) {}
                public function with(string $relation): self { return $this; }
                public function orderBy(string $column): self { return $this; }
                public function get(): array { return array_values($this->users); }

                public function where(string $column, mixed $value): self
                {
                    $this->users = array_filter($this->users, static fn(User $u): bool => ($u->$column ?? $u->attributes->$column) === $value);

                    return $this;
                }

                public function whereHas(string $relation, callable $scope): self
                {
                    $scope($this);

                    return $this;
                }
            };
        }
    }
}

namespace EvolutionCMS\eMCP\Services {
    use EvolutionCMS\Models\User;

    final class ManagerIdentity
    {
        public function refusalReason(User $user): ?string
        {
            return $user->attributes->blocked === 1 ? 'user_blocked' : null;
        }

        public function runAs(User $user, callable $callback): mixed
        {
            $_SESSION['mgrRole'] = $user->attributes->role;

            try {
                return $callback();
            } finally {
                unset($_SESSION['mgrRole']);
            }
        }
    }

    /** Records which role the checks ran with, and has no server to go on with. */
    final class ServerRegistry
    {
        public static ?int $seenRole = null;

        public function allEnabled(): array
        {
            self::$seenRole = (int)($_SESSION['mgrRole'] ?? 0);

            return [];
        }

        public function diagnostics(): array
        {
            return [];
        }
    }
}

namespace {
    use EvolutionCMS\eMCP\Console\Commands\eMcpTestCommand;
    use EvolutionCMS\eMCP\Servers\ContentServer;
    use EvolutionCMS\eMCP\Services\ManagerIdentity;
    use EvolutionCMS\eMCP\Services\ServerRegistry;
    use EvolutionCMS\Models\User;

    /**
     * Fail the standalone regression test when a smoke-test requirement changes.
     */
    function assertRequirement(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException($message);
        }
    }

    require_once __DIR__ . '/../../src/Console/Commands/eMcpTestCommand.php';

    $command = new eMcpTestCommand();
    $method = new ReflectionMethod($command, 'requiredToolsForServer');

    /** @var array<int, string> $coreRequirements */
    $coreRequirements = $method->invoke($command, ContentServer::class);
    /** @var array<int, string> $extensionRequirements */
    $extensionRequirements = $method->invoke($command, 'Vendor\\Project\\PingServer');

    assertRequirement(
        in_array('evo.content.search', $coreRequirements, true),
        'Canonical ContentServer must retain Evolution toolset assertions'
    );
    assertRequirement(
        in_array('evo.model.get', $coreRequirements, true),
        'Canonical ContentServer must retain model tool assertions'
    );
    assertRequirement(
        $extensionRequirements === [],
        'Third-party servers must only receive generic initialize/tools:list checks'
    );

    /** @var array<int, string> $expectedExtension */
    $expectedExtension = $method->invoke($command, 'Vendor\Project\PingServer', ['amount.mounts', ' ', 'amount.mounts', 7]);
    assertRequirement(
        $expectedExtension === ['amount.mounts'],
        'Third-party servers must require exactly the tools named by --expect-tool'
    );

    /** @var array<int, string> $expectedCore */
    $expectedCore = $method->invoke($command, ContentServer::class, ['amount.mounts', 'evo.content.get']);
    assertRequirement(
        in_array('amount.mounts', $expectedCore, true) && in_array('evo.content.search', $expectedCore, true),
        'ContentServer must require both its own toolset and the tools named by --expect-tool'
    );
    assertRequirement(
        count($expectedCore) === count(array_unique($expectedCore)),
        'Required tools must not repeat'
    );

    $readOnlyCore = $method->invoke($command, ContentServer::class, ['shop.orders.set_status'], false);
    assertRequirement(
        in_array('evo.write.cache.clear', $coreRequirements, true)
            && preg_grep('/^evo\.write\./', $readOnlyCore) === []
            && in_array('evo.content.search', $readOnlyCore, true)
            && in_array('shop.orders.set_status', $readOnlyCore, true),
        'evo.write.* must be required only while write tools are on; named tools always are'
    );

    // tools/list pages: every named tool is kept, the cursor ends the loop when absent or empty.
    $names = (new ReflectionMethod($command, 'toolNamesFromPage'))->invoke(null, [
        ['name' => 'amount.mounts'], ['name' => ' '], 'junk', ['title' => 'no name'], ['name' => 'evo.model.get'],
    ]);
    assertRequirement($names === ['amount.mounts', 'evo.model.get'], 'A page must yield exactly its named tools');

    $next = new ReflectionMethod($command, 'nextCursor');
    assertRequirement($next->invoke(null, ['nextCursor' => 'abc']) === 'abc', 'nextCursor must be followed');
    assertRequirement($next->invoke(null, ['nextCursor' => '']) === null, 'An empty nextCursor ends the listing');
    assertRequirement($next->invoke(null, ['tools' => []]) === null, 'A missing nextCursor ends the listing');
    assertRequirement($next->invoke(null, ['nextCursor' => 5]) === null, 'A non-string nextCursor ends the listing');

    // extra-integration.yml passes these options; renaming one breaks every Extra's CI.
    $signature = (string)(new ReflectionProperty($command, 'signature'))->getValue($command);
    assertRequirement(
        str_contains($signature, '{--expect-tool=*'),
        'emcp:test must keep the --expect-tool option used by the reusable Extra workflow'
    );

    assertRequirement(
        str_contains($signature, '{--user='),
        'emcp:test must let the caller choose the manager whose tools are listed'
    );

    // Without a manager identity tools/list hides every RequiresPermission tool, so the checks run as one.
    $command = new class extends eMcpTestCommand {
        public array $lines = [];
        public string $user = '';
        public function option(string $key): mixed { return $key === 'user' ? $this->user : null; }
        public function line(string $line): void { $this->lines[] = $line; }
        public function warn(string $line): void { $this->lines[] = 'warn: ' . $line; }
        public function error(string $line): void { $this->lines[] = 'error: ' . $line; }
    };
    $user = static fn(string $name, int $role, int $blocked = 0): User => new User($name, $role, $blocked);
    $run = static function (array $users, string $name = '') use ($command): array {
        User::$users = $users;
        $command->lines = [];
        $command->user = $name;
        ServerRegistry::$seenRole = null;

        return [$command->handle(new ServerRegistry(), new ManagerIdentity()), ServerRegistry::$seenRole, implode("\n", $command->lines)];
    };

    $_SESSION = [];
    [, $role, $output] = $run([$user('old', 1, 1), $user('editor', 2), $user('admin', 1)]);
    assertRequirement($role === 1 && str_contains($output, 'Listing tools as: admin'), 'The first administrator who is not blocked is used');
    assertRequirement(!isset($_SESSION['mgrRole']), 'The identity must not outlive the command');

    [, $role] = $run([$user('admin', 1), $user('editor', 2)], 'editor');
    assertRequirement($role === 2, '--user chooses the manager');

    [$code, $role, $output] = $run([$user('admin', 1)], 'nobody');
    assertRequirement($code === 1 && $role === null && str_contains($output, 'User [nobody]'), 'An unknown --user fails before any check');

    [, $role, $output] = $run([$user('editor', 2)]);
    assertRequirement($role === 0 && str_contains($output, 'warn: No active administrator'), 'Without an administrator the checks still run, and say what is missing');

    echo "eMCP test command requirement checks passed.\n";
}
