RutaQR_especificacion_completa.md
# RutaQR — Especificación funcional y técnica del plugin

## 1. Resumen del proyecto

**Nombre del plugin:** `RutaQR`  
**Sistema destino:** FacturaScripts  
**Versión objetivo de FacturaScripts:** 2026.3  
**Versión objetivo de PHP:** 8.4.22  
**Tipo de desarrollo:** Plugin instalable para FacturaScripts  
**Objetivo principal:** crear, guardar, generar PDF y enviar por correo hojas de servicio de transporte con código QR automático.

RutaQR es un plugin para FacturaScripts pensado para gestionar hojas de servicio de transporte. El usuario podrá crear un servicio mediante un formulario, generar automáticamente un código QR, crear un PDF con todos los datos introducidos, guardar ese PDF en el servidor y enviarlo por correo electrónico al conductor principal en el momento de guardar el registro.

El plugin debe funcionar sin modificar el núcleo de FacturaScripts y debe poder instalarse desde el gestor de plugins mediante un archivo comprimido `.zip`.

---

## 2. Resumen de la conversación y decisiones tomadas

Durante la conversación se definió inicialmente la necesidad de crear un formulario para FacturaScripts con un código QR generado automáticamente.

Después se añadieron los campos concretos de la hoja de servicio:

- Matrícula.
- Empresa transportista.
- CIF 1.
- Empresa contratante.
- CIF 2.
- Lugar de salida.
- Lugar de destino.
- Fecha de hoy.
- Conductor 1.
- DNI conductor 1.
- Correo electrónico conductor 1.
- Conductor 2.
- DNI conductor 2.
- Discrecional origen.
- Paradas - destino.
- Discrecional, servicio regular de uso especial.
- Turístico origen-paradas-destino.
- Observaciones.

Se acordó que el sistema debía:

- Generar el QR automáticamente.
- Guardar el registro.
- Generar un PDF.
- Guardar el PDF en el servidor.
- Enviar el PDF por correo al conductor 1 en el momento de guardar.

El plugin fue nombrado finalmente como **RutaQR**.

El usuario indicó:

```text
FacturaScripts: 2026.3
PHP: 8.4.22

También se aportaron archivos de referencia:

CORE-2026.3.zip
Facturae-3.43.zip

El archivo Facturae-3.43.zip se tomó como referencia estructural de plugin real de FacturaScripts.

Durante la conversación se propusieron funciones adicionales como estadísticas, firmas, adjuntos, gestión de conductores, empresas reutilizables o geolocalización, pero el usuario indicó expresamente:

no añadir más

Por tanto, el alcance final queda limitado a la versión simple y directa definida en este documento.

3. Alcance definitivo de RutaQR v1.0

RutaQR v1.0 debe incluir exclusivamente estas funciones:

Crear hojas de servicio de transporte.
Generar un número de servicio automático.
Generar un código QR automático.
Guardar todos los datos del formulario.
Crear un PDF con los datos del servicio.
Guardar el PDF en el servidor.
Enviar el PDF por correo electrónico al conductor 1.
Consultar un listado de servicios.
Buscar servicios.
Editar servicios existentes.
Eliminar servicios.
Descargar el PDF generado.
Reenviar el PDF por correo al conductor 1.

No forman parte del alcance v1.0:

Gestión independiente de empresas.
Gestión independiente de conductores.
Estadísticas.
Firma digital.
Adjuntos.
Fotos.
Geolocalización.
Exportaciones avanzadas.
Paneles gráficos.
Aplicación móvil independiente.
Integraciones externas adicionales.
4. Entorno técnico
4.1. Sistema base
FacturaScripts 2026.3
PHP 8.4.22
Base de datos gestionada por FacturaScripts
Plugin instalable desde el gestor de plugins
4.2. Instalación esperada

El plugin debe instalarse desde:

Administración → Plugins → Añadir plugin

El archivo instalable esperado será:

RutaQR.zip

Al activarlo, FacturaScripts debe reconocer el plugin y permitir su uso desde el menú correspondiente.

5. Nombre y nomenclatura
Nombre visible
RutaQR
Nombre interno
RutaQR
Prefijo de servicios
RQ
Formato recomendado del número de servicio
RQ-YYYYMMDD-XXXXXX

Ejemplo:

RQ-20260706-000001

Donde:

RQ identifica el módulo RutaQR.
YYYYMMDD representa la fecha de creación.
XXXXXX es un contador secuencial con ceros a la izquierda.
6. Campos del formulario
6.1. Campos automáticos
Campo	Descripción	Editable
ID interno	Identificador interno de base de datos	No
Nº servicio	Código automático del servicio	No
QR	Código QR generado automáticamente	No
Fecha	Fecha actual por defecto	Sí
PDF	Ruta interna del PDF generado	No
Enviado	Estado del envío del correo	No
6.2. Datos principales
Campo	Tipo	Requerido
Matrícula	Texto corto	Sí
Empresa transportista	Texto	Sí
CIF transportista / CIF 1	Texto corto	Sí
Empresa contratante	Texto	Sí
CIF contratante / CIF 2	Texto corto	Sí
Lugar de salida	Texto	Sí
Lugar de destino	Texto	Sí
6.3. Conductor 1
Campo	Tipo	Requerido
Conductor 1	Texto	Sí
DNI conductor 1	Texto corto	Sí
Correo electrónico conductor 1	Email	Sí

El correo electrónico del conductor 1 es obligatorio porque se utilizará para enviar automáticamente el PDF cuando se guarde el servicio.

6.4. Conductor 2
Campo	Tipo	Requerido
Conductor 2	Texto	No
DNI conductor 2	Texto corto	No
6.5. Tipo de servicio

El campo tipo_servicio debe permitir seleccionar una única opción entre:

DISCRECIONAL ORIGEN
DISCRECIONAL (SERVICIO REGULAR DE USO ESPECIAL)
TURISTICO ORIGEN-PARADAS-DESTINO

Internamente se puede almacenar como:

discrecional
regular_uso_especial
turistico

Y mostrarse en pantalla y PDF con el texto completo.

6.6. Itinerario
Campo	Tipo	Requerido
Origen	Texto	No
Paradas	Área de texto	No
Destino	Texto	No
6.7. Observaciones
Campo	Tipo	Requerido
Observaciones	Área de texto largo	No
7. Flujo funcional principal
7.1. Crear nuevo servicio

El usuario accede a RutaQR y crea un nuevo servicio.

El formulario debe mostrar:

Fecha actual.
Campos editables.
Botón guardar.

Al guardar:

Se validan los campos obligatorios.
Se genera el número de servicio.
Se guarda el registro en base de datos.
Se genera el contenido del QR.
Se genera el QR.
Se genera el PDF.
Se guarda el PDF en servidor.
Se envía el PDF por correo al conductor 1.
Se actualiza el campo enviado.
Se muestra confirmación.
7.2. Editar servicio existente

Al editar un servicio:

Se actualizan los datos.
Se conserva el número de servicio.
Se regenera el PDF.
Se mantiene el QR asociado al servicio.
El usuario podrá reenviar el correo manualmente.

Recomendación: no reenviar automáticamente el correo en cada edición para evitar envíos duplicados accidentales.

7.3. Descargar PDF

Desde la ficha o listado se podrá descargar el PDF.

Si el PDF no existe, el sistema intentará regenerarlo antes de servirlo.

7.4. Reenviar correo

Desde la ficha se podrá reenviar el correo.

Flujo:

Comprobar que existe el PDF.
Si no existe, regenerarlo.
Enviar correo al conductor 1.
Actualizar estado de envío.
8. Código QR
8.1. Generación automática

El QR debe generarse automáticamente al guardar el servicio.

8.2. Contenido del QR

Opción recomendada:

URL de la ficha del servicio en FacturaScripts

Ejemplo:

https://dominio.com/facturascripts/EditRutaQR?code=RQ-20260706-000001

Opción alternativa:

RQ-20260706-000001

La opción recomendada es la URL porque permite abrir directamente la ficha del servicio al escanear.

8.3. Persistencia del QR

El plugin puede guardar:

El contenido codificado.
La ruta del archivo QR.
Ambas cosas.

Campo mínimo:

qr
8.4. Ubicación del QR

El QR debe mostrarse:

En la ficha del servicio.
En el PDF generado.

En el PDF se recomienda colocarlo en la parte superior derecha.

9. Generación del PDF
9.1. Momento de generación

El PDF debe generarse automáticamente al guardar.

También debe poder regenerarse cuando:

Se edita el servicio.
Se intenta descargar y no existe.
Se intenta reenviar por correo y no existe.
9.2. Nombre del archivo
RQ-YYYYMMDD-XXXXXX.pdf

Ejemplo:

RQ-20260706-000001.pdf
9.3. Ruta de almacenamiento

Ruta recomendada:

MyFiles/RutaQR/YYYY/MM/

Ejemplo:

MyFiles/RutaQR/2026/07/RQ-20260706-000001.pdf
9.4. Contenido mínimo del PDF

El PDF debe incluir:

Título del documento.
Número de servicio.
Fecha.
Código QR.
Matrícula.
Empresa transportista.
CIF transportista.
Empresa contratante.
CIF contratante.
Lugar de salida.
Lugar de destino.
Conductor 1.
DNI conductor 1.
Correo conductor 1.
Conductor 2.
DNI conductor 2.
Tipo de servicio.
Origen.
Paradas.
Destino.
Observaciones.
Espacio para firma del conductor.
Espacio para firma del cliente.
Pie de página.
9.5. Plantilla visual recomendada
------------------------------------------------------------
                        HOJA DE SERVICIO
                            RUTAQR
------------------------------------------------------------

Nº Servicio: RQ-20260706-000001          [ CÓDIGO QR ]
Fecha: 06/07/2026

DATOS DEL VEHÍCULO
Matrícula: ______________________________

EMPRESA TRANSPORTISTA
Empresa: ________________________________
CIF: ____________________________________

EMPRESA CONTRATANTE
Empresa: ________________________________
CIF: ____________________________________

RUTA
Lugar de salida: _________________________
Lugar de destino: ________________________

CONDUCTORES
Conductor 1: ____________________________
DNI: ____________________________________
Email: __________________________________

Conductor 2: ____________________________
DNI: ____________________________________

TIPO DE SERVICIO
[ ] DISCRECIONAL ORIGEN
[ ] DISCRECIONAL (SERVICIO REGULAR DE USO ESPECIAL)
[ ] TURISTICO ORIGEN-PARADAS-DESTINO

ITINERARIO
Origen: _________________________________
Paradas:
________________________________________________________
________________________________________________________

Destino: ________________________________

OBSERVACIONES
________________________________________________________
________________________________________________________
________________________________________________________

FIRMAS

_____________________________        _____________________________
Firma conductor                         Firma cliente

------------------------------------------------------------
Documento generado automáticamente por RutaQR
------------------------------------------------------------
10. Envío de correo
10.1. Destinatario

El PDF se enviará a:

email1

Es decir, al correo electrónico del conductor 1.

10.2. Momento de envío

El envío se realizará automáticamente al guardar un servicio nuevo.

10.3. Asunto
Hoja de Servicio {codigo}

Ejemplo:

Hoja de Servicio RQ-20260706-000001
10.4. Cuerpo del correo
Buenos días,

Se adjunta la hoja de servicio correspondiente.

Nº de servicio: {codigo}
Matrícula: {matricula}
Fecha: {fecha}

Un saludo.
10.5. Archivo adjunto
{codigo}.pdf
10.6. Estado del envío

Debe guardarse el estado en:

enviado

Valores posibles:

true
false
11. Listado de servicios
11.1. Columnas recomendadas
Columna	Descripción
Código	Número de servicio
Fecha	Fecha
Matrícula	Matrícula
Empresa transportista	Empresa transportista
Empresa contratante	Empresa contratante
Conductor 1	Nombre del conductor principal
Tipo servicio	Tipo de servicio
Enviado	Estado de envío
PDF	Acceso al PDF
11.2. Acciones disponibles

Desde el listado:

Nuevo servicio.
Abrir servicio.
Eliminar servicio.
Descargar PDF.
Reenviar correo.
11.3. Búsqueda

Debe permitir búsqueda por:

Código.
Matrícula.
Empresa transportista.
Empresa contratante.
Conductor 1.
DNI conductor 1.
Fecha.
Tipo de servicio.
12. Validaciones
12.1. Campos obligatorios

Deben ser obligatorios:

Matrícula.
Empresa transportista.
CIF transportista.
Empresa contratante.
CIF contratante.
Lugar de salida.
Lugar de destino.
Conductor 1.
DNI conductor 1.
Correo electrónico conductor 1.
Tipo de servicio.
12.2. Validación de email

El campo email1 debe tener formato válido.

Ejemplo válido:

conductor@empresa.com

Ejemplos no válidos:

conductor
conductor@
@empresa.com
12.3. Validación del tipo de servicio

Debe coincidir con una de las opciones permitidas:

discrecional
regular_uso_especial
turistico
12.4. Validación del PDF

Si el PDF no se genera:

El servicio puede quedar guardado.
Se debe mostrar un aviso.
No se debe intentar enviar correo sin PDF.
12.5. Validación del correo

Si el correo falla:

El servicio queda guardado.
El PDF queda guardado si se generó.
enviado = false.
Se muestra aviso.
Se permite reenvío posterior.
13. Modelo de datos propuesto
13.1. Tabla principal
rutaqr_servicios
13.2. Campos
Campo	Tipo recomendado	Descripción
id	serial / integer autoincrement	Identificador
codigo	varchar(30)	Número de servicio
fecha	date	Fecha
matricula	varchar(20)	Matrícula
empresa_transportista	varchar(150)	Empresa transportista
cif_transportista	varchar(20)	CIF transportista
empresa_contratante	varchar(150)	Empresa contratante
cif_contratante	varchar(20)	CIF contratante
lugar_salida	varchar(150)	Lugar de salida
lugar_destino	varchar(150)	Lugar de destino
conductor1	varchar(150)	Conductor 1
dni1	varchar(20)	DNI conductor 1
email1	varchar(150)	Email conductor 1
conductor2	varchar(150)	Conductor 2
dni2	varchar(20)	DNI conductor 2
tipo_servicio	varchar(60)	Tipo de servicio
origen	varchar(150)	Origen
paradas	text	Paradas
destino	varchar(150)	Destino
observaciones	text	Observaciones
qr	varchar(255)	QR
pdf	varchar(255)	Ruta PDF
enviado	boolean	Estado envío
13.3. Índices recomendados
codigo
fecha
matricula
empresa_transportista
empresa_contratante
conductor1
dni1
tipo_servicio
14. Estructura del plugin
RutaQR/
│
├── Init.php
├── facturascripts.ini
├── composer.json
├── README.md
│
├── Controller/
│   ├── EditRutaQR.php
│   ├── ListRutaQR.php
│   ├── GeneratePdf.php
│   └── SendMail.php
│
├── Model/
│   └── RutaQR.php
│
├── Table/
│   └── RutaQR.xml
│
├── View/
│   ├── EditRutaQR.xml
│   ├── ListRutaQR.xml
│   ├── EditRutaQR.html.twig
│   └── ListRutaQR.html.twig
│
├── Lib/
│   ├── PdfGenerator.php
│   ├── QrGenerator.php
│   └── MailGenerator.php
│
├── Translation/
│
├── Assets/
│   ├── css/
│   ├── js/
│   └── img/
│
└── vendor/
15. Archivos principales
15.1. facturascripts.ini
name = 'RutaQR'
description = 'Gestión de hojas de servicio con código QR, PDF y envío por correo.'
version = 1.00
min_version = 2026.3
15.2. composer.json
{
  "name": "rutaqr/rutaqr",
  "description": "Plugin RutaQR para FacturaScripts",
  "type": "facturascripts-plugin",
  "require": {
    "endroid/qr-code": "^6.0",
    "dompdf/dompdf": "^3.0",
    "phpmailer/phpmailer": "^6.10"
  },
  "autoload": {
    "psr-4": {
      "FacturaScripts\\Plugins\\RutaQR\\": ""
    }
  }
}
15.3. Init.php

Responsabilidades:

Inicializar el plugin.
Cargar autoload si procede.
Registrar elementos necesarios.
No modificar el núcleo de FacturaScripts.
15.4. Model/RutaQR.php

Responsabilidades:

Representar un servicio.
Definir tabla asociada.
Validar datos.
Generar código automático.
Preparar QR.
Disparar generación de PDF.
Disparar envío de correo en creación.
15.5. Controller/EditRutaQR.php

Responsabilidades:

Crear servicio.
Editar servicio.
Guardar datos.
Mostrar QR.
Mostrar enlace PDF.
Reenviar correo.
Descargar PDF.
15.6. Controller/ListRutaQR.php

Responsabilidades:

Listar servicios.
Buscar servicios.
Abrir ficha.
Acciones rápidas.
15.7. Lib/QrGenerator.php

Responsabilidades:

Generar contenido QR.
Crear imagen QR.
Guardar QR.
Devolver ruta o contenido.
15.8. Lib/PdfGenerator.php

Responsabilidades:

Recibir modelo RutaQR.
Renderizar HTML.
Convertir HTML a PDF.
Guardar PDF.
Devolver ruta.
15.9. Lib/MailGenerator.php

Responsabilidades:

Preparar asunto.
Preparar cuerpo.
Adjuntar PDF.
Enviar correo al conductor 1.
Devolver estado.
16. Pantalla de edición

Título:

RutaQR / Hoja de servicio

Secciones:

Datos del servicio.
Empresas.
Ruta.
Conductores.
Tipo de servicio.
Itinerario.
Observaciones.
PDF y correo.

Botones mínimos:

Guardar
Eliminar
Descargar PDF
Reenviar correo

Debe mostrar:

Código del servicio.
Estado de envío.
Enlace al PDF.
QR visible.
17. Pantalla de listado

Título:

RutaQR / Servicios

Botones:

Nuevo
Buscar

Acciones por registro:

Editar
Descargar PDF
Reenviar correo
Eliminar
18. Seguridad y permisos

El plugin debe respetar el sistema de usuarios y permisos de FacturaScripts.

Como mínimo:

Usuarios con acceso pueden ver servicios.
Usuarios con edición pueden crear o modificar.
Usuarios con eliminación pueden borrar.

No se requiere sistema de permisos personalizado en v1.0.

19. Manejo de errores
Error al generar QR
Guardar el servicio si los datos son válidos.
Mostrar aviso.
Permitir edición posterior.
Error al generar PDF
Guardar el servicio.
Mostrar aviso.
No enviar correo sin PDF.
Error al enviar correo
Guardar servicio.
Guardar PDF si existe.
Marcar enviado = false.
Mostrar aviso.
Permitir reenvío.
PDF inexistente

Al descargar o reenviar:

Intentar regenerar PDF.
Continuar si se genera.
Mostrar error si no se genera.
20. Criterios de aceptación

RutaQR se considerará funcional cuando:

Se instala desde el gestor de plugins.
Aparece activo en FacturaScripts.
Existe acceso al módulo.
Permite crear hoja de servicio.
Muestra todos los campos requeridos.
Genera número de servicio.
Rellena la fecha actual.
Genera QR automáticamente.
Guarda datos en base de datos.
Genera PDF al guardar.
Guarda PDF en servidor.
El PDF contiene todos los datos.
El PDF incluye QR.
Envía PDF al conductor 1.
Lista los servicios.
Permite editar.
Permite descargar PDF.
Permite reenviar correo.
Permite eliminar.
Maneja fallo de correo sin perder datos.
Maneja fallo de PDF con aviso.
Funciona en FacturaScripts 2026.3 y PHP 8.4.22.
21. Flujo técnico recomendado
Guardado
Usuario pulsa Guardar
        ↓
Validar campos
        ↓
Generar código RQ
        ↓
Guardar registro
        ↓
Generar QR
        ↓
Generar PDF
        ↓
Guardar PDF
        ↓
Enviar correo
        ↓
Actualizar enviado
        ↓
Mostrar resultado
Reenvío
Usuario pulsa Reenviar correo
        ↓
Comprobar PDF
        ↓
Regenerar si no existe
        ↓
Enviar correo
        ↓
Actualizar estado
        ↓
Mostrar resultado
Descarga
Usuario pulsa Descargar PDF
        ↓
Comprobar PDF
        ↓
Regenerar si no existe
        ↓
Entregar archivo
22. Contenido exacto del formulario final
QR generado automáticamente
Nº de servicio
Matrícula
Empresa transportista
CIF 1
Empresa contratante
CIF 2
Lugar de salida
Lugar de destino
Fecha hoy
Conductor 1
DNI C1
Correo electrónico conductor 1
Conductor 2
DNI C2
DISCRECIONAL ORIGEN
PARADAS - DESTINO
DISCRECIONAL (SERVICIO REGULAR DE USO ESPECIAL)
TURISTICO ORIGEN-PARADAS-DESTINO
OBSERVACIONES

Normalización recomendada:

qr
codigo
matricula
empresa_transportista
cif_transportista
empresa_contratante
cif_contratante
lugar_salida
lugar_destino
fecha
conductor1
dni1
email1
conductor2
dni2
tipo_servicio
origen
paradas
destino
observaciones
23. Diseño recomendado de interfaz

Agrupación visual:

[Datos del servicio]
Código, Fecha, QR

[Datos del vehículo]
Matrícula

[Empresas]
Transportista, CIF
Contratante, CIF

[Ruta]
Lugar salida, Lugar destino

[Conductores]
Conductor 1, DNI, Email
Conductor 2, DNI

[Tipo de servicio]
Opciones seleccionables

[Itinerario]
Origen, Paradas, Destino

[Observaciones]
Texto libre

[Acciones]
Guardar, Descargar PDF, Reenviar correo
24. Formato del correo automático

Asunto:

Hoja de Servicio {codigo}

Cuerpo:

Buenos días,

Se adjunta la hoja de servicio correspondiente.

Nº de servicio: {codigo}
Matrícula: {matricula}
Fecha: {fecha}

Un saludo.

Adjunto:

{codigo}.pdf
25. Reglas de negocio
Cada servicio debe tener código único.
El código no debe cambiar después de creado.
El QR identifica de forma única el servicio.
El PDF se genera con los datos actuales.
El correo se envía automáticamente en la creación inicial.
El reenvío se hace mediante acción manual.
El email del conductor 1 es obligatorio.
El servicio puede guardarse aunque falle el correo.
El servicio puede guardarse aunque falle el PDF, mostrando aviso.
El PDF debe conservarse en servidor.
26. Dependencias técnicas posibles
QR
endroid/qr-code

Uso:

Generar PNG.
Guardar archivo.
Incrustar en PDF.
PDF
dompdf/dompdf

Uso:

Renderizar HTML.
Convertir a PDF.
Guardar archivo.
Correo

Opciones:

Sistema de correo propio de FacturaScripts.
PHPMailer.
SMTP configurado en servidor.

Recomendación: usar el sistema de correo de FacturaScripts si ofrece API estable. Si no, PHPMailer.

27. Instalación prevista

Crear carpeta:

RutaQR/

Comprimir como:

RutaQR.zip

Instalar desde:

Administración → Plugins → Añadir plugin

Comprobaciones:

Se crea tabla.
Aparece menú.
Se puede crear servicio.
Se genera QR.
Se genera PDF.
Se guarda PDF.
Se envía correo.
28. Pruebas recomendadas
Creación correcta

Resultado esperado:

Servicio creado.
QR generado.
PDF creado.
Correo enviado.
enviado = true.
Email inválido

Resultado esperado:

Validación antes de guardar.
Campo obligatorio vacío

Resultado esperado:

No permite guardar.
Indica campo faltante.
Descarga PDF

Resultado esperado:

PDF descargado.
Contenido correcto.
Reenvío

Resultado esperado:

Correo reenviado con PDF adjunto.
Edición

Resultado esperado:

Cambios guardados.
PDF actualizado.
Código intacto.
Eliminación

Resultado esperado:

Servicio eliminado del listado.
Respeta permisos.
29. Resultado esperado final

Al finalizar el desarrollo debe existir:

RutaQR/

Comprimible como:

RutaQR.zip

Ese ZIP debe poder instalarse en FacturaScripts 2026.3.

Una vez instalado, el usuario podrá:

Crear una hoja de servicio.
Rellenar los campos.
Guardar.
Obtener QR automático.
Obtener PDF automático.
Guardar PDF en servidor.
Enviar PDF al conductor 1.
Consultar, editar, descargar y reenviar servicios.
30. Resumen ejecutivo

RutaQR será un plugin sencillo, directo y especializado para FacturaScripts.

Su objetivo no es convertirse en un sistema completo de gestión de transporte, sino resolver una necesidad concreta:

crear hojas de servicio con QR, generar un PDF oficial, guardarlo en el servidor y enviarlo automáticamente por email al conductor principal.

El alcance final queda cerrado en estas funciones, sin ampliaciones adicionales para la versión 1.0.