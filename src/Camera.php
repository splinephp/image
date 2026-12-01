<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * The camera make and model from EXIF.
 *
 * @author    Bastian Allgeier <bastian@getkirby.com>
 *
 * @see      https://getkirby.com
 *
 * @copyright Bastian Allgeier
 * @license   https://opensource.org/licenses/MIT
 */
class Camera implements \Stringable
{
    protected ?string $make;
    protected ?string $model;

    /**
     * @param array<string, mixed> $exif
     */
    public function __construct(array $exif)
    {
        $this->make = $exif['Make'] ?? null;
        $this->model = $exif['Model'] ?? null;
    }

    public function make(): ?string
    {
        return $this->make;
    }

    public function model(): ?string
    {
        return $this->model;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'make' => $this->make,
            'model' => $this->model,
        ];
    }

    /**
     * Make and model in one string.
     */
    public function __toString(): string
    {
        return trim($this->make.' '.$this->model);
    }

    /**
     * @codeCoverageIgnore
     */
    public function __debugInfo(): array
    {
        return $this->toArray();
    }
}
