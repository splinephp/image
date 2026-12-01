<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * Makes Pictures: the image objects templates work with.
 *
 * Register one in the container and pass it to templates. It holds where
 * variants are stored and which disk they belong to; `withDisk()` returns a
 * copy for another disk, so the shared instance never changes under another
 * caller.
 *
 *   $pictures->withDisk('photos')->of($path, focus: '30% 60%')->crop(600, 400)->url();
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class Pictures
{
    public function __construct(
        private readonly StorageInterface $storage,
        private readonly JobStorageInterface $jobs,
        private readonly ?DiskManager $disks = null,
        private readonly string $disk = 'default',
    ) {
    }

    /**
     * A copy that makes pictures on another disk.
     */
    public function withDisk(string $disk): self
    {
        return new self($this->storage, $this->jobs, $this->disks, $disk);
    }

    public function disk(): string
    {
        return $this->disk;
    }

    /**
     * A picture of the image at an absolute path.
     *
     * @param string|null $focus where a crop keeps the image in frame: a focal
     *                           point such as '30% 60%', a named position such
     *                           as 'top left', or null for the center
     *
     * @throws ImageException when the file does not exist or cannot be read
     */
    public function of(string $absolutePath, ?string $focus = null): Picture
    {
        return new Picture(
            new PhotoLab($absolutePath, $this->disk, $this->storage, $this->jobs, $this->disks),
            new Image($absolutePath, $this->disk, $this->storage, $this->disks),
            $focus,
        );
    }
}
