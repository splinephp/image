<?php

declare(strict_types=1);

namespace Spline\Image;

/**
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
interface DarkroomInterface
{
    /**
     * Resolves the options against the driver defaults and the source image
     * into the options `process()` acts on.
     *
     * It is on the interface because regenerating a variant from a stored job
     * needs it before processing.
     *
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    public function preprocess(string $file, array $options = []): array;

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    public function process(string $file, array $options = []): array;
}
