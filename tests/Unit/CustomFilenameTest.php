<?php

declare(strict_types=1);

namespace Spline\Image\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spline\Image\CustomFilename;
use Spline\Image\ImageException;

#[CoversClass(CustomFilename::class)]
class CustomFilenameTest extends TestCase
{
    public const TEMPLATE = '{{ name }}{{ attributes }}.{{ extension }}';

    /**
     * Variant names are lookup keys for stored jobs and public URLs: every
     * case here must keep producing exactly this name.
     *
     * @return array<string, array{0: string, 1: array<string, mixed>, 2: string}>
     */
    public static function nameProvider(): array
    {
        return [
            'no options' => ['Some File.jpg', [], 'some-file.jpg'],
            'every token' => ['Some File.jpg', ['width' => 300, 'height' => 200, 'crop' => 'center', 'blur' => 10, 'grayscale' => true, 'sharpen' => 50, 'quality' => 80], 'some-file-300x200-crop-blur10-bw-sharpen50-q80.jpg'],
            'tokens keep their order' => ['a.jpg', ['quality' => 80, 'sharpen' => 50, 'bw' => true, 'blur' => 10, 'crop' => 'top', 'height' => 2, 'width' => 1], 'a-1x2-crop-top-blur10-bw-sharpen50-q80.jpg'],

            'width only' => ['photo.jpg', ['width' => 300], 'photo-300x.jpg'],
            'height only' => ['photo.jpg', ['height' => 200], 'photo-x200.jpg'],
            'zero size is no size' => ['photo.jpg', ['width' => 0, 'height' => 0], 'photo.jpg'],
            'string width, null height' => ['photo.jpg', ['width' => '300', 'height' => null], 'photo-300x.jpg'],

            'jpeg is spelled jpg' => ['photo.JPEG', ['width' => 300], 'photo-300x.jpg'],
            'format wins' => ['photo.jpg', ['width' => 300, 'format' => 'WebP'], 'photo-300x.webp'],
            'format jpeg' => ['photo.jpg', ['format' => 'jpeg'], 'photo.jpg'],
            'no extension' => ['noext', ['width' => 100], 'noext-100x.'],
            'double extension' => ['photo.tar.gz', [], 'photo-tar.gz'],
            'dotfile' => ['.hidden.jpg', [], 'hidden.jpg'],
            'directories dropped' => ['/var/www/uploads/sub/photo.png', ['width' => 100], 'photo-100x.png'],
            'name transliterated' => ['Ünïcödé Straße.png', ['width' => 100], 'unicode-strasse-100x.png'],
            'unknown options ignored' => ['photo.jpg', ['width' => 300, 'unknown' => 'x', 'filename' => 'a.jpg'], 'photo-300x.jpg'],

            'crop centred' => ['photo.jpg', ['crop' => 'center'], 'photo-crop.jpg'],
            'crop position' => ['photo.jpg', ['crop' => 'top left'], 'photo-crop-top-left.jpg'],
            'crop position slugged' => ['photo.jpg', ['crop' => 'Bottom Right'], 'photo-crop-bottom-right.jpg'],
            'crop focal point' => ['photo.jpg', ['crop' => '30% 70%'], 'photo-crop-30-70.jpg'],
            'crop true is centred' => ['photo.jpg', ['crop' => true], 'photo-crop.jpg'],
            'crop false' => ['photo.jpg', ['crop' => false], 'photo.jpg'],
            'crop null' => ['photo.jpg', ['crop' => null], 'photo.jpg'],
            'crop empty' => ['photo.jpg', ['crop' => ''], 'photo.jpg'],

            'blur true is 10' => ['photo.jpg', ['blur' => true], 'photo-blur10.jpg'],
            'blur false' => ['photo.jpg', ['blur' => false], 'photo.jpg'],
            'blur string' => ['photo.jpg', ['blur' => '5'], 'photo-blur5.jpg'],
            'blur zero' => ['photo.jpg', ['blur' => 0], 'photo-blur0.jpg'],

            'grayscale false' => ['photo.jpg', ['grayscale' => false], 'photo.jpg'],
            'greyscale' => ['photo.jpg', ['greyscale' => true], 'photo-bw.jpg'],
            'bw string true' => ['photo.jpg', ['bw' => 'true'], 'photo-bw.jpg'],
            'bw one' => ['photo.jpg', ['bw' => 1], 'photo-bw.jpg'],
            'bw string no' => ['photo.jpg', ['bw' => 'no'], 'photo.jpg'],
            'first given spelling wins' => ['photo.jpg', ['grayscale' => false, 'bw' => true], 'photo.jpg'],
            'null spelling is not given' => ['photo.jpg', ['grayscale' => null, 'bw' => true], 'photo-bw.jpg'],

            'sharpen true is 50' => ['photo.jpg', ['sharpen' => true], 'photo-sharpen50.jpg'],
            'sharpen false' => ['photo.jpg', ['sharpen' => false], 'photo.jpg'],
            'sharpen string' => ['photo.jpg', ['sharpen' => '25'], 'photo-sharpen25.jpg'],
            'sharpen zero' => ['photo.jpg', ['sharpen' => 0], 'photo-sharpen0.jpg'],
            'sharpen null' => ['photo.jpg', ['sharpen' => null], 'photo.jpg'],

            'quality true is no value' => ['photo.jpg', ['quality' => true], 'photo.jpg'],
            'quality false' => ['photo.jpg', ['quality' => false], 'photo.jpg'],
            'quality string' => ['photo.jpg', ['quality' => '70'], 'photo-q70.jpg'],
            'quality zero' => ['photo.jpg', ['quality' => 0], 'photo-q0.jpg'],
            'quality null' => ['photo.jpg', ['quality' => null], 'photo.jpg'],
        ];
    }

    /**
     * @param array<string, mixed> $attributes
     */
    #[DataProvider('nameProvider')]
    public function testName(string $filename, array $attributes, string $expected): void
    {
        $name = new CustomFilename($filename, static::TEMPLATE, $attributes);

        $this->assertSame($expected, $name->toString());
        $this->assertSame($expected, (string) $name);
    }

    public function testParts(): void
    {
        $name = new CustomFilename('Some File.JPEG', static::TEMPLATE, ['width' => 100, 'crop' => 'Top Left', 'blur' => 5]);

        $this->assertSame('some-file', $name->name());
        $this->assertSame('jpg', $name->extension());
        $this->assertSame(['100x', 'crop-top-left', 'blur5'], $name->tokens());
        $this->assertSame([], (new CustomFilename('a.png', static::TEMPLATE))->tokens());
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function templateProvider(): array
    {
        return [
            'directory in front' => ['/media/{{ name }}.{{ extension }}', '/media/photo.jpg'],
            'attributes elsewhere' => ['{{ name }}/{{ attributes }}', 'photo/-1x'],
            'single braces' => ['{name}{attributes}.{extension}', 'photo-1x.jpg'],
            'unknown placeholder kept' => ['{{name}}-{{ missing }}.{{extension}}', 'photo-{{ missing }}.jpg'],
        ];
    }

    #[DataProvider('templateProvider')]
    public function testTemplate(string $template, string $expected): void
    {
        $this->assertSame($expected, (new CustomFilename('photo.jpg', $template, ['width' => 1]))->toString());
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function traversalProvider(): array
    {
        return [
            'template' => ['a.jpg', '/media/../secret/{{ name }}.{{ extension }}'],
            'filename' => ['../etc/passwd.jpg', static::TEMPLATE],
            'filename in the middle' => ['a/../b.jpg', static::TEMPLATE],
            'url-encoded' => ['%2e%2e/passwd.jpg', static::TEMPLATE],
            'url-encoded upper case' => ['%2E%2E/passwd.jpg', static::TEMPLATE],
            'double url-encoded' => ['%252e%252e/passwd.jpg', static::TEMPLATE],
            'half encoded' => ['.%2e/passwd.jpg', static::TEMPLATE],
            'other half encoded' => ['%2e./passwd.jpg', static::TEMPLATE],
        ];
    }

    #[DataProvider('traversalProvider')]
    public function testRefusesPathTraversal(string $filename, string $template): void
    {
        $this->expectException(ImageException::class);
        $this->expectExceptionMessage('Path traversal detected');

        new CustomFilename($filename, $template);
    }

    public function testAllowsPercentSignsThatAreNotDots(): void
    {
        $this->assertSame('50-off.jpg', (new CustomFilename('50%off.jpg', static::TEMPLATE))->toString());
    }
}
