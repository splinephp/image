<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Spline\Image\Gravity;

#[CoversClass(Gravity::class)]
class GravityTest extends TestCase
{
    public function testEveryPositionHasAFocalPoint(): void
    {
        $this->assertSame([
            'bottom' => '50% 100%',
            'bottom left' => '0% 100%',
            'bottom right' => '100% 100%',
            'center' => '50% 50%',
            'left' => '0% 50%',
            'right' => '100% 50%',
            'top' => '50% 0%',
            'top left' => '0% 0%',
            'top right' => '100% 0%',
        ], array_combine(
            array_map(static fn (Gravity $g) => $g->value, Gravity::cases()),
            array_map(static fn (Gravity $g) => $g->toPercentageString(), Gravity::cases()),
        ));
    }
}
