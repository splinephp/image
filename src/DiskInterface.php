<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * A named storage location with its own configuration.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
interface DiskInterface
{
    public function name(): string;

    /**
     * Root directory of the disk.
     */
    public function root(): string;

    /**
     * Base URL of the files on this disk.
     */
    public function url(): string;

    /**
     * @return array<string, mixed>
     */
    public function config(): array;
}
