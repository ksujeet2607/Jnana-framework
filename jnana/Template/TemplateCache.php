<?php

namespace Jnana\Template;

final class TemplateCache
{
    public function __construct(
        private string $path,
        private bool $enabled
    ) {
        $this->path = rtrim($this->path, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

        // Another request may create the directory at the same moment.
        if (!is_dir($this->path) && !@mkdir($this->path, 0777, true) && !is_dir($this->path)) {
            throw new \RuntimeException("Cache path could not be created: {$this->path}");
        }
    }

    public function get(
        string $view,
        callable $compiler
    ): string {

        if (!is_writable($this->path)) {
            throw new \RuntimeException("Cache path not writable: {$this->path}");
        }

        $cacheFile = $this->path . md5($view) . '.php';

        if ($this->enabled && $this->isFresh($cacheFile, $view)) {
            return $cacheFile;
        }

        [$code, $deps] = $compiler();

        // Dependencies go first, so a new template is never used with an old list.
        $this->publish($cacheFile . '.deps', serialize(array_values($deps)));

        return $this->publish($cacheFile, "<?php\n/* compiled */\n?>" . $code);
    }

    /**
     * Other requests may be including this file right now, so it is never emptied or
     * written in place: it is left alone when nothing changed, and replaced whole otherwise.
     *
     * @return string The file that holds the contents
     */
    private function publish(string $file, string $contents): string
    {
        if ($this->holds($file, $contents)) {
            // Marks the file as checked; its sources may be newer although the result is the same.
            if ($this->enabled) {
                @touch($file);
                clearstatcache(true, $file);
            }
            return $file;
        }

        $temporary = $file . '.' . bin2hex(random_bytes(8)) . '.tmp';

        if (@file_put_contents($temporary, $contents) !== strlen($contents)) {
            @unlink($temporary);
            throw new \RuntimeException("Template cache could not be written: {$file}");
        }

        // Windows refuses to replace a file while another process has it open.
        for ($attempt = 0; $attempt < 20; $attempt++) {
            if (@rename($temporary, $file)) {
                clearstatcache(true, $file);
                if (str_ends_with($file, '.php') && function_exists('opcache_invalidate')) {
                    @opcache_invalidate($file, true);
                }
                return $file;
            }
            usleep(random_int(1000, 5000));
            if ($this->holds($file, $contents)) {
                @unlink($temporary);
                return $file;
            }
        }

        // Still in use: this request reads its own copy, and a later one replaces the shared file.
        register_shutdown_function(static function () use ($temporary): void {
            @unlink($temporary);
        });

        return $temporary;
    }

    private function holds(string $file, string $contents): bool
    {
        return is_file($file) && @file_get_contents($file) === $contents;
    }

    private function isFresh(string $cacheFile, string $view): bool
    {
        $depsFile = $cacheFile . '.deps';
        if (!is_file($cacheFile) || !is_file($depsFile)) return false;

        $deps = @unserialize((string) @file_get_contents($depsFile), ['allowed_classes' => false]);
        if (!is_array($deps)) return false;

        $compiledAt = @filemtime($cacheFile);

        // The view itself, then its layout and components.
        foreach ([$view, ...array_map('base_path', $deps)] as $source) {
            $changedAt = is_file($source) ? filemtime($source) : false;
            // Equal times count as changed: the edit may have come later in the same second.
            if ($compiledAt === false || $changedAt === false || $changedAt >= $compiledAt) return false;
        }

        return true;
    }
}
