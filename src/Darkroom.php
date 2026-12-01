<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * @author    Bastian Allgeier <bastian@getkirby.com>
 * @author    Maarten Thiebou
 *
 * @see      https://getkirby.com
 *
 * @copyright Bastian Allgeier GmbH
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
abstract class Darkroom implements DarkroomInterface
{
    /**
     * The default limit on a source image's pixel count: 50 megapixels,
     * a little above a full-frame camera. The header is read before the image
     * is decoded, so a small file that would decode to gigabytes of memory is
     * refused first.
     */
    public const MAX_PIXELS = 50_000_000;

    /**
     * @param array<string, mixed> $settings
     */
    public function __construct(
        protected array $settings = [],
    ) {
        $this->settings = [...$this->defaults(), ...$settings];
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaults(): array
    {
        return [
            'autoOrient' => true,
            'blur' => false,
            'crop' => false,
            'format' => null,
            'grayscale' => false,
            'height' => null,
            'maxPixels' => self::MAX_PIXELS,
            'quality' => 90,
            'scaleHeight' => null,
            'scaleWidth' => null,
            'sharpen' => null,
            'width' => null,
        ];
    }

    /**
     * Normalizes all thumb options.
     *
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    protected function options(array $options = []): array
    {
        $options = [...$this->settings, ...$options];

        // shorthands: `true` means a default value, greyscale and bw are aliases
        if (true === $options['crop']) {
            $options['crop'] = 'center';
        }

        if (true === $options['blur']) {
            $options['blur'] = 10;
        }

        if (true === isset($options['greyscale'])) {
            $options['grayscale'] = $options['greyscale'];
            unset($options['greyscale']);
        }

        if (true === isset($options['bw'])) {
            $options['grayscale'] = $options['bw'];
            unset($options['bw']);
        }

        if (true === $options['sharpen']) {
            $options['sharpen'] = 50;
        }

        $options['quality'] ??= $this->settings['quality'];

        return $options;
    }

    /**
     * Adds the source size, thumb size and scale to the normalized options.
     *
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    public function preprocess(string $file, array $options = []): array
    {
        $options = $this->options($options);
        $image = new Image($file);
        $dimensions = $image->dimensions();

        // dimensions() reports a rotated photo at its upright size, the size
        // auto-orient turns it into; without auto-orient it keeps the stored one
        if (false === $options['autoOrient'] && in_array($image->exif()->orientation(), [5, 6, 7, 8], true)) {
            $dimensions = new Dimensions($dimensions->height, $dimensions->width);
        }

        // the limit is the darkroom's own setting: an option passed with one
        // image, or stored in a job, cannot raise it
        $maxPixels = $this->settings['maxPixels'];

        if (is_int($maxPixels) && $maxPixels > 0 && $dimensions->width() * $dimensions->height() > $maxPixels) {
            throw ImageException::tooManyPixels($file, $dimensions->width(), $dimensions->height(), $maxPixels);
        }

        $options['sourceWidth'] = $dimensions->width();
        $options['sourceHeight'] = $dimensions->height();

        $thumbDimensions = $dimensions->thumb($options);

        $options['width'] = $thumbDimensions->width();
        $options['height'] = $thumbDimensions->height();

        // scale ratio compared to the source dimensions
        $options['scaleWidth'] = Focus::ratio(
            $options['width'],
            $options['sourceWidth']
        );
        $options['scaleHeight'] = Focus::ratio(
            $options['height'],
            $options['sourceHeight']
        );

        return $options;
    }

    /**
     * The area of the upright source to keep: it has the thumb's aspect
     * ratio, placed on the focal point or against the anchor's edges.
     * Null when the source already has that ratio.
     *
     * @param array<string, mixed> $options
     *
     * @return array{x: int, y: int, width: int, height: int}|null
     */
    protected function cropBox(array $options): ?array
    {
        $sourceWidth = (int) $options['sourceWidth'];
        $sourceHeight = (int) $options['sourceHeight'];
        $width = (int) $options['width'];
        $height = (int) $options['height'];

        if (true === Focus::isFocalPoint((string) $options['crop'])) {
            $focus = Focus::coords((string) $options['crop'], $sourceWidth, $sourceHeight, $width, $height);

            return null === $focus ? null : [
                'x' => $focus['x1'],
                'y' => $focus['y1'],
                'width' => $focus['width'],
                'height' => $focus['height'],
            ];
        }

        $ratio = $width / $height;

        if (abs($sourceWidth / $sourceHeight - $ratio) < 0.0001) {
            return null;
        }

        $boxWidth = min($sourceWidth, max(1, (int) round($sourceHeight * $ratio)));
        $boxHeight = min($sourceHeight, max(1, (int) round($sourceWidth / $ratio)));

        $anchor = (string) $options['crop'];

        $x = match (true) {
            str_contains($anchor, 'left') => 0,
            str_contains($anchor, 'right') => $sourceWidth - $boxWidth,
            default => intdiv($sourceWidth - $boxWidth, 2),
        };

        $y = match (true) {
            str_contains($anchor, 'top') => 0,
            str_contains($anchor, 'bottom') => $sourceHeight - $boxHeight,
            default => intdiv($sourceHeight - $boxHeight, 2),
        };

        return ['x' => $x, 'y' => $y, 'width' => $boxWidth, 'height' => $boxHeight];
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    abstract public function process(string $file, array $options = []): array;
}
