<?php

declare(strict_types=1);

use EvolutionCMS\eMCP\Support\ChunkFiles;
use EvolutionCMS\Support\ChunkFileStore;
use Illuminate\Validation\ValidationException;

$root = dirname(__DIR__, 2);
require (getenv('EMCP_TEST_AUTOLOAD') ?: $root . '/vendor/autoload.php');
require_once $root . '/src/Support/ChunkFiles.php';

if (!class_exists(ValidationException::class)) {
    echo "Chunk file checks skipped (illuminate/validation is not installed).\n";
    exit(0);
}

// evolution-cms/evolution has no autoload section; the store ships with Evolution 3.5.8+.
$storeFile = $root . '/vendor/evolution-cms/evolution/core/src/Support/ChunkFileStore.php';
if (!class_exists(ChunkFileStore::class) && is_file($storeFile)) {
    require_once $storeFile;
}
if (!class_exists(ChunkFileStore::class)) {
    echo "Chunk file checks skipped (this Evolution core has no ChunkFileStore).\n";
    exit(0);
}

// ValidationException::withMessages() builds its validator through the facade.
$container = new Illuminate\Container\Container();
$container->instance('validator', new Illuminate\Validation\Factory(
    new Illuminate\Translation\Translator(new Illuminate\Translation\ArrayLoader(), 'en')
));
Illuminate\Support\Facades\Facade::setFacadeApplication($container);

function check(bool $pass, string $message): void
{
    if (!$pass) {
        throw new RuntimeException($message);
    }
}

function refused(callable $call): ?string
{
    try {
        $call();
    } catch (ValidationException $e) {
        return implode(' ', array_map(static fn($m) => implode(' ', (array)$m), $e->errors()));
    }

    return null;
}

$dir = sys_get_temp_dir() . '/emcp-chunks-' . bin2hex(random_bytes(6));
mkdir($dir);
$store = new ChunkFileStore(['html' => 'HTML'], $dir);
$files = new ChunkFiles($store);
$none = static fn(): array => [];
$file = static fn(string $name): string => $dir . '/' . $name . '.html';

try {
    // The reported case: the manager moved the chunk into a file, then an MCP save changed the code.
    file_put_contents($file('price'), 'from the manager');
    $files->beforeSave('price', 'from the manager', 'price', 'from MCP', $none);
    check(file_get_contents($file('price')) === 'from MCP', 'An update must write the code to the chunk file the site renders');
    check($store->resolve('price', 'stale column') === 'from MCP', 'The site must resolve the new code');

    // A chunk nobody has saved since 3.5.8 crosses over to a file, as a manager save does.
    $files->beforeSave('legacy', 'old', 'legacy', 'new', $none);
    check(file_get_contents($file('legacy')) === 'new', 'An update of a column-only chunk must create its file');

    // Saves that leave the code and the name alone do not touch files.
    $files->beforeSave('description_only', 'column', 'description_only', null, $none);
    check(!is_file($file('description_only')), 'A save without code or rename must not create a file');

    // A rename moves what renders now and leaves no file behind at the old name.
    file_put_contents($file('before'), 'file code');
    $files->beforeSave('before', 'column code', 'after', null, $none);
    check(file_get_contents($file('after')) === 'file code', 'A rename must move the file content');
    check(!is_file($file('before')), 'A rename must remove the old file');

    // Creating a chunk writes its file first.
    $files->beforeSave(null, null, 'fresh', 'created', $none);
    check(file_get_contents($file('fresh')) === 'created', 'A new chunk must get its file');

    // A file already at a new chunk's name is adopted, but must not silently hide a different snippet.
    file_put_contents($file('orphan'), 'deployed');
    $files->beforeSave(null, null, 'orphan', null, $none);
    $files->beforeSave(null, null, 'orphan', 'deployed', $none);
    check(refused(static fn() => $files->beforeSave(null, null, 'orphan', 'other', $none)) !== null,
        'Creating a chunk over a different file must be refused');
    check(file_get_contents($file('orphan')) === 'deployed', 'A refused create must leave the file alone');

    // Names that only differ by case would share a file on Windows and macOS.
    $message = refused(static fn() => $files->beforeSave('x', null, 'Price', 'code', static fn(): array => ['price']));
    check($message !== null && str_contains($message, '[price]'), 'A case clash with another chunk must be refused');

    // Without a file the column still renders, so a directory that cannot be created is no reason to refuse.
    $broken = new ChunkFiles(new ChunkFileStore(['html' => 'HTML'], $file('price') . '/sub'));
    $broken->beforeSave('nofile', 'column', 'nofile', 'code', $none);
    // A file that wins but cannot be written must stop the save before the row changes.
    if (DIRECTORY_SEPARATOR === '/' && function_exists('posix_geteuid') && posix_geteuid() !== 0) {
        file_put_contents($file('locked'), 'old');
        chmod($file('locked'), 0444);
        check(refused(static fn() => $files->beforeSave('locked', 'old', 'locked', 'new', $none)) !== null,
            'An unwritable chunk file must refuse the save');
        chmod($file('locked'), 0644);
    }

    // Cores without chunk files, or without a format, leave saves to the row.
    (new ChunkFiles(null))->beforeSave('price', 'x', 'price', 'y', $none);
    (new ChunkFiles(new ChunkFileStore([], $dir)))->beforeSave('none', null, 'none', 'code', $none);
    check(!is_file($file('none')), 'Without chunk formats no file is written');
} finally {
    foreach (glob($dir . '/{,.}*', GLOB_BRACE) ?: [] as $path) {
        if (is_file($path)) {
            @chmod($path, 0644);
            unlink($path);
        }
    }
    @rmdir($dir);
}

echo "Chunk file checks passed.\n";
