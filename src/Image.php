<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * An image file with its dimensions and EXIF data.
 *
 * @author    Bastian Allgeier <bastian@getkirby.com>
 * @author    Maarten Thiebou
 *
 * @see      https://getkirby.com
 *
 * @copyright Bastian Allgeier GmbH
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class Image extends File
{
    protected ?Exif $exif = null;
    protected ?Dimensions $dimensions = null;
    protected ?string $url = null;

    /** @var list<string> */
    public static array $resizableTypes = [
        'jpg',
        'jpeg',
        'gif',
        'png',
        'webp',
    ];

    /** @var list<string> */
    public static array $viewableTypes = [
        'avif',
        'jpg',
        'jpeg',
        'gif',
        'png',
        'svg',
        'webp',
    ];

    /**
     * As displayed, after EXIF rotation; 0 × 0 when the size can't be read.
     */
    public function dimensions(): Dimensions
    {
        if (null !== $this->dimensions) {
            return $this->dimensions;
        }

        if (in_array($this->mime(), [
            'image/avif',
            'image/gif',
            'image/jpeg',
            'image/jp2',
            'image/png',
            'image/webp',
        ], true)) {
            $dimensions = Dimensions::forImage($this->root());

            // a photo taken in portrait is often stored landscape, with an EXIF
            // orientation that turns it upright on display: report the size
            // it is shown at, which is also the size auto-orient produces
            if (in_array($this->exif()->orientation(), [5, 6, 7, 8], true)) {
                $dimensions = new Dimensions($dimensions->height, $dimensions->width);
            }

            return $this->dimensions = $dimensions;
        }

        if ('svg' === $this->extension()) {
            return $this->dimensions = Dimensions::forSvg($this->root());
        }

        return $this->dimensions = new Dimensions(width: 0, height: 0);
    }

    public function exif(): Exif
    {
        return $this->exif ??= new Exif($this);
    }

    public function height(): int
    {
        return $this->dimensions()->height();
    }

    /**
     * The getimagesize() result; empty when the file can't be read.
     *
     * @return array<int|string, mixed>
     */
    public function imagesize(): array
    {
        return getimagesize($this->root()) ?: [];
    }

    public function isPortrait(): bool
    {
        return $this->dimensions()->portrait();
    }

    public function isLandscape(): bool
    {
        return $this->dimensions()->landscape();
    }

    public function isSquare(): bool
    {
        return $this->dimensions()->square();
    }

    /**
     * Checks the MIME type as well as the extension, so a renamed file is
     * not resized.
     */
    public function isResizable(): bool
    {
        $extension = $this->extension();

        if (!in_array($extension, static::$resizableTypes)) {
            return false;
        }

        return $this->isValidImageMimeType();
    }

    /**
     * False for an extension without known MIME types.
     *
     * @throws ImageException when the MIME type does not match the extension
     */
    protected function isValidImageMimeType(): bool
    {
        $mime = $this->mime();
        $extension = $this->extension();

        $validMimeTypes = [
            'jpg' => ['image/jpeg', 'image/pjpeg'],
            'jpeg' => ['image/jpeg', 'image/pjpeg'],
            'png' => ['image/png'],
            'gif' => ['image/gif'],
            'webp' => ['image/webp'],
        ];

        if (!isset($validMimeTypes[$extension])) {
            return false;
        }

        if (!in_array($mime, $validMimeTypes[$extension])) {
            throw ImageException::mimeTypeMismatch($this->root(), $extension, $mime ?? 'unknown');
        }

        return true;
    }

    /**
     * Whether a browser can display the file.
     */
    public function isViewable(): bool
    {
        return true === in_array($this->extension(), static::$viewableTypes);
    }

    public function modified(): int
    {
        $modified = filemtime($this->root());

        return false === $modified ? 0 : $modified;
    }

    public function ratio(): float
    {
        return $this->dimensions()->ratio();
    }

    /**
     * `landscape`, `portrait` or `square`; false when the size is unknown.
     */
    public function orientation(): string|false
    {
        return $this->dimensions()->orientation();
    }

    /**
     * @param bool $includeLocation include the EXIF GPS location (privacy-sensitive)
     *
     * @return array<string, mixed>
     */
    public function toArray(bool $includeLocation = false): array
    {
        $array = [
            'dimensions' => $this->dimensions()->toArray(),
            'exif' => $this->exif()->toArray($includeLocation),
        ];

        ksort($array);

        return $array;
    }

    public function extension(): string
    {
        return strtolower(pathinfo($this->root(), PATHINFO_EXTENSION));
    }

    public function width(): int
    {
        return $this->dimensions()->width();
    }
}
