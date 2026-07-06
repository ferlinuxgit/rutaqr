<?php

namespace FacturaScripts\Plugins\RutaQR\Lib;

use Cezpdf;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\RutaQR;
use Throwable;

class RutaQrPdf
{
    public function ensure(RutaQR $service): string
    {
        if (!empty($service->pdf)) {
            $path = FS_FOLDER . DIRECTORY_SEPARATOR . $service->pdf;
            if (is_file($path)) {
                return $path;
            }
        }

        return $this->generate($service);
    }

    public function generate(RutaQR $service): string
    {
        if ((empty($service->codigo) || empty($service->qr) || empty($service->qr_token))
            && false === $service->ensureCodeAndQr()) {
            Tools::log()->error('record-save-error');
            return '';
        }

        $relative = $this->relativePath($service);
        $absolute = FS_FOLDER . DIRECTORY_SEPARATOR . $relative;
        $folder = dirname($absolute);
        if (false === Tools::folderCheckOrCreate($folder)) {
            Tools::log()->error('folder-not-writable');
            return '';
        }

        try {
            $content = $this->buildPdf($service);
            if (false === file_put_contents($absolute, $content)) {
                Tools::log()->error('folder-not-writable');
                return '';
            }

            $service->setPdfPath($relative);
            return $absolute;
        } catch (Throwable $exception) {
            Tools::log()->error('error', ['%error%' => $exception->getMessage()]);
            return '';
        }
    }

    public function relativePath(RutaQR $service): string
    {
        $time = strtotime($service->fecha ?: Tools::date());
        return 'MyFiles/RutaQR/' . date('Y', $time) . '/' . date('m', $time) . '/' . $service->codigo . '.pdf';
    }

    private function buildPdf(RutaQR $service): string
    {
        $pdf = new Cezpdf('a4', 'portrait');
        $pdf->addInfo('Creator', 'FacturaScripts RutaQR');
        $pdf->addInfo('Producer', 'RutaQR');
        $pdf->addInfo('Title', 'Hoja de servicio ' . $service->codigo);
        $pdf->tempPath = FS_FOLDER . '/MyFiles/Cache';
        $pdf->ezSetMargins(35, 35, 35, 35);

        $pdf->ezText('HOJA DE SERVICIO', 18, ['justification' => 'center']);
        $pdf->ezText('RUTAQR', 11, ['justification' => 'center']);
        $pdf->ezText("\n");

        $this->drawQr($pdf, (string)$service->qr, 455, 690, 90);

        $pdf->ezText('<b>No Servicio:</b> ' . $this->clean($service->codigo), 11);
        $pdf->ezText('<b>Fecha:</b> ' . $this->clean($service->fecha), 11);
        $pdf->ezText('<b>QR:</b> escanear para descargar este PDF', 8);
        $pdf->ezText("\n");

        $this->section($pdf, 'DATOS DEL VEHICULO', [
            'Matricula' => $service->matricula,
        ]);
        $this->section($pdf, 'EMPRESA TRANSPORTISTA', [
            'Empresa' => $service->empresa_transportista,
            'CIF/NIF' => $service->cif_transportista,
        ]);
        $this->section($pdf, 'EMPRESA CONTRATANTE', [
            'Empresa' => $service->empresa_contratante,
            'CIF/NIF' => $service->cif_contratante,
        ]);
        $this->section($pdf, 'RUTA', [
            'Lugar de salida' => $service->lugar_salida,
            'Lugar de destino' => $service->lugar_destino,
        ]);
        $this->section($pdf, 'CONDUCTORES', [
            'Conductor 1' => $service->conductor1,
            'DNI/NIF 1' => $service->dni1,
            'Email 1' => $service->email1,
            'Conductor 2' => $service->conductor2,
            'DNI/NIF 2' => $service->dni2,
        ]);
        $this->section($pdf, 'NATURALEZA DEL SERVICIO', [
            'Tipo' => $service->serviceTypeText(),
            'Referencia servicio/transporte' => $service->referencia_servicio,
        ]);
        $this->section($pdf, 'ITINERARIO', [
            'Origen' => $service->origen,
            'Paradas' => $service->paradas,
            'Destino' => $service->destino,
        ]);
        $this->section($pdf, 'OBSERVACIONES', [
            'Observaciones' => $service->observaciones,
        ]);

        $pdf->ezText("\nFIRMAS\n", 11);
        $pdf->ezText("\n\n_____________________________        _____________________________", 10);
        $pdf->ezText("Firma conductor                         Firma cliente", 9);
        $pdf->ezText("\nDocumento generado automaticamente por RutaQR", 8, ['justification' => 'center']);

        return $pdf->ezOutput();
    }

    private function drawQr(Cezpdf $pdf, string $content, float $x, float $y, float $size): void
    {
        $matrix = (new RutaQrQr())->matrix($content);
        $count = count($matrix);
        if ($count === 0) {
            $pdf->rectangle($x, $y, $size, $size);
            $pdf->addText($x, $y + ($size / 2), 7, 'QR no disponible');
            return;
        }

        $module = $size / $count;
        $pdf->setColor(1, 1, 1);
        $pdf->filledRectangle($x, $y, $size, $size);
        $pdf->setColor(0, 0, 0);

        foreach ($matrix as $rowIndex => $row) {
            foreach ($row as $colIndex => $dark) {
                if ($dark !== true) {
                    continue;
                }
                $pdf->filledRectangle(
                    $x + ($colIndex * $module),
                    $y + $size - (($rowIndex + 1) * $module),
                    $module,
                    $module
                );
            }
        }
    }

    private function section(Cezpdf $pdf, string $title, array $data): void
    {
        $pdf->ezText($title, 11);
        $rows = [];
        foreach ($data as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $rows[] = ['field' => '<b>' . $this->clean($key) . '</b>', 'value' => $this->clean((string)$value)];
        }

        if (empty($rows)) {
            $rows[] = ['field' => '', 'value' => ''];
        }

        $pdf->ezTable($rows, ['field' => '', 'value' => ''], '', [
            'showHeadings' => 0,
            'shaded' => 0,
            'width' => 520,
            'cols' => [
                'field' => ['width' => 160],
                'value' => ['width' => 360],
            ],
        ]);
        $pdf->ezText("\n");
    }

    private function clean(?string $value): string
    {
        return str_replace(['&', '<', '>'], ['&amp;', '&lt;', '&gt;'], (string)$value);
    }
}
