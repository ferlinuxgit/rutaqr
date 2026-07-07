# RutaQR - Especificacion funcional y tecnica del plugin

## 1. Objetivo

**RutaQR** es un plugin instalable para **FacturaScripts 2026.3** orientado a crear hojas de servicio de transporte con:

- Numero de servicio automatico.
- Codigo QR automatico.
- Generacion de PDF.
- Guardado del PDF en el servidor.
- Envio del PDF por correo electronico al conductor principal.
- Listado, busqueda, edicion, eliminacion, descarga y reenvio.

El plugin debe funcionar sin modificar el nucleo de FacturaScripts y debe poder instalarse desde el gestor de plugins usando el ZIP descargado directamente desde GitHub.

## 2. Entorno objetivo

| Elemento | Version / valor |
| --- | --- |
| Sistema base | FacturaScripts |
| Version objetivo | 2026.3 |
| PHP objetivo | 8.4.22 |
| Tipo de desarrollo | Plugin instalable |
| Nombre interno | `RutaQR` |
| Nombre visible | RutaQR |
| Prefijo de servicios | `RQ` |

Archivos de referencia usados para definir la estructura:

- `CORE-2026.3.zip`
- `Facturae-3.43.zip`

El plugin `Facturae-3.43` se toma como referencia de estructura real de plugin de FacturaScripts.

## 3. Alcance de RutaQR v1.0

RutaQR v1.0 debe incluir exclusivamente:

- Crear hojas de servicio de transporte.
- Generar un numero de servicio automatico.
- Generar un codigo QR automatico.
- Guardar todos los datos del formulario.
- Crear un PDF con los datos del servicio.
- Guardar el PDF en el servidor.
- Enviar el PDF por correo electronico al conductor 1 al crear el servicio.
- Consultar un listado de servicios.
- Buscar servicios.
- Editar servicios existentes.
- Eliminar servicios.
- Descargar el PDF generado.
- Reenviar manualmente el PDF por correo al conductor 1.

Quedan fuera de la version 1.0:

- Gestion independiente de empresas.
- Gestion independiente de conductores.
- Estadisticas.
- Firma digital.
- Adjuntos.
- Fotos.
- Geolocalizacion.
- Exportaciones avanzadas.
- Paneles graficos.
- Aplicacion movil independiente.
- Integraciones externas adicionales.

Nota: el PDF puede incluir espacios visuales para firma manuscrita, pero no se implementara firma digital.

## 4. Nomenclatura

El numero de servicio debe seguir este formato:

```text
RQ-YYYYMMDD-XXXXXX
```

Ejemplo:

```text
RQ-20260706-000001
```

Donde:

- `RQ` identifica el modulo RutaQR.
- `YYYYMMDD` representa la fecha de creacion.
- `XXXXXX` es un contador secuencial con ceros a la izquierda.

Reglas:

- El codigo debe ser unico.
- El codigo no debe cambiar despues de crear el servicio.
- Debe existir un indice unico en base de datos para evitar duplicados.
- La clave primaria tecnica debe ser `id`; el campo `codigo` sera el identificador visible.
- Para evitar carreras entre usuarios, la opcion recomendada es guardar primero el registro con `id` autoincremental y despues generar `codigo` como `RQ-YYYYMMDD-{id con 6 digitos}`.
- Si se exige contador diario reiniciado cada dia, se debe usar un campo numerico auxiliar con bloqueo e indice unico compuesto por fecha/numero. Para v1.0 se recomienda el contador global basado en `id` por ser mas robusto y simple.
- En base de datos, `codigo` puede ser temporalmente nulo durante el primer guardado tecnico. Funcionalmente debe quedar informado antes de terminar la creacion del servicio.
- Si por cualquier motivo no se puede completar `codigo`, no se debe generar QR, PDF ni correo.

## 5. Modelo de datos

### 5.1. Tabla principal

```text
rutaqr_servicios
```

### 5.2. Campos

| Campo | Tipo recomendado | Requerido | Descripcion |
| --- | --- | --- | --- |
| `id` | serial / integer autoincrement | Si | Identificador interno |
| `codigo` | varchar(30) | No en primer insert; si tras crear | Numero de servicio automatico |
| `fecha` | date | Si | Fecha del servicio |
| `matricula` | varchar(20) | Si | Matricula del vehiculo |
| `empresa_transportista` | varchar(150) | Si | Empresa transportista |
| `cif_transportista` | varchar(20) | Si | CIF transportista / CIF 1 |
| `empresa_contratante` | varchar(150) | Si | Empresa contratante |
| `cif_contratante` | varchar(20) | Si | CIF contratante / CIF 2 |
| `lugar_salida` | varchar(150) | Si | Lugar de salida |
| `lugar_destino` | varchar(150) | Si | Lugar de destino |
| `conductor1` | varchar(150) | Si | Nombre del conductor principal |
| `dni1` | varchar(20) | Si | DNI del conductor principal |
| `email1` | varchar(150) | Si | Email del conductor principal |
| `conductor2` | varchar(150) | No | Nombre del segundo conductor |
| `dni2` | varchar(20) | No | DNI del segundo conductor |
| `tipo_servicio` | varchar(60) | Si | Tipo de servicio normalizado |
| `referencia_servicio` | varchar(150) | Condicional | Servicio reforzado o transporte de uso especial en colaboracion |
| `origen` | varchar(150) | No | Origen del itinerario |
| `paradas` | text | No | Paradas del itinerario |
| `destino` | varchar(150) | No | Destino del itinerario |
| `observaciones` | text | No | Observaciones |
| `qr` | varchar(255) | No | Contenido textual codificado en el QR |
| `pdf` | varchar(255) | No | Ruta interna del PDF |
| `enviado` | boolean | Si | Estado del envio por correo |
| `fecha_envio` | datetime | No | Fecha/hora del ultimo envio correcto |
| `error_envio` | text | No | Ultimo error de envio, si existe |

### 5.3. Indices recomendados

- `codigo` como indice unico.
- `fecha`.
- `matricula`.
- `empresa_transportista`.
- `empresa_contratante`.
- `conductor1`.
- `dni1`.
- `tipo_servicio`.
- Indice compuesto opcional sobre `fecha` y `id` para listados por fecha.

Nota sobre `codigo`: el indice unico debe permitir el primer guardado tecnico sin codigo. Tras completar la creacion, el plugin debe guardar siempre un valor unico y no vacio.

## 6. Formulario

### 6.1. Campos automaticos

| Campo | Editable | Descripcion |
| --- | --- | --- |
| ID interno | No | Identificador interno de base de datos |
| Numero de servicio | No | Codigo automatico del servicio |
| QR | No | Codigo QR generado automaticamente |
| Fecha | Si | Fecha actual por defecto |
| PDF | No | Ruta interna del PDF generado |
| Enviado | No | Estado del envio del correo |

### 6.2. Datos principales

| Campo | Tipo | Requerido |
| --- | --- | --- |
| Matricula | Texto corto | Si |
| Empresa transportista | Texto | Si |
| CIF transportista / CIF 1 | Texto corto | Si |
| Empresa contratante | Texto | Si |
| CIF contratante / CIF 2 | Texto corto | Si |
| Lugar de salida | Texto | Si |
| Lugar de destino | Texto | Si |

### 6.3. Conductor 1

| Campo | Tipo | Requerido |
| --- | --- | --- |
| Conductor 1 | Texto | Si |
| DNI conductor 1 | Texto corto | Si |
| Correo electronico conductor 1 | Email | Si |

El correo electronico del conductor 1 es obligatorio porque se usa para enviar automaticamente el PDF al crear el servicio.

### 6.4. Conductor 2

| Campo | Tipo | Requerido |
| --- | --- | --- |
| Conductor 2 | Texto | No |
| DNI conductor 2 | Texto corto | No |

### 6.5. Tipo de servicio

El campo `tipo_servicio` debe permitir una unica opcion:

| Valor interno | Texto visible |
| --- | --- |
| `discrecional` | DISCRECIONAL ORIGEN-PARADAS-DESTINO |
| `refuerzo_regular_general` | DISCRECIONAL COMO REFUERZO DE SERVICIO PUBLICO REGULAR DE USO GENERAL |
| `colaboracion_regular_especial` | DISCRECIONAL COMO COLABORACION EN TRANSPORTE REGULAR DE USO ESPECIAL |
| `turistico` | TURISTICO ORIGEN-PARADAS-DESTINO |

Campo condicional:

| Campo | Tipo | Requerido |
| --- | --- | --- |
| Referencia del servicio/transporte | Texto | Si, solo para `refuerzo_regular_general` y `colaboracion_regular_especial` |

Uso:

- Para `refuerzo_regular_general`, identifica el servicio publico regular de uso general que se refuerza.
- Para `colaboracion_regular_especial`, identifica el transporte regular de uso especial en cuya prestacion se colabora.
- Para `discrecional` y `turistico`, queda vacio salvo que el usuario quiera anadir una referencia interna.

### 6.6. Itinerario

| Campo | Tipo | Requerido |
| --- | --- | --- |
| Origen | Texto | No |
| Paradas | Area de texto | No |
| Destino | Texto | No |

### 6.7. Observaciones

| Campo | Tipo | Requerido |
| --- | --- | --- |
| Observaciones | Area de texto largo | No |

## 7. Pantallas

### 7.1. Pantalla de listado

Titulo recomendado:

```text
RutaQR / Servicios
```

Columnas recomendadas:

| Columna | Descripcion |
| --- | --- |
| Codigo | Numero de servicio |
| Fecha | Fecha |
| Matricula | Matricula |
| Empresa transportista | Empresa transportista |
| Empresa contratante | Empresa contratante |
| Conductor 1 | Nombre del conductor principal |
| Tipo servicio | Tipo de servicio |
| Enviado | Estado de envio |
| PDF | Acceso al PDF |

Acciones disponibles:

- Nuevo servicio.
- Abrir servicio.
- Eliminar servicio.
- Descargar PDF.
- Reenviar correo.

Busqueda por:

- Codigo.
- Matricula.
- Empresa transportista.
- Empresa contratante.
- Conductor 1.
- DNI conductor 1.
- Fecha.
- Tipo de servicio.

### 7.2. Pantalla de edicion

Titulo recomendado:

```text
RutaQR / Hoja de servicio
```

Agrupacion visual:

- Datos del servicio: codigo, fecha, QR, estado de envio.
- Datos del vehiculo: matricula.
- Empresas: transportista, CIF, contratante, CIF.
- Ruta: lugar de salida, lugar de destino.
- Conductores: conductor 1, DNI, email, conductor 2, DNI.
- Tipo de servicio: selector con las cuatro opciones normativas permitidas.
- Referencia del servicio/transporte: visible y obligatorio solo en refuerzo o colaboracion.
- Itinerario: origen, paradas, destino.
- Observaciones.
- PDF y correo: enlace al PDF, descarga y reenvio.

Botones minimos:

- Guardar.
- Eliminar.
- Descargar PDF.
- Reenviar correo.

### 7.3. Pantalla de edicion 10/10

La pantalla de edicion debe estar pensada para trabajo diario: rapida, clara y dificil de romper.

Estructura recomendada, de arriba a abajo:

1. Cabecera de estado.
2. Datos principales.
3. Ruta y normativa.
4. Conductores.
5. Observaciones.
6. Acciones.

Cabecera de estado:

| Elemento | Comportamiento |
| --- | --- |
| Codigo | Visible, no editable, destacado |
| Fecha | Visible y editable |
| QR | Visible si existe `codigo`; si no, mostrar pendiente |
| PDF | Estado: pendiente, generado, error |
| Email | Estado: pendiente, enviado, error |

La cabecera debe permitir entender en menos de 5 segundos si el servicio esta completo, si el PDF existe y si el correo fue enviado.

### 7.4. Agrupacion del formulario

Bloque 1: Datos del servicio

- Codigo.
- Fecha.
- Estado PDF.
- Estado email.
- QR.

Bloque 2: Vehiculo

- Matricula.

Bloque 3: Empresas

- Empresa transportista.
- CIF transportista.
- Empresa contratante.
- CIF contratante.

Bloque 4: Ruta

- Lugar de salida.
- Lugar de destino.

Bloque 5: Conductores

- Conductor 1.
- DNI conductor 1.
- Email conductor 1.
- Conductor 2.
- DNI conductor 2.

Bloque 6: Naturaleza del servicio

- Tipo de servicio.
- Referencia del servicio/transporte.

Regla de usabilidad:

- `referencia_servicio` debe estar oculto o visualmente secundario cuando no aplica.
- Al seleccionar `refuerzo_regular_general` o `colaboracion_regular_especial`, el campo debe aparecer como obligatorio.
- Debe mostrarse un texto breve junto al campo indicando que identifica el servicio reforzado o transporte en colaboracion.

Bloque 7: Itinerario

- Origen.
- Paradas.
- Destino.

Bloque 8: Observaciones

- Observaciones.

Bloque 9: Acciones

- Guardar.
- Descargar PDF.
- Regenerar PDF.
- Reenviar correo.
- Eliminar.

### 7.5. Botones y jerarquia de acciones

Boton principal:

- `Guardar y enviar`: se usa al crear un servicio nuevo.

Botones secundarios:

- `Guardar cambios`: se usa al editar un servicio existente.
- `Descargar PDF`: disponible si existe PDF; si no existe, intenta regenerarlo.
- `Regenerar PDF`: accion manual para reconstruir el PDF con los datos actuales.
- `Reenviar correo`: accion manual; nunca automatica tras editar.
- `Eliminar`: accion destructiva con confirmacion.

Reglas:

- En creacion, el boton principal debe dejar claro que guardara, generara PDF y enviara email.
- En edicion, el boton principal no debe reenviar email automaticamente.
- Las acciones secundarias no deben competir visualmente con el guardado.
- `Eliminar` debe estar separado visualmente de las acciones habituales.

### 7.6. Estados visibles

Estados de PDF:

| Estado | Texto recomendado | Accion disponible |
| --- | --- | --- |
| Sin generar | PDF pendiente | Regenerar PDF |
| Generado | PDF generado | Descargar PDF |
| Error | Error al generar PDF | Regenerar PDF |

Estados de email:

| Estado | Texto recomendado | Accion disponible |
| --- | --- | --- |
| Pendiente | Email pendiente | Reenviar correo |
| Enviado | Email enviado | Reenviar correo |
| Error | Error al enviar email | Reenviar correo |

Estados de QR:

| Estado | Texto recomendado | Accion disponible |
| --- | --- | --- |
| Sin codigo | QR pendiente | Guardar |
| Generado | QR generado | Ninguna |
| Error visual | QR no visible | Regenerar al cargar |

### 7.7. Mensajes al usuario

Al crear correctamente:

```text
Servicio {codigo} creado. PDF generado y enviado a {email1}.
```

Si se crea pero falla el email:

```text
Servicio {codigo} creado. PDF generado, pero no se pudo enviar el email. Puedes reenviarlo desde esta pantalla.
```

Si se crea pero falla el PDF:

```text
Servicio {codigo} creado, pero no se pudo generar el PDF. Corrige el problema y pulsa Regenerar PDF.
```

Al editar:

```text
Cambios guardados. El PDF se ha actualizado. El email no se ha reenviado automaticamente.
```

Al reenviar:

```text
Email reenviado a {email1}.
```

Si falta un obligatorio:

```text
Revisa los campos obligatorios marcados.
```

Si falta `referencia_servicio`:

```text
Este tipo de servicio requiere identificar el servicio reforzado o transporte en colaboracion.
```

Si se intenta eliminar antes de un ano:

```text
Este servicio puede estar dentro del periodo minimo de conservacion de un ano. Confirma que deseas eliminar el registro.
```

### 7.8. Validaciones de experiencia

Las validaciones deben ser inmediatas y comprensibles:

- Campo obligatorio vacio: marcar campo y mostrar mensaje junto al campo.
- Email invalido: marcar `email1`.
- Tipo normativo sin referencia obligatoria: marcar `referencia_servicio`.
- PDF fallido: no bloquear la ficha; mostrar estado y permitir regenerar.
- Email fallido: no bloquear la ficha; mostrar estado y permitir reenviar.

No se debe mostrar al usuario un error tecnico sin explicacion operativa. Los detalles tecnicos deben ir a `Tools::log()` y, si procede, a `error_envio`.

### 7.9. Listado 10/10

El listado debe estar optimizado para localizar y actuar rapidamente.

Columnas recomendadas definitivas:

| Columna | Uso |
| --- | --- |
| Codigo | Abrir ficha |
| Fecha | Orden y busqueda |
| Matricula | Identificacion rapida |
| Transportista | Contexto |
| Contratante | Contexto |
| Conductor 1 | Contacto principal |
| Tipo | Naturaleza del servicio |
| PDF | Estado/descarga |
| Email | Estado/reenvio |

Filtros recomendados:

- Fecha.
- Tipo de servicio.
- Enviado.
- PDF generado.

Acciones por registro:

- Abrir.
- Descargar PDF.
- Reenviar correo.

Eliminar desde listado debe evitarse o requerir confirmacion clara.

## 8. Flujo funcional

### 8.1. Crear nuevo servicio

Al abrir un nuevo servicio, el formulario debe mostrar:

- Fecha actual.
- Campos editables.
- Boton principal `Guardar y enviar`.

Al pulsar `Guardar y enviar`:

1. Validar campos obligatorios.
2. Guardar el registro en base de datos para obtener `id`.
3. Generar el numero de servicio `codigo`.
4. Guardar el `codigo` en el registro.
5. Generar el contenido del QR.
6. Guardar el contenido textual del QR en `qr`.
7. Generar el PDF usando el QR como imagen bajo demanda.
8. Guardar el PDF en servidor.
9. Enviar el PDF por correo al conductor 1.
10. Actualizar `enviado`, `fecha_envio` y `error_envio`.
11. Mostrar confirmacion o aviso segun resultado.

Si falla la generacion de `codigo`, el proceso debe detenerse antes de QR, PDF y correo. El registro no debe quedar visible como servicio valido hasta resolver el error.

### 8.2. Editar servicio existente

Al editar un servicio:

- Se actualizan los datos.
- Se conserva el numero de servicio.
- Se mantiene el QR asociado al servicio.
- Se regenera el PDF con los datos actuales.
- No se reenvia el correo automaticamente.
- El usuario puede reenviar el correo manualmente.
- El boton principal debe ser `Guardar cambios`.
- Debe mostrarse un aviso de que el email no se reenviara automaticamente.

### 8.3. Descargar PDF

Desde la ficha o el listado se podra descargar el PDF.

Flujo:

1. Comprobar si existe el PDF.
2. Si no existe, intentar regenerarlo.
3. Si se genera correctamente, entregar el archivo.
4. Si no se genera, mostrar aviso.

### 8.4. Reenviar correo

Desde la ficha o el listado se podra reenviar el correo al conductor 1.

Flujo:

1. Comprobar si existe el PDF.
2. Si no existe, intentar regenerarlo.
3. Enviar correo al conductor 1.
4. Actualizar el estado de envio.
5. Mostrar confirmacion o aviso.

## 9. Codigo QR

El QR debe ser simple, estable y sin dependencias externas al core. Su finalidad operativa es que, al escanearlo, se descargue el mismo PDF de la hoja de ruta.

Decision de v1.0:

- Guardar en base de datos solo el contenido textual del QR.
- Guardar un token aleatorio persistente en `qr_token`.
- No guardar imagen QR como archivo permanente.
- Generar la imagen QR bajo demanda para pantalla y PDF.
- Usar una URL publica de descarga controlada por token, no una URL privada de edicion.

Contenido recomendado para v1.0:

```text
https://dominio.com/DownloadRutaQR?code=RQ-YYYYMMDD-XXXXXX&token={qr_token}
```

Ejemplo:

```text
https://dominio.com/DownloadRutaQR?code=RQ-20260706-000001&token=4f3d...
```

Motivos:

- El PDF se enviara al conductor y no se debe asumir que tenga acceso autenticado a FacturaScripts.
- El QR debe resolver una accion util: descargar la hoja de ruta en PDF.
- El token evita que la descarga dependa solo de un codigo secuencial visible.
- El contenido no expone datos personales, CIF, DNI, email ni rutas fisicas internas del servidor.
- La URL del sitio configurada en FacturaScripts debe apuntar al dominio real accesible desde el dispositivo que escanea el QR.

Persistencia:

- Guardar el contenido codificado en `qr`.
- Guardar el token en `qr_token`.
- No guardar `qr_path`.
- No guardar PNG permanente en `MyFiles`.
- Si se necesita un PNG temporal para el PDF, debe generarse en memoria o en carpeta temporal y eliminarse al terminar.

El QR debe mostrarse:

- En la ficha del servicio.
- En el PDF generado.

En la ficha del servicio:

- El controlador o una clase auxiliar debe transformar `qr` en una imagen base64 bajo demanda.
- Si no existe `qr` pero existe `codigo`, se debe regenerar `qr`.
- Si no existe `codigo`, no se debe mostrar QR.

En el PDF:

- El QR debe colocarse en la parte superior derecha.
- Debe incluir debajo el `codigo` en texto legible.
- Si la imagen QR falla, el PDF puede generarse con el codigo textual y debe mostrarse aviso.
- Al escanear el QR del PDF debe descargarse ese mismo PDF.

Reglas de regeneracion:

- El QR no cambia mientras no cambie `codigo`.
- Como `codigo` y `qr_token` no deben cambiar tras crear, el enlace del QR tampoco debe cambiar.
- Al editar datos del servicio, se regenera PDF conservando `codigo`, `qr_token` y URL del QR.
- Si `qr` esta vacio y `codigo` existe, se reconstruye como URL de descarga `DownloadRutaQR?code=...&token=...`.

Clase recomendada:

```text
Lib/RutaQrQr.php
```

Metodos recomendados:

- `contentFor(RutaQR $service): string`
- `pngDataUri(string $content): string`
- `pngBinary(string $content): string`

Errores:

- Si falla la generacion de imagen QR para pantalla, mostrar aviso y mantener el servicio.
- Si falla la generacion de imagen QR para PDF, generar PDF con `codigo` textual si es posible.
- Registrar el error con `Tools::log()`.

## 10. Generacion del PDF

El PDF debe generarse automaticamente:

- Al crear el servicio.
- Al editar el servicio.
- Al descargar si el archivo no existe.
- Al reenviar correo si el archivo no existe.

Nombre del archivo:

```text
RQ-YYYYMMDD-XXXXXX.pdf
```

Ruta recomendada:

```text
MyFiles/RutaQR/YYYY/MM/RQ-YYYYMMDD-XXXXXX.pdf
```

Ejemplo:

```text
MyFiles/RutaQR/2026/07/RQ-20260706-000001.pdf
```

Contenido minimo:

- Titulo del documento.
- Numero de servicio.
- Fecha.
- Codigo QR.
- Matricula.
- Empresa transportista.
- CIF transportista.
- Empresa contratante.
- CIF contratante.
- Lugar de salida.
- Lugar de destino.
- Conductor 1.
- DNI conductor 1.
- Correo conductor 1.
- Conductor 2.
- DNI conductor 2.
- Tipo de servicio.
- Referencia del servicio/transporte cuando proceda.
- Origen.
- Paradas.
- Destino.
- Observaciones.
- Espacio para firma del conductor.
- Espacio para firma del cliente.
- Pie de pagina.

Plantilla visual orientativa:

```text
------------------------------------------------------------
                        HOJA DE RUTA
                            RUTAQR
------------------------------------------------------------

No Servicio: RQ-20260706-000001          [ CODIGO QR ]
Fecha: 06/07/2026

DATOS DEL VEHICULO
Matricula: ______________________________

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
[ ] DISCRECIONAL ORIGEN-PARADAS-DESTINO
[ ] DISCRECIONAL COMO REFUERZO DE SERVICIO PUBLICO REGULAR DE USO GENERAL
[ ] DISCRECIONAL COMO COLABORACION EN TRANSPORTE REGULAR DE USO ESPECIAL
[ ] TURISTICO ORIGEN-PARADAS-DESTINO

Referencia servicio/transporte: __________________________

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
Documento generado automaticamente por RutaQR
------------------------------------------------------------
```

## 11. Envio de correo

El PDF se enviara a `email1`, es decir, al correo electronico del conductor 1.

Momento de envio:

- Automaticamente al crear un servicio nuevo.
- Manualmente cuando el usuario pulse Reenviar correo.
- No se debe reenviar automaticamente al editar.

Asunto:

```text
Hoja de Ruta {codigo}
```

Cuerpo:

```text
Buenos dias,

Se adjunta la hoja de ruta correspondiente.

No de servicio: {codigo}
Matricula: {matricula}
Fecha: {fecha}

Un saludo.
```

Adjunto:

```text
{codigo}.pdf
```

Estado:

- `enviado = true` si el envio se completa.
- `enviado = false` si el envio falla o si no existe PDF valido.

Recomendacion tecnica:

- Usar el sistema de correo propio de FacturaScripts siempre que sea posible.
- Usar PHPMailer solo si no hay una API estable disponible para este caso.

## 12. Validaciones

Campos obligatorios:

- Matricula.
- Empresa transportista.
- CIF transportista.
- Empresa contratante.
- CIF contratante.
- Lugar de salida.
- Lugar de destino.
- Conductor 1.
- DNI conductor 1.
- Correo electronico conductor 1.
- Tipo de servicio.

Validacion de email:

- `email1` debe tener formato de correo valido.
- Ejemplo valido: `conductor@empresa.com`.
- Ejemplos no validos: `conductor`, `conductor@`, `@empresa.com`.

Validacion de tipo de servicio:

- Debe coincidir con `discrecional`, `refuerzo_regular_general`, `colaboracion_regular_especial` o `turistico`.
- Si `tipo_servicio` es `refuerzo_regular_general`, `referencia_servicio` es obligatorio.
- Si `tipo_servicio` es `colaboracion_regular_especial`, `referencia_servicio` es obligatorio.
- Si `tipo_servicio` es `discrecional` o `turistico`, `referencia_servicio` es opcional.
- En servicios `discrecional` y `turistico`, las paradas intermedias realizadas durante el viaje deben poder consignarse en `paradas`.

Validacion de PDF:

- Si el PDF no se genera, el servicio puede quedar guardado.
- Debe mostrarse un aviso.
- No debe intentarse enviar correo sin PDF.

Validacion de correo:

- Si el correo falla, el servicio queda guardado.
- El PDF queda guardado si se genero.
- Se marca `enviado = false`.
- Se muestra aviso.
- Se permite reenvio posterior.

## 13. Manejo de errores

| Caso | Comportamiento esperado |
| --- | --- |
| Error al generar QR | Guardar servicio si los datos son validos, mostrar aviso y permitir edicion posterior |
| Error al generar PDF | Guardar servicio, mostrar aviso y no enviar correo |
| Error al enviar correo | Guardar servicio, conservar PDF, marcar `enviado = false` y permitir reenvio |
| PDF inexistente | Intentar regenerar al descargar o reenviar; mostrar error si no se puede regenerar |

## 14. Estructura recomendada del plugin

```text
RutaQR/
|-- Init.php
|-- facturascripts.ini
|-- composer.json
|-- README.md
|-- Controller/
|   |-- EditRutaQR.php
|   `-- ListRutaQR.php
|-- Lib/
|   |-- RutaQrMail.php
|   |-- RutaQrPdf.php
|   `-- RutaQrQr.php
|-- Model/
|   `-- RutaQR.php
|-- Table/
|   `-- rutaqr_servicios.xml
|-- XMLView/
|   |-- EditRutaQR.xml
|   `-- ListRutaQR.xml
|-- Translation/
|-- Assets/
|   |-- css/
|   |-- js/
|   `-- img/
`-- Test/
```

Notas:

- `XMLView/` se usa para las vistas XML siguiendo la convencion habitual de FacturaScripts.
- `Table/rutaqr_servicios.xml` debe usar el nombre real de la tabla, igual que hace el core.
- No hacen falta controladores separados `GeneratePdf.php` y `SendMail.php`: las acciones `download-pdf`, `regenerate-pdf` y `resend-mail` deben resolverse desde `EditRutaQR.php` o `ListRutaQR.php`.
- Las clases auxiliares de `Lib/` deben concentrar QR, PDF y correo para no sobrecargar el modelo.
- `vendor/` no debe incluirse si se usan dependencias ya presentes en FacturaScripts.
- `Test/` es recomendable para pruebas unitarias de modelo, validacion y generacion de rutas.

## 15. Arquitectura tecnica recomendada

### 15.1. Modelo

`Model/RutaQR.php` debe extender `FacturaScripts\Core\Template\ModelClass` y usar `FacturaScripts\Core\Template\ModelTrait`.

Responsabilidades:

- Declarar `tableName()` como `rutaqr_servicios`.
- Usar `primaryColumn()` por defecto (`id`) o declararla explicitamente como `id`.
- Limpiar HTML en campos de texto con `Tools::noHtml()`.
- Validar email con `Validator::email()`.
- Validar `tipo_servicio` contra los cuatro valores permitidos.
- Validar `referencia_servicio` como obligatorio solo cuando el tipo sea refuerzo o colaboracion.
- Generar `codigo` solo en creacion y no modificarlo despues.
- No enviar correo desde `test()`: las validaciones no deben tener efectos secundarios.
- No generar PDF ni correo si el modelo no se ha guardado correctamente.

### 15.2. Controladores

`Controller/ListRutaQR.php` debe extender `ListController`.

Responsabilidades:

- Crear una vista de listado con `addView()`.
- Definir busqueda con `addSearchFields()`.
- Definir orden por fecha, codigo y matricula.
- Definir filtros utiles por fecha, tipo de servicio y enviado.
- Anadir acciones rapidas solo si respetan permisos.

`Controller/EditRutaQR.php` debe extender `EditController`.

Responsabilidades:

- Crear/editar el servicio.
- Anadir botones mediante `addButton()`:
  - `download-pdf`.
  - `regenerate-pdf`.
  - `resend-mail`.
- Ejecutar acciones con `execAfterAction()` o `execPreviousAction()` segun corresponda.
- Usar `Response::download()` para entregar el PDF.
- Comprobar permisos antes de descargar desde el panel, regenerar, reenviar o eliminar.
- Permitir descarga publica desde QR solo cuando `code` y `qr_token` sean validos.

### 15.3. Vistas XML

Las vistas deben estar en `XMLView/`.

Recomendaciones:

- Usar `readonly="true"` o `readonly="dinamic"` en campos automaticos.
- Usar `required="true"` en obligatorios.
- Usar `maxlength` coherente con la tabla.
- Usar widget `select` para `tipo_servicio`.
- Usar widget `text` para `referencia_servicio`.
- Usar widget `checkbox` para `enviado`.
- Usar widget `textarea` para `paradas`, `observaciones` y `error_envio`.
- En el listado, usar `onclick="EditRutaQR"` en `codigo`.

### 15.4. Tabla XML

La tabla debe declararse como `Table/rutaqr_servicios.xml`.

Debe incluir:

- Clave primaria `id`.
- `codigo` con restriccion unica.
- `enviado` con valor por defecto `false`.
- Campos `fecha`, `fecha_envio`, `qr` textual y ruta de PDF.
- Campo `referencia_servicio` para los casos normativos de refuerzo/colaboracion.
- Tipos compatibles con el `DbUpdater` de FacturaScripts.

### 15.5. QR

El core de FacturaScripts 2026.3 ya incluye `chillerlan/php-qrcode`.

Por tanto, `Lib/RutaQrQr.php` debe usar:

```php
chillerlan\QRCode\QRCode
chillerlan\QRCode\QROptions
```

No se debe anadir `endroid/qr-code` salvo que exista una limitacion real.

Regla de simplicidad:

- Persistir solo `qr` como texto.
- Generar PNG/base64 bajo demanda.
- No crear ni mantener archivos QR permanentes.

### 15.6. PDF

FacturaScripts incluye generacion PDF nativa mediante `Core\Lib\PDF` y `rospdf/pdf-php`.

Para v1.0 hay dos opciones:

- Opcion recomendada: generar el PDF con la libreria nativa de FacturaScripts para reducir dependencias y mantener estilo de plataforma.
- Opcion alternativa: usar `dompdf/dompdf` solo si se necesita maquetacion HTML compleja que el PDF nativo no cubra.

La implementacion debe guardar el PDF en `MyFiles/RutaQR/YYYY/MM/` y servirlo con `Response::download()`.

### 15.7. Correo

El core incluye `FacturaScripts\Core\Lib\Email\NewMail`, que internamente usa la configuracion de correo de FacturaScripts y PHPMailer.

`Lib/RutaQrMail.php` debe:

- Usar `FacturaScripts\Dinamic\Lib\Email\NewMail`.
- Comprobar `canSendMail()` antes de enviar.
- Usar `to($email)`, `subject($subject)`, `body($body)` y `addAttachment($path, $name)`.
- Guardar `enviado`, `fecha_envio` y `error_envio`.
- No incluir PHPMailer directamente como dependencia del plugin.

### 15.8. Rutas de archivos

Rutas recomendadas:

```text
MyFiles/RutaQR/YYYY/MM/{codigo}.pdf
```

Reglas:

- Crear carpetas con utilidades del core, por ejemplo `Tools::folder()` o `Tools::folderCheckOrCreate()`.
- No guardar rutas absolutas en base de datos; guardar rutas relativas a `MyFiles`.
- Sanitizar nombres de archivo usando el `codigo`.
- Al eliminar un servicio, decidir si se conserva o elimina el PDF. Recomendacion v1.0: conservarlo salvo que el usuario borre manualmente archivos desde MyFiles.

## 16. Archivos principales

### 16.1. `facturascripts.ini`

```ini
name = 'RutaQR'
description = 'Gestion de hojas de servicio con codigo QR, PDF y envio por correo.'
version = 1.00
min_version = 2026.3
```

### 16.2. `composer.json`

```json
{
  "name": "rutaqr/rutaqr",
  "description": "Plugin RutaQR para FacturaScripts",
  "type": "facturascripts-plugin",
  "autoload": {
    "psr-4": {
      "FacturaScripts\\Plugins\\RutaQR\\": ""
    }
  }
}
```

No se declaran dependencias externas iniciales porque FacturaScripts 2026.3 ya incluye QR, PDF y correo suficientes para esta version.

### 16.3. `Init.php`

Responsabilidades:

- Inicializar el plugin.
- Cargar autoload si procede.
- Registrar elementos necesarios.
- No modificar el nucleo de FacturaScripts.

### 16.4. `Model/RutaQR.php`

Responsabilidades:

- Representar un servicio.
- Definir la tabla asociada.
- Validar datos.
- Generar el codigo automatico en creacion.
- Preparar el contenido del QR.
- Exponer metodos utiles para PDF y correo.

### 16.5. `Controller/EditRutaQR.php`

Responsabilidades:

- Crear servicio.
- Editar servicio.
- Guardar datos.
- Mostrar QR.
- Mostrar enlace al PDF.
- Descargar PDF.
- Reenviar correo.

### 16.6. `Controller/ListRutaQR.php`

Responsabilidades:

- Listar servicios.
- Buscar servicios.
- Abrir ficha.
- Ejecutar acciones rapidas permitidas.

### 16.7. `Lib/RutaQrQr.php`

Responsabilidades:

- Generar el contenido QR.
- Crear imagen QR en memoria o base64 bajo demanda.
- Devolver contenido, binario PNG o data URI.

### 16.8. `Lib/RutaQrPdf.php`

Responsabilidades:

- Recibir un modelo `RutaQR`.
- Construir el documento PDF.
- Guardar PDF.
- Devolver ruta.

### 16.9. `Lib/RutaQrMail.php`

Responsabilidades:

- Preparar asunto.
- Preparar cuerpo.
- Adjuntar PDF.
- Enviar correo al conductor 1.
- Devolver estado de envio.

## 17. Dependencias tecnicas

### 17.1. QR

Dependencia disponible en el core:

```text
chillerlan/php-qrcode
```

Uso:

- Generar PNG.
- Guardar archivo si procede.
- Incrustar en PDF.

### 17.2. PDF

Dependencia disponible en el core:

```text
rospdf/pdf-php
```

Uso:

- Construir el documento PDF.
- Guardar archivo.

Nota: si se usa PDF nativo, no se renderiza HTML con dompdf; se construye el documento con las clases PDF del core.

### 17.3. Correo

Opcion preferente:

- `FacturaScripts\Dinamic\Lib\Email\NewMail`.

Opcion alternativa:

- PHPMailer directo, solo si el sistema propio no cubre el caso.

## 18. Mejoras para un plugin 10/10

Para que RutaQR sea un plugin solido y mantenible, se recomiendan estas mejoras tecnicas dentro del mismo alcance funcional:

### 18.1. Reducir dependencias externas

No incorporar librerias duplicadas si el core ya cubre la necesidad:

- QR: usar `chillerlan/php-qrcode`.
- Correo: usar `NewMail`.
- PDF: usar PDF nativo de FacturaScripts salvo que se confirme que no alcanza para la plantilla.

Esto mejora instalacion, compatibilidad y mantenimiento.

### 18.2. Separar efectos secundarios

El guardado del modelo, la generacion de PDF y el envio de correo deben estar separados:

- El modelo valida y guarda datos.
- `RutaQrQr` genera QR.
- `RutaQrPdf` genera PDF.
- `RutaQrMail` envia correo.
- El controlador coordina acciones y permisos.

Asi se pueden reintentar PDF/correo sin duplicar servicios ni romper datos.

### 18.3. Control de estados

El plugin debe distinguir estos estados:

- Servicio guardado sin PDF.
- Servicio guardado con PDF.
- Servicio con QR textual generado.
- Servicio con QR textual pendiente de reconstruir.
- Correo enviado correctamente.
- Correo fallido con PDF disponible.
- PDF fallido y correo no intentado.

El usuario debe poder recuperarse desde la pantalla de edicion con `regenerate-pdf` o `resend-mail`.

### 18.4. Permisos

Acciones recomendadas:

- Ver/listar: permiso de lectura.
- Crear/editar/regenerar PDF/reenviar correo: permiso de edicion.
- Descargar PDF: permiso de exportacion o lectura, segun se decida antes de implementar.
- Eliminar: permiso de eliminacion.

Recomendacion: usar permiso de exportacion para descargar PDF, porque el core ya diferencia exportar/imprimir de ver datos.

### 18.5. Trazabilidad

Sin convertir el plugin en un sistema complejo, conviene registrar:

- `fecha_envio` del ultimo envio correcto.
- `error_envio` del ultimo fallo.
- Logs con `Tools::log()` en fallos de QR, PDF y correo.

Esto facilita soporte sin anadir pantallas nuevas.

### 18.6. Pruebas minimas de calidad

Antes de considerar el plugin terminado:

- Probar instalacion desde ZIP.
- Probar activacion/desactivacion.
- Probar que el formulario se entiende sin instrucciones externas.
- Probar que los bloques se rellenan en orden natural.
- Probar que la cabecera de estado resume correctamente codigo, QR, PDF y email.
- Probar creacion con datos validos.
- Probar que `codigo` se genera tras obtener `id`.
- Probar que `qr` contiene `DownloadRutaQR?code=...&token=...`.
- Probar que el QR no cambia al editar el servicio.
- Probar que el QR no contiene DNI, CIF, email ni rutas fisicas internas.
- Probar que al escanear el QR se descarga el PDF de esa misma hoja.
- Probar validaciones de obligatorios.
- Probar email invalido.
- Probar PDF regenerado tras borrarlo del disco.
- Probar reenvio con correo configurado.
- Probar reenvio con correo mal configurado.
- Probar permisos de usuario sin exportacion.
- Probar eliminacion.
- Probar que no se envia correo automaticamente al editar.
- Probar que los mensajes permiten saber que hacer despues de un fallo.

### 18.7. Riesgos principales

| Riesgo | Mitigacion |
| --- | --- |
| Duplicado de codigo por guardados simultaneos | Usar `id` autoincremental para construir `codigo` e indice unico |
| Correo mal configurado | Comprobar `NewMail::canSendMail()` y guardar `error_envio` |
| PDF no generado | Guardar servicio igualmente y permitir `regenerate-pdf` |
| QR inaccesible para conductor | Usar URL publica de descarga con token |
| QR con datos sensibles | Guardar solo URL de descarga, codigo y token; no datos personales |
| Archivos QR acumulados | No persistir imagen QR, generarla bajo demanda |
| Dependencias duplicadas en ZIP | Reutilizar librerias del core |
| Descarga no autorizada | Exigir `code` y `qr_token` validos antes de servir archivo |
| Rutas absolutas no portables | Guardar rutas relativas a `MyFiles` |
| Ediciones con correos duplicados | No enviar automaticamente al editar |

## 19. Cumplimiento normativo de hoja de ruta

RutaQR se disena para cubrir los datos minimos exigidos para la hoja de ruta en transporte publico de viajeros por carretera.

### 19.1. Datos minimos exigidos y cobertura

| Requisito | Campo RutaQR |
| --- | --- |
| Nombre de la empresa transportista | `empresa_transportista` |
| NIF/CIF de la empresa transportista | `cif_transportista` |
| Nombre de la persona, empresa o entidad contratante | `empresa_contratante` |
| NIF/CIF de la persona, empresa o entidad contratante | `cif_contratante` |
| Origen del servicio | `origen` y/o `lugar_salida` |
| Destino del servicio | `destino` y/o `lugar_destino` |
| Fecha de realizacion del servicio | `fecha` |
| Paradas intermedias cuando proceda | `paradas` |
| Matricula del autobus | `matricula` |
| Nombre del conductor | `conductor1` |
| NIF/DNI del conductor | `dni1` |
| Naturaleza del servicio | `tipo_servicio` |
| Servicio reforzado o transporte en colaboracion cuando proceda | `referencia_servicio` |

### 19.2. Naturaleza del servicio

RutaQR debe contemplar las cuatro clases:

- `discrecional`: servicio discrecional.
- `refuerzo_regular_general`: servicio discrecional prestado como refuerzo de un servicio publico regular de uso general.
- `colaboracion_regular_especial`: servicio discrecional prestado como colaboracion en transporte regular de uso especial.
- `turistico`: servicio turistico.

Reglas:

- Si el tipo es `refuerzo_regular_general`, `referencia_servicio` debe identificar el servicio que se refuerza.
- Si el tipo es `colaboracion_regular_especial`, `referencia_servicio` debe identificar el transporte en cuya prestacion se colabora.
- Si el tipo es `discrecional` o `turistico`, `paradas` debe permitir consignar las paradas intermedias realizadas durante el viaje.

### 19.3. Registro electronico

La hoja de ruta puede consistir en un registro electronico si los datos pueden transformarse en signos de escritura legibles y se cumplen las condiciones aplicables.

RutaQR lo cubre mediante:

- Registro en base de datos.
- PDF legible generado desde los datos guardados.
- Descarga del PDF desde la ficha/listado.
- Conservacion del PDF en `MyFiles/RutaQR/YYYY/MM/`.

### 19.4. Conservacion

La empresa transportista debe conservar las hojas de ruta durante al menos un ano desde la fecha de realizacion del servicio.

Reglas de RutaQR:

- No eliminar automaticamente servicios ni PDFs antes de un ano.
- Si un usuario elimina un servicio antes de un ano, debe mostrarse confirmacion clara.
- Recomendacion v1.0: al eliminar el registro, conservar el PDF en `MyFiles` salvo decision expresa del usuario.
- La busqueda/listado debe permitir localizar servicios historicos dentro del periodo de conservacion.

### 19.5. Limite de cumplimiento

RutaQR puede generar una hoja de ruta alineada con los datos exigidos, pero el cumplimiento final tambien depende de:

- Que el usuario rellene datos reales y correctos.
- Que el PDF o registro electronico este disponible cuando proceda.
- Que la empresa conserve los documentos durante el plazo exigido.
- Que la configuracion de FacturaScripts, permisos y copias de seguridad no impida acceder a los registros.

## 20. Seguridad y permisos

El plugin debe respetar el sistema de usuarios y permisos de FacturaScripts.

Reglas minimas:

- Usuarios con acceso pueden ver servicios.
- Usuarios con permiso de edicion pueden crear o modificar.
- Usuarios con permiso de eliminacion pueden borrar.
- No se requiere un sistema de permisos personalizado en v1.0.

Consideracion sobre el QR:

- En v1.0 el QR contiene una URL publica de descarga del PDF.
- La descarga exige `code` y `qr_token`.
- El QR no abre la ficha privada de FacturaScripts ni concede acceso al panel.
- El controlador publico solo sirve el PDF si el token coincide con el servicio.

## 21. Instalacion prevista

Crear carpeta:

Descargar el repositorio desde GitHub como ZIP e instalar desde:

```text
Administracion -> Plugins -> Anadir plugin
```

Comprobaciones:

- El plugin aparece en el gestor de plugins.
- El plugin puede activarse.
- Se crea la tabla.
- Aparece el acceso al modulo.
- Se puede crear un servicio.
- Se genera el QR.
- Se genera el PDF.
- Se guarda el PDF.
- Se envia el correo.

## 22. Criterios de aceptacion

RutaQR se considerara funcional cuando:

- Se instala desde el gestor de plugins.
- Aparece activo en FacturaScripts.
- Existe acceso al modulo.
- Permite crear una hoja de ruta.
- Muestra todos los campos requeridos.
- Agrupa el formulario en bloques claros.
- Muestra una cabecera de estado con codigo, QR, PDF y email.
- Usa `Guardar y enviar` al crear.
- Usa `Guardar cambios` al editar.
- Genera numero de servicio.
- Rellena la fecha actual por defecto.
- Permite seleccionar las cuatro naturalezas normativas del servicio.
- Exige `referencia_servicio` en refuerzo de regular general.
- Exige `referencia_servicio` en colaboracion con regular especial.
- Permite consignar paradas intermedias.
- Genera `qr` automaticamente como URL de descarga del PDF con token.
- Muestra QR escaneable en la ficha.
- Incluye QR escaneable en el PDF.
- No guarda archivos QR permanentes.
- No incluye datos personales ni rutas fisicas internas en el QR.
- Guarda datos en base de datos.
- Genera PDF al guardar.
- Guarda PDF en servidor.
- El PDF contiene todos los datos requeridos.
- El PDF incluye QR.
- Envia PDF al conductor 1 al crear.
- Lista los servicios.
- Permite buscar servicios.
- Permite editar.
- Permite descargar PDF.
- Permite reenviar correo.
- Permite eliminar.
- Advierte sobre conservacion minima de un ano si se intenta eliminar.
- Muestra errores junto al campo afectado cuando sea posible.
- Muestra mensajes operativos claros en creacion, edicion, fallo de PDF y fallo de email.
- Maneja fallo de correo sin perder datos.
- Maneja fallo de PDF con aviso.
- Funciona en FacturaScripts 2026.3 y PHP 8.4.22.

## 23. Pruebas recomendadas

| Prueba | Resultado esperado |
| --- | --- |
| Creacion correcta | Servicio creado, QR generado, PDF creado, correo enviado y `enviado = true` |
| Contenido QR | `qr` contiene una URL `DownloadRutaQR?code=...&token=...` |
| QR sin datos sensibles | El QR no contiene DNI, CIF, email, nombres ni rutas fisicas internas |
| QR en ficha | La ficha muestra una imagen QR escaneable generada desde `qr` |
| QR en PDF | El PDF incluye QR escaneable y el codigo en texto |
| Descarga desde QR | Al escanear el QR del PDF se descarga ese mismo PDF |
| Edicion con QR | El servicio conserva el mismo `codigo` y el mismo `qr` |
| QR vacio con codigo | El sistema reconstruye `qr` como URL de descarga con token |
| Tipo discrecional | Permite guardar sin `referencia_servicio` |
| Tipo turistico | Permite guardar sin `referencia_servicio` y permite paradas |
| Refuerzo regular general | Obliga a informar `referencia_servicio` |
| Colaboracion regular especial | Obliga a informar `referencia_servicio` |
| PDF normativo | Incluye transportista, CIF, contratante, CIF, origen, destino, fecha, matricula, conductor, DNI, naturaleza y referencia si procede |
| Conservacion | No hay borrado automatico antes de un ano |
| Cabecera de estado | La ficha muestra codigo, QR, PDF y email en la parte superior |
| Crear servicio | El boton principal dice `Guardar y enviar` |
| Editar servicio | El boton principal dice `Guardar cambios` y no reenvia email |
| Campo condicional | `referencia_servicio` aparece/queda obligatorio solo cuando procede |
| Error PDF | El servicio queda guardado y se muestra accion `Regenerar PDF` |
| Error email | El servicio queda guardado y se muestra accion `Reenviar correo` |
| Mensajes | Las acciones muestran mensajes comprensibles para el usuario |
| Email invalido | Validacion antes de guardar |
| Campo obligatorio vacio | No permite guardar e indica campo faltante |
| Descarga PDF | PDF descargado con contenido correcto |
| Reenvio | Correo reenviado con PDF adjunto |
| Edicion | Cambios guardados, PDF actualizado y codigo intacto |
| Eliminacion | Servicio eliminado del listado respetando permisos |
| Fallo de correo | Servicio y PDF conservados, `enviado = false` |
| Fallo de PDF | Servicio guardado, aviso visible y correo no enviado |

## 24. Resultado esperado final

Al finalizar el desarrollo, la raiz del repositorio debe ser la raiz del plugin. El ZIP descargado desde GitHub debe poder instalarse directamente en FacturaScripts 2026.3.

Una vez instalado, el usuario podra:

- Crear una hoja de ruta.
- Rellenar los campos.
- Guardar.
- Obtener QR automatico derivado de `codigo`.
- Ver el QR en ficha y PDF sin guardar imagen QR permanente.
- Obtener PDF automatico.
- Obtener una hoja de ruta con los datos minimos normativos.
- Guardar PDF en servidor.
- Enviar PDF al conductor 1.
- Conservar registros/PDF durante al menos un ano salvo accion expresa.
- Consultar, editar, descargar, reenviar y eliminar servicios.

## 25. Resumen ejecutivo

RutaQR sera un plugin sencillo, directo y especializado para FacturaScripts.

Su objetivo no es convertirse en un sistema completo de gestion de transporte, sino resolver una necesidad concreta: crear hojas de servicio con QR, generar un PDF, guardarlo en el servidor y enviarlo automaticamente por email al conductor principal.
