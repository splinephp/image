<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit\Darkroom;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Spline\Image\Darkroom\GdLib;
use Spline\Image\Tests\Support\FilesystemTrait;

#[RequiresPhpExtension('gd')]
#[CoversClass(GdLib::class)]
class GdLibTest extends TestCase
{
    use FilesystemTrait;

    public const FIXTURES = __DIR__.'/../fixtures/image';
    public const TMP = __DIR__.'/Image.Darkroom.GdLib';

    public function setUp(): void
    {
        static::makeDir(static::TMP);
    }

    public function tearDown(): void
    {
        static::removeDir(static::TMP);
    }

    public function testProcess(): void
    {
        $gd = new GdLib();

        copy(static::FIXTURES.'/photo.jpg', $file = static::TMP.'/photo.jpg');

        $this->assertSame([
            'autoOrient' => true,
            'blur' => false,
            'crop' => false,
            'format' => null,
            'grayscale' => false,
            'height' => 533,
            'maxPixels' => 50000000,
            'quality' => 90,
            'scaleHeight' => 1.0,
            'scaleWidth' => 1.0,
            'sharpen' => null,
            'width' => 800,
            'sourceWidth' => 800,
            'sourceHeight' => 533,
        ], $gd->process($file));
    }

    public function testProcessWithResize(): void
    {
        $gd = new GdLib();
        copy(static::FIXTURES.'/photo.jpg', $file = static::TMP.'/photo.jpg');

        $result = $gd->process($file, ['width' => 100]);

        $this->assertSame(100, $result['width']);
        $this->assertSame([100, 67], array_slice(getimagesize($file) ?: [], 0, 2));
    }

    public function testProcessWithCenterCrop(): void
    {
        $gd = new GdLib();
        copy(static::FIXTURES.'/photo.jpg', $file = static::TMP.'/photo.jpg');

        $result = $gd->process($file, ['width' => 100, 'height' => 80, 'crop' => true]);

        $this->assertSame('center', $result['crop']);
        $this->assertSame([100, 80], array_slice(getimagesize($file) ?: [], 0, 2));
    }

    public function testProcessWithCropAnchor(): void
    {
        $gd = new GdLib();
        copy(static::FIXTURES.'/photo.jpg', $file = static::TMP.'/photo.jpg');

        $result = $gd->process($file, ['width' => 100, 'height' => 100, 'crop' => 'top left']);

        $this->assertSame('top left', $result['crop']);
        $this->assertSame([100, 100], array_slice(getimagesize($file) ?: [], 0, 2));
    }

    public function testProcessWithFocalPointCrop(): void
    {
        $gd = new GdLib();
        copy(static::FIXTURES.'/photo.jpg', $file = static::TMP.'/photo.jpg');

        $result = $gd->process($file, ['width' => 100, 'height' => 100, 'crop' => '30%,60%']);

        $this->assertSame('30%,60%', $result['crop']);
        $this->assertSame([100, 100], array_slice(getimagesize($file) ?: [], 0, 2));
    }

    public function testProcessWithBlur(): void
    {
        $gd = new GdLib();
        copy(static::FIXTURES.'/photo.jpg', $file = static::TMP.'/photo.jpg');

        $this->assertSame(10, $gd->process($file, ['blur' => true])['blur']);

        $this->assertSame(3, $gd->process($file, ['blur' => 3])['blur']);
    }

    public function testProcessWithGrayscale(): void
    {
        $gd = new GdLib();
        copy(static::FIXTURES.'/photo.jpg', $file = static::TMP.'/photo.jpg');

        $result = $gd->process($file, ['grayscale' => true, 'width' => 50]);

        $this->assertTrue($result['grayscale']);

        // verify pixels are actually desaturated
        $image = imagecreatefromjpeg($file);
        $this->assertNotFalse($image);
        $rgb = imagecolorat($image, x: 25, y: 20);
        $r = ($rgb >> 16) & 0xFF;
        $g = ($rgb >> 8) & 0xFF;
        $b = $rgb & 0xFF;

        $this->assertLessThanOrEqual(2, max($r, $g, $b) - min($r, $g, $b));
    }

    public function testProcessWithSharpen(): void
    {
        $gd = new GdLib();
        copy(static::FIXTURES.'/photo.jpg', $file = static::TMP.'/photo.jpg');

        $this->assertSame(50, $gd->process($file, ['sharpen' => true])['sharpen']);
        $this->assertSame(25, $gd->process($file, ['sharpen' => 25])['sharpen']);
    }

    public function testProcessWithoutAutoOrient(): void
    {
        $gd = new GdLib(['autoOrient' => false]);
        copy(static::FIXTURES.'/photo.jpg', $file = static::TMP.'/photo.jpg');

        $this->assertFalse($gd->process($file)['autoOrient']);
    }

    public function testProcessWithFormat(): void
    {
        $gd = new GdLib(['format' => 'webp']);
        copy(static::FIXTURES.'/photo.jpg', $file = static::TMP.'/photo.jpg');
        $this->assertSame('webp', $gd->process($file)['format']);
    }

    /**
     * A small image with a hard vertical edge, for the filter tests.
     */
    private static function edge(): \GdImage
    {
        $image = imagecreatetruecolor(10, 10);
        imagefilledrectangle($image, x1: 0, y1: 0, x2: 4, y2: 9, color: (int) imagecolorallocate($image, red: 60, green: 60, blue: 60));
        imagefilledrectangle($image, x1: 5, y1: 0, x2: 9, y2: 9, color: (int) imagecolorallocate($image, red: 190, green: 190, blue: 190));

        return $image;
    }

    public function testSharpen(): void
    {
        $method = new \ReflectionMethod(GdLib::class, 'sharpen');
        $image = self::edge();

        $method->invoke(new GdLib(), $image, ['sharpen' => 50]);

        // the dark side of the edge gets darker, the light side lighter
        $this->assertLessThan(60, imagecolorat($image, x: 4, y: 5) & 0xFF);
        $this->assertGreaterThan(190, imagecolorat($image, x: 5, y: 5) & 0xFF);
    }

    public function testSharpenWithoutValue(): void
    {
        $method = new \ReflectionMethod(GdLib::class, 'sharpen');
        $image = self::edge();

        $method->invoke(new GdLib(), $image, ['sharpen' => null]);

        $this->assertSame(60, imagecolorat($image, x: 4, y: 5) & 0xFF);
        $this->assertSame(190, imagecolorat($image, x: 5, y: 5) & 0xFF);
    }

    public function testAutoOrient(): void
    {
        // stored 60×40 with an orientation that turns it upright to 40×60
        copy(static::FIXTURES.'/rotated.jpg', $file = static::TMP.'/rotated.jpg');
        (new GdLib())->process($file);
        $this->assertSame([40, 60], array_slice(getimagesize($file) ?: [], 0, 2));

        copy(static::FIXTURES.'/rotated.jpg', $file);
        (new GdLib(['autoOrient' => false]))->process($file);
        $this->assertSame([60, 40], array_slice(getimagesize($file) ?: [], 0, 2));
    }

    /**
     * @phpstan-impure the file is rewritten between reads
     */
    private static function pixel(string $png, int $x, int $y): int
    {
        $image = imagecreatefrompng($png);
        self::assertNotFalse($image);

        return (int) imagecolorat($image, x: $x, y: $y);
    }

    public function testCropKeepsTheAnchoredEdge(): void
    {
        // left half black, right half white
        $image = imagecreatetruecolor(200, 100);
        imagefilledrectangle($image, x1: 100, y1: 0, x2: 199, y2: 99, color: (int) imagecolorallocate($image, red: 255, green: 255, blue: 255));
        imagepng($image, $file = static::TMP.'/halves.png');

        (new GdLib())->process($file, ['width' => 50, 'height' => 50, 'crop' => 'left']);
        $this->assertSame(0, self::pixel($file, 25, 25) & 0xFF);

        imagepng($image, $file);
        (new GdLib())->process($file, ['width' => 50, 'height' => 50, 'crop' => 'right']);
        $this->assertSame(255, self::pixel($file, 25, 25) & 0xFF);
    }

    public function testKeepsTransparency(): void
    {
        $image = imagecreatetruecolor(40, 40);
        imagealphablending($image, enable: false);
        imagesavealpha($image, enable: true);
        imagefill($image, x: 0, y: 0, color: (int) imagecolorallocatealpha($image, red: 0, green: 0, blue: 0, alpha: 127));
        imagepng($image, $file = static::TMP.'/clear.png');

        (new GdLib())->process($file, ['width' => 20, 'height' => 20, 'crop' => true]);

        $result = imagecreatefrompng($file);
        $this->assertNotFalse($result);
        $this->assertSame(127, (imagecolorat($result, x: 10, y: 10) >> 24) & 0x7F);
    }

    public function testRefusesUnreadableImage(): void
    {
        file_put_contents($broken = static::TMP.'/broken.jpg', 'not an image');

        $this->expectException(\RuntimeException::class);

        (new GdLib())->process($broken);
    }
}
