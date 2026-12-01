<?php

declare(strict_types=1);

namespace Spline\Image;

use Spline\Image\Support\Str;

/**
 * Builds a variant's filename from its original name, a template and the
 * options it was made with, e.g. `photo.jpg` → `photo-300x200-crop-q80.jpg`.
 *
 * The template fills `{{ name }}` (the original name as a slug),
 * `{{ attributes }}` (the tokens below, each led by a dash) and
 * `{{ extension }}` (the output format's extension).
 *
 * Tokens, in this order, each left out when its option is unset:
 *
 *   width / height         {w}x{h}       either side may be empty   300x200, 100x
 *   crop                   crop[-{pos}]  no position when centred,  crop, crop-top-left
 *                                        also for `true`
 *   blur                   blur{n}       `true` means 10            blur10
 *   grayscale/greyscale/bw bw            read as a boolean          bw
 *   sharpen                sharpen{n}    `true` means 50            sharpen50
 *   quality                q{n}          a boolean is no value      q80
 *
 * A filename is a lookup key for stored jobs and a public URL, so the same
 * options must always give the same name: change a token only together with
 * a migration of existing variants.
 *
 * @author    Maarten Thiebou
 * @copyright SplinePhp
 * @license   https://opensource.org/licenses/MIT
 */
final class CustomFilename implements \Stringable
{
    private readonly string $name;
    private readonly string $extension;

    /**
     * @var list<string>
     */
    private readonly array $tokens;

    /**
     * @param array<string, mixed> $attributes the variant's options; keys the tokens do not use are ignored
     */
    public function __construct(string $filename, private readonly string $template, array $attributes = [])
    {
        foreach ([$template, $filename] as $value) {
            if (self::climbsOutOfItsDirectory($value)) {
                throw ImageException::pathTraversalAttempt($value);
            }
        }

        $format = $attributes['format'] ?? pathinfo($filename, PATHINFO_EXTENSION);

        $this->name = Str::slug(pathinfo($filename, PATHINFO_FILENAME));
        $this->extension = str_replace('jpeg', 'jpg', strtolower((string) $format));
        $this->tokens = self::tokensFor($attributes);
    }

    /**
     * The original name as a slug.
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * The output extension: the `format` option, else the original's, in
     * lower case and with `jpeg` spelled `jpg` so one source never yields two
     * names for the same variant.
     */
    public function extension(): string
    {
        return $this->extension;
    }

    /**
     * The option tokens, in filename order.
     *
     * @return list<string>
     */
    public function tokens(): array
    {
        return $this->tokens;
    }

    public function toString(): string
    {
        return Str::template($this->template, [
            'name' => $this->name,
            'attributes' => implode('', array_map(static fn (string $token): string => '-'.$token, $this->tokens)),
            'extension' => $this->extension,
        ]);
    }

    public function __toString(): string
    {
        return $this->toString();
    }

    /**
     * @param array<string, mixed> $attributes
     *
     * @return list<string>
     */
    private static function tokensFor(array $attributes): array
    {
        // the first of several spellings that was given, null when none was
        $option = static function (string ...$keys) use ($attributes): mixed {
            foreach ($keys as $key) {
                if (null !== ($attributes[$key] ?? null)) {
                    return $attributes[$key];
                }
            }

            return null;
        };

        $rules = [
            static function () use ($attributes): ?string {
                $width = $attributes['width'] ?? null;
                $height = $attributes['height'] ?? null;

                return empty($width) && empty($height) ? null : self::text($width).'x'.self::text($height);
            },
            static function () use ($option): ?string {
                // the darkrooms read a bare flag as a centred crop
                $position = match ($crop = $option('crop')) {
                    null, false => '',
                    true => 'center',
                    default => Str::slug(self::text($crop)),
                };

                return match ($position) {
                    '' => null,
                    'center' => 'crop',
                    default => 'crop-'.$position,
                };
            },
            static function () use ($option): ?string {
                // the darkrooms read a bare flag as 10
                return match ($blur = $option('blur')) {
                    null, false => null,
                    true => 'blur10',
                    default => 'blur'.self::number($blur),
                };
            },
            static function () use ($option): ?string {
                return filter_var($option('grayscale', 'greyscale', 'bw'), FILTER_VALIDATE_BOOLEAN) ? 'bw' : null;
            },
            static function () use ($option): ?string {
                // the darkrooms read a bare flag as 50, so the name says the same
                return match ($sharpen = $option('sharpen')) {
                    null, false => null,
                    true => 'sharpen50',
                    default => 'sharpen'.self::number($sharpen),
                };
            },
            static function () use ($option): ?string {
                $quality = $option('quality');

                return null === $quality || is_bool($quality) ? null : 'q'.self::number($quality);
            },
        ];

        return array_values(array_filter(array_map(static fn (\Closure $rule): ?string => $rule(), $rules)));
    }

    /**
     * Whether a path could reach a parent directory, also when the dots are
     * URL-encoded once or twice.
     */
    private static function climbsOutOfItsDirectory(string $path): bool
    {
        return str_contains(rawurldecode(rawurldecode($path)), '..');
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) || $value instanceof \Stringable ? (string) $value : '';
    }

    private static function number(mixed $value): int
    {
        return is_scalar($value) ? (int) $value : 0;
    }
}
