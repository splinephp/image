<?php

declare(strict_types=1);

namespace Spline\Image\Transformations;

use Spline\Image\CustomFilename;
use Spline\Image\FileInterface;
use Spline\Image\StorageInterface;
use Spline\Image\Transformation;

/**
 * Resizes to a width, a height or both.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class ResizeTransformation implements Transformation
{
    private ?int $width;
    private ?int $height;
    private ?int $quality;

    public function __construct(
        ?int $width = null,
        ?int $height = null,
        ?int $quality = null,
    ) {
        $this->width = $width;
        $this->height = $height;
        $this->quality = $quality;
    }

    public function apply(FileInterface $file, StorageInterface $storage): array
    {
        if (!$file->isResizable()) {
            return [
                'root' => $file->root(),
                'url' => $file->mediaUrl(),
            ];
        }

        $options = array_filter([
            'width' => $this->width,
            'height' => $this->height,
            'quality' => $this->quality,
        ], static fn ($v) => null !== $v);

        $mediaRoot = dirname($file->mediaRoot());
        $template = $mediaRoot.'/{{ name }}{{ attributes }}.{{ extension }}';
        $thumbRoot = (new CustomFilename($file->root(), $template, $options))->toString();

        return [
            'root' => $thumbRoot,
            'url' => dirname($file->mediaUrl()).'/'.basename($thumbRoot),
        ];
    }

    public function name(): string
    {
        return 'resize';
    }

    /**
     * @return array<string, mixed>
     */
    public function config(): array
    {
        return array_filter([
            'width' => $this->width,
            'height' => $this->height,
            'quality' => $this->quality,
        ], static fn ($v) => null !== $v);
    }
}
