<?php

declare(strict_types=1);

namespace EvolutionCMS\eMCP\Support;

use Dotenv\Dotenv;
use Dotenv\Exception\ExceptionInterface as DotenvException;
use EvolutionCMS\Models\SystemCliTask;
use EvolutionCMS\Models\SystemCliTaskLog;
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

        $values = self::resolve($keys, $file);
        foreach ($values as $key => $value) {
            if (!putenv($key . '=' . $value)) {
                throw new RuntimeException("Unable to export the Extras variable {$key}");
            }
            $_ENV[$key] = $_SERVER[$key] = $value;
        }

        $mask = array_fill_keys(array_values($values), '[redacted]');
        SystemCliTask::saving(static function (SystemCliTask $task) use ($mask): void {
            $task->message = self::redact($task->message, $mask);
            $task->result_json = self::redact($task->result_json, $mask);
        });
        SystemCliTaskLog::saving(static function (SystemCliTaskLog $entry) use ($mask): void {
            $entry->message = self::redact($entry->message, $mask);
            $entry->context_json = self::redact($entry->context_json, $mask);
        });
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

    private static function redact(mixed $value, array $mask): mixed
    {
        if (is_array($value)) {
            return array_map(static fn(mixed $entry): mixed => self::redact($entry, $mask), $value);
        }

        return is_string($value) ? strtr($value, $mask) : $value;
    }
}
