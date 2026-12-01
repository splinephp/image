<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * A source image file on a disk.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
interface FileInterface
{
    /**
     * Absolute path to the file.
     */
    public function root(): string;

    /**
     * Filename with extension.
     */
    public function filename(): string;

    public function disk(): DiskInterface;

    public function extension(): string;

    public function mime(): ?string;

    /**
     * Filename without extension.
     */
    public function name(): string;

    public function isResizable(): bool;

    /**
     * Path relative to StorageInterface::uploadsDir(), or just the filename
     * for a file outside it.
     */
    public function relativePathFromUploads(): string;

    /**
     * Media path of the file; its variants are stored in the same directory.
     */
    public function mediaRoot(): string;

    /**
     * Media URL of the file; its variants' URLs share its directory.
     */
    public function mediaUrl(): string;
}
