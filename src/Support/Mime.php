<?php

declare(strict_types=1);

namespace Spline\Image\Support;

/**
 * MIME type detection for image files.
 *
 * @internal not part of the public API
 */
final class Mime
{
    /**
     * Image MIME types by file extension.
     *
     * @var array<string, string>
     */
    private const TYPES = [
        'apng' => 'image/apng',
        'avif' => 'image/avif',
        'bmp' => 'image/bmp',
        'gif' => 'image/gif',
        'heic' => 'image/heic',
        'heif' => 'image/heif',
        'ico' => 'image/x-icon',
        'j2k' => 'image/jp2',
        'jp2' => 'image/jp2',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'jpe' => 'image/jpeg',
        'jxl' => 'image/jxl',
        'png' => 'image/png',
        'psd' => 'image/vnd.adobe.photoshop',
        'svg' => 'image/svg+xml',
        'svgz' => 'image/svg+xml',
        'tif' => 'image/tiff',
        'tiff' => 'image/tiff',
        'webp' => 'image/webp',
    ];

    /**
     * Detects the MIME type of a file from its contents, falling back to
     * its extension when the contents can't be read.
     */
    public static function type(string $file): ?string
    {
        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        $finfo = function_exists('finfo_open') && is_file($file) ? finfo_open(FILEINFO_MIME_TYPE) : false;
        $mime = false !== $finfo ? finfo_file($finfo, $file) : false;

        if (false === $mime) {
            return self::fromExtension($extension);
        }

        // libmagic often reports SVGs as plain text or HTML, and older
        // versions as the non-standard `image/svg`
        if ('svg' === $extension && in_array($mime, ['text/html', 'text/plain', 'image/svg'], true)) {
            return self::isSvg($file) ? 'image/svg+xml' : $mime;
        }

        return $mime;
    }

    public static function fromExtension(string $extension): ?string
    {
        return self::TYPES[$extension] ?? null;
    }

    /**
     * Whether the file's root element is `<svg>`.
     */
    private static function isSvg(string $file): bool
    {
        // Cap how much we read: we only need the root element, and this
        // avoids slurping a huge crafted file into memory.
        $contents = @file_get_contents($file, length: 1024 * 1024);

        if (false === $contents || '' === $contents) {
            return false;
        }

        // simplexml_load_string() returns false on malformed input instead of
        // throwing. LIBXML_NONET blocks external entity/DTD fetches; LIBXML_NOENT
        // is not set, so entities are never expanded.
        $previous = libxml_use_internal_errors(use_errors: true);

        try {
            $svg = simplexml_load_string($contents, options: LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        return false !== $svg && 'svg' === $svg->getName();
    }
}
