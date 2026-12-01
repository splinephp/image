<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit\Darkroom;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Spline\Image\Darkroom\ImageMagick;

#[CoversClass(ImageMagick::class)]
class ImageMagickFramesTest extends TestCase
{
    public const FIXTURES = __DIR__.'/../fixtures';

    private ?string $tmp = null;

    protected function tearDown(): void
    {
        if (null !== $this->tmp && is_file($this->tmp)) {
            unlink($this->tmp);
        }
    }

    public function testAStillOutputReadsOnlyTheFirstFrame(): void
    {
        $file = static::FIXTURES.'/image/photo.jpg';

        $this->assertStringEndsWith("'".$file."[0]'", $this->darkroom()->exposeConvert($file, ['format' => null]));
        $this->assertStringEndsWith("'/tmp/anim.gif[0]'", $this->darkroom()->exposeConvert('/tmp/anim.gif', ['format' => 'jpg']));
    }

    public function testAnAnimatableOutputKeepsEveryFrame(): void
    {
        $this->assertStringEndsWith("'/tmp/anim.gif'", $this->darkroom()->exposeConvert('/tmp/anim.gif', ['format' => null]));
        $this->assertStringEndsWith("'/tmp/anim.gif'", $this->darkroom()->exposeConvert('/tmp/anim.gif', ['format' => 'webp']));
        $this->assertStringEndsWith("'/tmp/anim.gif[0]'", $this->darkroom()->exposeConvert('/tmp/anim.gif', ['format' => 'png']));
    }

    public function testAnAnimatedWebpIsCoalesced(): void
    {
        $this->assertSame('-coalesce', $this->darkroom()->exposeCoalesce($this->webp(animated: true)));
        $this->assertNull($this->darkroom()->exposeCoalesce($this->webp(animated: false)));
    }

    public function testAStillImageIsNotCoalesced(): void
    {
        $this->assertNull($this->darkroom()->exposeCoalesce(static::FIXTURES.'/image/photo.jpg'));
    }

    private function webp(bool $animated): string
    {
        // RIFF/WEBP container with a VP8X chunk; bit 1 of its flags marks an animation
        $vp8x = 'VP8X'.pack('V', 10).chr($animated ? 0x02 : 0x00)."\0\0\0".str_repeat("\0", 6);
        $data = 'WEBP'.$vp8x;

        $this->tmp = sys_get_temp_dir().'/spline-image-'.bin2hex(random_bytes(4)).'.webp';
        file_put_contents($this->tmp, 'RIFF'.pack('V', strlen($data)).$data);

        return $this->tmp;
    }

    private function darkroom(): ExposedImageMagick
    {
        return new ExposedImageMagick();
    }
}

/**
 * Makes the command-building steps callable from the test.
 */
final class ExposedImageMagick extends ImageMagick
{
    /**
     * @param array<string, mixed> $options
     */
    public function exposeConvert(string $file, array $options): string
    {
        return $this->convert($file, [...$this->settings, ...$options]);
    }

    public function exposeCoalesce(string $file): ?string
    {
        return $this->coalesce($file, []);
    }
}
