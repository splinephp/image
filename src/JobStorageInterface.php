<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * Stores image jobs, e.g. as JSON files or in a database.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
interface JobStorageInterface
{
    /**
     * The thumbnail is generated from this job when its URL is first
     * requested, so a job that cannot be saved must throw rather than fail
     * quietly.
     *
     * @param array<string, mixed> $options
     *
     * @throws ImageException when the job cannot be saved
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
