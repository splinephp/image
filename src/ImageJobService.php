<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * Stores image jobs through an injected repository, e.g. a database table.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class ImageJobService implements JobStorageInterface
{
    public function __construct(
        private ImageJobRepositoryInterface $repository,
    ) {
    }

    /**
     * A repository failure is rethrown as an ImageException; reads, deletes
     * and existence checks fail soft.
     *
     * @param array<string, mixed> $options
     *
     * @throws ImageException when the repository cannot save the job
     */
    public function saveJob(
        string $mediaRoot,
        string $thumbName,
        array $options,
    ): void {
        // a job that is not saved is a thumbnail that can never be generated:
        // report it rather than hand out a URL that will answer 404
        try {
            $this->repository->saveJob($mediaRoot, $thumbName, $options);
        } catch (ImageException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw ImageException::jobNotSaved($thumbName, $e->getMessage(), $e);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function loadJob(string $mediaRoot, string $thumbName): ?array
    {
        try {
            return $this->repository->loadJob($mediaRoot, $thumbName);
        } catch (\Throwable) {
            return null;
        }
    }

    public function deleteJob(string $mediaRoot, string $thumbName): bool
    {
        try {
            return $this->repository->deleteJob($mediaRoot, $thumbName);
        } catch (\Throwable) {
            return false;
        }
    }

    public function jobExists(string $mediaRoot, string $thumbName): bool
    {
        try {
            return $this->repository->jobExists($mediaRoot, $thumbName);
        } catch (\Throwable) {
            return false;
        }
    }
}
