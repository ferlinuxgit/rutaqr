# RutaQR

Plugin para FacturaScripts 2026.3 que gestiona hojas de ruta de transporte:

- Alta y edicion de servicios.
- Codigo automatico `RQ-YYYYMMDD-XXXXXX`.
- QR seguro con contenido `RUTAQR|{codigo}`.
- PDF guardado en `MyFiles/RutaQR/YYYY/MM/`.
- Envio del PDF al conductor principal.
- Descarga, regeneracion y reenvio.

El plugin reutiliza las librerias incluidas en FacturaScripts: `chillerlan/php-qrcode`, `PHPMailer` via `NewMail` y `rospdf/pdf-php`.

