<?php

declare(strict_types=1);

namespace Spline\Image;

use Spline\Image\Support\Mime;

/**
 * A source image file on a disk.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class File implements FileInterface
{
    protected string $filePath;
    protected string $filename;
    protected DiskInterface $disk;
    protected StorageInterface $storage;

    /**
     * @param string               $filePath    Absolute path to the file
     * @param DiskInterface|string $disk        Disk instance or disk name
     * @param DiskManager|null     $diskManager Resolves $disk when it is a name
     */
    public function __construct(
        string $filePath,
        DiskInterface|string $disk = 'default',
        ?StorageInterface $storage = null,
        ?DiskManager $diskManager = null,
    ) {
        if (!file_exists($filePath)) {
            throw ImageException::fileNotFound($filePath);
        }

        if (!is_file($filePath)) {
            throw ImageException::invalidImageType($filePath, 'not a file');
        }

        if (!is_readable($filePath)) {
            throw ImageException::fileNotReadable($filePath);
        }

        $this->filePath = $filePath;
        $this->filename = basename($filePath);

        if (is_string($disk)) {
            $diskManager ??= new DiskManager();
            $this->disk = $diskManager->disk($disk);
        } else {
            $this->disk = $disk;
        }

        $this->storage = $storage ?? new Storage();
    }

    public function root(): string
    {
        return $this->filePath;
    }

    public function setStorage(StorageInterface $storage): void
    {
        $this->storage = $storage;
    }

    public function filename(): string
    {
        return $this->filename;
    }

    public function disk(): DiskInterface
    {
        return $this->disk;
    }

    public function extension(): string
    {
        return pathinfo($this->filename, PATHINFO_EXTENSION);
    }

    public function mime(): ?string
    {
        return Mime::type($this->root());
    }

    public function name(): string
    {
        return pathinfo($this->filename, PATHINFO_FILENAME);
    }

    public function isResizable(): bool
    {
        return in_array(strtolower($this->extension()), ['jpg', 'jpeg', 'png', 'webp', 'gif']);
    }

    /**
     * Path relative to the storage's uploads directory, e.g.
     * "users/landscape.webp", or just the filename for a file outside it.
     */
    public function relativePathFromUploads(): string
    {
        $uploadsDir = rtrim($this->storage->uploadsDir(), '/').'/';
        if (str_starts_with($this->filePath, $uploadsDir)) {
            return substr($this->filePath, strlen($uploadsDir));
        }

        return $this->filename;
    }

    public function mediaRoot(): string
    {
        return $this->storage->mediaRoot($this);
    }

    public function mediaUrl(): string
    {
        return $this->storage->mediaUrl($this);
    }
}
