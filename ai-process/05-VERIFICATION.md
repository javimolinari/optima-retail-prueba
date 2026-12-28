# Verificación adversarial y auditoría de seguridad

Realizada por la IA el 28/12/2026, al terminar la etapa (e), con PHP 8.4.29, Laravel 13.49 y MySQL 8.4.13. Las peticiones se enviaron con `curl` a un servidor PHP real, sin pasar por la interfaz. Son comprobaciones manuales: no forman parte de la suite de tests.

## Resumen

- Las once comprobaciones pedidas dan el resultado esperado. La 10 tiene un matiz, explicado abajo.
- Al ampliar la comprobación 3 apareció **un defecto real**, un error 500, ya corregido.
- Antes, durante el desarrollo, se corrigieron otros dos fallos: las fechas del seeder y una etiqueta ilegible.

## Defecto encontrado y corregido

**Síntoma.** Al enviar un campo de texto como lista (`title[]=x`), la validación lo rechazaba, pero la siguiente carga de la página devolvía un error 500. No se guardaba nada.

**Causa.** Laravel devuelve al formulario los datos rechazados y Blade no puede imprimir una lista. Afectaba a los tres formularios.

**Primer intento, fallido.** Se limpiaron los datos en `prepareForValidation()`. Al repetir la prueba seguía el error 500, porque Laravel recupera los datos de la petición original y no del *form request*.

**Solución.** `failedValidation()` descarta los valores que no son texto en la petición original. Está en la clase base `IncidentFormRequest`, de la que heredan los tres. Repetida la prueba, los tres formularios responden 200 con errores en español y conservan los valores válidos.

## Comprobaciones

| N.º | Prueba | Resultado observado |
| --- | --- | --- |
| 1 | Desde `resolved`, enviar `blocked`, `in_review`, `resolved`, un valor inexistente, vacío y una lista | Redirección con error en el campo; 422 si se pide JSON. Ningún registro nuevo. |
| 2 | Crear con `status=resolved`, `id=999` y `created_at=2001-01-01` | Los tres se ignoran. Se crea como `open`, con su registro `created`. |
| 3 | Título vacío, título de 161 caracteres, prioridad `urgent` y sin solicitante | Errores en español en cada campo y nada guardado. Un título de 160 caracteres con tilde se acepta. Las listas causaban el defecto descrito arriba. |
| 4 | `<script>alert(1)</script>` en título, descripción, solicitante, asignado, autor, comentario y búsqueda | El código fuente contiene `&lt;script&gt;` en todos los casos y ninguna etiqueta sin escapar. |
| 5 | Buscar `50%`, `%`, `_` y `\` | `50%` y `%` devuelven solo la incidencia que contiene ese símbolo. `_` devuelve solo textos con guion bajo. `\` no devuelve nada. |
| 6 | Enviar los tres formularios sin token CSRF | 419 en los tres. Mismo número de filas antes y después. Ver el detalle abajo. |
| 7 | `DELETE` directo de una incidencia con 4 registros y 2 comentarios | Quedan 0 registros y 0 comentarios. |
| 8 | Dos `--dry-run` seguidos | Salida idéntica byte a byte. Mismo número de filas (18, 45 y 10) y mismo `CHECKSUM TABLE`. |
| 9 | Diagnóstico real y después `--dry-run` | Se elimina el registro #45 y se reconstruye el de la #16. Solo queda la #17, para revisión manual. |
| 10 | Dos cambios simultáneos sobre la misma incidencia | Con el mismo destino, uno se aplica, el otro recibe un error en el formulario y se escribe un único registro. |
| 11 | Número de consultas | Listado: 1 consulta con 15 filas y 1 con 200. Ficha: 3 consultas, también tras añadir 100 comentarios y 100 registros. |

La comprobación 11 no cuenta las consultas de sesión, que no dependen del número de filas.

### Detalle de la comprobación 10

Un tercer proceso retuvo el bloqueo de la fila mientras llegaban ambas peticiones. Así las dos superaron la validación del formulario y compitieron de verdad en el servicio.

- **Mismo destino** (`in_review → resolved`, dos veces): se aplica uno y el otro recibe «No se puede cambiar el estado de «Resuelta» a «Resuelta»».
- **Destinos distintos** (`blocked` y `resolved`): **se aplicaron los dos**, en orden y con dos registros: `in_review → blocked → resolved`. Es una secuencia permitida y el historial es coherente. Sin embargo, la segunda persona actuó viendo un estado que ya no era el actual y no recibe ningún aviso. Evitarlo exigiría enviar en el formulario el estado que esa persona veía.

### Detalle de la comprobación 6

Laravel 13 acepta una petición sin token válido si el navegador la marca como del mismo origen (`Sec-Fetch-Site: same-origin`). Por eso, manipular el token desde la propia página no produce un 419. Con `cross-site`, `same-site`, `none` o sin esa cabecera, la respuesta es 419 y no se guarda nada.

### Otras pruebas

- **Diagnóstico con casos adicionales**, en una transacción revertida:
  - Sin historial, resuelta con último registro `open` y resuelta de nuevo tras una reapertura: revisión manual en los tres casos.
  - Registro triplicado: se marcan las dos copias sobrantes.
  - Registros que solo difieren en mayúsculas o en `metadata`: no se consideran duplicados.
- **Navegador (Chrome):** sin desbordamiento horizontal a 375, 768 y 1440 px. El filtro rápido mantiene los contadores sincronizados. Cancelar la confirmación no envía nada.
- **Tests:** se rompió el código a propósito de tres formas (reapertura mal registrada, `open → resolved` permitido y cambio sin registro). En cada caso falló el test correspondiente.
- **README:** se siguieron los pasos en un clon nuevo con una base de datos temporal. La instalación, los tests, la aplicación y el diagnóstico funcionaron.
- **URL:** un identificador inexistente, `1abc` o un número enorme devuelven 404, con la página en español.

## Ejercicio 2: base de datos y modelo de datos

| Punto | Comprobación | Resultado |
| --- | --- | --- |
| Migraciones | Crear las tres tablas, revertirlas y volver a crearlas | Funciona en ambos sentidos |
| Claves foráneas | Consultar el esquema creado | `incident_logs` y `incident_comments` apuntan a `incidents` con borrado en cascada |
| Índices | Consultar el esquema creado | `(status, priority)` y `created_at` en `incidents`; `(incident_id, created_at)` en las otras dos tablas |
| Estados centralizados | Buscar estados escritos a mano fuera del enum | Solo dos: el valor por defecto de la migración y la lista del JavaScript que pide confirmación (retirada después: ahora se confirma cualquier cambio). Ninguno define transiciones. Las consultas del diagnóstico, reescritas después en SQL, no contienen ninguno |
| Transiciones coherentes | Probar las 16 combinaciones | Se aceptan las 6 permitidas y se rechazan las otras 10 |
| Cambios críticos registrados | Contar los registros tras cada transición y al crear | Exactamente uno por cambio, y `reopened` al reabrir |
| Transacciones | Provocar un fallo al escribir el registro | Se revierte todo: ni cambia el estado ni se crea la incidencia |

El índice `(status, priority)` no sirve para filtrar solo por prioridad, porque esa columna va en segundo lugar. Más tarde se añadió un índice propio para ella; ver [Índice de prioridad y acciones de los logs](#índice-de-prioridad-y-acciones-de-los-logs).

## Auditoría de seguridad

| Aspecto | Resultado |
| --- | --- |
| Asignación masiva | Todos los modelos definen una lista de campos permitidos. `status` no está en la de `Incident`. |
| Escape en Blade | No hay ningún `{!! !!}`. El JavaScript solo escribe con `textContent`. |
| CSRF | Los cinco formularios POST, incluidos los de inicio y cierre de sesión, llevan `@csrf`. El único formulario sin él es el buscador, que es GET. |
| SQL | No hay `DB::raw()`. Las consultas SQL literales, en `IncidentConsistencyService`, son constantes sin datos del usuario. |
| `.env` | Ignorado por git y ausente de todo el historial. `.env.example` tiene vacías la clave de la aplicación y la contraseña de la base de datos. |
| Claves foráneas | Presentes en el esquema creado, con `ON DELETE CASCADE`. MySQL rechaza un registro sin incidencia. |
| Secretos y rutas locales | Ninguno en los archivos actuales. |
| Dependencias | `composer audit` no encontró avisos en la primera verificación. Los publicados después se resolvieron; ver [Integración en `main`](#integración-en-main). |

## Limitaciones conocidas

- **Precisión de un segundo.** Dos cambios idénticos y legítimos en el mismo segundo se tomarían por duplicados. Para repetir un cambio hay que recorrer antes otros estados, así que es improbable en un uso normal.
- **Inmutabilidad solo en la aplicación.** Ningún mecanismo de la base de datos impide editar `incident_logs`.

El bloqueo optimista y la paginación se explican en el [README principal](../README.md#limitaciones-conocidas).

## Tercera fase: acceso, adaptación a móvil y aspecto

Las comprobaciones de las secciones anteriores se hicieron antes de exigir inicio de sesión. Después se repitieron las dos peticiones simultáneas, con dos usuarios distintos, el número de consultas, el diagnóstico en modo simulación y el recorrido completo en Chrome.

### Acceso

| Prueba | Resultado observado |
| --- | --- |
| Entrar sin sesión en el listado, una ficha o cualquier acción de escritura | Redirección a `/login`, sin guardar nada |
| Enviar `actor_name`, `user_name` y `author_name` falsos al crear, cambiar de estado y comentar | Se ignoran: queda registrado el usuario de la sesión |
| Contraseña incorrecta y correo inexistente | El mismo mensaje en ambos casos. La contraseña no vuelve al formulario |
| Seis intentos fallidos seguidos | El sexto se bloquea durante un minuto, con un mensaje en español |
| Abrir una ficha sin sesión y después entrar | Vuelve a esa ficha |
| Reutilizar la cookie anterior tras cerrar sesión | Redirección a `/login` |
| Romper el código a propósito: quitar el *middleware* `auth` y leer el actor de la petición | Falla el test correspondiente en cada caso |

### Adaptación a móvil

Estas medidas son de la tercera fase. El diseño cambió después; ver [Cambios de interfaz posteriores](#cambios-de-interfaz-posteriores).

**Causa del problema.** El límite era `max-width: 767.98px`. A 768 px exactos, el ancho de una tableta en vertical, no se aplicaba y se veía la tabla completa comprimida. Ahora el CSS y la rejilla cambian juntos por debajo de 992 px.

Se midió con la emulación de dispositivos de Chrome, controlada por un script:

| Ancho | Listado | Contadores | Buscador | Controles de menos de 44 px |
| --- | --- | --- | --- | --- |
| 375 px | Tarjetas | 2 filas | Apilado | Ninguno |
| 414 px | Tarjetas | 2 filas | Apilado | Ninguno |
| 768 px | Tarjetas | 2 filas | Apilado | Ninguno |
| 1024 px | Tabla, con textos en dos líneas | 1 fila | 1 fila | Sí, de 38 px |
| 1440 px | Tabla, una línea por fila | 1 fila | 1 fila | Sí, de 38 px |

No hay desplazamiento horizontal en ningún ancho, ni en el listado, la ficha, el listado vacío o la página 404. El acceso se comprobó a 375 y 1440 px.

### Accesibilidad

- El contraste mínimo medido es 4,5:1, en la etiqueta «Abierta». El gris de los textos secundarios daba 4,29:1 sobre el fondo nuevo y se oscureció.
- Todos los campos tienen etiqueta. Al recorrer el listado con el tabulador, el foco siempre se ve.

## Cambios posteriores a la primera verificación

- La corrección del error 500 se unificó en `IncidentFormRequest` y se repitió la prueba en los tres formularios.
- Las reglas de validación usan `Rule::enum()` para comprobar que el valor existe y `Rule::in()`, a partir de las transiciones permitidas, para comprobar el cambio de estado. Se repitieron los casos inválidos.
- Se activó `Model::preventLazyLoading()` fuera de producción. Se comprobó que lanza una excepción ante una carga diferida y se recorrió la aplicación en Chrome con clics automatizados: 60 cargas de página, incluidas las 18 fichas, todos los formularios y sus errores. No apareció ninguna carga diferida.
- Se añadieron páginas 404 y 419 en español. Se comprobaron con `APP_DEBUG` activado y desactivado.

## Detecciones del diagnóstico reescritas en SQL

Las detecciones de `IncidentConsistencyService` pasaron de Eloquent a SQL directo. Las correcciones siguen usando los modelos.

Hubo dos versiones. La primera tenía una consulta por invariante. La segunda, la actual, une I2 e I3 en una sola, que compara el estado con el último registro.

### Filas que devuelve cada consulta

Ejecutadas directamente en la base de datos, con los datos recién sembrados:

| Consulta | Filas | Resultado |
| --- | --- | --- |
| I1: sin registros | 0 | Los datos de ejemplo no incluyen ninguna |
| I2 e I3: estado distinto del último registro | 2 | #16, `resolved` frente a `in_review`: se reconstruye. #17, `blocked` frente a `open`: revisión manual |
| I4: registro duplicado | 1 | #18: registros #42 y #43; se conserva el #42 |

La #17 se cambió en el seeder. Antes representaba un paso permitido y, con la regla nueva, se habría reparado sola.

### Casos probados en transacciones revertidas

| Caso | Resultado |
| --- | --- |
| Resuelta, reabierta y resuelta de nuevo sin registro | Detectada. Revisión manual, porque `open → resolved` no está permitido |
| Igual, pero con el paso a revisión registrado tras la reapertura | Detectada y reconstruida |
| Reapertura sin registro | Reconstruida con la acción `reopened` |
| Paso permitido, con desfase cero, negativo o sin `updated_at` | Revisión manual |
| Estado o registro con un valor que no existe en el enum | Revisión manual, sin errores |
| Registro de estado sin `new_value` | Revisión manual. Con `<>` en la consulta no se detectaba |
| Acción futura que guarda un nombre en `new_value` | Se ignora. La primera versión daba un falso aviso |
| Resuelta y sin ningún registro | Aparece una sola vez, en I1 |

En las reconstrucciones, la fila de `incidents` no cambió, y repetir la reparación no escribió nada.

### Correcciones a la consulta de duplicados propuesta

- **Agrupaba registros que no eran idénticos.** No tenía en cuenta `metadata` ni distinguía mayúsculas. En una prueba con tres registros distintos los tomó por copias, y el comando habría borrado dos válidos. Ahora agrupa también por `metadata` y por el valor binario de los textos.
- **Usaba `GROUP_CONCAT`**, que corta el resultado a los 1024 bytes. Se cambió por `JSON_ARRAYAGG` y se probó con más de 300 copias.

### La simulación no escribe nada

Filas según `php artisan db:show --counts`, con los datos recién sembrados:

| Tabla | Antes de `--dry-run` | Después |
| --- | --- | --- |
| `incidents` | 18 | 18 |
| `incident_logs` | 43 | 43 |
| `incident_comments` | 10 | 10 |

`CHECKSUM TABLE` tampoco cambia en ninguna de las tres. Después se ejecutó el diagnóstico real: eliminó el registro #43, reconstruyó el de la #16 y dejó solo la #17, para revisión manual.

## Cambios de interfaz posteriores

Comprobados en Chrome con emulación de dispositivos, no con un teléfono real. No hay tests automáticos que los cubran.

| Prueba | Resultado observado |
| --- | --- |
| Ancho de 320, 375, 768 y 1440 px, y de 1024 px solo en el listado | Sin desplazamiento horizontal |
| Flechas de la botonera inferior | Recorren las 18 incidencias en ambos sentidos y respetan la búsqueda |
| Modal de cambio de estado | Solo ofrece los estados permitidos y pide confirmación. Volver o cerrar con Escape no cambia nada |
| Enviar en `assigned_to` un nombre que no es de ningún usuario | Error en el campo y nada guardado |
| Filtro rápido | Filtra sin recargar y mantiene los contadores sincronizados |

**Defecto corregido.** En móvil, la cabecera de color de las tarjetas no se veía, porque el fondo blanco de las celdas de Bootstrap la tapaba. Se detectó en una captura de pantalla.

## Integración en `main`

Se clonó `main` en una carpeta vacía y se siguió el README, con `incidencias_testing` en lugar de `incidencias` para no tocar los datos de desarrollo.

| Prueba | Resultado observado |
| --- | --- |
| Instalación, migraciones y datos de ejemplo | Sin errores |
| `php artisan test` | 5 tests y 17 comprobaciones correctos |
| Migrar y pasar los tests sin que existan sus bases de datos (repetido en el proyecto, con nombres temporales) | Laravel las crea sin preguntar y las tablas usan `utf8mb4_unicode_ci` |
| Inicio de sesión | Entran los tres usuarios de prueba |
| Listado, prioridad crítica y búsqueda de `50%` | 18, 3 y 1 incidencias |
| Diagnóstico simulado, real y simulado de nuevo | Tres hallazgos; después solo queda la #17 |
| SQL del README frente al código | Las tres consultas del diagnóstico son idénticas |
| `composer audit` | Tres avisos, publicados el mismo 28/12/2026 |

**Dependencias actualizadas.** Los avisos afectaban a `egulias/email-validator` (dos, de gravedad alta) y a `league/commonmark` (uno, media). El primero valida el correo en el formulario de acceso; el segundo no lo usa el código de la aplicación. Se actualizaron a 4.0.7 y 2.12.0. Después, `composer audit` no encuentra avisos y los tests pasan.

La revisión completa de [04-PRE-DELIVERY-CHECK.md](04-PRE-DELIVERY-CHECK.md), en una sesión nueva, no consta como realizada.

## Saltos en el historial

El README decía que el diagnóstico notificaba los saltos intermedios, pero no era cierto. Se comprobó con un historial que pasaba de `open` a un registro que partía de `blocked`: no aparecía ningún aviso. Se añadió la invariante I5 y un ejemplo en los datos, la #19. Las cifras de las secciones anteriores son de antes de este cambio, con 18 incidencias.

| Prueba | Resultado observado |
| --- | --- |
| Simulación con datos recién sembrados | Cuatro hallazgos: #16, #17, #18 y #19 |
| Dos simulaciones seguidas | Salida idéntica, mismas filas (19, 45 y 10) y mismo `CHECKSUM TABLE` |
| Diagnóstico real y nueva simulación | Quedan la #17 y la #19, para revisión manual |
| Historial con dos saltos, sin registro de creación o con un `old_value` perdido | Un aviso por cada salto, siempre para revisión manual |
| Historial correcto con reapertura, o con todos los registros en el mismo segundo | Ningún aviso |
| Registro duplicado en mitad del historial | Aparece solo como duplicado, no como salto |
| SQL del README frente al código | Las cuatro consultas son idénticas |

## Botón «Gestionar» y vocabulario del enunciado

| Prueba | Resultado observado |
| --- | --- |
| Listado a 320, 375, 768, 992, 1024, 1200 y 1440 px, con Chrome | Sin desplazamiento horizontal. El botón cabe y las tarjetas de móvil no cambian |
| Altura de las filas a 1440 px | El botón más ancho partía la fecha en dos líneas y alargaba todas las filas. Se corrigió: 10 de las 19 ocupan una sola línea |
| `UPDATE` directo en MySQL, en una transacción revertida | No cambia `updated_at`, así que el diagnóstico lo deja para revisión manual |
| Diagnóstico tras cambiar los mensajes | Los mismos cuatro hallazgos y las mismas resoluciones |

## Índice de prioridad y acciones de los logs

| Prueba | Resultado observado |
| --- | --- |
| `EXPLAIN` del listado con 20.000 incidencias, filtrando solo por prioridad | Usa el índice nuevo, `priority`, y lee unas 1.000 filas. Antes no usaba ninguno y recorría toda la tabla |
| `EXPLAIN` filtrando por estado, y por estado y prioridad | Usa `(status, priority)` en ambos casos |
| Migrar y revertir las migraciones | Funciona en ambos sentidos |
| Acciones de los logs escritas a mano fuera de `IncidentLogAction` | Solo en las consultas SQL del diagnóstico, para que coincidan con las del README |
| Ficha con una acción desconocida en un log | Se muestra el valor tal cual, sin error |
