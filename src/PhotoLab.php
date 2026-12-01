<?php

declare(strict_types=1);

namespace Spline\Image;

use Spline\Image\Transformations\BlurTransformation;
use Spline\Image\Transformations\CropTransformation;
use Spline\Image\Transformations\GrayscaleTransformation;
use Spline\Image\Transformations\QualityTransformation;
use Spline\Image\Transformations\ResizeTransformation;
use Spline\Image\Transformations\SharpenTransformation;

/**
 * Builds variants of one image. Each shortcut runs a single transformation;
 * use build() to chain several.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class PhotoLab
{
    private FileInterface $file;
    private JobStorageInterface $jobStorage;

    public function __construct(
        string $absolutePath,
        string $disk,
        StorageInterface $storage,
        JobStorageInterface $jobStorage,
        ?DiskManager $diskManager = null,
    ) {
        if (!file_exists($absolutePath)) {
            throw new \InvalidArgumentException("File does not exist: {$absolutePath}");
        }
        $this->file = new File($absolutePath, $disk, $storage, $diskManager);
        $this->jobStorage = $jobStorage;
    }

    /**
     * Starts an empty pipeline for this image.
     */
    public function build(): ImageProcessor
    {
        return new ImageProcessor(
            $this->file,
            $this->jobStorage
        );
    }

    public function resize(
        ?int $width = null,
        ?int $height = null,
        ?int $quality = null,
    ): ImageVariant|FileInterface|null {
        return $this->build()
            ->add(new ResizeTransformation($width, $height, $quality))
            ->process();
    }

    public function crop(
        int $width,
        ?int $height = null,
        string $mode = 'center',
    ): ImageVariant|FileInterface|null {
        return $this->build()
            ->add(new CropTransformation($width, $height, $mode))
            ->process();
    }

    /**
     * `true` blurs by 10 pixels.
     */
    public function blur(int|bool $intensity = true): ImageVariant|FileInterface|null
    {
        $pixels = is_int($intensity) ? $intensity : 10;

        return $this->build()
            ->add(new BlurTransformation($pixels))
            ->process();
    }

    public function quality(int $level): ImageVariant|FileInterface|null
    {
        return $this->build()
            ->add(new QualityTransformation($level))
            ->process();
    }

    public function grayscale(): ImageVariant|FileInterface|null
    {
        return $this->build()
            ->add(new GrayscaleTransformation())
            ->process();
    }

    /**
     * Alias for grayscale.
     */
    public function bw(): ImageVariant|FileInterface|null
    {
        return $this->grayscale();
    }

    /**
     * Alias for grayscale (British spelling).
     */
    public function greyscale(): ImageVariant|FileInterface|null
    {
        return $this->grayscale();
    }

    public function sharpen(int $amount = 50): ImageVariant|FileInterface|null
    {
        return $this->build()
            ->add(new SharpenTransformation($amount))
            ->process();
    }

    /**
     * Builds the value of an `<img srcset>` attribute: one resized variant
     * per width, each followed by its descriptor.
     *
     * Pass a list of widths to describe each variant by its width
     * (`[480, 960]` → `… 480w, … 960w`), or map widths to descriptors to
     * choose them yourself (`[800 => '1x', 1600 => '2x']`).
     *
     * Returns null when there is nothing to list: no widths, or a file that
     * cannot be resized.
     *
     * @param list<int>|array<int, string> $widths
     *
     * @throws \InvalidArgumentException for a width below 1 or a descriptor
     *                                   that is not like `480w` or `1.5x`
     */
    public function srcset(array $widths): ?string
    {
        $candidates = [];

        foreach (Srcset::descriptors($widths) as $width => $descriptor) {
            $variant = $this->resize($width);

            // a file that cannot be resized comes back as itself
            if (!$variant instanceof ImageVariant) {
                return null;
            }

            $candidates[] = $variant->url().' '.$descriptor;
        }

        return [] === $candidates ? null : implode(', ', $candidates);
    }
}
