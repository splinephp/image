<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit\Darkroom;

use Jcupitt\Vips\Config;
use Jcupitt\Vips\Image as VipsImage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spline\Image\Darkroom\Vips;
use Spline\Image\Focus;
use Spline\Image\Tests\Support\FilesystemTrait;

#[CoversClass(Vips::class)]
class VipsTest extends TestCase
{
    use FilesystemTrait;

    public const FIXTURES = __DIR__.'/../fixtures/image';
    public const TMP = __DIR__.'/Image.Darkroom.Vips';

    public function setUp(): void
    {
        if (!class_exists(VipsImage::class) || !extension_loaded('ffi')) {
            $this->markTestSkipped('jcupitt/vips or ext-ffi is not installed');
        }

        try {
            Config::version();
        } catch (\Throwable) {
            $this->markTestSkipped('libvips is not installed');
        }

        static::makeDir(static::TMP);
    }

    public function tearDown(): void
    {
        static::removeDir(static::TMP);
    }

    private function fixture(string $basename): string
    {
        copy(static::FIXTURES.'/'.$basename, $file = static::TMP.'/'.$basename);

        return $file;
    }

    /**
     * Reads a result back, past libvips' cache of earlier loads of the same path.
     */
    private static function load(string $file): VipsImage
    {
        return VipsImage::newFromFile($file, ['revalidate' => true]);
    }

    /**
     * @return array{0: int, 1: int, mime: string}
     */
    private function imageSize(string $file): array
    {
        $size = getimagesize($file);
        $this->assertIsArray($size);

        return [$size[0], $size[1], 'mime' => $size['mime']];
    }

    public function testProcess(): void
    {
        $file = $this->fixture('photo.jpg');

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
            'interlace' => false,
            'sourceWidth' => 800,
            'sourceHeight' => 533,
        ], (new Vips())->process($file));

        $this->assertSame([800, 533, 'mime' => 'image/jpeg'], $this->imageSize($file));
    }

    public function testResize(): void
    {
        $file = $this->fixture('photo.jpg');

        (new Vips())->process($file, ['width' => 300]);

        $this->assertSame([300, 200, 'mime' => 'image/jpeg'], $this->imageSize($file));
    }

    /**
     * @return list<array{0: string|bool}>
     */
    public static function cropProvider(): array
    {
        return [[true], ['top left'], ['bottom right'], ['left'], ['30% 70%']];
    }

    #[DataProvider('cropProvider')]
    public function testCrop(string|bool $crop): void
    {
        $file = $this->fixture('photo.jpg');

        (new Vips())->process($file, ['width' => 300, 'height' => 300, 'crop' => $crop]);

        $this->assertSame([300, 300, 'mime' => 'image/jpeg'], $this->imageSize($file));
    }

    /**
     * @return list<array{0: int, 1: int, 2: string, 3: array{x: int, y: int, width: int, height: int}}>
     */
    public static function cropBoxProvider(): array
    {
        return [
            // landscape source to a square: the box spans the full height
            [800, 533, 'top left', ['x' => 0, 'y' => 0, 'width' => 533, 'height' => 533]],
            [800, 533, 'left', ['x' => 0, 'y' => 0, 'width' => 533, 'height' => 533]],
            [800, 533, 'top', ['x' => 133, 'y' => 0, 'width' => 533, 'height' => 533]],
            [800, 533, 'right', ['x' => 267, 'y' => 0, 'width' => 533, 'height' => 533]],
            // portrait source to a square: the box spans the full width
            [400, 1000, 'top', ['x' => 0, 'y' => 0, 'width' => 400, 'height' => 400]],
            [400, 1000, 'left', ['x' => 0, 'y' => 300, 'width' => 400, 'height' => 400]],
            [400, 1000, 'bottom right', ['x' => 0, 'y' => 600, 'width' => 400, 'height' => 400]],
        ];
    }

    /**
     * @param array{x: int, y: int, width: int, height: int} $expected
     */
    #[DataProvider('cropBoxProvider')]
    public function testCropBox(int $sourceWidth, int $sourceHeight, string $crop, array $expected): void
    {
        $method = new \ReflectionMethod(Vips::class, 'cropBox');

        $this->assertSame($expected, $method->invoke(new Vips(), [
            'crop' => $crop,
            'sourceWidth' => $sourceWidth,
            'sourceHeight' => $sourceHeight,
            'width' => 300,
            'height' => 300,
        ]));
    }

    public function testCropBoxFollowsFocalPoint(): void
    {
        $method = new \ReflectionMethod(Vips::class, 'cropBox');
        $focus = Focus::coords('30% 70%', 800, 533, 300, 100);
        $this->assertNotNull($focus);

        $this->assertSame([
            'x' => $focus['x1'],
            'y' => $focus['y1'],
            'width' => $focus['width'],
            'height' => $focus['height'],
        ], $method->invoke(new Vips(), [
            'crop' => '30% 70%',
            'sourceWidth' => 800,
            'sourceHeight' => 533,
            'width' => 300,
            'height' => 100,
        ]));
    }

    public function testCropBoxIsNullWhenRatioMatches(): void
    {
        $method = new \ReflectionMethod(Vips::class, 'cropBox');

        $this->assertNull($method->invoke(new Vips(), [
            'crop' => 'top left',
            'sourceWidth' => 800,
            'sourceHeight' => 400,
            'width' => 300,
            'height' => 150,
        ]));
    }

    public function testAutoOrient(): void
    {
        // stored 60×40 with an orientation that turns it upright to 40×60
        $file = $this->fixture('rotated.jpg');
        (new Vips())->process($file, ['width' => 200]);
        $this->assertSame([40, 60], array_slice($this->imageSize($file), 0, 2));

        $file = $this->fixture('rotated.jpg');
        (new Vips())->process($file, ['width' => 200, 'height' => 200, 'crop' => 'top']);
        $this->assertSame([200, 200], array_slice($this->imageSize($file), 0, 2));
    }

    public function testCropReadsAFileOverwrittenSinceAnEarlierLoad(): void
    {
        // the same source written to two paths
        VipsImage::newFromFile(static::FIXTURES.'/landscape.webp')->writeToFile($expected = static::TMP.'/expected.jpg');
        copy($expected, $landscape = static::TMP.'/landscape.jpg');

        // prime libvips' cache with another image at the path that is cropped
        $file = $this->fixture('photo.jpg');
        VipsImage::newFromFile($file, ['access' => 'random'])->avg();
        copy($landscape, $file);

        $options = ['width' => 100, 'height' => 100, 'crop' => 'top left'];
        (new Vips())->process($file, $options);
        (new Vips())->process($expected, $options);

        $this->assertSame(
            md5(self::load($expected)->writeToBuffer('.png')),
            md5(self::load($file)->writeToBuffer('.png')),
            'the crop was made from the cached image, not the file on disk',
        );
    }

    public function testWithoutAutoOrient(): void
    {
        $file = $this->fixture('rotated.jpg');

        (new Vips())->process($file, ['width' => 200, 'autoOrient' => false]);

        $this->assertSame([60, 40], array_slice($this->imageSize($file), 0, 2));
    }

    public function testSaveWithFormat(): void
    {
        $file = $this->fixture('photo.jpg');
        $this->assertFileDoesNotExist($webp = static::TMP.'/photo.webp');

        (new Vips(['format' => 'webp']))->process($file, ['width' => 300]);

        $this->assertSame([300, 200, 'mime' => 'image/webp'], $this->imageSize($webp));
    }

    public function testGrayscaleStaysRgb(): void
    {
        $file = $this->fixture('photo.jpg');

        (new Vips())->process($file, ['width' => 100, 'grayscale' => true]);

        $image = self::load($file);
        $this->assertSame(3, $image->bands);

        [$r, $g, $b] = $image->getpoint(50, 30);
        $this->assertEqualsWithDelta($r, $g, 2);
        $this->assertEqualsWithDelta($g, $b, 2);
    }

    public function testBlurAndSharpenKeepSize(): void
    {
        $file = $this->fixture('photo.jpg');

        (new Vips())->process($file, ['width' => 300, 'blur' => true]);
        $this->assertSame([300, 200], array_slice($this->imageSize($file), 0, 2));

        $file = $this->fixture('photo.jpg');

        (new Vips())->process($file, ['width' => 300, 'sharpen' => true]);
        $this->assertSame([300, 200], array_slice($this->imageSize($file), 0, 2));
    }

    public function testJpegFlattensTransparencyOnWhite(): void
    {
        // a fully transparent 20×20 PNG
        VipsImage::black(20, 20, ['bands' => 4])->copy(['interpretation' => 'srgb'])->writeToFile($png = static::TMP.'/clear.png');

        (new Vips(['format' => 'jpg']))->process($png, ['width' => 10]);

        $image = self::load(static::TMP.'/clear.jpg');
        $this->assertSame(3, $image->bands);

        foreach ($image->getpoint(5, 5) as $channel) {
            $this->assertGreaterThan(250, $channel);
        }
    }

    #[DataProvider('keepColorProfileStripMetaProvider')]
    public function testKeepColorProfileStripMeta(string $basename, bool $crop): void
    {
        $file = $this->fixture($basename);
        $profile = self::load($file)->get('icc-profile-data');

        (new Vips(['crop' => $crop, 'width' => 250]))->process($file);

        $image = self::load($file);
        $fields = $image->getFields();

        // the colour profile is kept, also for PNG
        $this->assertContains('icc-profile-data', $fields);
        $this->assertSame($profile, $image->get('icc-profile-data'));

        // all other metadata, GPS included, is dropped
        $this->assertNotContains('xmp-data', $fields);
        $this->assertNotContains('iptc-data', $fields);
        $this->assertEmpty(preg_grep('/gps/i', $fields));
    }

    /**
     * @return list<array{0: string, 1: bool}>
     */
    public static function keepColorProfileStripMetaProvider(): array
    {
        return [
            ['p3-gps.jpg', false],
            ['p3-gps.jpg', true],
            ['p3-gps.webp', false],
            ['p3-gps.webp', true],
            ['p3-gps.png', false],
            ['p3-gps.png', true],
            ['srgb-gps.png', false],
            ['srgb-gps.png', true],
        ];
    }

    public function testRefusesSourceWithUnreadableDimensions(): void
    {
        $file = $this->fixture('photo.heic');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('could not be read');

        (new Vips())->process($file, ['width' => 200]);
    }
}
