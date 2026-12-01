<?php

declare(strict_types=1);

namespace Spline\Image\Transformations;

use Spline\Image\CustomFilename;
use Spline\Image\FileInterface;
use Spline\Image\StorageInterface;
use Spline\Image\Transformation;

/**
 * Blur transformation with configurable intensity.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class BlurTransformation implements Transformation
{
    private int $intensity;

    public function __construct(int $intensity = 10)
    {
        $this->intensity = max(1, $intensity);
    }

    public function apply(FileInterface $file, StorageInterface $storage): array
    {
        if (!$file->isResizable()) {
            return [
                'root' => $file->root(),
                'url' => $file->mediaUrl(),
            ];
        }

        $options = ['blur' => $this->intensity];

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
        return 'blur';
    }

    /**
     * @return array<string, mixed>
     */
    public function config(): array
    {
        return ['blur' => $this->intensity];
    }
}
