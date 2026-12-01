# Test fixtures

Every file here was made for this package. None is copied from another project.

## Photos

The raster images in `image/` are cut from two photographs by the package author (make-up brushes in a cloud of pink powder, `MT1_5717-Edit.jpg` and `MT1_5742-Edit.jpg`), released with this package under its MIT licence. Each fixture keeps the photo's own EXIF, its copyright notice; the photos' XMP and IPTC are left out. `build.php` makes them; rebuild them with:

```bash
php tests/Unit/fixtures/build.php tests/Unit/fixtures/image MT1_5717-Edit.jpg MT1_5742-Edit.jpg
```

The tests depend on their sizes and metadata, so keep these if you replace a photo:

| File | Size | Metadata |
|------|------|----------|
| `photo.jpg` | 800 × 533 | the photo's EXIF only |
| `photo.heic` | 32 × 21 | the photo's EXIF only |
| `landscape.webp` | 550 × 368 | the photo's EXIF only |
| `rotated.jpg` | stored 60 × 40, upright 40 × 60 | EXIF orientation 6 |
| `p3-gps.jpg`, `.webp`, `.avif` | 600 × 400 | Display P3 profile, GPS, XMP |
| `p3-gps.png` | 400 × 300 | Display P3 profile, GPS, XMP |
| `srgb-gps.png` | 400 × 300 | sRGB profile, GPS, XMP |

The GPS position is made up: the Greenwich meridian at the Royal Observatory. The colour profiles are the ones built into libvips.

## Other files

The SVGs and `blank.pdf` are written by hand. Only the root `<svg>` attributes (`width`, `height`, `viewBox`) matter to the tests.

Tests must never process a fixture in place: copy it to a temporary file first, because `Darkroom::process()` writes over its input.
