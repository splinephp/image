<?php

declare(strict_types=1);

namespace Spline\Image\Darkroom;

use Jcupitt\Vips\Access;
use Jcupitt\Vips\Config;
use Jcupitt\Vips\Exception as VipsException;
use Jcupitt\Vips\ForeignKeep;
use Jcupitt\Vips\Image as VipsImage;
use Jcupitt\Vips\Interesting;
use Jcupitt\Vips\Interpretation;
use Spline\Image\Darkroom;

/**
 * libvips darkroom, through the jcupitt/vips FFI binding.
 *
 * Resizes and centre crops are done by libvips' `thumbnail` straight from
 * the file, which shrinks while decoding: far faster and lighter on memory
 * than decoding the full image first. Other crops cut the crop box out of
 * the upright source and then resize it.
 *
 * Like the GD driver, an animated GIF or WebP keeps only its first frame.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class Vips extends Darkroom
{
    /**
     * Output formats whose saver takes a `Q` quality option.
     *
     * @var list<string>
     */
    protected static array $qualityFormats = ['avif', 'heic', 'heif', 'j2k', 'jp2', 'jpeg', 'jpg', 'jxl', 'webp'];

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    public function process(string $file, array $options = []): array
    {
        $this->checkHealth();

        $options = $this->preprocess($file, $options);
        $format = strtolower((string) ($options['format'] ?? pathinfo($file, PATHINFO_EXTENSION)));

        // a source whose size could not be read (e.g. HEIC) plans a 0×0 thumb
        if ($options['width'] < 1 || $options['height'] < 1) {
            throw new \RuntimeException(sprintf('The dimensions of %s could not be read, so it cannot be resized', $file));
        }

        try {
            $image = $this->resize($file, $options);
            $image = $this->blur($image, $options);
            $image = $this->grayscale($image, $options);
            $image = $this->sharpen($image, $options);

            // encoding to a buffer runs the whole pipeline, so the source has
            // been read to the end before anything is written over it
            $buffer = $this->encode($image, $format, $options);
        } catch (VipsException $e) {
            throw new \RuntimeException(sprintf('libvips could not process %s: %s', $file, $e->getMessage()), previous: $e);
        }

        $this->save($this->target($file, $options), $buffer);

        return $options;
    }

    /**
     * Fails with the fix in the message when the binding, FFI or libvips
     * itself is missing, instead of an error from deep inside the stack.
     */
    protected function checkHealth(): void
    {
        if (false === class_exists(VipsImage::class)) {
            throw new \RuntimeException('Image processing with libvips requires the jcupitt/vips package. Install it with `composer require jcupitt/vips`.');
        }

        if (false === extension_loaded('ffi')) {
            throw new \RuntimeException('Image processing with libvips requires the ffi PHP extension. Enable it in your php.ini or rebuild PHP with ffi support.');
        }

        try {
            Config::version();
        } catch (\Throwable $e) {
            throw new \RuntimeException('libvips could not be loaded. Check that libvips is installed and that `ffi.enable` allows FFI outside preloading (`ffi.enable=true`): '.$e->getMessage(), previous: $e);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        return parent::defaults() + [
            'interlace' => false,
        ];
    }

    /**
     * Loads, orients and resizes or crops the image.
     *
     * @param array<string, mixed> $options
     */
    protected function resize(string $file, array $options): VipsImage
    {
        $width = (int) $options['width'];
        $height = (int) $options['height'];

        $thumbnail = [
            'height' => $height,
            'no_rotate' => false === $options['autoOrient'],
        ];

        // fast path: shrink while decoding
        if (false === $options['crop']) {
            return VipsImage::thumbnail($file, $width, $thumbnail + ['size' => 'force']);
        }

        if ('center' === $options['crop']) {
            return VipsImage::thumbnail($file, $width, $thumbnail + ['crop' => Interesting::CENTRE]);
        }

        $image = $this->load($file);

        if (true === $options['autoOrient']) {
            $image = $image->autorot();
        }

        $box = $this->cropBox($options);

        if (null !== $box) {
            $image = $image->crop($box['x'], $box['y'], $box['width'], $box['height']);
        }

        return $image->thumbnail_image($width, [
            'height' => $height,
            'size' => 'force',
            'no_rotate' => true,
        ]);
    }

    /**
     * Loads the whole image with random access, which autorot() and an
     * arbitrary crop need.
     *
     * libvips caches random-access loads by filename, so a file overwritten
     * since an earlier load in this process, e.g. in a queue worker, would
     * come back as the old image. `revalidate` (libvips 8.15+) checks the
     * file again; older versions load from a buffer, which is not cached.
     */
    protected function load(string $file): VipsImage
    {
        if (Config::atLeast(8, 15)) {
            return VipsImage::newFromFile($file, ['access' => Access::RANDOM, 'revalidate' => true]);
        }

        $buffer = @file_get_contents($file);

        if (false === $buffer) {
            throw new \RuntimeException(sprintf('%s could not be read', $file));
        }

        return VipsImage::newFromBuffer($buffer);
    }

    /**
     * Applies a gaussian blur; the amount is the sigma, as in ImageMagick.
     *
     * @param array<string, mixed> $options
     */
    protected function blur(VipsImage $image, array $options): VipsImage
    {
        if (false === $options['blur']) {
            return $image;
        }

        return $image->gaussblur((float) $options['blur']);
    }

    /**
     * Desaturates the image, keeping its colourspace and band count so the
     * output stays the RGB image it came in as.
     *
     * @param array<string, mixed> $options
     */
    protected function grayscale(VipsImage $image, array $options): VipsImage
    {
        if (false === $options['grayscale']) {
            return $image;
        }

        $interpretation = $image->interpretation;
        $gray = $image->colourspace(Interpretation::B_W);

        try {
            return $gray->colourspace($interpretation);
        } catch (VipsException) {
            // tags like multiband have no route back: settle on sRGB
            return $gray->colourspace(Interpretation::SRGB);
        }
    }

    /**
     * Sharpens with a 3×3 unsharp mask, scaled by the 1–100 amount.
     *
     * @param array<string, mixed> $options
     */
    protected function sharpen(VipsImage $image, array $options): VipsImage
    {
        if (false === is_int($options['sharpen'])) {
            return $image;
        }

        $amount = max(1, min(100, $options['sharpen']));
        $corner = $amount >= 10 ? $amount * -0.01 : 0;
        $edge = $amount * -0.025;
        $centre = 1 - 4 * $corner - 4 * $edge;

        $mask = VipsImage::newFromArray([
            [$corner, $edge, $corner],
            [$edge, $centre, $edge],
            [$corner, $edge, $corner],
        ], scale: 1, offset: 0);

        return $image->conv($mask)->cast($image->format);
    }

    /**
     * Encodes the image in the output format, keeping only its colour
     * profile: EXIF, XMP and IPTC, including GPS data, are dropped.
     *
     * @param array<string, mixed> $options
     */
    protected function encode(VipsImage $image, string $format, array $options): string
    {
        $save = Config::atLeast(8, 15) ? ['keep' => ForeignKeep::ICC] : ['strip' => true];

        if (in_array($format, static::$qualityFormats, true)) {
            $save['Q'] = (int) $options['quality'];
        }

        if (in_array($format, ['jpg', 'jpeg'], true)) {
            $save['optimize_coding'] = true;
            $save['interlace'] = true === $options['interlace'];

            // JPEG has no alpha: put transparent areas on white, not black
            if ($image->hasAlpha()) {
                $image = $image->flatten(['background' => [255, 255, 255]]);
            }
        }

        if ('png' === $format) {
            $save['interlace'] = true === $options['interlace'];
        }

        return $image->writeToBuffer('.'.$format, $save);
    }

    /**
     * The file the result is written to: the source, or the source with the
     * extension of the requested format, as the ImageMagick driver does.
     *
     * @param array<string, mixed> $options
     */
    protected function target(string $file, array $options): string
    {
        if (null === $options['format']) {
            return $file;
        }

        return pathinfo($file, PATHINFO_DIRNAME).'/'.pathinfo($file, PATHINFO_FILENAME).'.'.$options['format'];
    }

    /**
     * Writes the result atomically, so a reader never sees half a file.
     */
    protected function save(string $target, string $buffer): void
    {
        $tmp = dirname($target).'/.'.basename($target).'.'.bin2hex(random_bytes(6));

        if (false === @file_put_contents($tmp, $buffer) || false === @rename($tmp, $target)) {
            @unlink($tmp);

            throw new \RuntimeException(sprintf('The processed image could not be written to %s', $target));
        }
    }
}
