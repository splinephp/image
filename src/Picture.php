<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * An image as a template uses it: sized, cropped and turned into URLs.
 *
 * Every size change returns a new Picture and leaves this one as it was, so
 * one picture can be resized for a thumbnail and again for a lightbox without
 * the first size carrying over into the second.
 *
 *   $picture->resize(1500)->url()
 *   $picture->crop(600, 600)->url()
 *   $picture->srcset([500, 800, 1200])
 *   $picture->ratio()     // width / height of what url() serves
 *   $picture->focus()     // '30% 60%', for CSS object-position
 *
 * Make one with Pictures::of().
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class Picture implements \Stringable
{
    private ?int $width = null;
    private ?int $height = null;
    private bool $crop = false;

    public function __construct(
        private readonly PhotoLab $lab,
        private readonly Image $image,
        private readonly ?string $focus = null,
    ) {
    }

    /**
     * Fit within a width, and a height if given, keeping the aspect ratio.
     * The image is never enlarged.
     */
    public function resize(int $width, ?int $height = null): self
    {
        $copy = clone $this;
        $copy->width = $width;
        $copy->height = $height;
        $copy->crop = false;

        return $copy;
    }

    /**
     * Cut to exactly this size, keeping the focus in frame. Without a height
     * the crop is square.
     */
    public function crop(int $width, ?int $height = null): self
    {
        $copy = clone $this;
        $copy->width = $width;
        $copy->height = $height ?? $width;
        $copy->crop = true;

        return $copy;
    }

    /**
     * The URL of the picture at its current size, or of the original when no
     * size was set. Null when the file is not an image that can be resized,
     * such as a PDF or an SVG: serve those through the application's own
     * route.
     */
    public function url(): ?string
    {
        if (!$this->image->isResizable()) {
            return null;
        }

        $variant = match (true) {
            null === $this->width => $this->lab->build()->process(),
            $this->crop => $this->lab->crop($this->width, $this->height, $this->cropMode()),
            default => $this->lab->resize($this->width, $this->height),
        };

        return $variant instanceof ImageVariant ? $variant->url() : null;
    }

    /**
     * The value of an `<img srcset>` attribute: the picture at each width.
     * A cropped picture keeps its crop's aspect ratio at every width.
     *
     * Pass a list of widths (`[480, 960]`), or map widths to descriptors
     * (`[800 => '1x', 1600 => '2x']`). Returns null when there is nothing to
     * list: no widths, or a file that cannot be resized.
     *
     * @param list<int>|array<int, string> $widths
     *
     * @throws \InvalidArgumentException for a width below 1 or a descriptor
     *                                   that is not like `480w` or `1.5x`
     */
    public function srcset(array $widths): ?string
    {
        $descriptors = Srcset::descriptors($widths);

        if ([] === $descriptors || !$this->image->isResizable()) {
            return null;
        }

        $candidates = [];

        foreach ($descriptors as $width => $descriptor) {
            $sized = $this->crop && null !== $this->width && null !== $this->height
                ? $this->crop($width, max(1, (int) round($width * $this->height / $this->width)))
                : $this->resize($width);

            $url = $sized->url();

            if (null === $url) {
                return null;
            }

            $candidates[] = $url.' '.$descriptor;
        }

        return implode(', ', $candidates);
    }

    /**
     * The width of what url() serves, in pixels. 0 when the size is unknown.
     */
    public function width(): int
    {
        return $this->dimensions()->width();
    }

    /**
     * The height of what url() serves, in pixels. 0 when the size is unknown.
     */
    public function height(): int
    {
        return $this->dimensions()->height();
    }

    /**
     * Width divided by height of what url() serves, for an aspect-ratio box.
     * 0.0 when the size is unknown.
     */
    public function ratio(): float
    {
        $dimensions = $this->dimensions();

        return 0 === $dimensions->height() ? 0.0 : $dimensions->width() / $dimensions->height();
    }

    /**
     * The focus as 'x% y%', the value CSS object-position takes. A named
     * position becomes its percentages; no focus is the center.
     */
    public function focus(): string
    {
        [$x, $y] = Focus::parse(Focus::normalize($this->focus ?? Gravity::CENTER->value));

        return self::percent($x).' '.self::percent($y);
    }

    public function extension(): string
    {
        return strtolower($this->image->extension());
    }

    public function isSvg(): bool
    {
        return 'image/svg+xml' === $this->image->mime() || 'svg' === $this->extension();
    }

    public function isResizable(): bool
    {
        return $this->image->isResizable();
    }

    /**
     * The original image, for its EXIF, camera and location.
     */
    public function original(): Image
    {
        return $this->image;
    }

    public function __toString(): string
    {
        return $this->url() ?? '';
    }

    /**
     * What the darkroom will produce: the original's upright size, fitted or
     * cropped the same way Darkroom::preprocess() plans it.
     */
    private function dimensions(): Dimensions
    {
        $original = $this->image->dimensions();
        $dimensions = new Dimensions($original->width(), $original->height());

        if (null === $this->width) {
            return $dimensions;
        }

        return $dimensions->thumb([
            'width' => $this->width,
            'height' => $this->height,
            'crop' => $this->crop,
        ]);
    }

    /**
     * The crop mode passed on to the darkroom. A focal point or named position
     * is kept as given, so variant URLs stay what they were; JSON from the
     * former Focus plugin becomes its percentages.
     */
    private function cropMode(): string
    {
        $focus = trim($this->focus ?? '');

        if ('' === $focus) {
            return Gravity::CENTER->value;
        }

        return str_starts_with($focus, '{') ? Focus::normalize($focus) : $focus;
    }

    private static function percent(float $fraction): string
    {
        return rtrim(rtrim(number_format($fraction * 100, decimals: 1, thousands_separator: ''), '0'), '.').'%';
    }
}
