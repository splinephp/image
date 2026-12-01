<?php

declare(strict_types=1);

namespace Spline\Image\Transformations;

use Spline\Image\CustomFilename;
use Spline\Image\FileInterface;
use Spline\Image\StorageInterface;
use Spline\Image\Transformation;

/**
 * Sharpen transformation with configurable intensity.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class SharpenTransformation implements Transformation
{
    private int $amount;

    public function __construct(int $amount = 50)
    {
        $this->amount = max(0, $amount);
    }

    public function apply(FileInterface $file, StorageInterface $storage): array
    {
        if (!$file->isResizable()) {
            return [
                'root' => $file->root(),
                'url' => $file->mediaUrl(),
            ];
        }

        $options = ['sharpen' => $this->amount];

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
        return 'sharpen';
    }

    /**
     * @return array<string, mixed>
     */
    public function config(): array
    {
        return ['sharpen' => $this->amount];
    }
}
