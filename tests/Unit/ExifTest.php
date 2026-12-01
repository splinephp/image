<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\RequiresPhpExtension;
use Spline\Image\Camera;
use Spline\Image\Exif;
use Spline\Image\Image;
use Spline\Image\Location;

#[RequiresPhpExtension('exif')]
#[CoversClass(Exif::class)]
class ExifTest extends TestCase
{
    public const FIXTURES = __DIR__.'/fixtures';

    protected function _exif(string $filename = 'photo.jpg'): Exif
    {
        $image = new Image(static::FIXTURES.'/image/'.$filename);

        return new Exif($image);
    }

    public function testData(): void
    {
        $exif = $this->_exif();
        $data = $exif->data();

        $this->assertSame([
            'FileName' => 'photo.jpg',
            'FileDateTime' => (exif_read_data(static::FIXTURES.'/image/photo.jpg') ?: [])['FileDateTime'],
            'FileSize' => filesize(static::FIXTURES.'/image/photo.jpg'),
            'FileType' => 2,
            'MimeType' => 'image/jpeg',
            'SectionsFound' => 'ANY_TAG, IFD0, EXIF',
            'COMPUTED' => [
                'html' => 'width="800" height="533"',
                'Height' => 533,
                'Width' => 800,
                'IsColor' => 1,
                'ByteOrderMotorola' => 0,
                'Copyright' => 'CAVE7',
            ],
            'Orientation' => 1,
            'XResolution' => '72/1',
            'YResolution' => '72/1',
            'ResolutionUnit' => 2,
            'Copyright' => 'CAVE7',
            'Exif_IFD_Pointer' => 108,
            'ExifVersion' => '0210',
            'FlashPixVersion' => '0100',
            'ColorSpace' => 65535,
            'ExifImageWidth' => 800,
            'ExifImageLength' => 533,
        ], $data);
    }

    public function testCamera(): void
    {
        $exif = $this->_exif();
        $this->assertInstanceOf(Camera::class, $exif->camera());

        // from cache
        $this->assertInstanceOf(Camera::class, $exif->camera());
    }

    public function testLocation(): void
    {
        $exif = $this->_exif();
        $this->assertInstanceOf(Location::class, $exif->location());

        // from cache
        $this->assertInstanceOf(Location::class, $exif->location());
    }

    public function testTimestamp(): void
    {
        $exif = $this->_exif();
        $this->assertSame((string) (exif_read_data(static::FIXTURES.'/image/photo.jpg') ?: [])['FileDateTime'], $exif->timestamp());
    }

    public function testExposure(): void
    {
        $exif = $this->_exif();
        $this->assertNull($exif->exposure());
    }

    public function testAperture(): void
    {
        $exif = $this->_exif();
        $this->assertNull($exif->aperture());
    }

    public function testIso(): void
    {
        $exif = $this->_exif();
        $this->assertNull($exif->iso());
    }

    public function testFocalLength(): void
    {
        $exif = $this->_exif();
        $this->assertNull($exif->focalLength());
    }

    public function testParseTimestampDateTimeOriginal(): void
    {
        $exif = $this->_exif();

        $ref = new \ReflectionClass($exif);
        $data = $ref->getProperty('data');
        $options = $data->getValue($exif);
        $options['DateTimeOriginal'] = '11.12.2016 11:13:14';
        $data->setValue($exif, $options);

        $parse = $ref->getMethod('parseTimestamp');

        $this->assertSame((string) strtotime('11.12.2016 11:13:14'), $parse->invoke($exif));
    }

    public function testToArray(): void
    {
        $exif = $this->_exif();
        $this->assertArrayHasKey('camera', $exif->toArray());
        $this->assertArrayHasKey('camera', $exif->__debugInfo());
    }

    public function testOrientation(): void
    {
        $this->assertSame(1, $this->_exif()->orientation());
        $this->assertSame(6, $this->_exif('rotated.jpg')->orientation());
    }

    public function testIsoTakesTheFirstOfSeveralValues(): void
    {
        $this->assertSame(200, $this->_exifWithData(['ISOSpeedRatings' => [200, 400]])->iso());
        $this->assertSame(100, $this->_exifWithData(['ISOSpeedRatings' => 100])->iso());
        $this->assertNull($this->_exifWithData([])->iso());
    }

    public function testAnOrientationOutOfRangeIsUpright(): void
    {
        $this->assertSame(1, $this->_exifWithData(['Orientation' => 9])->orientation());
        $this->assertSame(1, $this->_exifWithData(['Orientation' => 'sideways'])->orientation());
    }

    public function testTimestampIsNullWhenNothingRecordsOne(): void
    {
        $image = new class(static::FIXTURES.'/image/photo.jpg') extends Image {
            public function modified(): int
            {
                return 0;
            }
        };

        $exif = new class($image) extends Exif {
            protected function read(): array
            {
                return [];
            }
        };

        $this->assertNull($exif->timestamp());
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function _exifWithData(array $data): Exif
    {
        return new class(new Image(static::FIXTURES.'/image/photo.jpg'), $data) extends Exif {
            /**
             * @param array<string, mixed> $raw
             */
            public function __construct(Image $image, private array $raw)
            {
                parent::__construct($image);
            }

            protected function read(): array
            {
                return $this->raw;
            }
        };
    }
}
