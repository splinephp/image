<?php

declare(strict_types=1);

namespace Spline\Image\Darkroom;

use Spline\Image\Darkroom;
use Spline\Image\Image;
use Spline\Image\Support\Mime;

/**
 * GD darkroom, on PHP's own gd functions.
 *
 * @author    Bastian Allgeier <bastian@getkirby.com>
 * @author    Maarten Thiebou
 *
 * @see      https://getkirby.com
 *
 * @copyright Bastian Allgeier
 * @license   https://opensource.org/licenses/MIT
 */
class GdLib extends Darkroom
{
    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    public function process(string $file, array $options = []): array
    {
        if (false === extension_loaded('gd')) {
            throw new \RuntimeException('Image processing requires the gd PHP extension. Enable it in your php.ini or rebuild PHP with gd support.');
        }

        $options = $this->preprocess($file, $options);
        $mime = $this->mime($options) ?? Mime::type($file);

        $image = $this->load($file);

        // orient first: the source dimensions the crop is planned from are
        // the upright ones
        $image = $this->autoOrient($image, $file, $options);
        $image = $this->resize($image, $options);
        $image = $this->blur($image, $options);
        $image = $this->grayscale($image, $options);
        $image = $this->sharpen($image, $options);

        $this->save($image, $file, (string) $mime, $options);

        return $options;
    }

    /**
     * Decodes the file into a true colour image that keeps its alpha channel.
     */
    protected function load(string $file): \GdImage
    {
        $data = @file_get_contents($file);
        $image = false === $data ? false : @imagecreatefromstring($data);

        if (false === $image) {
            throw new \RuntimeException(sprintf('GD could not read the image %s', $file));
        }

        imagepalettetotruecolor($image);

        return $this->withAlpha($image);
    }

    /**
     * Turns the image upright according to its EXIF orientation, unless
     * autoOrient is off.
     *
     * @param array<string, mixed> $options
     */
    protected function autoOrient(\GdImage $image, string $file, array $options): \GdImage
    {
        if (false === $options['autoOrient']) {
            return $image;
        }

        $orientation = (new Image($file))->exif()->orientation();

        // 2, 4, 5 and 7 are mirrored
        match ($orientation) {
            2, 7 => imageflip($image, IMG_FLIP_HORIZONTAL),
            4, 5 => imageflip($image, IMG_FLIP_VERTICAL),
            default => null,
        };

        // imagerotate() turns counter-clockwise
        $angle = match ($orientation) {
            3 => 180,
            5, 6, 7 => 270,
            8 => 90,
            default => 0,
        };

        if (0 === $angle) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, background_color: (int) imagecolorallocatealpha($image, red: 0, green: 0, blue: 0, alpha: 127));

        if (false === $rotated) {
            throw new \RuntimeException(sprintf('GD could not rotate the image %s', $file));
        }

        return $this->withAlpha($rotated);
    }

    /**
     * Resizes the image, cropping it to the thumb's ratio first when asked,
     * in a single resample.
     *
     * @param array<string, mixed> $options
     */
    protected function resize(\GdImage $image, array $options): \GdImage
    {
        $sourceWidth = imagesx($image);
        $sourceHeight = imagesy($image);

        // planned from the decoded, upright image itself
        $box = false === $options['crop'] ? null : $this->cropBox([
            ...$options,
            'sourceWidth' => $sourceWidth,
            'sourceHeight' => $sourceHeight,
        ]);

        $box ??= ['x' => 0, 'y' => 0, 'width' => $sourceWidth, 'height' => $sourceHeight];

        $width = max(1, (int) $options['width']);
        $height = max(1, (int) $options['height']);

        if ($box['width'] === $width && $box['height'] === $height && 0 === $box['x'] && 0 === $box['y']) {
            return $image;
        }

        $resized = $this->canvas($width, $height);

        imagecopyresampled(
            dst_image: $resized,
            src_image: $image,
            dst_x: 0,
            dst_y: 0,
            src_x: $box['x'],
            src_y: $box['y'],
            dst_width: $width,
            dst_height: $height,
            src_width: $box['width'],
            src_height: $box['height'],
        );

        return $resized;
    }

    /**
     * Applies the gaussian blur filter once per step of the blur amount.
     *
     * @param array<string, mixed> $options
     */
    protected function blur(\GdImage $image, array $options): \GdImage
    {
        if (false === $options['blur']) {
            return $image;
        }

        for ($i = 0; $i < (int) $options['blur']; ++$i) {
            imagefilter($image, IMG_FILTER_GAUSSIAN_BLUR);
        }

        return $image;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function grayscale(\GdImage $image, array $options): \GdImage
    {
        if (false === $options['grayscale']) {
            return $image;
        }

        imagefilter($image, IMG_FILTER_GRAYSCALE);

        return $image;
    }

    /**
     * Sharpens with a 3×3 convolution whose centre weight falls as the
     * 1–100 amount rises.
     *
     * @param array<string, mixed> $options
     */
    protected function sharpen(\GdImage $image, array $options): \GdImage
    {
        if (false === is_int($options['sharpen'])) {
            return $image;
        }

        $amount = max(1, min(100, $options['sharpen'])) / 100;

        $matrix = [
            [-1, -1, -1],
            [-1, 8 / $amount, -1],
            [-1, -1, -1],
        ];

        imageconvolution($image, $matrix, divisor: array_sum(array_map('array_sum', $matrix)), offset: 0);

        return $image;
    }

    /**
     * Encodes the image as `$mime` and writes it over the file.
     *
     * @param array<string, mixed> $options
     */
    protected function save(\GdImage $image, string $file, string $mime, array $options): void
    {
        $quality = max(0, min(100, (int) $options['quality']));

        $written = match ($mime) {
            'image/jpeg' => imagejpeg($image, $file, quality: $quality),
            'image/png' => imagepng($image, $file),
            'image/gif' => imagegif($image, $file),
            'image/webp' => function_exists('imagewebp') && imagewebp($image, $file, quality: $quality),
            'image/avif' => function_exists('imageavif') && imageavif($image, $file, quality: $quality),
            'image/bmp' => function_exists('imagebmp') && imagebmp($image, $file),
            default => throw new \RuntimeException(sprintf('GD cannot write %s images', '' === $mime ? 'these' : $mime)),
        };

        if (false === $written) {
            throw new \RuntimeException(sprintf('GD could not write the image %s as %s; check that your GD build supports it', $file, $mime));
        }
    }

    /**
     * A transparent true colour canvas.
     *
     * @param int<1, max> $width
     * @param int<1, max> $height
     */
    protected function canvas(int $width, int $height): \GdImage
    {
        $canvas = imagecreatetruecolor($width, $height);

        if (false === $canvas) {
            throw new \RuntimeException(sprintf('GD could not create a %d×%d image', $width, $height));
        }

        $canvas = $this->withAlpha($canvas);
        imagefill($canvas, x: 0, y: 0, color: (int) imagecolorallocatealpha($canvas, red: 0, green: 0, blue: 0, alpha: 127));

        return $canvas;
    }

    /**
     * Makes drawing replace pixels, alpha included, and keeps the alpha
     * channel when the image is saved.
     */
    protected function withAlpha(\GdImage $image): \GdImage
    {
        imagealphablending($image, enable: false);
        imagesavealpha($image, enable: true);

        return $image;
    }

    /**
     * The mime type of the `format` option; null when it is not set.
     *
     * @param array<string, mixed> $options
     */
    protected function mime(array $options): ?string
    {
        if (null === $options['format']) {
            return null;
        }

        return Mime::fromExtension($options['format']);
    }
}
