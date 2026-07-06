<?php

namespace FacturaScripts\Plugins\RutaQR\Controller;

use FacturaScripts\Core\Lib\ExtendedController\ListController;
use FacturaScripts\Dinamic\Model\RutaQR;

class ListRutaQR extends ListController
{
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
        $viewName = 'ListRutaQR';
        $this->addView($viewName, 'RutaQR', 'RutaQR', 'fa-solid fa-route')
            ->addSearchFields([
                'codigo',
                'matricula',
                'empresa_transportista',
                'empresa_contratante',
                'conductor1',
                'dni1',
            ])
            ->addOrderBy(['fecha', 'id'], 'date', 2)
            ->addOrderBy(['codigo'], 'code')
            ->addOrderBy(['matricula'], 'license-plate');

        $this->addFilterPeriod($viewName, 'fecha', 'date', 'fecha', true);
        $this->addFilterSelect($viewName, 'tipo_servicio', 'service-type', 'tipo_servicio', ['' => '------'] + RutaQR::serviceTypes());
        $this->addFilterSelect($viewName, 'enviado', 'sent', 'enviado', [
            '' => '------',
            '1' => 'sent',
            '0' => 'email-pending',
        ]);
        $this->addFilterCheckbox($viewName, 'pdf', 'pdf-pending', 'pdf', 'IS', null);
    }
}

