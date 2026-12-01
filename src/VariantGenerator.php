<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * Generates a variant the first time its URL is requested.
 *
 * PhotoLab only describes a variant: it works out the URL and records a job.
 * This is the other half, for the route that answers that URL. Given the parts
 * of the path, `images/{disk}/{hash}/{filename}`, it returns the variant's file,
 * generating it from its job when it is not there yet.
 *
 * Only what a job describes is generated. Nothing in the URL can ask for a
 * size, so a request cannot make the server render variants nobody described.
 *
 * The job is kept after generating: it is the recipe for the variant, so a
 * purged file is rebuilt on its next request instead of answering 404.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class VariantGenerator
{
    public function __construct(
        private readonly StorageInterface $storage,
        private readonly JobStorageInterface $jobs,
        private readonly DarkroomInterface $darkroom,
        private readonly ?DiskManager $disks = null,
    ) {
    }

    /**
     * Returns the absolute path of the variant, generating it first when
     * needed. Returns null when there is nothing to serve: a path segment that
     * is not a plain name, a disk the DiskManager does not know, no job for
     * the file, or an original that is gone.
     *
     * @throws ImageException when the darkroom refuses or fails to process the original
     */
    public function generate(string $disk, string $hash, string $filename): ?string
    {
        if (!self::isPlainSegment($disk) || !self::isPlainSegment($hash) || !self::isPlainSegment($filename)) {
            return null;
        }

        if (null !== $this->disks && !$this->disks->has($disk)) {
            return null;
        }

        $mediaRoot = $this->storage->baseMediaRoot().'/images/'.$disk.'/'.$hash;
        $variant = $mediaRoot.'/'.$filename;

        if (is_file($variant)) {
            return $variant;
        }

        $job = $this->jobs->loadJob($mediaRoot, $filename);

        if (null === $job) {
            return null;
        }

        $original = $this->original($job);

        if (null === $original) {
            return null;
        }

        $this->render($original, $variant, $job);

        return $variant;
    }

    /**
     * The original a job points at, or null when it is missing or points
     * outside the uploads directory. Jobs come from storage the application
     * writes, but a stored path is still checked before it is read.
     *
     * @param array<string, mixed> $job
     */
    private function original(array $job): ?string
    {
        $relative = $job['filename'] ?? null;

        if (!is_string($relative) || '' === $relative || str_contains($relative, "\0")) {
            return null;
        }

        $uploads = realpath($this->storage->uploadsDir());
        $original = realpath($this->storage->uploadsDir().'/'.ltrim($relative, '/'));

        // compare whole directories: /uploads-old must not pass for /uploads
        if (false === $uploads || false === $original || !str_starts_with($original, rtrim($uploads, '/').'/') || !is_file($original)) {
            return null;
        }

        return $original;
    }

    /**
     * Copies the original to a temporary file beside the variant, processes
     * that and renames it into place, so a request never reads a half-written
     * variant and two requests for the same one do not write over each other.
     *
     * @param array<string, mixed> $job
     */
    private function render(string $original, string $variant, array $job): void
    {
        $dir = dirname($variant);

        if (!is_dir($dir) && !@mkdir($dir, 0o755, recursive: true) && !is_dir($dir)) {
            throw ImageException::transformationFailed("the directory {$dir} cannot be created");
        }

        // keep the variant's extension: ImageMagick writes a converted format
        // to a file with that extension, which is then this same path
        $tmp = $dir.'/.'.pathinfo($variant, PATHINFO_FILENAME).'.'.bin2hex(random_bytes(6)).'.'.pathinfo($variant, PATHINFO_EXTENSION);

        try {
            if (!is_file($original) || !copy($original, $tmp)) {
                throw ImageException::transformationFailed("the original could not be copied to {$tmp}");
            }

            $options = $job;
            unset($options['filename'], $options['transformations']);

            if ([] !== $options) {
                try {
                    $this->darkroom->process($tmp, $options);
                } catch (ImageException $e) {
                    throw $e;
                } catch (\Throwable $e) {
                    throw ImageException::transformationFailed($e->getMessage(), $e);
                }
            }

            if (!@rename($tmp, $variant)) {
                throw ImageException::transformationFailed("the variant could not be moved into place at {$variant}");
            }
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }

    private static function isPlainSegment(string $segment): bool
    {
        return '' !== $segment
            && '.' !== $segment
            && '..' !== $segment
            && !str_contains($segment, '/')
            && !str_contains($segment, '\\')
            && !str_contains($segment, "\0");
    }
}
