<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/** QR Code sebagai SVG (tidak butuh ekstensi GD). */
class QRCodeService
{
    /** Data URI SVG, dapat dipakai di <img> maupun Dompdf. */
    public function dataUri(string $content): string
    {
        $options = new QROptions([
            'outputInterface'     => QRMarkupSVG::class,
            'outputBase64'        => true,
            'eccLevel'            => EccLevel::M,
            'addQuietzone'        => true,
            'quietzoneSize'       => 2,
            'svgUseCssProperties' => false,
            'drawLightModules'    => false,
            'connectPaths'        => true,
        ]);

        return (new QRCode($options))->render($content);
    }
}
