<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * Registry of named disks. It starts with a `default` disk at /uploads.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class DiskManager
{
    /** @var DiskInterface[] */
    private array $disks = [];
    private DiskInterface $defaultDisk;

    public function __construct()
    {
        $this->defaultDisk = new Disk('default', '/uploads');
        $this->disks['default'] = $this->defaultDisk;
    }

    /**
     * Replaces a disk registered under the same name.
     */
    public function register(DiskInterface $disk): self
    {
        $this->disks[$disk->name()] = $disk;

        return $this;
    }

    /**
     * @param array<string, array{root: string, url?: string}> $disks
     */
    public function registerMultiple(array $disks): self
    {
        foreach ($disks as $name => $config) {
            $disk = new Disk(
                $name,
                $config['root'],
                $config['url'] ?? '',
                config: array_diff_key($config, array_flip(['root', 'url']))
            );
            $this->register($disk);
        }

        return $this;
    }

    public function disk(string $name): DiskInterface
    {
        if (!isset($this->disks[$name])) {
            throw new \InvalidArgumentException("Disk '{$name}' is not registered");
        }

        return $this->disks[$name];
    }

    /**
     * @return DiskInterface[]
     */
    public function all(): array
    {
        return $this->disks;
    }

    public function has(string $name): bool
    {
        return isset($this->disks[$name]);
    }

    public function setDefault(string $name): self
    {
        $this->defaultDisk = $this->disk($name);

        return $this;
    }

    public function getDefault(): DiskInterface
    {
        return $this->defaultDisk;
    }

    /**
     * Keys other than `root` and `url` go into the disk's config.
     *
     * @param array<string, mixed> $config
     */
    public static function createDisk(string $name, array $config): DiskInterface
    {
        return new Disk(
            $name,
            $config['root'] ?? '/uploads',
            $config['url'] ?? '',
            config: array_diff_key($config, array_flip(['root', 'url']))
        );
    }
}
