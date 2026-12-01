<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use PHPUnit\Framework\TestCase;
use Spline\Image\Darkroom\GdLib;
use Spline\Image\DiskManager;
use Spline\Image\ImageException;
use Spline\Image\JsonJobStorage;
use Spline\Image\Pictures;
use Spline\Image\Storage;
use Spline\Image\Tests\Support\FilesystemTrait;
use Spline\Image\VariantGenerator;

#[CoversClass(VariantGenerator::class)]
#[RequiresPhpExtension('gd')]
class VariantGeneratorTest extends TestCase
{
    use FilesystemTrait;
    private string $tmp;
    private Storage $storage;
    private JsonJobStorage $jobs;

    protected function setUp(): void
    {
        $this->tmp = sys_get_temp_dir().'/spline-image-'.bin2hex(random_bytes(4));
        mkdir($this->tmp.'/uploads', 0o777, recursive: true);
        mkdir($this->tmp.'/media', 0o777, recursive: true);

        $image = imagecreatetruecolor(40, 30);
        imagepng($image, $this->tmp.'/uploads/photo.png');

        $this->storage = new Storage(
            baseMediaRoot: $this->tmp.'/media',
            baseMediaUrl: '/media',
            uploadsDir: $this->tmp.'/uploads',
        );
        $this->jobs = new JsonJobStorage();
    }

    protected function tearDown(): void
    {
        static::removeDir($this->tmp);
    }

    public function testItGeneratesAVariantFromItsJob(): void
    {
        [$disk, $hash, $filename] = $this->describe(20);

        $path = $this->generator()->generate($disk, $hash, $filename);

        $this->assertNotNull($path);
        $this->assertFileExists($path);
        $this->assertSame([20, 15], array_slice(getimagesize($path) ?: [], 0, 2));
    }

    public function testItKeepsTheJobSoAPurgedVariantIsRebuilt(): void
    {
        [$disk, $hash, $filename] = $this->describe(20);
        $generator = $this->generator();

        $path = (string) $generator->generate($disk, $hash, $filename);
        unlink($path);

        $this->assertSame($path, $generator->generate($disk, $hash, $filename));
        $this->assertFileExists($path);
    }

    public function testAnExistingVariantIsServedAsItIs(): void
    {
        [$disk, $hash, $filename] = $this->describe(20);
        $generator = $this->generator();

        $path = (string) $generator->generate($disk, $hash, $filename);
        file_put_contents($path, 'already here');

        $this->assertSame($path, $generator->generate($disk, $hash, $filename));
        $this->assertSame('already here', file_get_contents($path));
    }

    public function testItLeavesNoTemporaryFiles(): void
    {
        [$disk, $hash, $filename] = $this->describe(20);

        $this->generator()->generate($disk, $hash, $filename);

        $dir = $this->tmp.'/media/images/'.$disk.'/'.$hash;
        $this->assertSame([$filename], array_values(array_diff(scandir($dir) ?: [], ['.', '..', '.jobs'])));
    }

    public function testTheOriginalIsCopiedWhenTheJobHasNoTransformations(): void
    {
        $url = (string) $this->pictures()->of($this->tmp.'/uploads/photo.png')->url();
        [$disk, $hash, $filename] = array_slice(explode('/', $url), -3);

        $path = (string) $this->generator()->generate($disk, $hash, $filename);

        $this->assertFileEquals($this->tmp.'/uploads/photo.png', $path);
    }

    public function testAFileWithoutAJobIsNotGenerated(): void
    {
        [$disk, $hash] = $this->describe(20);

        $this->assertNull($this->generator()->generate($disk, $hash, 'photo-999x.png'));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function unsafeSegments(): iterable
    {
        yield 'parent disk' => ['..', 'abc', 'a.png'];
        yield 'slash in hash' => ['default', 'a/b', 'a.png'];
        yield 'backslash in filename' => ['default', 'abc', 'a\\b.png'];
        yield 'empty filename' => ['default', 'abc', ''];
        yield 'dot hash' => ['default', '.', 'a.png'];
        yield 'null byte' => ['default', 'abc', "a.png\0"];
    }

    #[DataProvider('unsafeSegments')]
    public function testAPathSegmentThatIsNotAPlainNameIsRefused(string $disk, string $hash, string $filename): void
    {
        $this->assertNull($this->generator()->generate($disk, $hash, $filename));
    }

    public function testADiskTheManagerDoesNotKnowIsRefused(): void
    {
        [, $hash, $filename] = $this->describe(20);
        $disks = new DiskManager();

        $generator = new VariantGenerator($this->storage, $this->jobs, new GdLib(), $disks);

        $this->assertNull($generator->generate('private', $hash, $filename));
        $this->assertNotNull($generator->generate('default', $hash, $filename));
    }

    public function testAJobPointingOutsideTheUploadsIsRefused(): void
    {
        mkdir($this->tmp.'/uploads-old');
        copy($this->tmp.'/uploads/photo.png', $this->tmp.'/uploads-old/photo.png');
        $mediaRoot = $this->tmp.'/media/images/default/abc';

        $this->jobs->saveJob($mediaRoot, 'a.png', ['filename' => '../uploads-old/photo.png', 'width' => 10]);
        $this->jobs->saveJob($mediaRoot, 'b.png', ['filename' => '/../../etc/hosts', 'width' => 10]);

        $this->assertNull($this->generator()->generate('default', 'abc', 'a.png'));
        $this->assertNull($this->generator()->generate('default', 'abc', 'b.png'));
    }

    public function testAnOriginalOverThePixelLimitIsRefused(): void
    {
        [$disk, $hash, $filename] = $this->describe(20);
        $generator = new VariantGenerator($this->storage, $this->jobs, new GdLib(['maxPixels' => 100]));

        try {
            $generator->generate($disk, $hash, $filename);
            $this->fail('A 40 × 30 original must be refused under a 100-pixel limit.');
        } catch (ImageException $e) {
            $this->assertStringContainsString('too large', $e->getMessage());
        }

        $this->assertFileDoesNotExist($this->tmp.'/media/images/'.$disk.'/'.$hash.'/'.$filename);
        $this->assertSame(['.jobs'], array_values(array_diff(scandir($this->tmp.'/media/images/'.$disk.'/'.$hash) ?: [], ['.', '..'])));
    }

    /**
     * Describes a resized variant through the template API and returns the
     * parts of its URL, as a route would receive them.
     *
     * @return array{string, string, string}
     */
    private function describe(int $width): array
    {
        $url = (string) $this->pictures()->of($this->tmp.'/uploads/photo.png')->resize($width)->url();
        $parts = array_slice(explode('/', $url), -3);

        return [$parts[0], $parts[1], $parts[2]];
    }

    private function pictures(): Pictures
    {
        return new Pictures($this->storage, $this->jobs);
    }

    private function generator(): VariantGenerator
    {
        return new VariantGenerator($this->storage, $this->jobs, new GdLib());
    }
}
