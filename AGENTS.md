# Instrucciones del proyecto RutaQR

## Core de FacturaScripts

- La ruta local del core de FacturaScripts usado como referencia es:
  `core facturascripts 2026.3/`
- Esa carpeta existe solo para analizar estructura, APIs, clases, patrones, controladores, modelos, vistas, tablas, librerias y dependencias del core.
- Nunca modificar archivos dentro de `core facturascripts 2026.3/`.
- Nunca incluir el core en commits, releases ni ZIPs del plugin.
- Antes de crear o cambiar codigo del plugin, revisar el core cuando haga falta para respetar la estructura real de FacturaScripts.
- El plugin instalable debe mantenerse en la raiz del repositorio, con `facturascripts.ini` en la raiz.
- El ZIP instalable debe ser el ZIP descargado desde GitHub del propio repositorio, sin generar ni versionar un ZIP interno.

## Criterio de trabajo

- Priorizar soluciones simples, robustas y alineadas con FacturaScripts.
- Evitar complejidades innecesarias, dependencias externas no requeridas y modificaciones al core.
- Validar PHP, XML, JSON y flujos criticos del plugin antes de dar cambios por terminados.
