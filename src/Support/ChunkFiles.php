<?php

declare(strict_types=1);

namespace EvolutionCMS\eMCP\Support;

use EvolutionCMS\Support\ChunkFileStore;
use Illuminate\Validation\ValidationException;

/**
 * Keeps a chunk's file in step with an MCP save.
 *
 * Since Evolution 3.5.8 a chunk's code lives in a file under views/chunks/ once the manager has
 * saved it, and that file wins over the site_htmlsnippets column when the site renders. The
 * manager's save processor writes the file before the row; this does the same for MCP saves.
 * On cores without ChunkFileStore it does nothing.
 */
final class ChunkFiles
{
    public function __construct(private readonly ?ChunkFileStore $store)
    {
    }

    public static function make(): self
    {
        return new self(class_exists(ChunkFileStore::class) ? ChunkFileStore::make() : null);
    }

    /**
     * Write the code a save sets to the chunk's file. Call it before the row is written.
     *
     * Throws when the file the site would render cannot be made to hold the new code, so the
     * row is left as it was instead of claiming a save the site does not show.
     *
     * @param  string|null  $oldName  the chunk's current name, null when creating
     * @param  string|null  $storedCode  the row's current snippet column
     * @param  string|null  $code  the snippet being saved, null when the save leaves it as is
     * @param  callable(): array<int, string>  $otherNames  names of every other chunk
     *
     * @throws ValidationException
     */
    public function beforeSave(?string $oldName, ?string $storedCode, string $newName, ?string $code, callable $otherNames): void
    {
        if ($this->store === null || $this->store->all() === []) {
            return;
        }

        if ($oldName === null) {
            $existing = $this->store->firstExisting($newName);
            if ($existing !== null) {
                // The manager adopts a file already sitting at a new chunk's name; refuse only when
                // that file would hide the snippet sent with this call.
                if ($code !== null && $this->store->read($newName, $existing) !== $code) {
                    throw ValidationException::withMessages(['fields' => "The chunk file {$this->display($newName, $existing)} already exists and is rendered instead of this snippet. Create the chunk without snippet to use the file, then update it."]);
                }

                return;
            }
            if ($code === null) {
                return;
            }
        }

        $renamed = $oldName !== null && $oldName !== $newName;
        if ($code === null && !$renamed) {
            return;
        }

        $hadFile = $oldName !== null && $this->store->firstExisting($oldName) !== null;
        // A rename without new code moves what the site renders now, file or column.
        $content = $code ?? (string)$this->store->resolve((string)$oldName, $storedCode);
        $extension = (string)$this->store->writeExtension($newName);

        $clash = $this->store->collidingName($newName, $extension, $otherNames());
        if ($clash !== null) {
            throw ValidationException::withMessages(['fields' => "The name [{$newName}] and the chunk [{$clash}] would share one file on case-insensitive file systems. Rename one of them."]);
        }

        if ($this->store->write($newName, $extension, $content)) {
            if ($renamed) {
                // A file left at the old name would be adopted by the next chunk named that.
                $this->store->forget((string)$oldName);
            }

            return;
        }

        // Without a file the column is what renders, so a save that only reaches the row still shows.
        if ($hadFile || $this->store->firstExisting($newName) !== null) {
            throw ValidationException::withMessages(['fields' => "The chunk file {$this->display($newName, $extension)} could not be written, so nothing was saved. Check the permissions of the chunk directory."]);
        }
    }

    private function display(string $name, string $extension): string
    {
        return (string)($this->store?->displayPath($name, $extension) ?? $name);
    }
}
