<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * Reads exif data from a given image object.
 *
 * @author    Bastian Allgeier <bastian@getkirby.com>
 *
 * @see      https://getkirby.com
 *
 * @copyright Bastian Allgeier
 * @license   https://opensource.org/licenses/MIT
 */
class Exif
{
    /** @var array<string, mixed> */
    protected array $data = [];

    protected ?Camera $camera = null;
    protected ?Location $location = null;
    protected ?string $timestamp = null;
    protected ?string $exposure = null;
    protected ?string $aperture = null;
    protected ?int $iso = null;
    protected ?string $focalLength = null;
    protected ?bool $isColor = null;
    protected int $orientation = 1;

    public function __construct(
        protected Image $image,
    ) {
        $this->data = $this->read();
        $this->timestamp = $this->parseTimestamp();
        $this->exposure = $this->data['ExposureTime'] ?? null;
        $this->iso = $this->parseIso();
        $this->orientation = $this->parseOrientation();
        $this->focalLength = $this->parseFocalLength();
        $this->aperture = $this->computed()['ApertureFNumber'] ?? null;
    }

    /**
     * The raw exif_read_data() result.
     *
     * @return array<string, mixed>
     */
    public function data(): array
    {
        return $this->data;
    }

    public function camera(): Camera
    {
        return $this->camera ??= new Camera($this->data);
    }

    public function location(): Location
    {
        return $this->location ??= new Location($this->data);
    }

    public function timestamp(): ?string
    {
        return $this->timestamp;
    }

    public function exposure(): ?string
    {
        return $this->exposure;
    }

    public function aperture(): ?string
    {
        return $this->aperture;
    }

    public function iso(): ?int
    {
        return $this->iso;
    }

    public function isColor(): ?bool
    {
        return $this->isColor;
    }

    public function isBW(): ?bool
    {
        return (null !== $this->isColor) ? false === $this->isColor : null;
    }

    public function focalLength(): ?string
    {
        return $this->focalLength;
    }

    /**
     * Empty when the exif extension is missing or the file can't be read.
     *
     * @return array<string, mixed>
     */
    protected function read(): array
    {
        // @codeCoverageIgnoreStart
        if (false === function_exists('exif_read_data')) {
            return [];
        }
        // @codeCoverageIgnoreEnd

        $data = @exif_read_data($this->image->root());

        return is_array($data) ? $data : [];
    }

    /**
     * The COMPUTED section that exif_read_data() adds.
     *
     * @return array<string, mixed>
     */
    protected function computed(): array
    {
        return $this->data['COMPUTED'] ?? [];
    }

    /**
     * The EXIF orientation, 1 to 8. 1 is upright; 5 to 8 are rotated by a
     * quarter turn, so the stored width and height are swapped on display.
     */
    public function orientation(): int
    {
        return $this->orientation;
    }

    /**
     * When the photo was taken, else the file's modification time, as a Unix
     * timestamp; null when neither is known.
     */
    protected function parseTimestamp(): ?string
    {
        if ((true === isset($this->data['DateTimeOriginal'])) && $time = strtotime($this->data['DateTimeOriginal'])) {
            return (string) $time;
        }

        if (true === isset($this->data['FileDateTime'])) {
            return (string) $this->data['FileDateTime'];
        }

        $modified = $this->image->modified();

        return 0 === $modified ? null : (string) $modified;
    }

    /**
     * Cameras that record more than one ISO value store an array; the first
     * one is the one the photo was taken at.
     */
    protected function parseIso(): ?int
    {
        $iso = $this->data['ISOSpeedRatings'] ?? null;

        if (is_array($iso)) {
            $iso = reset($iso);
        }

        return is_numeric($iso) ? (int) $iso : null;
    }

    protected function parseOrientation(): int
    {
        $orientation = $this->data['Orientation'] ?? 1;

        return is_numeric($orientation) && $orientation >= 1 && $orientation <= 8 ? (int) $orientation : 1;
    }

    /**
     * Falls back to the 35 mm equivalent.
     */
    protected function parseFocalLength(): ?string
    {
        return
            $this->data['FocalLength'] ??
            $this->data['FocalLengthIn35mmFilm'] ??
            null;
    }

    /**
     * @param bool $includeLocation include the GPS location (privacy-sensitive)
     *
     * @return array<string, mixed>
     */
    public function toArray(bool $includeLocation = false): array
    {
        $data = [
            'camera' => $this->camera()->toArray(),
            'timestamp' => $this->timestamp(),
            'exposure' => $this->exposure(),
            'aperture' => $this->aperture(),
            'iso' => $this->iso(),
            'focalLength' => $this->focalLength(),
            'isColor' => $this->isColor(),
        ];

        if ($includeLocation) {
            $data['location'] = $this->location()->toArray();
        }

        return $data;
    }

    /**
     * @codeCoverageIgnore
     */
    public function __debugInfo(): array
    {
        return array_merge($this->toArray(), [
            'camera' => $this->camera(),
            'location' => $this->location(),
        ]);
    }
}
