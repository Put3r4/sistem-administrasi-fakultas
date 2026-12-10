<?php

namespace App\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrCodeFakultas
{
    /**
     * Render QR sebagai data URI PNG base64 (dengan logo fakultas jika tersedia).
     */
    public static function renderBase64(string $data): string
    {
        $logoSpace = 7;
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'eccLevel' => EccLevel::H,
            'addLogoSpace' => true,
            'logoSpaceWidth' => $logoSpace,
            'logoSpaceHeight' => $logoSpace,
            'scale' => 15,
        ]);

        $base64 = (new QRCode($options))->render($data);

        $logoPath = public_path('images/logo fakultas .jpg');
        if (! file_exists($logoPath)) {
            return $base64;
        }

        if (! str_starts_with($base64, 'data:image/png;base64,')) {
            return $base64;
        }

        $qrBinary = base64_decode(substr($base64, strrpos($base64, ',') + 1));
        if ($qrBinary === false) {
            return $base64;
        }

        $qrImage = @imagecreatefromstring($qrBinary);
        if (! $qrImage instanceof \GdImage) {
            return $base64;
        }

        // Berkas logo fakultas berekstensi .jpg namun isinya PNG; muat via string.
        $logoImage = @imagecreatefromstring((string) file_get_contents($logoPath));
        if (! $logoImage instanceof \GdImage) {
            imagedestroy($qrImage);

            return $base64;
        }

        $qrWidth = imagesx($qrImage);
        $qrHeight = imagesy($qrImage);
        $logoWidth = imagesx($logoImage);
        $logoHeight = imagesy($logoImage);

        // Pas di kotak batas ~30% lebar QR, aspek segi panjang dipertahankan.
        $maxWidth = (int) round($qrWidth * 0.30);
        $maxHeight = (int) round($qrHeight * 0.30);
        $scale = min($maxWidth / $logoWidth, $maxHeight / $logoHeight);
        $logoDisplayWidth = max(1, (int) round($logoWidth * $scale));
        $logoDisplayHeight = max(1, (int) round($logoHeight * $scale));

        // Border putih tebal (~10% lebar logo) untuk memisahkan logo dari
        // modul QR di belakangnya, agar logo tidak terlihat menimpa QR.
        $padding = max(6, (int) round($logoDisplayWidth * 0.10));
        $totalWidth = $logoDisplayWidth + ($padding * 2);
        $totalHeight = $logoDisplayHeight + ($padding * 2);
        $centerX = intdiv($qrWidth - $totalWidth, 2);
        $centerY = intdiv($qrHeight - $totalHeight, 2);

        // Latar putih untuk memisahkan logo dari modul QR di belakangnya.
        $white = imagecolorallocate($qrImage, 255, 255, 255);
        imagefilledrectangle($qrImage, $centerX, $centerY, $centerX + $totalWidth - 1, $centerY + $totalHeight - 1, $white);

        imagecopyresampled(
            $qrImage,
            $logoImage,
            $centerX + $padding,
            $centerY + $padding,
            0,
            0,
            $logoDisplayWidth,
            $logoDisplayHeight,
            $logoWidth,
            $logoHeight
        );

        ob_start();
        imagepng($qrImage);
        $png = ob_get_clean();

        $result = 'data:image/png;base64,'.base64_encode((string) $png);

        imagedestroy($logoImage);
        imagedestroy($qrImage);

        return $result;
    }

    /**
     * Render QR sebagai biner PNG mentah.
     */
    public static function renderPng(string $data): string
    {
        $base64 = self::renderBase64($data);

        if (! str_starts_with($base64, 'data:image/png;base64,')) {
            return base64_decode($base64) ?: '';
        }

        $binary = base64_decode(substr($base64, strrpos($base64, ',') + 1));

        return $binary === false ? '' : $binary;
    }
}
