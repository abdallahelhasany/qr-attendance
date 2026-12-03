<?php

namespace App\Services;

use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Renders a scan URL as a PNG data URI ready for an <img> tag. The encoded
 * payload is the full /scan/{token} URL, so any phone camera lands the
 * student straight on the check-in endpoint.
 */
class QrImageService
{
    public function dataUri(string $data): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => 8,
            'quietzoneSize' => 2,
            'eccLevel' => 'M',
        ]);

        return (new QRCode($options))->render($data);
    }
}
