<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Support;

trait FilesystemTrait
{
    protected static function makeDir(string $dir): void
    {
        if (!is_dir($dir) && !mkdir($dir, 0o755, recursive: true) && !is_dir($dir)) {
            throw new \RuntimeException("The directory {$dir} cannot be created");
        }
    }

    /**
     * Recursively removes a directory; a symlink is removed as a link.
     */
    protected static function removeDir(string $dir): void
    {
        if (is_link($dir)) {
            unlink($dir);

            return;
        }

        if (!is_dir($dir)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($items as $item) {
            /** @var \SplFileInfo $item */
            $item->isDir() && !$item->isLink() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($dir);
    }
}
