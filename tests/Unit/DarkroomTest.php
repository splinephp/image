<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Spline\Image\Darkroom\GdLib;

class DarkroomTest extends TestCase
{
    public const FIXTURES = __DIR__.'/fixtures';

    public function file(?string $driver = null): string
    {
        if (null !== $driver) {
            return static::FIXTURES.'/image/photo-'.$driver.'.jpg';
        }

        return static::FIXTURES.'/image/photo.jpg';
    }

    public function testCropWithoutPosition(): void
    {
        $darkroom = new GdLib();
        $options = $darkroom->preprocess($this->file(), [
            'crop' => true,
            'width' => 100,
        ]);

        $this->assertSame('center', $options['crop']);
    }

    public function testBlurWithoutPosition(): void
    {
        $darkroom = new GdLib();
        $options = $darkroom->preprocess($this->file(), [
            'blur' => true,
        ]);

        $this->assertSame(10, $options['blur']);
    }

    public function testQualityWithoutValue(): void
    {
        $darkroom = new GdLib();
        $options = $darkroom->preprocess($this->file(), [
            'quality' => null,
        ]);

        $this->assertSame(90, $options['quality']);
    }

    public function testSharpenWithoutValue(): void
    {
        $darkroom = new GdLib();
        $options = $darkroom->preprocess($this->file(), [
            'sharpen' => true,
            'width' => 100,
        ]);

        $this->assertSame(50, $options['sharpen']);
    }

    public function testDefaults(): void
    {
        $darkroom = new GdLib();
        // a PDF has no image dimensions
        $options = $darkroom->preprocess(static::FIXTURES.'/image/blank.pdf');

        $this->assertTrue($options['autoOrient']);
        $this->assertFalse($options['crop']);
        $this->assertFalse($options['blur']);
        $this->assertFalse($options['grayscale']);
        $this->assertSame(0, $options['height']);
        $this->assertSame(90, $options['quality']);
        $this->assertSame(0, $options['width']);
    }

    public function testGlobalOptions(): void
    {
        $darkroom = new GdLib([
            'quality' => 20,
        ]);

        $options = $darkroom->preprocess($this->file());

        $this->assertSame(20, $options['quality']);
    }

    public function testPassedOptions(): void
    {
        $darkroom = new GdLib([
            'quality' => 20,
        ]);

        $options = $darkroom->preprocess($this->file(), [
            'quality' => 30,
        ]);

        $this->assertSame(30, $options['quality']);
    }

    public function testProcess(): void
    {
        $darkroom = new GdLib([
            'quality' => 20,
        ]);

        // process() writes over its input: work on a copy, not the fixture
        copy($this->file(), $file = sys_get_temp_dir().'/spline-darkroom-'.bin2hex(random_bytes(4)).'.jpg');

        try {
            $options = $darkroom->process($file, [
                'quality' => 30,
            ]);
        } finally {
            unlink($file);
        }

        $this->assertSame(30, $options['quality']);
    }

    public function testGrayscaleFixes(): void
    {
        $darkroom = new GdLib();

        // grayscale
        $options = $darkroom->preprocess($this->file(), [
            'grayscale' => true,
        ]);

        $this->assertTrue($options['grayscale']);

        // greyscale
        $options = $darkroom->preprocess($this->file(), [
            'greyscale' => true,
        ]);

        $this->assertTrue($options['grayscale']);
        $this->assertFalse(isset($options['greyscale']));

        // bw
        $options = $darkroom->preprocess($this->file(), [
            'bw' => true,
        ]);

        $this->assertTrue($options['grayscale']);
        $this->assertFalse(isset($options['bw']));
    }

    #[\PHPUnit\Framework\Attributes\RequiresPhpExtension('exif')]
    public function testARotatedPhotoIsPlannedAtItsUprightSize(): void
    {
        $rotated = static::FIXTURES.'/image/rotated.jpg';
        $darkroom = new GdLib();

        $options = $darkroom->preprocess($rotated, ['width' => 20]);
        $this->assertSame([40, 60], [$options['sourceWidth'], $options['sourceHeight']]);
        $this->assertSame([20, 30], [$options['width'], $options['height']]);

        // without auto-orient the photo stays as stored
        $options = $darkroom->preprocess($rotated, ['width' => 20, 'autoOrient' => false]);
        $this->assertSame([60, 40], [$options['sourceWidth'], $options['sourceHeight']]);
    }

    public function testASourceOverThePixelLimitIsRefusedBeforeItIsDecoded(): void
    {
        // photo.jpg is 800 × 533
        $darkroom = new GdLib(['maxPixels' => 400_000]);

        $this->expectException(\Spline\Image\ImageException::class);
        $this->expectExceptionMessage('800 × 533, 0.4 megapixels, over the limit of 0.4 megapixels');

        $darkroom->preprocess($this->file(), ['width' => 100]);
    }

    public function testAnOptionCannotRaiseThePixelLimit(): void
    {
        $darkroom = new GdLib(['maxPixels' => 400_000]);

        $this->expectException(\Spline\Image\ImageException::class);

        $darkroom->preprocess($this->file(), ['width' => 100, 'maxPixels' => PHP_INT_MAX]);
    }

    public function testThePixelLimitCanBeTurnedOff(): void
    {
        $options = (new GdLib(['maxPixels' => null]))->preprocess($this->file(), ['width' => 100]);

        $this->assertSame(800, $options['sourceWidth']);
    }

    public function testTheDefaultPixelLimitIsFiftyMegapixels(): void
    {
        $this->assertSame(50_000_000, \Spline\Image\Darkroom::MAX_PIXELS);
    }
}
