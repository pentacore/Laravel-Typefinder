<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Services;

use Illuminate\Support\Facades\File;
use Pentacore\Typefinder\Renderers\TypeScriptRenderer;

/**
 * The generated files under the output path. Writes only what differs from
 * disk and records which paths a run changed: written and removed alike.
 * Removes only files that carry the generated header, so a file someone put
 * there by hand stays (#307).
 */
final class OutputTree
{
    /** @var list<string> */
    private array $changed = [];

    /** @var list<string> */
    private array $removed = [];

    public function __construct(private readonly string $root) {}

    /**
     * Whether a file is one Typefinder wrote, by its header.
     */
    public static function isGenerated(string $path): bool
    {
        $start = @file_get_contents($path, length: 1024);

        return $start !== false && str_contains($start, TypeScriptRenderer::GENERATED_MARKER);
    }

    public function write(string $relativePath, string $content): void
    {
        $path = $this->root.'/'.$relativePath;
        if (File::exists($path) && File::get($path) === $content) {
            return;
        }

        File::ensureDirectoryExists(dirname($path));
        File::put($path, $content);
        $this->changed[] = $relativePath;
    }

    /**
     * Remove a generated file, if it is there. Any other file is kept.
     */
    public function remove(string $relativePath): void
    {
        $path = $this->root.'/'.$relativePath;
        if (! is_file($path) || ! self::isGenerated($path)) {
            return;
        }

        File::delete($path);
        $this->changed[] = $relativePath;
        $this->removed[] = $relativePath;
    }

    /**
     * Delete every generated file in a directory of the tree except the named ones.
     *
     * @param  list<string>  $keep  file names
     */
    public function prune(string $directory, array $keep): void
    {
        $dir = $this->root.'/'.$directory;
        if (! is_dir($dir)) {
            return;
        }

        $kept = array_fill_keys($keep, true);

        foreach (File::files($dir) as $file) {
            if (! isset($kept[$file->getFilename()])) {
                $this->remove($directory.'/'.$file->getFilename());
            }
        }
    }

    /**
     * Remove the generated files in a directory of the tree, and the
     * directory when that leaves it empty.
     */
    public function removeDirectory(string $directory): void
    {
        $this->prune($directory, []);
        @rmdir($this->root.'/'.$directory);
    }

    /**
     * @return list<string> paths relative to the output path, written or removed
     */
    public function changed(): array
    {
        return array_values(array_unique($this->changed));
    }

    /**
     * @return list<string> paths relative to the output path that were removed
     */
    public function removed(): array
    {
        return array_values(array_unique($this->removed));
    }
}
