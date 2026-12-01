<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit\Transformations;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Spline\Image\File;
use Spline\Image\Storage;
use Spline\Image\Tests\Support\FilesystemTrait;
use Spline\Image\Transformations\CropTransformation;

#[CoversClass(CropTransformation::class)]
class CropTransformationTest extends TestCase
{
    use FilesystemTrait;
    private string $tmp;

    protected function setUp(): void
    {
        $this->tmp = sys_get_temp_dir().'/spline-image-'.uniqid();
        mkdir($this->tmp, 0o777, recursive: true);
    }

    protected function tearDown(): void
    {
        static::removeDir($this->tmp);
    }

    public function testCropTransformationName(): void
    {
        $transformation = new CropTransformation(300, 200);
        $this->assertSame('crop', $transformation->name());
    }

    public function testCropTransformationConfig(): void
    {
        $transformation = new CropTransformation(300, 200, 'center');
        $config = $transformation->config();

        $this->assertSame(300, $config['width']);
        $this->assertSame(200, $config['height']);
        $this->assertSame('center', $config['crop']);
    }

    public function testCropTransformationDefaultMode(): void
    {
        $transformation = new CropTransformation(300, 200);
        $config = $transformation->config();

        $this->assertSame('center', $config['crop']);
    }

    public function testCropTransformationSquare(): void
    {
        $transformation = new CropTransformation(300);
        $config = $transformation->config();

        $this->assertSame(300, $config['width']);
        $this->assertSame(300, $config['height']);
    }

    public function testCropTransformationCustomMode(): void
    {
        $transformation = new CropTransformation(300, 200, 'top-left');
        $config = $transformation->config();

        $this->assertSame('top-left', $config['crop']);
    }

    public function testApplyToResizableImage(): void
    {
        $image = imagecreatetruecolor(10, 10);
        imagepng($image, $this->tmp.'/photo.png');

        $storage = new Storage();
        $file = new File($this->tmp.'/photo.png', disk: 'default', storage: $storage);

        $result = (new CropTransformation(100, 80))->apply($file, $storage);

        $this->assertSame('photo-100x80-crop.png', basename($result['root']));
        $this->assertSame('photo-100x80-crop.png', basename($result['url']));
    }

    public function testApplyToNonResizableFile(): void
    {
        file_put_contents($this->tmp.'/notes.txt', 'text');

        $storage = new Storage();
        $file = new File($this->tmp.'/notes.txt', disk: 'default', storage: $storage);

        $result = (new CropTransformation(100))->apply($file, $storage);

        $this->assertSame($file->root(), $result['root']);
        $this->assertSame($file->mediaUrl(), $result['url']);
    }
}
