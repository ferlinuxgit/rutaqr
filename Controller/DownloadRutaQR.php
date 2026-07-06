<?php

namespace FacturaScripts\Plugins\RutaQR\Controller;

use FacturaScripts\Core\Base\Controller;
use FacturaScripts\Core\Response;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\RutaQR;
use FacturaScripts\Plugins\RutaQR\Lib\RutaQrPdf;

class DownloadRutaQR extends Controller
{
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['showonmenu'] = false;
        $data['title'] = 'download-pdf';
        return $data;
    }

    public function privateCore(&$response, $user, $permissions)
    {
        $this->response = &$response;
        $this->downloadAction();
    }

    public function publicCore(&$response)
    {
        $this->response = &$response;
        $this->downloadAction();
    }

    private function downloadAction(): void
    {
        $this->setTemplate(false);

        $code = $this->request->query('code', '');
        $token = $this->request->query('token', '');
        if (empty($code) || empty($token)) {
            $this->response->setHttpCode(Response::HTTP_NOT_FOUND);
            return;
        }

        $service = RutaQR::findWhereEq('codigo', $code);
        if (empty($service) || empty($service->qr_token) || false === hash_equals($service->qr_token, $token)) {
            $this->response->setHttpCode(Response::HTTP_NOT_FOUND);
            return;
        }

        $pdfPath = (new RutaQrPdf())->ensure($service);
        if ($pdfPath === '') {
            Tools::log()->error('pdf-pending');
            $this->response->setHttpCode(Response::HTTP_NOT_FOUND);
            return;
        }

        $this->response->download($pdfPath, $service->codigo . '.pdf');
    }
}
