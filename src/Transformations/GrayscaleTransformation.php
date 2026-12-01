<?php

declare(strict_types=1);

namespace Spline\Image\Transformations;

use Spline\Image\CustomFilename;
use Spline\Image\FileInterface;
use Spline\Image\StorageInterface;
use Spline\Image\Transformation;

/**
 * Grayscale (black and white) transformation.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class GrayscaleTransformation implements Transformation
{
    public function apply(FileInterface $file, StorageInterface $storage): array
    {
        if (!$file->isResizable()) {
            return [
                'root' => $file->root(),
                'url' => $file->mediaUrl(),
            ];
        }

        $options = ['grayscale' => true];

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
        return 'grayscale';
    }

    /**
     * @return array<string, mixed>
     */
    public function config(): array
    {
        return ['grayscale' => true];
    }
}
