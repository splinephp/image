<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * Resolves media paths and URLs from configurable base paths.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class Storage implements StorageInterface
{
    private string $baseMediaRoot;
    private string $baseMediaUrl;
    private string $uploadsDir;

    public function __construct(
        string $baseMediaRoot = '/media',
        string $baseMediaUrl = '/media',
        string $uploadsDir = '/uploads',
    ) {
        $this->baseMediaRoot = rtrim($baseMediaRoot, '/');
        $this->baseMediaUrl = rtrim($baseMediaUrl, '/');
        $this->uploadsDir = rtrim($uploadsDir, '/');
    }

    public function baseMediaRoot(): string
    {
        return $this->baseMediaRoot;
    }

    public function baseMediaUrl(): string
    {
        return $this->baseMediaUrl;
    }

    public function uploadsDir(): string
    {
        return $this->uploadsDir;
    }

    public function mediaRoot(FileInterface $file): string
    {
        return $this->baseMediaRoot.'/images/'.$file->disk()->name().'/'.$this->mediaHash($file).'/'.$file->filename();
    }

    public function mediaUrl(FileInterface $file): string
    {
        return $this->baseMediaUrl.'/images/'.$file->disk()->name().'/'.$this->mediaHash($file).'/'.$file->filename();
    }

    /**
     * Directory segment for a master's variants: a hash of its
     * uploads-relative path plus its modification time.
     *
     * The relative path, not the absolute one, keeps URLs the same wherever
     * the project is installed or deployed. The mtime changes the URL when a
     * master is rewritten in place (downscaled or auto-oriented on upload),
     * so a client or CDN never keeps serving the old image and variants can
     * be cached indefinitely.
     */
    private function mediaHash(FileInterface $file): string
    {
        $mtime = @filemtime($file->root()) ?: 0;

        return substr(md5($file->relativePathFromUploads()), 0, 10).'-'.$mtime;
    }
}
