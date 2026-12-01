<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * Database repository for image jobs, implemented by the application and
 * passed to ImageJobService.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
interface ImageJobRepositoryInterface
{
    /**
     * @param array<string, mixed> $options
     */
    public function saveJob(
        string $mediaRoot,
        string $thumbName,
        array $options,
    ): void;

    /**
     * @return array<string, mixed>
     */
    public function loadJob(string $mediaRoot, string $thumbName): ?array;

    public function deleteJob(string $mediaRoot, string $thumbName): bool;

    public function jobExists(string $mediaRoot, string $thumbName): bool;
}
