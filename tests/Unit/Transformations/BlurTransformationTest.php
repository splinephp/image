<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit\Transformations;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Spline\Image\File;
use Spline\Image\Storage;
use Spline\Image\Tests\Support\FilesystemTrait;
use Spline\Image\Transformations\BlurTransformation;

#[CoversClass(BlurTransformation::class)]
class BlurTransformationTest extends TestCase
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
        $transformation = new BlurTransformation(15);

        $this->assertSame('blur', $transformation->name());
        // keyed as the Darkroom expects it, so the stored job replays the blur
        $this->assertSame(['blur' => 15], $transformation->config());
    }

    public function testIntensityIsClampedToMinimumOfOne(): void
    {
        $this->assertSame(['blur' => 1], (new BlurTransformation(0))->config());
        $this->assertSame(['blur' => 1], (new BlurTransformation(-5))->config());
        $this->assertSame(['blur' => 10], (new BlurTransformation())->config());
    }

    public function testApplyToResizableImage(): void
    {
        $file = new File($this->tmp.'/photo.png', disk: 'default', storage: $this->storage);

        $result = (new BlurTransformation(10))->apply($file, $this->storage);

        $this->assertSame('photo-blur10.png', basename($result['root']));
        $this->assertSame('photo-blur10.png', basename($result['url']));
        $this->assertStringStartsWith('/media/images/default/', $result['url']);
    }

    public function testApplyToNonResizableFile(): void
    {
        $file = new File($this->tmp.'/notes.txt', disk: 'default', storage: $this->storage);

        $result = (new BlurTransformation())->apply($file, $this->storage);

        $this->assertSame($file->root(), $result['root']);
        $this->assertSame($file->mediaUrl(), $result['url']);
    }
}
