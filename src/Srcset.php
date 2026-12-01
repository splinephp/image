<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * The widths and descriptors of an `<img srcset>`, shared by PhotoLab and
 * Picture.
 *
 * @internal
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class Srcset
{
    /**
     * Turns either form srcset() accepts into width => descriptor pairs.
     *
     * A list of widths describes each by itself (`[480, 960]` → `480w`,
     * `960w`); a map of width to descriptor is checked and kept.
     *
     * @param list<int>|array<int, string> $widths
     *
     * @return array<int, string>
     *
     * @throws \InvalidArgumentException for a width below 1 or a descriptor
     *                                   that is not like `480w` or `1.5x`
     */
    public static function descriptors(array $widths): array
    {
        // a plain list of widths: each one is described by itself
        $byWidth = array_is_list($widths) && [] === array_filter($widths, is_string(...));

        $pairs = [];

        foreach ($widths as $key => $value) {
            $width = $byWidth ? $value : $key;
            $descriptor = $byWidth ? $value.'w' : $value;

            if (!is_int($width) || $width < 1) {
                throw new \InvalidArgumentException(sprintf('A srcset width must be a whole number of at least 1, %s given.', var_export($width, return: true)));
            }

            if (!is_string($descriptor) || 1 !== preg_match('/^(?:[1-9]\d*w|\d+(?:\.\d+)?x)$/', $descriptor)) {
                throw new \InvalidArgumentException(sprintf('%s is not a srcset descriptor: use a width like "480w" or a density like "2x".', var_export($descriptor, return: true)));
            }

            $pairs[$width] = $descriptor;
        }

        return $pairs;
    }
}
