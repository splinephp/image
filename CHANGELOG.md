# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
While the project is in the `0.x` series the public API is not considered stable:
behaviour may change in any minor release.

## [Unreleased]

## [0.1.0] - Unreleased

Initial public release. Requires PHP 8.4 with `ext-mbstring`. GD, ImageMagick
and libvips are optional: install the one your darkroom uses.

### Added

- **Darkrooms** for GD, ImageMagick and libvips: resize, crop, blur,
  grayscale and sharpen, with EXIF auto-orientation.
- **`Dimensions`, `Exif`, `Focus` and `Gravity`** for sizes, metadata and crop
  positions.
- **On-demand variants:** `PhotoLab`, `ImageProcessor` and `VariantGenerator`
  build an image on its first request.
- **`Pictures` and `Picture`** for templates: `url()`, `srcset()` and `focus()`.
- **`CustomFilename`** gives each set of options the same filename every time.
- **A pixel limit** refuses sources over 50 megapixels before decoding them.

[Unreleased]: https://github.com/splinephp/image/compare/v0.1.0...HEAD
[0.1.0]: https://github.com/splinephp/image/releases/tag/v0.1.0
