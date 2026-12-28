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
| Estados centralizados | Buscar estados escritos a mano fuera del enum | Solo dos: el valor por defecto de la migración y la lista del JavaScript que pide confirmación (retirada después: ahora se confirma cualquier cambio). Ninguno define transiciones. Las consultas del diagnóstico, reescritas después en SQL, también contienen `resolved` escrito a mano |
| Transiciones coherentes | Probar las 16 combinaciones | Se aceptan las 6 permitidas y se rechazan las otras 10 |
| Cambios críticos registrados | Contar los registros tras cada transición y al crear | Exactamente uno por cambio, y `reopened` al reabrir |
| Transacciones | Provocar un fallo al escribir el registro | Se revierte todo: ni cambia el estado ni se crea la incidencia |

El índice `(status, priority)` no sirve para filtrar solo por prioridad, porque esa columna va en segundo lugar. Con este volumen no se nota.

## Auditoría de seguridad

| Aspecto | Resultado |
| --- | --- |
| Asignación masiva | Todos los modelos definen una lista de campos permitidos. `status` no está en la de `Incident`. |
| Escape en Blade | No hay ningún `{!! !!}`. El JavaScript solo escribe con `textContent`. |
| CSRF | Los cinco formularios POST, incluidos los de inicio y cierre de sesión, llevan `@csrf`. El único formulario sin él es el buscador, que es GET. |
| SQL | No hay `DB::raw()`. Las cuatro consultas SQL literales, en `IncidentConsistencyService`, son constantes sin datos del usuario. |
| `.env` | Ignorado por git y ausente de todo el historial. `.env.example` tiene vacías la clave de la aplicación y la contraseña de la base de datos. |
| Claves foráneas | Presentes en el esquema creado, con `ON DELETE CASCADE`. MySQL rechaza un registro sin incidencia. |
| Secretos y rutas locales | Ninguno en los archivos actuales. `ai-process/SPEC.md` contenía una ruta local, ya sustituida, que sigue en el historial de git. |
| Dependencias | `composer audit` no encuentra avisos de seguridad. |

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

Las detecciones de `IncidentConsistencyService` pasaron de Eloquent a SQL directo, una consulta por invariante. Las correcciones siguen usando los modelos.

### Filas que devuelve cada consulta

Ejecutadas directamente en la base de datos, con los datos recién sembrados:

| Invariante | Filas | Esperadas | Resultado |
| --- | --- | --- | --- |
| I1: sin registros | 0 | 0 | Los datos de ejemplo no incluyen ninguna |
| I2: estado distinto del último registro | 1 | 1 | #17: `in_review` frente a `blocked` |
| I3: resuelta sin registro de resolución | 1 | 1 | #16 |
| I4: registro duplicado | 1 | 1 | #18: registros #44 y #45; se conserva el #44 |

Si la condición de I3 se mueve del `ON` al `WHERE`, devuelve 0 filas. Si I2 no excluye los casos de I3, devuelve 2, porque repite la #16.

### Correcciones a las consultas propuestas

- **I4 agrupaba registros que no eran idénticos.** No tenía en cuenta `metadata` ni distinguía mayúsculas. En una prueba con tres registros distintos los tomó por copias, y el comando habría borrado dos válidos. Ahora agrupa también por `metadata` y por el valor binario de los textos.
- **I4 usaba `GROUP_CONCAT`**, que corta el resultado a los 1024 bytes. Se cambió por `JSON_ARRAYAGG` y se probó con más de 300 copias.
- **I3 repetía los casos de I1** cuando una incidencia resuelta no tenía ningún registro. Ahora los excluye.

### Comparación con la versión anterior

Se ejecutaron ambas versiones con los datos sembrados y con 13 casos adicionales, en transacciones revertidas. Coinciden en todo salvo en dos casos con un registro sin `new_value`: la versión anterior los marcaba como estado distinto y la nueva los ignora, como define I2. La aplicación nunca escribe un registro así.

### La simulación no escribe nada

Filas según `php artisan db:show --counts`, con los datos recién sembrados:

| Tabla | Antes de `--dry-run` | Después |
| --- | --- | --- |
| `incidents` | 18 | 18 |
| `incident_logs` | 45 | 45 |
| `incident_comments` | 10 | 10 |

`CHECKSUM TABLE` tampoco cambia en ninguna de las tres. Después se ejecutó el diagnóstico real: eliminó el registro #45, reconstruyó el de la #16 y dejó solo la #17, para revisión manual.
