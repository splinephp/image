<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * A width and height, with methods to fit, resize and crop them.
 *
 * @author    Bastian Allgeier <bastian@getkirby.com>
 *
 * @see      https://getkirby.com
 *
 * @copyright Bastian Allgeier
 * @license   https://opensource.org/licenses/MIT
 */
final class Dimensions implements \Stringable
{
    public function __construct(
        public int $width,
        public int $height,
    ) {
    }

    /**
     * @codeCoverageIgnore
     */
    public function __debugInfo(): array
    {
        return $this->toArray();
    }

    /**
     * As "width × height".
     */
    public function __toString(): string
    {
        return $this->width.' × '.$this->height;
    }

    /**
     * Sets the size to exactly width × height; square without a height.
     *
     * @return $this
     */
    public function crop(int $width, ?int $height = null): static
    {
        $this->width = $width;
        $this->height = $width;

        if (0 !== $height && null !== $height) {
            $this->height = $height;
        }

        return $this;
    }

    public function height(): int
    {
        return $this->height;
    }

    /**
     * Fits within a square box, keeping the ratio.
     *
     * <code>
     *
     * $dimensions = new Dimensions(1200, 768);
     * $dimensions->fit(500);
     *
     * echo $dimensions->width();
     * // output: 500
     *
     * echo $dimensions->height();
     * // output: 320
     *
     * </code>
     *
     * @param int  $box   the max width and height
     * @param bool $force upscale when smaller than the box
     *
     * @return $this
     */
    public function fit(int $box, bool $force = false): static
    {
        if (0 === $this->width || 0 === $this->height) {
            $this->width = $box;
            $this->height = $box;

            return $this;
        }

        $ratio = $this->ratio();

        if ($this->width > $this->height) {
            // wider than tall
            if ($this->width > $box || true === $force) {
                $this->width = $box;
            }
            $this->height = (int) round($this->width / $ratio);
        } elseif ($this->height > $this->width) {
            // taller than wide
            if ($this->height > $box || true === $force) {
                $this->height = $box;
            }
            $this->width = (int) round($this->height * $ratio);
        } elseif ($this->width > $box) {
            // width = height but bigger than box
            $this->width = $box;
            $this->height = $box;
        }

        return $this;
    }

    /**
     * Fits to a height, keeping the ratio.
     *
     * <code>
     *
     * $dimensions = new Dimensions(1200, 768);
     * $dimensions->fitHeight(500);
     *
     * echo $dimensions->width();
     * // output: 781
     *
     * echo $dimensions->height();
     * // output: 500
     *
     * </code>
     *
     * @param int|null $fit   the max height
     * @param bool     $force upscale when smaller
     *
     * @return $this
     */
    public function fitHeight(
        ?int $fit = null,
        bool $force = false,
    ): static {
        return $this->fitSize('height', $fit, $force);
    }

    /**
     * @param string   $ref   'width' or 'height'
     * @param int|null $fit   the max size
     * @param bool     $force upscale when smaller
     *
     * @return $this
     */
    private function fitSize(
        string $ref,
        ?int $fit = null,
        bool $force = false,
    ): static {
        if (0 === $fit || null === $fit) {
            return $this;
        }

        if ($this->$ref <= $fit && !$force) {
            return $this;
        }

        $ratio = $this->ratio();
        $mode = 'width' === $ref;
        $this->width = $mode ? $fit : (int) round($fit * $ratio);
        $this->height = !$mode ? $fit : (int) round($fit / $ratio);

        return $this;
    }

    /**
     * Fits to a width, keeping the ratio.
     *
     * <code>
     *
     * $dimensions = new Dimensions(1200, 768);
     * $dimensions->fitWidth(500);
     *
     * echo $dimensions->width();
     * // output: 500
     *
     * echo $dimensions->height();
     * // output: 320
     *
     * </code>
     *
     * @param int|null $fit   the max width
     * @param bool     $force upscale when smaller
     *
     * @return $this
     */
    public function fitWidth(
        ?int $fit = null,
        bool $force = false,
    ): static {
        return $this->fitSize('width', $fit, $force);
    }

    /**
     * Fits within a max width and a max height, keeping the ratio.
     *
     * @return $this
     */
    public function fitWidthAndHeight(
        ?int $width = null,
        ?int $height = null,
        bool $force = false,
    ): static {
        if ($this->width > $this->height) {
            $this->fitWidth($width, $force);

            // do another check for the max height
            if ($this->height > $height) {
                $this->fitHeight($height);
            }
        } else {
            $this->fitHeight($height, $force);

            // do another check for the max width
            if ($this->width > $width) {
                $this->fitWidth($width);
            }
        }

        return $this;
    }

    /**
     * The size of an image file; 0 × 0 when it does not exist.
     */
    public static function forImage(string $root): static
    {
        if (false === file_exists($root)) {
            return new static(width: 0, height: 0);
        }

        $size = getimagesize($root);

        return new static($size[0] ?? 0, $size[1] ?? 1);
    }

    /**
     * The size of an SVG from its root width and height, or its viewBox.
     */
    public static function forSvg(string $root): static
    {
        // Same hardening as Mime::fromSvg, as uploads are untrusted: cap the
        // read (only the root element is needed), block external entity/DTD
        // fetches with LIBXML_NONET (never set LIBXML_NOENT, so entities stay
        // unexpanded), and restore the libxml error state afterwards.
        $content = file_get_contents($root, length: 1024 * 1024);
        $height = 0;
        $width = 0;

        $previous = libxml_use_internal_errors(use_errors: true);

        try {
            $xml = false === $content || '' === $content
                ? false
                : simplexml_load_string($content, options: LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        if (false !== $xml) {
            $attr = $xml->attributes();
            $rawWidth = (string) $attr->width;
            $width = (int) $rawWidth;
            $rawHeight = (string) $attr->height;
            $height = (int) $rawHeight;

            // use the viewBox when width or height is 0 or a percentage;
            // its size is the last two values minus the first two
            if (false === empty($attr->viewBox)) {
                $box = explode(' ', (string) $attr->viewBox);

                if (true === str_ends_with($rawWidth, '%') || 0 === $width) {
                    $width = (int) ($box[2] ?? 0) - (int) $box[0];
                }

                if (true === str_ends_with($rawHeight, '%') || 0 === $height) {
                    $height = (int) ($box[3] ?? 0) - (int) ($box[1] ?? 0);
                }
            }
        }

        return new static($width, $height);
    }

    public function landscape(): bool
    {
        return $this->width > $this->height;
    }

    /**
     * 'portrait', 'landscape' or 'square'; false when width or height is 0.
     */
    public function orientation(): string|false
    {
        if (!$this->ratio()) {
            return false;
        }

        if (true === $this->portrait()) {
            return 'portrait';
        }

        if (true === $this->landscape()) {
            return 'landscape';
        }

        return 'square';
    }

    public function portrait(): bool
    {
        return $this->height > $this->width;
    }

    /**
     * Width divided by height; 0.0 when either is 0.
     *
     * <code>
     *
     * $dimensions = new Dimensions(1200, 768);
     * echo $dimensions->ratio();
     * // output: 1.5625
     *
     * </code>
     */
    public function ratio(): float
    {
        if (0 !== $this->width && 0 !== $this->height) {
            return $this->width / $this->height;
        }

        return 0.0;
    }

    /**
     * Fits within a width and height, keeping the ratio.
     *
     * @return $this
     */
    public function resize(
        ?int $width = null,
        ?int $height = null,
        bool $force = false,
    ): static {
        return $this->fitWidthAndHeight($width, $height, $force);
    }

    public function square(): bool
    {
        return $this->width === $this->height;
    }

    /**
     * Crops or resizes from the 'width', 'height' and 'crop' options.
     *
     * @param array<string, mixed> $options
     *
     * @return $this
     */
    public function thumb(array $options = []): static
    {
        $width = $options['width'] ?? null;
        $height = $options['height'] ?? null;
        $crop = $options['crop'] ?? false;
        $method = false !== $crop ? 'crop' : 'resize';

        if (null === $width && null === $height) {
            return $this;
        }

        return $this->$method($width, $height);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'width' => $this->width(),
            'height' => $this->height(),
            'ratio' => $this->ratio(),
            'orientation' => $this->orientation(),
        ];
    }

    public function width(): int
    {
        return $this->width;
    }
}
