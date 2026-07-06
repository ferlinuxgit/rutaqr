<?php

namespace FacturaScripts\Plugins\RutaQR\Lib;

use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\RutaQR;
use Throwable;

class RutaQrQr
{
    public function contentFor(RutaQR $service): string
    {
        if (!empty($service->qr)) {
            return $service->qr;
        }

        return $service->pdfDownloadUrl();
    }

    public function pngDataUri(string $content): string
    {
        if (empty($content)) {
            return '';
        }

        try {
            $options = new QROptions([
                'version' => QRCode::VERSION_AUTO,
                'outputType' => QRCode::OUTPUT_IMAGE_PNG,
                'eccLevel' => QRCode::ECC_L,
                'scale' => 8,
                'imageBase64' => true,
            ]);

            return (new QRCode($options))->render($content);
        } catch (Throwable $exception) {
            Tools::log()->error('error-generating-qr-code', ['%message%' => $exception->getMessage()]);
            return '';
        }
    }

    public function pngBinary(string $content): string
    {
        if (empty($content)) {
            return '';
        }

        try {
            $options = new QROptions([
                'version' => QRCode::VERSION_AUTO,
                'outputType' => QRCode::OUTPUT_IMAGE_PNG,
                'eccLevel' => QRCode::ECC_L,
                'scale' => 8,
                'imageBase64' => false,
            ]);

            return (new QRCode($options))->render($content);
        } catch (Throwable $exception) {
            Tools::log()->error('error-generating-qr-code', ['%message%' => $exception->getMessage()]);
            return '';
        }
    }

    public function matrix(string $content): array
    {
        if (empty($content)) {
            return [];
        }

        try {
            $options = new QROptions([
                'version' => QRCode::VERSION_AUTO,
                'eccLevel' => QRCode::ECC_L,
                'addQuietzone' => true,
                'quietzoneSize' => 4,
            ]);

            /** @var QRMatrix $matrix */
            $matrix = (new QRCode($options))->getMatrix($content);
            return $matrix->matrix(true);
        } catch (Throwable $exception) {
            Tools::log()->error('error-generating-qr-code', ['%message%' => $exception->getMessage()]);
            return [];
        }
    }

    public function tempPngFile(string $content): string
    {
        $binary = $this->pngBinary($content);
        if (empty($binary)) {
            return '';
        }

        $folder = Tools::folder('MyFiles', 'Cache');
        if (false === Tools::folderCheckOrCreate($folder)) {
            Tools::log()->error('folder-not-writable');
            return '';
        }

        $path = $folder . DIRECTORY_SEPARATOR . 'rutaqr_' . md5($content . microtime(true)) . '.png';
        return file_put_contents($path, $binary) ? $path : '';
    }
}
