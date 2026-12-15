<?php

declare(strict_types=1);

use EvolutionCMS\eMCP\Support\ExtrasWorkerEnvironment;

require_once __DIR__ . '/../../vendor/autoload.php';

/** Evo's task service with the diagnostics hook. */
final class TaskServiceWithRedaction
{
    /** @var array<int, callable> */
    public static array $redactors = [];

    public static function addDiagnosticsRedactor(callable $redactor): void
    {
        self::$redactors[] = $redactor;
    }
}

/** An Evo task service from before the hook. */
final class TaskServiceWithoutRedaction
{
}

function expectEnvironment(array $expected, string $keys, string $file): void
{
    if (ExtrasWorkerEnvironment::resolve($keys, $file) !== $expected) {
        throw new RuntimeException('Unexpected Extras environment');
    }
}

function expectEnvironmentError(string $message, string $keys, string $file): void
{
    try {
        ExtrasWorkerEnvironment::resolve($keys, $file);
    } catch (RuntimeException $error) {
        if ($error->getMessage() === $message) {
            return;
        }
    }
    throw new RuntimeException('Expected an Extras environment validation error');
}

$file = tempnam(sys_get_temp_dir(), 'emcp-extras-env-');
file_put_contents($file, <<<'ENV'
EMCP_TEST_EXTRA_A="fixture with spaces # and ="
EMCP_TEST_EXTRA_B='literal $value'
EMCP_TEST_EXTRA_UNSELECTED=unused-fixture
ENV);

try {
    expectEnvironment([
        'EMCP_TEST_EXTRA_A' => 'fixture with spaces # and =',
        'EMCP_TEST_EXTRA_B' => 'literal $value',
    ], 'EMCP_TEST_EXTRA_A, EMCP_TEST_EXTRA_B,EMCP_TEST_EXTRA_A', $file);
    putenv('EMCP_TEST_EXTRA_A=fixture-from-process');
    expectEnvironment(['EMCP_TEST_EXTRA_A' => 'fixture-from-process'], 'EMCP_TEST_EXTRA_A', $file);
    expectEnvironment(['EMCP_TEST_EXTRA_A' => 'fixture-from-process'], 'EMCP_TEST_EXTRA_A', '');
    putenv('EMCP_TEST_EXTRA_A=');
    expectEnvironment(['EMCP_TEST_EXTRA_A' => 'fixture with spaces # and ='], 'EMCP_TEST_EXTRA_A', $file);
    $_ENV['EMCP_TEST_EXTRA_B'] = 'fixture-from-evo';
    expectEnvironment(['EMCP_TEST_EXTRA_B' => 'fixture-from-evo'], 'EMCP_TEST_EXTRA_B', '');

    expectEnvironmentError('Missing or invalid Extras environment variable EMCP_TEST_EXTRA_MISSING', 'EMCP_TEST_EXTRA_MISSING', $file);
    expectEnvironmentError('EMCP_EXTRAS_ENV_KEYS must contain uppercase environment variable names', 'EMCP_TEST_EXTRA_A=value', $file);
    expectEnvironmentError('Set EMCP_EXTRAS_ENV_KEYS to a comma-separated list of variable names', '', $file);
    expectEnvironmentError('Unable to read EMCP_EXTRAS_ENV_FILE', 'EMCP_TEST_EXTRA_A', $file . '.missing');
    file_put_contents($file, 'EMCP_TEST_EXTRA_A="invalid fixture');
    expectEnvironmentError('Invalid dotenv syntax in EMCP_EXTRAS_ENV_FILE', 'EMCP_TEST_EXTRA_A', $file);

    // Without Evo's diagnostics hook the credentials are never exported.
    $dummy = ['EMCP_TEST_EXTRA_C' => 'dummy/credential value'];
    try {
        ExtrasWorkerEnvironment::install($dummy, TaskServiceWithoutRedaction::class);
        throw new LogicException('An Evo without the diagnostics hook must stop the worker');
    } catch (RuntimeException $error) {
        if (!str_contains($error->getMessage(), 'cannot keep Extras credentials out of task diagnostics')) {
            throw $error;
        }
    }
    if (getenv('EMCP_TEST_EXTRA_C') !== false) {
        throw new RuntimeException('A refused worker must not export credentials');
    }

    ExtrasWorkerEnvironment::install($dummy, TaskServiceWithRedaction::class);
    if (getenv('EMCP_TEST_EXTRA_C') !== 'dummy/credential value' || count(TaskServiceWithRedaction::$redactors) !== 1) {
        throw new RuntimeException('Credentials must be exported after their mask is registered');
    }
    $masked = (TaskServiceWithRedaction::$redactors[0])('auth dummy/credential value, url https://x:dummy%2Fcredential%20value@example.test');
    if ($masked !== 'auth [redacted], url https://x:[redacted]@example.test') {
        throw new RuntimeException('Unexpected mask: ' . $masked);
    }
} finally {
    putenv('EMCP_TEST_EXTRA_A');
    putenv('EMCP_TEST_EXTRA_C');
    unset($_ENV['EMCP_TEST_EXTRA_B']);
    unlink($file);
}

echo "ExtrasWorkerEnvironmentTest passed\n";
