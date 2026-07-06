<?php

namespace FacturaScripts\Plugins\RutaQR\Lib;

use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Validator;
use FacturaScripts\Dinamic\Lib\Email\NewMail;
use FacturaScripts\Dinamic\Model\RutaQR;
use Throwable;

class RutaQrMail
{
    public function send(RutaQR $service, string $pdfPath): bool
    {
        if (empty($pdfPath) || false === is_file($pdfPath)) {
            $service->setMailResult(false, 'PDF no disponible para enviar.');
            return false;
        }

        if (false === Validator::email($service->email1)) {
            $service->setMailResult(false, 'Email del conductor no valido.');
            return false;
        }

        try {
            $mail = NewMail::create()
                ->to($service->email1, $service->conductor1)
                ->subject('Hoja de Servicio ' . $service->codigo)
                ->body($this->body($service))
                ->addAttachment($pdfPath, $service->codigo . '.pdf');

            if (false === $mail->canSendMail()) {
                $service->setMailResult(false, 'El correo no esta configurado en FacturaScripts.');
                return false;
            }

            $sent = $mail->send();
            $service->setMailResult($sent, $sent ? '' : 'No se pudo enviar el correo.');
            return $sent;
        } catch (Throwable $exception) {
            Tools::log()->error('send-mail-error', ['%error%' => $exception->getMessage()]);
            $service->setMailResult(false, $exception->getMessage());
            return false;
        }
    }

    private function body(RutaQR $service): string
    {
        return 'Buenos dias,' . "\n\n"
            . 'Se adjunta la hoja de servicio correspondiente.' . "\n\n"
            . 'No de servicio: ' . $service->codigo . "\n"
            . 'Matricula: ' . $service->matricula . "\n"
            . 'Fecha: ' . $service->fecha . "\n\n"
            . 'Un saludo.';
    }
}
