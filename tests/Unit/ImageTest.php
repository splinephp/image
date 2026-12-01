<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Spline\Image\Dimensions;
use Spline\Image\Exif;
use Spline\Image\Image;

#[CoversClass(Image::class)]
class ImageTest extends TestCase
{
    public const FIXTURES = __DIR__.'/fixtures';

    protected function _image(string $file = 'photo.jpg'): Image
    {
        return new Image(static::FIXTURES.'/image/'.$file);
    }

    public function testDimensions(): void
    {
        // jpg
        $file = $this->_image();
        $this->assertInstanceOf(Dimensions::class, $file->dimensions());

        // svg with width and height
        $file = $this->_image('square.svg');
        $this->assertSame(100, $file->dimensions()->width());
        $this->assertSame(100, $file->dimensions()->height());

        // svg with viewBox
        $file = $this->_image('circle.svg');
        $this->assertSame(50, $file->dimensions()->width());
        $this->assertSame(50, $file->dimensions()->height());

        // webp
        $file = $this->_image('landscape.webp');
        $this->assertSame(550, $file->dimensions()->width());
        $this->assertSame(368, $file->dimensions()->height());

        // non-image file
        $file = $this->_image('blank.pdf');
        $this->assertSame(0, $file->dimensions()->width());
        $this->assertSame(0, $file->dimensions()->height());

        // cached object
        $this->assertInstanceOf(Dimensions::class, $file->dimensions());
    }

    public function testExif(): void
    {
        $file = $this->_image();
        $this->assertInstanceOf(Exif::class, $file->exif());
        // cached object
        $this->assertInstanceOf(Exif::class, $file->exif());
    }

    public function testHeight(): void
    {
        $file = $this->_image();
        $this->assertSame(533, $file->height());
    }

    public function testImagesize(): void
    {
        $file = $this->_image();
        $this->assertSame(800, $file->imagesize()[0]);
    }

    public function testIsPortrait(): void
    {
        $file = $this->_image();
        $this->assertFalse($file->isPortrait());
    }

    public function testIsLandscape(): void
    {
        $file = $this->_image();
        $this->assertTrue($file->isLandscape());
    }

    public function testIsSquare(): void
    {
        $file = $this->_image();
        $this->assertFalse($file->isSquare());
    }

    public function testIsResizable(): void
    {
        $this->assertTrue($this->_image()->isResizable());

        // HEIC is deliberately absent from Image::$resizableTypes — the
        // darkroom drivers cannot process it — so the extension alone decides.
        $this->assertFalse($this->_image('photo.heic')->isResizable());
    }

    public function testIsViewable(): void
    {
        $this->assertTrue($this->_image()->isViewable());

        $this->assertFalse($this->_image('photo.heic')->isViewable());
    }

    public function testOrientation(): void
    {
        $file = $this->_image();
        $this->assertSame('landscape', $file->orientation());
    }

    public function testRatio(): void
    {
        $image = $this->_image();
        $this->assertEqualsWithDelta(1.5009380863039, $image->ratio(), 0.0001);
    }

    public function testToArray(): void
    {
        $file = $this->_image();

        $this->assertIsArray($file->toArray()['exif']);
        $this->assertIsArray($file->toArray()['dimensions']);
    }

    public function testWidth(): void
    {
        $file = $this->_image();
        $this->assertSame(800, $file->width());
    }

    #[RequiresPhpExtension('exif')]
    public function testDimensionsOfARotatedPhotoAreUpright(): void
    {
        // stored 60 × 40 with EXIF orientation 6: shown a quarter turn round
        $image = new Image(static::FIXTURES.'/image/rotated.jpg');

        $this->assertSame(40, $image->width());
        $this->assertSame(60, $image->height());
        $this->assertTrue($image->isPortrait());
    }
}
