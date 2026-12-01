<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * Where media variants are stored and served from.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
interface StorageInterface
{
    public function baseMediaRoot(): string;

    public function baseMediaUrl(): string;

    /**
     * Directory of the original uploads; files' relative paths are computed
     * from it.
     */
    public function uploadsDir(): string;

    /**
     * Media path for the file: `{baseMediaRoot}/images/{disk}/{hash}/{filename}`.
     * VariantGenerator relies on this layout.
     */
    public function mediaRoot(FileInterface $file): string;

    /**
     * Media URL for the file, laid out like mediaRoot() under baseMediaUrl().
     */
    public function mediaUrl(FileInterface $file): string;
}
