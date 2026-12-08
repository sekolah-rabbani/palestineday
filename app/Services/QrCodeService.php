<?php
// app/Services/QrCodeService.php

namespace App\Services;

use App\Models\Pendaftaran;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Storage;

class QrCodeService
{
    public function generateForPendaftaran(Pendaftaran $pendaftaran)
    {
        // Jika QR Code sudah ada, return yang existing
        if ($pendaftaran->qrcode_path && Storage::exists($pendaftaran->qrcode_path)) {
            return [
                'path' => $pendaftaran->qrcode_path,
                'url' => $pendaftaran->qrcode_url
            ];
        }

        try {
            // Coba generate custom QR Code dulu
            return $this->generateCustomQrCodeWithTemplate($pendaftaran);
        } catch (\Exception $e) {
            \Log::error('Custom QR Code failed, using basic', [
                'pendaftaran_id' => $pendaftaran->id,
                'error' => $e->getMessage()
            ]);
            
            // Fallback ke basic QR Code
            return $this->generateBasicQrCode($pendaftaran);
        }
    }

    private function generateBasicQrCode(Pendaftaran $pendaftaran)
    {
        try {
            // Generate basic QR Code sebagai fallback
            $filename = 'pl-' . $pendaftaran->id_pendaftaran . '.svg';
            $url = "https://sekolahrabbani.sch.id/pl/pendaftaran/pendaftar/rpc/{$pendaftaran->id_pendaftaran}";

            $qrCode = QrCode::size(300)
                ->margin(10)
                ->generate($url);

            Storage::put('public/images/pl/rpc/' . $filename, $qrCode);

            $storagePath = 'public/images/pl/rpc/' . $filename;
            $publicUrl = asset('storage/images/pl/rpc/' . $filename);

            $pendaftaran->update([
                'qrcode_path' => $storagePath,
                'qrcode_url' => $publicUrl
            ]);

            \Log::info('Basic QR Code generated', [
                'pendaftaran_id' => $pendaftaran->id,
                'filename' => $filename
            ]);

            return [
                'path' => $storagePath,
                'url' => $publicUrl
            ];

        } catch (\Exception $e) {
            \Log::error('Basic QR Code generation failed', [
                'pendaftaran_id' => $pendaftaran->id,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }

    private function generateCustomQrCodeWithTemplate(Pendaftaran $pendaftaran)
    {
        $filename = 'pl-' . $pendaftaran->id_pendaftaran . '.png';
        $url = $pendaftaran->id_pendaftaran;

        // Download template dari URL
        $templateUrl = 'https://palestineday.sedekahrecehan.id/public/storage/images/pl/rpc/template-bg.png';
        
        \Log::info('Downloading template', ['url' => $templateUrl]);
        
        $templateContent = @file_get_contents($templateUrl);
        
        if ($templateContent === false) {
            throw new \Exception("Failed to download template");
        }

        // Buat directory jika belum ada
        $tempDir = storage_path('app/temp');
        $outputDir = storage_path('app/public/images/pl/rpc/qrcodes');
        
        if (!file_exists($tempDir)) mkdir($tempDir, 0755, true);
        if (!file_exists($outputDir)) mkdir($outputDir, 0755, true);

        // Simpan template temporary
        $tempTemplatePath = $tempDir . '/template-' . $pendaftaran->id_pendaftaran . '.png';
        if (file_put_contents($tempTemplatePath, $templateContent) === false) {
            throw new \Exception("Failed to save template");
        }

        // Generate QR Code sebagai PNG
        $tempQrPath = $tempDir . '/qrcode-' . $pendaftaran->id_pendaftaran . '.png';
        
        $qrCodePng = QrCode::format('png')
            ->size(345)
            ->margin(10)
            ->generate($url);
            
        if (file_put_contents($tempQrPath, $qrCodePng) === false) {
            throw new \Exception("Failed to save QR Code");
        }

        try {
            // Gunakan GD functions langsung untuk simplicity
            $this->createCustomImageWithGD($tempTemplatePath, $tempQrPath, $pendaftaran, $outputDir . '/' . $filename);

            $storagePath = '/public/storage/images/pl/rpc/' . $filename;
            $publicUrl = asset('public/storage/images/pl/rpc/qrcodes/' . $filename);

            $pendaftaran->update([
                'qrcode_path' => $storagePath,
                'qrcode_url' => $publicUrl
            ]);

            \Log::info('Custom QR Code generated successfully', [
                'pendaftaran_id' => $pendaftaran->id,
                'filename' => $filename
            ]);

            return [
                'path' => $storagePath,
                'url' => $publicUrl
            ];

        } finally {
            // Cleanup
            if (file_exists($tempTemplatePath)) unlink($tempTemplatePath);
            if (file_exists($tempQrPath)) unlink($tempQrPath);
        }
    }

    private function createCustomImageWithGD($templatePath, $qrPath, $pendaftaran, $outputPath)
    {
        // Load template image
        $template = imagecreatefrompng($templatePath);
        if (!$template) {
            throw new \Exception("Failed to load template image");
        }

        // Load QR Code image
        $qrCode = imagecreatefrompng($qrPath);
        if (!$qrCode) {
            throw new \Exception("Failed to load QR Code image");
        }

        // Resize QR Code to 345x345
        $resizedQr = imagecreatetruecolor(345, 345);
        imagecopyresampled($resizedQr, $qrCode, 0, 0, 0, 0, 345, 345, imagesx($qrCode), imagesy($qrCode));

        // Copy QR Code to template at position X90 Y180
        imagecopy($template, $resizedQr, 90, 180, 0, 0, 345, 345);

        // Add registration ID text (X163 Y646)
        $textColor = imagecolorallocate($template, 0, 0, 0); // Black
        $fontSize = 20;
        
        // Use basic font (system font)
        imagestring($template, 5, 180, 646, $pendaftaran->id_pendaftaran, $textColor);

        // Save the final image
        imagepng($template, $outputPath);
        
        // Clean up memory
        imagedestroy($template);
        imagedestroy($qrCode);
        imagedestroy($resizedQr);

        \Log::info('GD image processing completed', ['output_path' => $outputPath]);
    }

    public function getQrCodeUrl(Pendaftaran $pendaftaran)
    {
        if (!$pendaftaran->qrcode_url) {
            return $this->generateForPendaftaran($pendaftaran)['url'];
        }

        return $pendaftaran->qrcode_url;
    }

    public function downloadQrCode(Pendaftaran $pendaftaran)
    {
        $filePath = storage_path('app/' . $pendaftaran->qrcode_path);
        
        if (!file_exists($filePath)) {
            return null;
        }

        return $filePath;
    }

    /**
     * Check if template exists via URL
     */
    public function templateExists()
    {
        $templateUrl = $this->getTemplateUrl();
        $headers = @get_headers($templateUrl);
        return $headers && strpos($headers[0], '200') !== false;
    }

    /**
     * Get template URL
     */
    public function getTemplateUrl()
    {
        return 'https://palestineday.sedekahrecehan.id/public/storage/images/pl/rpc/template-bg.png';
    }
}