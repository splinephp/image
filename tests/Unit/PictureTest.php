<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Spline\Image\Disk;
use Spline\Image\DiskManager;
use Spline\Image\JsonJobStorage;
use Spline\Image\Picture;
use Spline\Image\Pictures;
use Spline\Image\Storage;
use Spline\Image\Tests\Support\FilesystemTrait;

#[CoversClass(Picture::class)]
#[CoversClass(Pictures::class)]
#[RequiresPhpExtension('gd')]
class PictureTest extends TestCase
{
    use FilesystemTrait;
    private string $tmp;
    private Pictures $pictures;

    protected function setUp(): void
    {
        $this->tmp = sys_get_temp_dir().'/spline-image-'.bin2hex(random_bytes(4));
        mkdir($this->tmp.'/uploads', 0o777, recursive: true);
        mkdir($this->tmp.'/media', 0o777, recursive: true);

        imagepng(imagecreatetruecolor(400, 300), $this->tmp.'/uploads/photo.png');
        file_put_contents($this->tmp.'/uploads/notes.txt', 'notes');

        $this->pictures = new Pictures(
            new Storage(baseMediaRoot: $this->tmp.'/media', baseMediaUrl: '/media', uploadsDir: $this->tmp.'/uploads'),
            new JsonJobStorage(),
        );
    }

    protected function tearDown(): void
    {
        static::removeDir($this->tmp);
    }

    public function testResizingReturnsACopyAndLeavesThePictureAsItWas(): void
    {
        $picture = $this->photo();
        $thumb = $picture->resize(200);
        $lightbox = $picture->resize(1500);

        $this->assertStringEndsWith('/photo.png', (string) $picture->url());
        $this->assertStringEndsWith('/photo-200x.png', (string) $thumb->url());
        $this->assertSame([400, 300], [$picture->width(), $picture->height()]);
        $this->assertSame([200, 150], [$thumb->width(), $thumb->height()]);
    }

    public function testResizeNeverEnlarges(): void
    {
        $lightbox = $this->photo()->resize(1500);

        $this->assertSame([400, 300], [$lightbox->width(), $lightbox->height()]);
    }

    public function testACropHasExactlyItsSize(): void
    {
        $square = $this->photo()->crop(100);
        $banner = $this->photo()->crop(300, 100);

        $this->assertSame([100, 100], [$square->width(), $square->height()]);
        $this->assertSame(3.0, $banner->ratio());
        $this->assertStringContainsString('-300x100-crop', (string) $banner->url());
    }

    public function testRatioIsThatOfWhatUrlServes(): void
    {
        $this->assertEqualsWithDelta(4 / 3, $this->photo()->ratio(), 0.0001);
        $this->assertSame(1.0, $this->photo()->crop(50)->ratio());
    }

    public function testSrcsetOfAResizedPicture(): void
    {
        $srcset = (string) $this->photo()->resize(200)->srcset([100, 200]);

        $this->assertMatchesRegularExpression('#^/media/\S+/photo-100x\.png 100w, /media/\S+/photo-200x\.png 200w$#', $srcset);
    }

    public function testSrcsetOfACroppedPictureKeepsItsAspectRatio(): void
    {
        $srcset = (string) $this->photo()->crop(300, 100)->srcset([150 => '1x', 300 => '2x']);

        $this->assertStringContainsString('photo-150x50-crop', $srcset);
        $this->assertStringContainsString('photo-300x100-crop', $srcset);
    }

    public function testFocusIsReadyForObjectPosition(): void
    {
        $this->assertSame('30% 60%', $this->photo('30%, 60%')->focus());
        $this->assertSame('0% 100%', $this->photo('bottom left')->focus());
        $this->assertSame('70% 30%', $this->photo('{"x":0.7,"y":0.3}')->focus());
        $this->assertSame('50% 50%', $this->photo()->focus());
        $this->assertSame('12.5% 50%', $this->photo('12.5% 50%')->focus());
    }

    public function testACropKeepsTheFocusAsGivenInItsUrl(): void
    {
        $this->assertStringContainsString('-crop-top-left', (string) $this->photo('top left')->crop(100)->url());
        // a centred crop is the default, so its filename carries no position
        $this->assertStringEndsWith('/photo-100x100-crop.png', (string) $this->photo()->crop(100)->url());
    }

    public function testAFileThatCannotBeResizedHasNoUrl(): void
    {
        $notes = $this->pictures->of($this->tmp.'/uploads/notes.txt');

        $this->assertFalse($notes->isResizable());
        $this->assertNull($notes->resize(100)->url());
        $this->assertNull($notes->srcset([100, 200]));
        $this->assertSame('', (string) $notes);
    }

    public function testWithDiskReturnsACopyForAnotherDisk(): void
    {
        $disks = (new DiskManager())->register(new Disk('photos', root: $this->tmp.'/uploads'));
        $pictures = new Pictures(new Storage(baseMediaRoot: $this->tmp.'/media', baseMediaUrl: '/media', uploadsDir: $this->tmp.'/uploads'), new JsonJobStorage(), $disks);
        $photos = $pictures->withDisk('photos');

        $this->assertSame('default', $pictures->disk());
        $this->assertSame('photos', $photos->disk());
        $this->assertStringContainsString('/images/photos/', (string) $photos->of($this->tmp.'/uploads/photo.png')->url());
        $this->assertStringContainsString('/images/default/', (string) $this->photo()->url());
    }

    public function testFileDetails(): void
    {
        $picture = $this->photo();

        $this->assertSame('png', $picture->extension());
        $this->assertFalse($picture->isSvg());
        $this->assertSame(400, $picture->original()->width());
        $this->assertSame((string) $picture->url(), (string) $picture);
    }

    private function photo(?string $focus = null): Picture
    {
        return $this->pictures->of($this->tmp.'/uploads/photo.png', $focus);
    }
}
