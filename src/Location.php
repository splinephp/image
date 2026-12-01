<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * Returns the latitude and longitude values
 * for exif location data if available.
 *
 * @author    Bastian Allgeier <bastian@getkirby.com>
 *
 * @see      https://getkirby.com
 *
 * @copyright Bastian Allgeier
 * @license   https://opensource.org/licenses/MIT
 */
class Location implements \Stringable
{
    protected ?float $lat = null;
    protected ?float $lng = null;

    /**
     * @param array<string, mixed> $exif
     */
    public function __construct(array $exif)
    {
        if (
            true === isset($exif['GPSLatitude'])
            && true === isset($exif['GPSLatitudeRef'])
            && true === isset($exif['GPSLongitude'])
            && true === isset($exif['GPSLongitudeRef'])
        ) {
            $this->lat = $this->gps(
                $exif['GPSLatitude'],
                $exif['GPSLatitudeRef']
            );
            $this->lng = $this->gps(
                $exif['GPSLongitude'],
                $exif['GPSLongitudeRef']
            );
        }
    }

    /**
     * In decimal degrees; null without GPS data.
     */
    public function lat(): ?float
    {
        return $this->lat;
    }

    /**
     * In decimal degrees; null without GPS data.
     */
    public function lng(): ?float
    {
        return $this->lng;
    }

    /**
     * Degrees, minutes and seconds to decimal degrees; negative for W and S.
     *
     * @param list<mixed> $coord
     */
    protected function gps(array $coord, string $hemi): float
    {
        $degrees = count($coord) > 0 ? $this->num($coord[0]) : 0;
        $minutes = count($coord) > 1 ? $this->num($coord[1]) : 0;
        $seconds = count($coord) > 2 ? $this->num($coord[2]) : 0;

        $hemi = strtoupper($hemi);
        $flip = ('W' === $hemi || 'S' === $hemi) ? -1 : 1;

        return $flip * ($degrees + $minutes / 60 + $seconds / 3600);
    }

    /**
     * Parses an EXIF rational such as "51/1".
     */
    protected function num(string $part): float
    {
        $parts = explode('/', $part);

        if (1 === count($parts)) {
            return (float) $parts[0];
        }

        // Cameras write "0/0" for a missing value, and uploads can contain
        // one too; since PHP 8 dividing by zero throws DivisionByZeroError.
        if (0.0 === (float) $parts[1]) {
            return 0.0;
        }

        return (float) $parts[0] / (float) $parts[1];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'lat' => $this->lat(),
            'lng' => $this->lng(),
        ];
    }

    /**
     * As "lat, lng"; empty without GPS data.
     */
    public function __toString(): string
    {
        return trim($this->lat().', '.$this->lng(), ', ');
    }

    /**
     * @codeCoverageIgnore
     */
    public function __debugInfo(): array
    {
        return $this->toArray();
    }
}
