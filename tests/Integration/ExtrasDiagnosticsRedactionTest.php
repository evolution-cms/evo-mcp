<?php

declare(strict_types=1);

/**
 * Run the real Evo system task worker with a dummy Extras credential on a disposable install and check
 * that the task record, the task log and the Manager event log keep it masked.
 *
 * EMCP_REDACTION_CHECK_ENABLED=1 EMCP_CORE_DIR=/path/to/site/core php tests/Integration/ExtrasDiagnosticsRedactionTest.php
 */

use EvolutionCMS\Interfaces\SystemTaskHandlerInterface;
use EvolutionCMS\Models\SystemCliTask;
use EvolutionCMS\Services\SystemTasks\SystemTaskRegistry;
use EvolutionCMS\Services\SystemTasks\TaskFailedException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\BufferedOutput;

if (getenv('EMCP_REDACTION_CHECK_ENABLED') !== '1') {
    echo "Extras diagnostics redaction check skipped (set EMCP_REDACTION_CHECK_ENABLED=1 on a disposable install).\n";
    exit(0);
}

$core = rtrim((string)getenv('EMCP_CORE_DIR'), '/');
if (!is_file($core . '/bootstrap.php')) {
    throw new RuntimeException('Set EMCP_CORE_DIR to the core directory of a disposable Evo install.');
}

function check(bool $pass, string $message): void
{
    if (!$pass) {
        fwrite(STDERR, "[redaction][FAIL] {$message}\n");
        exit(1);
    }
}

// What a deployment would configure; eMCP reads it while the worker boots.
$secret = 'dummy-extras-credential-' . bin2hex(random_bytes(6));
putenv('EMCP_EXTRAS_ENV_KEYS=EMCP_DUMMY_EXTRAS_TOKEN');
putenv('EMCP_EXTRAS_ENV_FILE');
putenv('EMCP_DUMMY_EXTRAS_TOKEN=' . $secret);
$_SERVER['argv'] = ['artisan', 'system:task-worker', '--once'];

define('EVO_API_MODE', true);
require $core . '/bootstrap.php';
define('IN_INSTALL_MODE', false);
define('IN_MANAGER_MODE', true);
$artisan = new EvolutionCMS\Console(evo(), evo()->events, evo()->version());

// Fails the way an Extra's child process would: with the exported value in its output.
SystemTaskRegistry::register('emcp.redaction_check', new class implements SystemTaskHandlerInterface {
    public function execute(SystemCliTask $task, ?callable $report = null)
    {
        $value = (string)getenv('EMCP_DUMMY_EXTRAS_TOKEN');
        $report('install_require', 40, str_repeat('.', 240) . $value, 'info', ['env' => $value]);

        throw new TaskFailedException('INSTALL_FAILED', 'Composer said: token ' . $value . ' was rejected', [
            'output' => ['stderr' => 'https://user:' . rawurlencode($value) . '@repo.example.test'],
        ]);
    }
}, ['label' => 'eMCP redaction check']);

$uuid = sprintf('%08x-0000-4000-8000-%012x', random_int(0, 0xffffffff), random_int(0, 0xffffffffffff));
$task = SystemCliTask::query()->create([
    'uuid' => $uuid,
    'type' => 'emcp.redaction_check',
    'target' => 'emcp/redaction-check',
    'status' => 'queued',
    'step' => 'queued',
    'message' => 'Queued',
    'payload_json' => [],
    'result_json' => [],
    'created_at' => now(),
    'updated_at' => now(),
]);
$eventsBefore = (int)DB::table('event_log')->max('id');

try {
    // Runs every task queued before this one too; a disposable install has none.
    $output = new BufferedOutput();
    $artisan->run(new ArgvInput(['artisan', 'system:task-worker', '--once']), $output);

    $record = json_encode(DB::table('system_cli_tasks')->where('id', $task->id)->first(), JSON_UNESCAPED_SLASHES);
    $log = json_encode(DB::table('system_cli_task_logs')->where('task_id', $task->id)->get(), JSON_UNESCAPED_SLASHES);
    $events = json_encode(DB::table('event_log')->where('id', '>', $eventsBefore)
        ->where('description', 'like', '%Task ID: ' . $task->id . '%')->get(), JSON_UNESCAPED_SLASHES);

    check(str_contains($record, '"status":"failed"'), 'The check task must fail: ' . $record);
    check($events !== '[]', 'The failure must reach the Manager event log');
    foreach (['task record' => $record, 'task log' => $log, 'Manager event log' => $events, 'worker output' => $output->fetch()] as $destination => $written) {
        check(!str_contains($written, substr($secret, 0, 12)) && !str_contains($written, rawurlencode($secret)), "The {$destination} contains the credential");
        check($destination === 'worker output' || str_contains($written, '[redacted]'), "The {$destination} must show where the credential was masked");
    }
} finally {
    DB::table('system_cli_task_logs')->where('task_id', $task->id)->delete();
    DB::table('system_cli_tasks')->where('id', $task->id)->delete();
    DB::table('event_log')->where('id', '>', $eventsBefore)->where('description', 'like', '%Task ID: ' . $task->id . '%')->delete();
}

echo "Extras diagnostics redaction check passed: task record, task log and Manager event log\n";
