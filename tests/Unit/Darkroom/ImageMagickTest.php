<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit\Darkroom;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spline\Image\Darkroom\ImageMagick;
use Spline\Image\Tests\Support\FilesystemTrait;
use Spline\Image\Tests\Support\RequiresCommand;
use Spline\Image\Tests\Support\RequiresCommandTrait;

#[RequiresCommand('convert')]
#[CoversClass(ImageMagick::class)]
class ImageMagickTest extends TestCase
{
    use FilesystemTrait;
    use RequiresCommandTrait;
    public const FIXTURES = __DIR__.'/../fixtures/image';
    public const TMP = __DIR__.'/Image.Darkroom.ImageMagick';

    /**
     * ImageMagick 7 ships `magick` (the default), 6 only `convert`, which is
     * what Debian and Ubuntu package and so what CI runs. Use whichever exists.
     */
    private string $bin;

    public function setUp(): void
    {
        $bin = null;

        foreach (['magick', 'convert'] as $candidate) {
            if ('' !== trim((string) shell_exec('command -v '.escapeshellarg($candidate)))) {
                $bin = $candidate;
                break;
            }
        }

        if (null === $bin) {
            $this->markTestSkipped('ImageMagick is not installed');
        }

        $this->bin = $bin;

        static::makeDir(static::TMP);
    }

    public function tearDown(): void
    {
        static::removeDir(static::TMP);
    }

    public function testProcess(): void
    {
        $im = new ImageMagick(['bin' => $this->bin]);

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
            'bin' => $this->bin,
            'interlace' => false,
            'threads' => 1,
            'sourceWidth' => 800,
            'sourceHeight' => 533,
        ], $im->process($file));
    }

    public function testSharpen(): void
    {
        $im = new ImageMagick(['bin' => $this->bin]);

        $method = new \ReflectionMethod(get_class($im), 'sharpen');

        $result = $method->invoke($im, '', [
            'sharpen' => 50,
        ]);

        $this->assertSame("-sharpen '0x0.5'", $result);
    }

    public function testSharpenWithoutValue(): void
    {
        $im = new ImageMagick(['bin' => $this->bin]);

        $method = new \ReflectionMethod(get_class($im), 'sharpen');

        $result = $method->invoke($im, '', [
            'sharpen' => null,
        ]);

        $this->assertNull($result);
    }

    public function testSaveWithFormat(): void
    {
        $im = new ImageMagick(['bin' => $this->bin, 'format' => 'webp']);

        copy(static::FIXTURES.'/photo.jpg', $file = static::TMP.'/photo.jpg');
        $this->assertFalse(file_exists($webp = static::TMP.'/photo.webp'));
        $im->process($file);
        $this->assertTrue(file_exists($webp));
    }

    #[DataProvider('keepColorProfileStripMetaProvider')]
    public function testKeepColorProfileStripMeta(string $basename, bool $crop): void
    {
        $im = new ImageMagick([
            'bin' => $this->bin,
            'crop' => $crop,
            'width' => 250, // any transformation
        ]);

        copy(static::FIXTURES.'/'.$basename, $file = static::TMP.'/'.$basename);

        // identify prints its errors to stdout unless they go to /dev/null
        $originalProfile = shell_exec('identify -format "%[profile:icc]" '.escapeshellarg($file).' 2>/dev/null');
        $im->process($file);
        $profile = shell_exec('identify -format "%[profile:icc]" '.escapeshellarg($file).' 2>/dev/null');

        if ('png' === strtolower(pathinfo($basename, PATHINFO_EXTENSION))) {
            // ImageMagick cannot keep a PNG's profile while stripping all other
            // metadata (seen with 7.0.11-14 Q16)
            $this->assertNull($profile);
        } else {
            $this->assertSame($originalProfile, $profile);
        }

        $meta = (string) shell_exec('identify -verbose '.escapeshellarg($file));
        $this->assertStringNotContainsString('photoshop:CaptionWriter', $meta);
        $this->assertStringNotContainsString('GPS', $meta);
    }

    /**
     * @return list<array<int, mixed>>
     */
    public static function keepColorProfileStripMetaProvider(): array
    {
        return [
            ['photo.jpg', false],
            ['photo.jpg', true],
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
}
