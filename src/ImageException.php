<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * Image processing errors.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class ImageException extends \RuntimeException
{
    public static function fileNotFound(string $path): self
    {
        return new self("Image file not found: {$path}");
    }

    public static function fileNotReadable(string $path): self
    {
        return new self("Image file is not readable: {$path}");
    }

    public static function invalidImageType(string $path, string $type): self
    {
        return new self("Invalid or unsupported image type '{$type}' for file: {$path}");
    }

    public static function mimeTypeMismatch(string $path, string $extension, string $mime): self
    {
        return new self(
            "MIME type mismatch for file: {$path}. ".
            "Extension '{$extension}' does not match MIME type '{$mime}'. ".
            'This could indicate a security risk or corrupted file.'
        );
    }

    public static function transformationFailed(string $message, ?\Throwable $previous = null): self
    {
        return new self("Image transformation failed: {$message}", previous: $previous);
    }

    public static function pathTraversalAttempt(string $value): self
    {
        return new self("Path traversal detected in: {$value}");
    }

    public static function tooManyPixels(string $path, int $width, int $height, int $maxPixels): self
    {
        return new self(sprintf(
            'Image is too large to process: %s is %d × %d, %s megapixels, over the limit of %s megapixels',
            $path,
            $width,
            $height,
            rtrim(rtrim(number_format($width * $height / 1_000_000, decimals: 1, thousands_separator: ''), '0'), '.'),
            rtrim(rtrim(number_format($maxPixels / 1_000_000, decimals: 1, thousands_separator: ''), '0'), '.'),
        ));
    }

    /**
     * Without its job a thumbnail can never be generated, so its URL would
     * answer 404.
     */
    public static function jobNotSaved(string $thumbName, string $reason, ?\Throwable $previous = null): self
    {
        return new self("The job for thumbnail \"{$thumbName}\" could not be saved: {$reason}", previous: $previous);
    }
}
