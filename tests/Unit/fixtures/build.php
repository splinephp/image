<?php

// Builds the raster fixtures in image/ from two photos (see README.md).
// Needs libvips and the jcupitt/vips dev dependency:
//
//   php tests/Unit/fixtures/build.php tests/Unit/fixtures/image <photo A> <photo B>
require dirname(__DIR__, 3).'/vendor/autoload.php';

use Jcupitt\Vips\FFI;
use Jcupitt\Vips\ForeignKeep;
use Jcupitt\Vips\Image;

[, $out, $a, $b] = $argv;
@mkdir($out, 0o755, true);

$xmp = '<?xpacket begin="'."\u{FEFF}".'" id="W5M0MpCehiHzreSzNTczkc9d"?>'
    .'<x:xmpmeta xmlns:x="adobe:ns:meta/"><rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#">'
    .'<rdf:Description rdf:about="" xmlns:photoshop="http://ns.adobe.com/photoshop/1.0/" photoshop:CaptionWriter="Spline test fixture"/>'
    .'</rdf:RDF></x:xmpmeta><?xpacket end="w"?>';

// a made-up position: the Greenwich meridian at the Royal Observatory
$gps = [
    'exif-ifd3-GPSLatitudeRef' => 'N', 'exif-ifd3-GPSLatitude' => '51/1 28/1 40/1',
    'exif-ifd3-GPSLongitudeRef' => 'W', 'exif-ifd3-GPSLongitude' => '0/1 0/1 5/1',
];

// The photo's own EXIF (its copyright) stays; its XMP and IPTC are dropped,
// so the only XMP in a fixture is the test packet in $xmp.
$crop = static function (string $file, int $w, int $h): Image {
    $image = Image::thumbnail($file, $w, ['height' => $h, 'crop' => 'centre'])->copy();

    foreach (['xmp-data', 'iptc-data'] as $field) {
        if (in_array($field, $image->getFields(), true)) {
            $image->remove($field);
        }
    }

    return $image;
};

$withMeta = static function (Image $image, ?string $profile) use ($gps, $xmp): Image {
    $image = null === $profile ? $image->copy() : $image->icc_transform($profile, ['input_profile' => 'srgb'])->copy();
    foreach ($gps as $field => $value) {
        $image->setType(FFI::gtypes('gchararray'), $field, $value);
    }
    $image->setType(FFI::gtypes('VipsBlob'), 'xmp-data', $xmp);

    return $image;
};

$keep = ['keep' => ForeignKeep::ALL & ~ForeignKeep::GAINMAP];
$exif = ['keep' => ForeignKeep::EXIF];

// plain photos, with only the photo's own EXIF
$crop($a, 800, 533)->writeToFile("$out/photo.jpg", $exif + ['Q' => 85]);
$crop($b, 550, 368)->writeToFile("$out/landscape.webp", $exif + ['Q' => 80]);
$crop($a, 32, 21)->writeToFile("$out/photo.heic", $exif + ['Q' => 60, 'compression' => 'hevc']);

// Display P3 profile, GPS and XMP, to check what processing keeps and drops
$p3 = $withMeta($crop($b, 600, 400), 'p3');
$p3->writeToFile("$out/p3-gps.jpg", $keep + ['Q' => 85]);
$p3->writeToFile("$out/p3-gps.webp", $keep + ['Q' => 80]);
$p3->writeToFile("$out/p3-gps.avif", $keep + ['Q' => 50]);
$withMeta($crop($a, 400, 300), 'p3')->writeToFile("$out/p3-gps.png", $keep + ['palette' => true]);
$withMeta($crop($b, 400, 300), 'srgb')->writeToFile("$out/srgb-gps.png", $keep + ['palette' => true]);

// upright 40×60, stored as 60×40 turned a quarter left, with orientation 6
// ("rotate 90° clockwise to display")
$rotated = $crop($a, 40, 60)->rot270()->copy();
$rotated->setType(FFI::gtypes('gint'), 'orientation', 6);
$rotated->writeToFile("$out/rotated.jpg", ['keep' => ForeignKeep::EXIF, 'Q' => 85]);
