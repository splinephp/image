<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Spline\Image\ImageException;
use Spline\Image\JsonJobStorage;
use Spline\Image\Tests\Support\FilesystemTrait;

#[CoversClass(JsonJobStorage::class)]
class JsonJobStorageTest extends TestCase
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

    public function testSaveAndLoadJob(): void
    {
        $storage = new JsonJobStorage();

        $storage->saveJob($this->tmp, 'photo-300x200.png', [
            'width' => 300,
            'height' => 200,
        ]);

        $this->assertFileExists($this->tmp.'/.jobs/photo-300x200.png.json');
        $this->assertTrue($storage->jobExists($this->tmp, 'photo-300x200.png'));
        $this->assertSame(
            ['width' => 300, 'height' => 200],
            $storage->loadJob($this->tmp, 'photo-300x200.png')
        );
    }

    public function testCustomJobsSubdirWithLeadingSlash(): void
    {
        $storage = new JsonJobStorage('/queue');

        $storage->saveJob($this->tmp, 'a.png', ['width' => 10]);

        $this->assertFileExists($this->tmp.'/queue/a.png.json');
        $this->assertTrue($storage->jobExists($this->tmp, 'a.png'));
    }

    public function testLoadJobReturnsNullForMissingJob(): void
    {
        $storage = new JsonJobStorage();

        $this->assertNull($storage->loadJob($this->tmp, 'missing.png'));
    }

    public function testLoadJobReturnsNullForInvalidJson(): void
    {
        $storage = new JsonJobStorage();
        mkdir($this->tmp.'/.jobs');
        file_put_contents($this->tmp.'/.jobs/broken.png.json', 'not-json{');

        $this->assertNull($storage->loadJob($this->tmp, 'broken.png'));
    }

    public function testDeleteJob(): void
    {
        $storage = new JsonJobStorage();
        $storage->saveJob($this->tmp, 'a.png', ['width' => 10]);

        $this->assertTrue($storage->deleteJob($this->tmp, 'a.png'));
        $this->assertFalse($storage->jobExists($this->tmp, 'a.png'));
        $this->assertFalse($storage->deleteJob($this->tmp, 'a.png'));
    }

    public function testSaveJobThrowsWhenTheJobsDirectoryCannotBeCreated(): void
    {
        $storage = new JsonJobStorage();

        // mediaRoot points below a regular file, so the jobs dir can't be created
        $file = $this->tmp.'/blocker';
        file_put_contents($file, 'x');

        $this->expectException(ImageException::class);
        $this->expectExceptionMessage('The job for thumbnail "a.png" could not be saved');

        $storage->saveJob($file, 'a.png', ['width' => 10]);
    }

    public function testSaveJobThrowsForOptionsThatAreNotJson(): void
    {
        $this->expectException(ImageException::class);
        $this->expectExceptionMessage('cannot be encoded as JSON');

        (new JsonJobStorage())->saveJob($this->tmp, 'a.png', ['width' => NAN]);
    }

    public function testAStoredJobIsNotWrittenAgain(): void
    {
        $storage = new JsonJobStorage();

        $storage->saveJob($this->tmp, 'a.png', ['width' => 10]);
        $written = (int) filemtime($this->tmp.'/.jobs/a.png.json');
        touch($this->tmp.'/.jobs/a.png.json', $written - 60);

        $storage->saveJob($this->tmp, 'a.png', ['width' => 10]);

        $this->assertSame($written - 60, filemtime($this->tmp.'/.jobs/a.png.json'));
        $this->assertSame(['width' => 10], $storage->loadJob($this->tmp, 'a.png'));
    }

    public function testSaveJobLeavesNoTemporaryFiles(): void
    {
        $storage = new JsonJobStorage();

        $storage->saveJob($this->tmp, 'a.png', ['width' => 10]);
        $storage->saveJob($this->tmp, 'b.png', ['width' => 20]);

        $this->assertSame(['a.png.json', 'b.png.json'], array_values(array_diff(scandir($this->tmp.'/.jobs') ?: [], ['.', '..'])));
    }

    public function testThumbNamePathComponentsAreStripped(): void
    {
        $storage = new JsonJobStorage();

        $storage->saveJob($this->tmp, 'nested/dir/a.png', ['width' => 10]);

        // basename() is applied to the thumb name
        $this->assertFileExists($this->tmp.'/.jobs/a.png.json');
        $this->assertTrue($storage->jobExists($this->tmp, 'a.png'));
    }
}
