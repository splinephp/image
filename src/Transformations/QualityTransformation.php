<?php

declare(strict_types=1);

namespace Spline\Image\Transformations;

use Spline\Image\CustomFilename;
use Spline\Image\FileInterface;
use Spline\Image\StorageInterface;
use Spline\Image\Transformation;

/**
 * Sets the output quality, 1–100.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class QualityTransformation implements Transformation
{
    private int $quality;

    public function __construct(int $quality = 90)
    {
        $this->quality = max(1, min(100, $quality));
    }

    public function apply(FileInterface $file, StorageInterface $storage): array
    {
        if (!$file->isResizable()) {
            return [
                'root' => $file->root(),
                'url' => $file->mediaUrl(),
            ];
        }

        $options = ['quality' => $this->quality];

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
        return 'quality';
    }

    /**
     * @return array<string, mixed>
     */
    public function config(): array
    {
        return ['quality' => $this->quality];
    }
}
