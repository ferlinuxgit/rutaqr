<?php

namespace FacturaScripts\Plugins\RutaQR\Model;

use FacturaScripts\Core\Template\ModelClass;
use FacturaScripts\Core\Template\ModelTrait;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Validator;

class RutaQR extends ModelClass
{
    use ModelTrait;

    public const TYPE_DISCRECIONAL = 'discrecional';
    public const TYPE_REFUERZO_GENERAL = 'refuerzo_regular_general';
    public const TYPE_COLABORACION_ESPECIAL = 'colaboracion_regular_especial';
    public const TYPE_TURISTICO = 'turistico';

    public $id;
    public $codigo;
    public $fecha;
    public $matricula;
    public $empresa_transportista;
    public $cif_transportista;
    public $empresa_contratante;
    public $cif_contratante;
    public $lugar_salida;
    public $lugar_destino;
    public $conductor1;
    public $dni1;
    public $email1;
    public $conductor2;
    public $dni2;
    public $tipo_servicio;
    public $referencia_servicio;
    public $origen;
    public $paradas;
    public $destino;
    public $observaciones;
    public $qr;
    public $qr_token;
    public $pdf;
    public $enviado;
    public $fecha_envio;
    public $error_envio;

    public static function tableName(): string
    {
        return 'rutaqr_servicios';
    }

    public static function primaryColumn(): string
    {
        return 'id';
    }

    public static function serviceTypes(): array
    {
        return [
            self::TYPE_DISCRECIONAL => 'DISCRECIONAL ORIGEN-PARADAS-DESTINO',
            self::TYPE_REFUERZO_GENERAL => 'DISCRECIONAL COMO REFUERZO DE SERVICIO PUBLICO REGULAR DE USO GENERAL',
            self::TYPE_COLABORACION_ESPECIAL => 'DISCRECIONAL COMO COLABORACION EN TRANSPORTE REGULAR DE USO ESPECIAL',
            self::TYPE_TURISTICO => 'TURISTICO ORIGEN-PARADAS-DESTINO',
        ];
    }

    public function clear(): void
    {
        parent::clear();
        $this->fecha = Tools::date();
        $this->tipo_servicio = self::TYPE_DISCRECIONAL;
        $this->enviado = false;
    }

    public function primaryDescription()
    {
        return $this->codigo ?? (string)$this->id;
    }

    public function test(): bool
    {
        $this->sanitize();

        if (false === Validator::email($this->email1)) {
            Tools::log()->error('invalid-email', ['%email%' => $this->email1]);
            return false;
        }

        if (false === array_key_exists($this->tipo_servicio, self::serviceTypes())) {
            Tools::log()->error('invalid-type', ['%type%' => $this->tipo_servicio]);
            return false;
        }

        if ($this->requiresServiceReference() && empty($this->referencia_servicio)) {
            Tools::log()->error('field-can-not-be-null', ['%fieldName%' => 'referencia_servicio']);
            return false;
        }

        return parent::test();
    }

    public function requiresServiceReference(): bool
    {
        return in_array($this->tipo_servicio, [self::TYPE_REFUERZO_GENERAL, self::TYPE_COLABORACION_ESPECIAL], true);
    }

    public function serviceTypeText(): string
    {
        return self::serviceTypes()[$this->tipo_servicio] ?? (string)$this->tipo_servicio;
    }

    public function downloadToken(): string
    {
        if (empty($this->qr_token)) {
            $this->qr_token = bin2hex(random_bytes(24));
        }

        return $this->qr_token;
    }

    public function pdfDownloadUrl(): string
    {
        if (empty($this->codigo)) {
            return '';
        }

        return rtrim(Tools::siteUrl(), '/') . '/DownloadRutaQR?code='
            . rawurlencode($this->codigo)
            . '&token=' . rawurlencode($this->downloadToken());
    }

    public function ensureCodeAndQr(): bool
    {
        if (empty($this->id)) {
            return false;
        }

        if (empty($this->codigo)) {
            $date = date('Ymd', strtotime($this->fecha ?: Tools::date()));
            $this->codigo = 'RQ-' . $date . '-' . str_pad((string)$this->id, 6, '0', STR_PAD_LEFT);
        }

        $this->downloadToken();
        $this->qr = $this->pdfDownloadUrl();

        return static::table()
            ->whereEq(static::primaryColumn(), $this->id)
            ->update([
                'codigo' => $this->codigo,
                'qr_token' => $this->qr_token,
                'qr' => $this->qr,
            ]);
    }

    public function refreshQrUrl(): bool
    {
        if (empty($this->codigo)) {
            return $this->ensureCodeAndQr();
        }

        $this->downloadToken();
        $this->qr = $this->pdfDownloadUrl();

        return static::table()
            ->whereEq(static::primaryColumn(), $this->id)
            ->update([
                'qr_token' => $this->qr_token,
                'qr' => $this->qr,
            ]);
    }

    public function setPdfPath(string $relativePath): bool
    {
        $this->pdf = $relativePath;
        return $this->update(['pdf' => $relativePath]);
    }

    public function setMailResult(bool $sent, string $error = ''): bool
    {
        $values = [
            'enviado' => $sent,
            'fecha_envio' => $sent ? Tools::dateTime() : null,
            'error_envio' => $sent ? null : $error,
        ];

        $this->enviado = $values['enviado'];
        $this->fecha_envio = $values['fecha_envio'];
        $this->error_envio = $values['error_envio'];

        return $this->update($values);
    }

    protected function saveInsert(): bool
    {
        $this->codigo = null;
        $this->qr = null;
        $this->pdf = null;
        $this->downloadToken();
        $this->enviado = false;

        if (false === parent::saveInsert()) {
            return false;
        }

        return $this->ensureCodeAndQr();
    }

    protected function saveUpdate(): bool
    {
        if (!empty($this->getOriginal('codigo'))) {
            $this->codigo = $this->getOriginal('codigo');
        }

        $this->downloadToken();
        $this->qr = empty($this->codigo) ? null : $this->pdfDownloadUrl();

        if (false === parent::saveUpdate()) {
            return false;
        }

        return empty($this->codigo) ? $this->ensureCodeAndQr() : true;
    }

    private function sanitize(): void
    {
        foreach ([
            'codigo', 'matricula', 'empresa_transportista', 'cif_transportista', 'empresa_contratante',
            'cif_contratante', 'lugar_salida', 'lugar_destino', 'conductor1', 'dni1', 'email1',
            'conductor2', 'dni2', 'tipo_servicio', 'referencia_servicio', 'origen', 'destino',
            'observaciones', 'paradas', 'qr', 'qr_token', 'pdf', 'error_envio'
        ] as $field) {
            $this->{$field} = Tools::noHtml((string)($this->{$field} ?? ''));
        }

        $this->matricula = strtoupper(trim((string)$this->matricula));
        $this->email1 = trim((string)$this->email1);
    }
}
