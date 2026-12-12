<?php

namespace App\Services;

use chillerlan\QRCode\QRCode;

class QrCodeService
{
    /**
     * Generate data URI for image src tag (data:image/svg+xml;base64,...)
     */
    public static function generateDataUri(string $data): string
    {
        return (new QRCode())->render($data);
    }

    /**
     * Generate raw SVG string
     */
    public static function generateSvg(string $data): string
    {
        $dataUri = self::generateDataUri($data);
        if (str_starts_with($dataUri, 'data:image/svg+xml;base64,')) {
            return base64_decode(substr($dataUri, 26));
        }
        return $dataUri;
    }
}
