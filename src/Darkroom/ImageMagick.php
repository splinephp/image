<?php

declare(strict_types=1);

namespace Spline\Image\Darkroom;

use Spline\Image\Darkroom;
use Spline\Image\Focus;
use Spline\Image\Support\Mime;

/**
 * ImageMagick darkroom, through the `magick` command.
 *
 * @author    Bastian Allgeier <bastian@getkirby.com>
 *
 * @see      https://getkirby.com
 *
 * @copyright Bastian Allgeier
 * @license   https://opensource.org/licenses/MIT
 */
class ImageMagick extends Darkroom
{
    /**
     * Formats that can hold an animation.
     *
     * @var list<string>
     */
    protected static array $animatableTypes = ['gif', 'webp'];

    /**
     * Whether the output keeps every frame: the target format can hold an
     * animation.
     *
     * @param array<string, mixed> $options
     */
    protected function isAnimatable(string $file, array $options): bool
    {
        $format = $options['format'] ?? strtolower(pathinfo($file, PATHINFO_EXTENSION));

        return in_array(strtolower((string) $format), static::$animatableTypes, true);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function autoOrient(string $file, array $options): ?string
    {
        if (true === $options['autoOrient']) {
            return '-auto-orient';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function blur(string $file, array $options): ?string
    {
        if (false !== $options['blur']) {
            return '-blur '.escapeshellarg('0x'.$options['blur']);
        }

        return null;
    }

    /**
     * Keeps GIF and animated WebP frames whole, so the animation survives.
     *
     * @param array<string, mixed> $options
     */
    protected function coalesce(string $file, array $options): ?string
    {
        $mime = Mime::type($file);

        if ('image/gif' === $mime) {
            return '-coalesce';
        }

        // an animated WebP has a VP8X header with the animation flag set
        if ('image/webp' === $mime) {
            $header = (string) @file_get_contents($file, offset: 12, length: 9);

            if (9 === strlen($header) && str_starts_with($header, 'VP8X') && 0 !== (ord($header[8]) & 0x2)) {
                return '-coalesce';
            }
        }

        return null;
    }

    /**
     * The start of the command: binary, thread limit and input file.
     *
     * @param array<string, mixed> $options
     */
    protected function convert(string $file, array $options): string
    {
        $command = escapeshellarg($options['bin']);

        // one thread by default, to keep CPU usage down
        $command .= ' -limit thread '.escapeshellarg((string) $options['threads']);

        // an animation written to a format that cannot hold one would come out
        // as one file per frame: read only the first frame
        if (false === $this->isAnimatable($file, $options)) {
            $file .= '[0]';
        }

        return $command.' '.escapeshellarg($file);
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        return parent::defaults() + [
            'bin' => 'magick',
            'interlace' => false,
            'threads' => 1,
        ];
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function grayscale(string $file, array $options): ?string
    {
        if (true === $options['grayscale']) {
            return '-colorspace gray';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function sharpen(string $file, array $options): ?string
    {
        if (false === is_int($options['sharpen'])) {
            return null;
        }

        $amount = max(1, min(100, $options['sharpen'])) / 100;

        return '-sharpen '.escapeshellarg('0x'.$amount);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function interlace(string $file, array $options): ?string
    {
        if (true === $options['interlace']) {
            return '-interlace line';
        }

        return null;
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    public function process(string $file, array $options = []): array
    {
        $options = $this->preprocess($file, $options);
        $command = [];

        $command[] = $this->convert($file, $options);
        $command[] = $this->strip($file, $options);
        $command[] = $this->interlace($file, $options);
        $command[] = $this->coalesce($file, $options);
        $command[] = $this->grayscale($file, $options);
        $command[] = $this->autoOrient($file, $options);
        $command[] = $this->resize($file, $options);
        $command[] = $this->quality($file, $options);
        $command[] = $this->blur($file, $options);
        $command[] = $this->sharpen($file, $options);
        $command[] = $this->save($file, $options);

        $command = implode(' ', array_filter($command));

        exec($command, $output, $return);

        if (0 !== $return) {
            throw new \RuntimeException('The imagemagick convert command could not be executed: '.$command);
        }

        return $options;
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function quality(string $file, array $options): string
    {
        return '-quality '.escapeshellarg((string) $options['quality']);
    }

    /**
     * @param array<string, mixed> $options
     */
    protected function resize(string $file, array $options): string
    {
        if (false === $options['crop']) {
            return '-thumbnail '.escapeshellarg(sprintf('%sx%s!', $options['width'], $options['height']));
        }

        if ((true === Focus::isFocalPoint($options['crop'])) && $focus = Focus::coords(
            $options['crop'],
            $options['sourceWidth'],
            $options['sourceHeight'],
            $options['width'],
            $options['height']
        )) {
            // Focus::coords() returns ints, but `crop` comes from a URL-parsed
            // filename and this geometry reaches the shell, so escape it too
            return sprintf(
                '-crop %s -resize %s',
                escapeshellarg(sprintf(
                    '%dx%d+%d+%d',
                    $focus['width'],
                    $focus['height'],
                    $focus['x1'],
                    $focus['y1'],
                )),
                escapeshellarg(sprintf('%dx%d^', $options['width'], $options['height'])),
            );
        }

        // the crop position as an ImageMagick gravity
        $gravity = match ($options['crop'] ?? null) {
            'top left' => 'NorthWest',
            'top' => 'North',
            'top right' => 'NorthEast',
            'left' => 'West',
            'right' => 'East',
            'bottom left' => 'SouthWest',
            'bottom' => 'South',
            'bottom right' => 'SouthEast',
            default => 'Center',
        };

        $command = '-thumbnail '.escapeshellarg(sprintf('%sx%s^', $options['width'], $options['height']));
        $command .= ' -gravity '.escapeshellarg($gravity);
        $command .= ' -crop '.escapeshellarg(sprintf('%sx%s+0+0', $options['width'], $options['height']));

        return $command;
    }

    /**
     * The output file, with the `format` option's extension when set.
     *
     * @param array<string, mixed> $options
     */
    protected function save(string $file, array $options): string
    {
        if (null !== $options['format']) {
            $file = pathinfo($file, PATHINFO_DIRNAME).'/'.pathinfo($file, PATHINFO_FILENAME).'.'.$options['format'];
        }

        return escapeshellarg($file);
    }

    /**
     * Strips all metadata from PNGs.
     *
     * @param array<string, mixed> $options
     */
    protected function strip(string $file, array $options): string
    {
        if ('png' === strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            // ImageMagick can't keep the ICC profile while stripping the rest,
            // such as GPS data, so PNGs lose their colour profile too
            // (tested with ImageMagick 7.0.11-14 Q16 x86_64 2021-05-31)
            return '-strip';
        }

        return '';
    }
}
