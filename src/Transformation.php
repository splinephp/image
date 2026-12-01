<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * An image operation that a variant is made with.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
interface Transformation
{
    /**
     * The variant's file path and URL.
     *
     * @return array{root: string, url: string}
     */
    public function apply(FileInterface $file, StorageInterface $storage): array;

    /**
     * A human-readable name.
     */
    public function name(): string;

    /**
     * Darkroom options (`width`, `crop`, `blur`, …). ImageProcessor puts them
     * in the variant's filename and stored job, and the job later goes to a
     * Darkroom as is: a key the Darkroom doesn't know is ignored, so the
     * regenerated file would be the untransformed original.
     *
     * @return array<string, mixed>
     */
    public function config(): array;
}
