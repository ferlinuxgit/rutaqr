# RutaQR

Plugin para FacturaScripts 2026.3 que permite crear hojas de ruta de transporte con codigo QR, generar PDF, guardarlo en servidor y enviarlo por correo al conductor principal.

## Instalacion

Descarga el repositorio como ZIP desde GitHub:

```text
Code -> Download ZIP
```

Ese ZIP es el instalable del plugin. Subelo directamente en FacturaScripts:

```text
Administracion -> Plugins -> Anadir plugin
```

Despues activa el plugin desde el gestor de plugins.

## Contenido del repositorio

- `Controller/`, `Model/`, `Table/`, `XMLView/`, `Lib/`: codigo fuente del plugin.
- `facturascripts.ini`: manifiesto del plugin.
- `plugin.md`: especificacion funcional y tecnica completa.

El core de FacturaScripts se usa solo como referencia local de desarrollo y queda excluido del repositorio mediante `.gitignore`.

## Funcionalidad

- Crear hojas de servicio/ruta.
- Generar codigo automatico `RQ-YYYYMMDD-XXXXXX`.
- Generar QR seguro con URL publica de descarga del PDF y token no enumerable.
- Generar PDF con los datos normativos.
- Guardar PDF en `MyFiles/RutaQR/YYYY/MM/`.
- Enviar PDF por correo al conductor principal.
- Descargar, regenerar y reenviar PDF.
- Buscar y listar servicios.

Al escanear el QR impreso en el PDF se descarga ese mismo PDF mediante `DownloadRutaQR?code=...&token=...`.

Para que el QR funcione desde un movil, la URL del sitio configurada en FacturaScripts debe apuntar al dominio real accesible por el conductor.
Si se cambia esa URL despues de crear hojas, hay que usar `Regenerar PDF` para que el QR se reconstruya con el dominio nuevo.

## Compatibilidad

- FacturaScripts: 2026.3
- PHP objetivo: 8.4.22

El plugin reutiliza librerias incluidas en FacturaScripts para QR, PDF y correo.
