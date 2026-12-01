<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit\Transformations;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Spline\Image\File;
use Spline\Image\Storage;
use Spline\Image\Tests\Support\FilesystemTrait;
use Spline\Image\Transformations\SharpenTransformation;

#[CoversClass(SharpenTransformation::class)]
class SharpenTransformationTest extends TestCase
{
    use FilesystemTrait;
    private string $tmp;
    private Storage $storage;

    protected function setUp(): void
    {
        $this->tmp = sys_get_temp_dir().'/spline-image-'.uniqid();
        mkdir($this->tmp, 0o777, recursive: true);

        $image = imagecreatetruecolor(10, 10);
        imagepng($image, $this->tmp.'/photo.png');

        file_put_contents($this->tmp.'/notes.txt', 'text');

        $this->storage = new Storage();
    }

    protected function tearDown(): void
    {
        static::removeDir($this->tmp);
    }

    public function testNameAndConfig(): void
    {
        $transformation = new SharpenTransformation(75);

        $this->assertSame('sharpen', $transformation->name());
        // keyed as the Darkroom expects it, so the stored job replays the sharpen
        $this->assertSame(['sharpen' => 75], $transformation->config());
    }

    public function testAmountIsClampedToMinimumOfZero(): void
    {
        $this->assertSame(['sharpen' => 0], (new SharpenTransformation(-10))->config());
        $this->assertSame(['sharpen' => 50], (new SharpenTransformation())->config());
    }

    public function testApplyToResizableImage(): void
    {
        $file = new File($this->tmp.'/photo.png', disk: 'default', storage: $this->storage);

        $result = (new SharpenTransformation(50))->apply($file, $this->storage);

        // the token keeps the sharpened variant apart from the original
        $this->assertSame('photo-sharpen50.png', basename($result['root']));
        $this->assertSame('photo-sharpen50.png', basename($result['url']));
        $this->assertStringStartsWith('/media/images/default/', $result['url']);
    }

    public function testApplyToNonResizableFile(): void
    {
        $file = new File($this->tmp.'/notes.txt', disk: 'default', storage: $this->storage);

        $result = (new SharpenTransformation())->apply($file, $this->storage);

        $this->assertSame($file->root(), $result['root']);
        $this->assertSame($file->mediaUrl(), $result['url']);
    }
}
