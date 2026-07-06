# RutaQR

Plugin para FacturaScripts 2026.3 que permite crear hojas de ruta de transporte con codigo QR, generar PDF, guardarlo en servidor y enviarlo por correo al conductor principal.

## Instalacion

Descarga `RutaQR.zip` desde este repositorio e instalalo en FacturaScripts:

```text
Administracion -> Plugins -> Anadir plugin
```

Despues activa el plugin desde el gestor de plugins.

## Contenido del repositorio

- `RutaQR/`: codigo fuente del plugin.
- `RutaQR.zip`: paquete instalable.
- `plugin.md`: especificacion funcional y tecnica completa.

El core de FacturaScripts se usa solo como referencia local de desarrollo y queda excluido del repositorio mediante `.gitignore`.

## Funcionalidad

- Crear hojas de servicio/ruta.
- Generar codigo automatico `RQ-YYYYMMDD-XXXXXX`.
- Generar QR seguro con contenido `RUTAQR|{codigo}`.
- Generar PDF con los datos normativos.
- Guardar PDF en `MyFiles/RutaQR/YYYY/MM/`.
- Enviar PDF por correo al conductor principal.
- Descargar, regenerar y reenviar PDF.
- Buscar y listar servicios.

## Compatibilidad

- FacturaScripts: 2026.3
- PHP objetivo: 8.4.22

El plugin reutiliza librerias incluidas en FacturaScripts para QR, PDF y correo.

