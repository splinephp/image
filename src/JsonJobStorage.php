<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * Stores image jobs as JSON files.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class JsonJobStorage implements JobStorageInterface
{
    private string $jobsSubdir;

    public function __construct(string $jobsSubdir = '.jobs')
    {
        $this->jobsSubdir = ltrim($jobsSubdir, '/');
    }

    /**
     * Writes the job to a temporary file and renames it into place, so a
     * request that reads the job at the same moment sees either no job or
     * the whole of it, never a half-written file. A job that is already
     * stored is left as it is.
     *
     * @param array<string, mixed> $options
     *
     * @throws ImageException when the job cannot be written
     */
    public function saveJob(
        string $mediaRoot,
        string $thumbName,
        array $options,
    ): void {
        $jobFile = $this->getJobPath($mediaRoot, $thumbName);
        $jobsDir = dirname($jobFile);

        // PhotoLab saves the job on every render until the variant exists. A
        // variant's name follows from its options and its source, so a job
        // already stored under that name is this job: leave it, rather than
        // rewrite every pending job file on every page view.
        if (is_file($jobFile)) {
            return;
        }

        try {
            $json = json_encode($options, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        } catch (\JsonException $e) {
            throw ImageException::jobNotSaved($thumbName, 'its options cannot be encoded as JSON', $e);
        }

        if (!is_dir($jobsDir) && !@mkdir($jobsDir, 0o755, recursive: true) && !is_dir($jobsDir)) {
            throw ImageException::jobNotSaved($thumbName, "the directory {$jobsDir} cannot be created");
        }

        $tmpFile = $jobsDir.'/.'.basename($jobFile).'.'.bin2hex(random_bytes(6)).'.tmp';

        if (false === @file_put_contents($tmpFile, $json)) {
            throw ImageException::jobNotSaved($thumbName, "{$jobsDir} is not writable");
        }

        if (!@rename($tmpFile, $jobFile)) {
            @unlink($tmpFile);

            throw ImageException::jobNotSaved($thumbName, "it cannot be moved into {$jobsDir}");
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function loadJob(string $mediaRoot, string $thumbName): ?array
    {
        $jobFile = $this->getJobPath($mediaRoot, $thumbName);

        try {
            if (!file_exists($jobFile)) {
                return null;
            }

            $content = file_get_contents($jobFile);

            if (false === $content) {
                return null;
            }

            $data = json_decode($content, associative: true);

            return is_array($data) ? $data : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function deleteJob(string $mediaRoot, string $thumbName): bool
    {
        $jobFile = $this->getJobPath($mediaRoot, $thumbName);

        try {
            if (file_exists($jobFile)) {
                return unlink($jobFile);
            }

            return false;
        } catch (\Throwable) {
            return false;
        }
    }

    public function jobExists(string $mediaRoot, string $thumbName): bool
    {
        return file_exists($this->getJobPath($mediaRoot, $thumbName));
    }

    private function getJobPath(string $mediaRoot, string $thumbName): string
    {
        $jobsDir = rtrim($mediaRoot, '/').'/'.$this->jobsSubdir;

        return $jobsDir.'/'.basename($thumbName).'.json';
    }
}
