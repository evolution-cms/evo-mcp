<?php

declare(strict_types=1);

namespace EvolutionCMS\eMCP\Support;

use Dotenv\Dotenv;
use Dotenv\Exception\ExceptionInterface as DotenvException;
use EvolutionCMS\Services\SystemTasks\SystemTaskService;
use RuntimeException;
use Symfony\Component\Console\Input\ArgvInput;

final class ExtrasWorkerEnvironment
{
    public static function configure(): void
    {
        if ((new ArgvInput())->getFirstArgument() !== 'system:task-worker') {
            return;
        }

        $keys = trim((string)(getenv('EMCP_EXTRAS_ENV_KEYS') ?: ($_ENV['EMCP_EXTRAS_ENV_KEYS'] ?? '')));
        $file = trim((string)(getenv('EMCP_EXTRAS_ENV_FILE') ?: ($_ENV['EMCP_EXTRAS_ENV_FILE'] ?? '')));
        if ($keys === '' && $file === '') {
            return;
        }

        self::install(self::resolve($keys, $file));
    }

    /**
     * Export the values to the worker and its child processes, after registering their mask with Evo,
     * which applies it to task diagnostics before the task record, its log, the Manager event log and
     * the worker log receive them. Without that hook (Evo before it) the worker refuses to start.
     *
     * @param  array<string, string>  $values
     * @param  class-string  $taskService
     */
    public static function install(array $values, string $taskService = SystemTaskService::class): void
    {
        if (!method_exists($taskService, 'addDiagnosticsRedactor')) {
            throw new RuntimeException(
                'This Evo version cannot keep Extras credentials out of task diagnostics: update Evo or unset EMCP_EXTRAS_ENV_KEYS'
            );
        }

        $mask = self::mask($values);
        $taskService::addDiagnosticsRedactor(static fn(string $text): string => strtr($text, $mask));

        foreach ($values as $key => $value) {
            if (!putenv($key . '=' . $value)) {
                throw new RuntimeException("Unable to export the Extras variable {$key}");
            }
            $_ENV[$key] = $_SERVER[$key] = $value;
        }
    }

    /**
     * Replacements for each value as given and URL-encoded (Composer prints credentials inside URLs).
     *
     * @param  array<string, string>  $values
     * @return array<string, string>
     */
    public static function mask(array $values): array
    {
        $mask = [];
        foreach ($values as $value) {
            $mask[$value] = '[redacted]';
            $mask[rawurlencode($value)] = '[redacted]';
        }

        return $mask;
    }

    /**
     * @return array<string, string>
     */
    public static function resolve(string $keys, string $file): array
    {
        $names = array_values(array_unique(array_filter(array_map('trim', explode(',', $keys)), 'strlen')));
        if ($names === []) {
            throw new RuntimeException('Set EMCP_EXTRAS_ENV_KEYS to a comma-separated list of variable names');
        }

        $dotenv = [];
        if ($file !== '') {
            $contents = is_file($file) ? @file_get_contents($file) : false;
            if ($contents === false) {
                throw new RuntimeException('Unable to read EMCP_EXTRAS_ENV_FILE');
            }
            try {
                $dotenv = Dotenv::parse($contents);
            } catch (DotenvException) {
                throw new RuntimeException('Invalid dotenv syntax in EMCP_EXTRAS_ENV_FILE');
            }
        }

        $values = [];
        foreach ($names as $name) {
            if (preg_match('/\A[A-Z_][A-Z0-9_]*\z/', $name) !== 1) {
                throw new RuntimeException('EMCP_EXTRAS_ENV_KEYS must contain uppercase environment variable names');
            }

            $value = getenv($name, true);
            if ($value === false || $value === '') {
                $value = $_ENV[$name] ?? $_SERVER[$name] ?? null;
                if ($value === null || $value === '') {
                    $value = $dotenv[$name] ?? null;
                }
            }
            if (!is_string($value) || $value === '' || str_contains($value, "\0")) {
                throw new RuntimeException("Missing or invalid Extras environment variable {$name}");
            }
            $values[$name] = $value;
        }

        return $values;
    }
}
