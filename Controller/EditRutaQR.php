<?php

namespace FacturaScripts\Plugins\RutaQR\Controller;

use FacturaScripts\Core\Lib\ExtendedController\EditController;
use FacturaScripts\Core\Tools;
use FacturaScripts\Plugins\RutaQR\Lib\RutaQrMail;
use FacturaScripts\Plugins\RutaQR\Lib\RutaQrPdf;

class EditRutaQR extends EditController
{
    public function getModelClassName(): string
    {
        return 'RutaQR';
    }

    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'warehouse';
        $data['title'] = 'RutaQR';
        $data['icon'] = 'fa-solid fa-route';
        return $data;
    }

    protected function createViews()
    {
        parent::createViews();
        $viewName = $this->getMainViewName();

        $this->addButton($viewName, [
            'action' => 'download-pdf',
            'color' => 'info',
            'icon' => 'fa-solid fa-file-pdf',
            'label' => 'download-pdf',
            'type' => 'button'
        ]);

        $this->addButton($viewName, [
            'action' => 'generate-pdf',
            'color' => 'warning',
            'icon' => 'fa-solid fa-rotate',
            'label' => 'generate-pdf',
            'type' => 'button'
        ]);

        $this->addButton($viewName, [
            'action' => 'resend-mail',
            'color' => 'success',
            'icon' => 'fa-solid fa-envelope',
            'label' => 'resend-mail',
            'type' => 'button'
        ]);
    }

    protected function execAfterAction($action)
    {
        switch ($action) {
            case 'download-pdf':
                $this->downloadPdfAction();
                return;

            case 'generate-pdf':
                $this->generatePdfAction();
                return;

            case 'resend-mail':
                $this->resendMailAction();
                return;
        }

        parent::execAfterAction($action);
    }

    protected function editAction()
    {
        if (false === parent::editAction()) {
            return false;
        }

        $service = $this->views[$this->active]->model;
        $pdfPath = (new RutaQrPdf())->generate($service);
        if ($pdfPath === '') {
            Tools::log()->warning('pdf-pending');
            return true;
        }

        Tools::log()->notice('record-updated-correctly');
        return true;
    }

    protected function insertAction()
    {
        if (false === parent::insertAction()) {
            return false;
        }

        $service = $this->views[$this->active]->model;
        $pdfPath = (new RutaQrPdf())->generate($service);
        if ($pdfPath === '') {
            Tools::log()->warning('pdf-pending');
            return true;
        }

        (new RutaQrMail())->send($service, $pdfPath);
        return true;
    }

    private function downloadPdfAction(): void
    {
        if (false === $this->permissions->allowExport) {
            Tools::log()->warning('no-print-permission');
            return;
        }

        $service = $this->getModel();
        if (false === $service->exists()) {
            Tools::log()->warning('record-not-found');
            return;
        }

        $pdfPath = (new RutaQrPdf())->ensure($service);
        if ($pdfPath === '') {
            Tools::log()->error('pdf-pending');
            return;
        }

        $this->setTemplate(false);
        $this->response->download($pdfPath, $service->codigo . '.pdf');
    }

    private function generatePdfAction(): void
    {
        if (false === $this->permissions->allowUpdate) {
            Tools::log()->warning('not-allowed-modify');
            return;
        }

        $service = $this->getModel();
        if (false === $service->exists()) {
            Tools::log()->warning('record-not-found');
            return;
        }

        $pdfPath = (new RutaQrPdf())->generate($service);
        if ($pdfPath === '') {
            Tools::log()->error('pdf-pending');
            return;
        }

        Tools::log()->notice('record-updated-correctly');
    }

    private function resendMailAction(): void
    {
        if (false === $this->permissions->allowUpdate) {
            Tools::log()->warning('not-allowed-modify');
            return;
        }

        $service = $this->getModel();
        if (false === $service->exists()) {
            Tools::log()->warning('record-not-found');
            return;
        }

        $pdfPath = (new RutaQrPdf())->ensure($service);
        if ($pdfPath === '') {
            Tools::log()->error('pdf-pending');
            return;
        }

        if ((new RutaQrMail())->send($service, $pdfPath)) {
            Tools::log()->notice('send-mail-ok');
            return;
        }

        Tools::log()->error('send-mail-error');
    }
}

