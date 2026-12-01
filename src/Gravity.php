<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * The named crop positions, and the focal point each one stands for.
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
enum Gravity: string
{
    case BOTTOM = 'bottom';
    case BOTTOM_LEFT = 'bottom left';
    case BOTTOM_RIGHT = 'bottom right';
    case CENTER = 'center';
    case LEFT = 'left';
    case RIGHT = 'right';
    case TOP = 'top';
    case TOP_LEFT = 'top left';
    case TOP_RIGHT = 'top right';

    /**
     * The position as an "x% y%" focal point.
     */
    public function toPercentageString(): string
    {
        return match ($this) {
            self::TOP => '50% 0%',
            self::TOP_LEFT => '0% 0%',
            self::TOP_RIGHT => '100% 0%',
            self::LEFT => '0% 50%',
            self::CENTER => '50% 50%',
            self::RIGHT => '100% 50%',
            self::BOTTOM => '50% 100%',
            self::BOTTOM_LEFT => '0% 100%',
            self::BOTTOM_RIGHT => '100% 100%',
        };
    }
}
