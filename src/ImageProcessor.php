<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * A pipeline of transformations that are applied in order to one image.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
class ImageProcessor
{
    /** @var Transformation[] */
    private array $transformations = [];
    private FileInterface $file;
    private JobStorageInterface $jobStorage;

    public function __construct(
        FileInterface $file,
        JobStorageInterface $jobStorage,
    ) {
        $this->file = $file;
        $this->jobStorage = $jobStorage;
    }

    public function add(Transformation $transformation): self
    {
        $this->transformations[] = $transformation;

        return $this;
    }

    /**
     * Works out the variant's path and URL and saves a job for it when it
     * does not exist yet; the variant itself is generated on first request.
     * A file that cannot be resized is returned as itself.
     *
     * @throws ImageException If file validation or transformation fails
     */
    public function process(): ImageVariant|FileInterface|null
    {
        if (!$this->file->isResizable()) {
            return $this->file;
        }

        if (!file_exists($this->file->root())) {
            throw ImageException::fileNotFound($this->file->root());
        }

        if (!is_readable($this->file->root())) {
            throw ImageException::fileNotReadable($this->file->root());
        }

        $mediaRoot = dirname($this->file->mediaRoot());

        if (empty($this->transformations)) {
            // no transformations: serve the original via the media path
            $thumbName = $this->file->filename();
            $thumbRoot = $mediaRoot.'/'.$thumbName;

            if (!file_exists($thumbRoot)) {
                $this->jobStorage->saveJob($mediaRoot, $thumbName, [
                    'filename' => $this->file->relativePathFromUploads(),
                    'transformations' => [],
                ]);
            }

            return new ImageVariant([
                'modifications' => [],
                'original' => $this->file,
                'root' => $thumbRoot,
                'url' => dirname($this->file->mediaUrl()).'/'.$thumbName,
            ]);
        }

        $allOptions = [];
        foreach ($this->transformations as $transformation) {
            $allOptions = array_merge($allOptions, $transformation->config());
        }

        // the filename encodes the combined options
        $template = $mediaRoot.'/{{ name }}{{ attributes }}.{{ extension }}';
        $thumbRoot = (new CustomFilename($this->file->root(), $template, $allOptions))->toString();
        $thumbName = basename($thumbRoot);

        if (!file_exists($thumbRoot)) {
            $jobOptions = array_merge($allOptions, [
                'filename' => $this->file->relativePathFromUploads(),
                'transformations' => $this->getTransformationNames(),
            ]);

            $this->jobStorage->saveJob($mediaRoot, $thumbName, $jobOptions);
        }

        return new ImageVariant([
            'modifications' => $allOptions,
            'original' => $this->file,
            'root' => $thumbRoot,
            'url' => dirname($this->file->mediaUrl()).'/'.$thumbName,
        ]);
    }

    /**
     * @return list<string>
     */
    public function getTransformationNames(): array
    {
        return array_values(array_map(static fn (Transformation $t) => $t->name(), $this->transformations));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getConfigurations(): array
    {
        return array_values(array_map(static fn (Transformation $t) => [
            'name' => $t->name(),
            'config' => $t->config(),
        ], $this->transformations));
    }

    public function clear(): self
    {
        $this->transformations = [];

        return $this;
    }
}
