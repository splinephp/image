<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * @author    Nico Hoffmann <nico@getkirby.com>
 *
 * @see      https://getkirby.com
 *
 * @copyright Bastian Allgeier
 * @license   https://opensource.org/licenses/MIT
 */
class Focus
{
    /**
     * The crop box around the focal point; null when the ratios already match.
     *
     * @return array{x1: int, y1: int, x2: int, y2: int, width: int, height: int}
     */
    public static function coords(
        string $crop,
        int $sourceWidth,
        int $sourceHeight,
        int $width,
        int $height,
    ): ?array {
        [$x, $y] = static::parse($crop);

        $ratioSource = static::ratio($sourceWidth, $sourceHeight);
        $ratioThumb = static::ratio($width, $height);

        // no cropping necessary
        if ($ratioSource == $ratioThumb) {
            return null;
        }

        $width = $sourceWidth;
        $height = $sourceHeight;

        if ($ratioThumb > $ratioSource) {
            $height = $sourceWidth / $ratioThumb;
        } else {
            $width = $sourceHeight * $ratioThumb;
        }

        // focal point in source pixels
        $x = $sourceWidth * $x;
        $y = $sourceHeight * $y;

        $x1 = max(0, $x - $width / 2);
        $y1 = max(0, $y - $height / 2);

        // keep the box inside the image
        if ($x1 + $width > $sourceWidth) {
            $x1 = $sourceWidth - $width;
        }

        if ($y1 + $height > $sourceHeight) {
            $y1 = $sourceHeight - $height;
        }

        return [
            'x1' => (int) floor($x1),
            'y1' => (int) floor($y1),
            'x2' => (int) floor($x1 + $width),
            'y2' => (int) floor($y1 + $height),
            'width' => (int) floor($width),
            'height' => (int) floor($height),
        ];
    }

    public static function isFocalPoint(string $value): bool
    {
        return true === str_contains($value, '%');
    }

    /**
     * Turns any crop value into an "x% y%" focal point: JSON from the former
     * Focus plugin, a named position such as "top left", or a focal point,
     * which is returned as it is. Anything else is the center.
     */
    public static function normalize(string $value): string
    {
        if (true === str_starts_with($value, '{')) {
            $focus = json_decode($value);

            // ignore malformed or partial JSON
            if (is_object($focus) && is_numeric($focus->x ?? null) && is_numeric($focus->y ?? null)) {
                $x = round(100 * $focus->x);
                $y = round(100 * $focus->y);

                return "$x% $y%";
            }

            return Gravity::CENTER->toPercentageString();
        }

        if (false === static::isFocalPoint($value)) {
            return (Gravity::tryFrom($value) ?? Gravity::CENTER)->toPercentageString();
        }

        return $value;
    }

    /**
     * Parses a focal point into [x, y] fractions from 0.0 to 1.0.
     *
     * @return array{float, float}
     */
    public static function parse(string $value): array
    {
        // JSON from the former Focus plugin, validated
        if (true === str_starts_with($value, '{')) {
            $value = static::normalize($value);
        }

        preg_match_all("/(\d{1,3}\.?\d*)[%|,|\s]*/", $value, $points);

        // values with a percent sign are percentages; without, fractions up to 1
        $percent = str_contains($value, '%');

        $coords = array_map(
            static function ($point) use ($percent) {
                $point = (float) $point;
                $point = $percent || $point > 1 ? $point / 100 : $point;

                return round($point, 3);
            },
            $points[1]
        );

        return [(float) ($coords[0] ?? 0.5), (float) ($coords[1] ?? 0.5)];
    }

    /**
     * Width divided by height; 0 when height is 0.
     */
    public static function ratio(int $width, int $height): float
    {
        return 0 !== $height ? $width / $height : 0;
    }
}
