# Panel operativo de incidencias

Aplicación Laravel para registrar incidencias, moverlas por un ciclo de estados controlado y consultar quién cambió qué y cuándo. Incluye un comando que detecta inconsistencias entre las incidencias y su historial.

## Requisitos

- PHP 8.4.1 o superior con la extensión `pdo_mysql`
- Composer 2.x
- Git
- MySQL 8.x, ya instalado o en un contenedor de Docker (el paso 3 explica las dos opciones)
- Node: no se necesita, porque no hay ningún paso de compilación

Bootstrap se carga desde un CDN, así que el navegador necesita conexión a internet.

## Instalación

1. Clona el repositorio y entra en su carpeta. Los demás comandos se ejecutan desde ahí:

   ```sh
   git clone https://github.com/javimolinari/optima-retail-prueba.git
   cd optima-retail-prueba
   ```

2. Instala las dependencias y crea la configuración:

   ```sh
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. Prepara MySQL y escribe sus datos de acceso en `.env`. El proyecto no incluye ningún servidor MySQL ni contraseña, así que elige una opción:

   **Opción A: ya tienes MySQL en marcha.** Abre `.env` y pon tu usuario y tu contraseña. El usuario debe tener permiso para crear bases de datos:

   ```dotenv
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_USERNAME=root
   DB_PASSWORD=tu_contraseña
   ```

   **Opción B: no tienes MySQL, pero sí Docker.** Crea un contenedor. La contraseña la eliges tú en este comando; `incidencias-local` es solo un ejemplo:

   ```sh
   docker run -d --name mysql-incidencias -e MYSQL_ROOT_PASSWORD=incidencias-local -p 127.0.0.1:3306:3306 mysql:8.4
   ```

   Después, escribe esa misma contraseña en `.env`:

   ```dotenv
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_USERNAME=root
   DB_PASSWORD=incidencias-local
   ```

   La primera vez, MySQL tarda unos segundos en estar listo. Si reinicias el ordenador, vuelve a arrancarlo con `docker start mysql-incidencias`.

4. Crea la base de datos, las tablas y los datos de ejemplo:

   ```sh
   php artisan migrate:fresh --seed
   ```

   Si la base de datos `incidencias` no existe, Laravel la crea. Si ya existe, este comando **borra todas sus tablas** antes de volver a crearlas.

5. Arranca la aplicación, abre <http://localhost:8000> e inicia sesión con uno de los usuarios de prueba:

   ```sh
   php artisan serve
   ```

### Si falla la conexión con MySQL

| Mensaje | Qué hacer |
| --- | --- |
| `Access denied for user` | Revisa `DB_USERNAME` y `DB_PASSWORD` en `.env` |
| `Connection refused` o `server has gone away` | MySQL está parado o todavía arrancando. Arráncalo o espera unos segundos y repite el paso 4 |
| `port is already allocated` o `ports are not available` al crear el contenedor | Ya hay algo en el puerto 3306. Si es un MySQL, usa la opción A. Si no, borra el contenedor con `docker rm mysql-incidencias` y repite el comando con `-p 127.0.0.1:3307:3306` y `DB_PORT=3307` |

### Si el usuario de MySQL no puede crear bases de datos

Créalas antes del paso 4 con una cuenta que sí tenga permiso. La segunda solo la usan los tests:

```sql
CREATE DATABASE incidencias CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE incidencias_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## Usuarios de prueba

Los tres tienen la misma contraseña: `incidencias-demo`.

| Nombre | Correo |
| --- | --- |
| Lucía Ferrer | `lucia.ferrer@example.com` |
| Diego Navarro | `diego.navarro@example.com` |
| Andrés Vega | `andres.vega@example.com` |

Son credenciales públicas, solo para uso local. No ejecutes el seeder en un entorno real.

## Tests

```sh
php artisan test
```

Usan MySQL y la base de datos `incidencias_testing` (definida en `phpunit.xml`), con las mismas credenciales de `.env`. Si no existe, se crea en la primera ejecución, y se vacía en cada una. No tocan los datos de `incidencias`.

## Cómo probarlo

Los pasos suponen datos recién cargados con `php artisan migrate:fresh --seed` y el servidor en marcha. Conviene seguirlos en orden.

Primero abre <http://localhost:8000/incidents>. Como no has iniciado sesión, se abre el formulario de acceso. Entra como `lucia.ferrer@example.com` y volverás al listado.

### Ejercicio 1: interfaz

1. Abre <http://localhost:8000/incidents>. Verás los contadores por estado, el buscador y 19 incidencias.
2. Abre las herramientas de desarrollo del navegador y elige un ancho de 768 px o menos. Cada fila de la tabla pasa a ser una tarjeta, que se abre pulsando su cabecera; en escritorio se usa el botón **Gestionar**. Al abrir una incidencia aparece una botonera inferior con **Volver** y dos flechas, que recorren las incidencias en el orden del listado y respetan la búsqueda.
3. Pulsa **Nueva incidencia** y después **Crear incidencia** sin rellenar nada. Aparece un error en cada campo obligatorio.
4. Rellena título, prioridad y solicitante, y créala. Se abre la ficha #20, con «Incidencia creada» en el historial, a nombre de Lucía Ferrer.
5. Añade un comentario. También queda firmado por Lucía Ferrer, sin pedir ningún nombre.

### Ejercicio 2: base de datos y modelo de datos

1. Consulta las columnas, los índices y las claves foráneas creadas por las migraciones:

   ```sh
   php artisan db:table incidents
   php artisan db:table incident_logs
   php artisan db:table incident_comments
   ```

2. Abre <http://localhost:8000/incidents/15>, que está abierta. Pulsa **Cambiar estado**, debajo del historial: solo se ofrece «En revisión», porque no se puede resolver sin revisarla antes.
3. Elígelo, pulsa **Guardar** y después **Confirmar**. Cambia el estado y aparece una entrada nueva en el historial, escrita en la misma transacción.
4. Repite los pasos con «Resuelta» y después con «Abierta (reabrir)». El último cambio queda registrado como «Reapertura», no como «Cambio de estado».

### Ejercicio 3: filtros en el servidor

1. En <http://localhost:8000/incidents>, elige la prioridad **Crítica** y pulsa **Buscar**. La URL incluye `priority=critical` y quedan 3 incidencias.
2. Abre <http://localhost:8000/incidents?q=50%25>. Solo aparece la incidencia #5: el símbolo `%` se busca como texto, no como comodín.

### Ejercicio 4: JavaScript

1. En <http://localhost:8000/incidents>, pulsa **Bloqueada** en «Filtro rápido sobre estos resultados». La lista cambia sin recargar y los contadores pasan a mostrar «3 de 3» y «0 de N».
2. Abre <http://localhost:8000/incidents/7> y pulsa **Cambiar estado**. Elige «Bloqueada» y pulsa **Guardar**: la ventana pide confirmación. Si pulsas **Volver** o la cierras, no cambia nada.

### Ejercicio 5: diagnóstico

1. Ejecuta la simulación, que no escribe nada:

   ```sh
   php artisan incidents:diagnose --dry-run
   ```

   Muestra cuatro hallazgos: #16, #17, #18 y #19.
2. Aplica las reparaciones seguras:

   ```sh
   php artisan incidents:diagnose
   ```

3. Repite la simulación. Quedan dos, pendientes de revisión manual:
   - **#17:** su último log dice `open` y su estado es `blocked`, un paso que no está permitido.
   - **#19:** a su historial le faltan logs intermedios.
4. Abre <http://localhost:8000/incidents/16>. El log reconstruido indica que lo escribió la herramienta y no una persona.

## Estados y transiciones

| Desde | Puede pasar a |
| --- | --- |
| Abierta (`open`) | En revisión |
| En revisión (`in_review`) | Bloqueada, Resuelta |
| Bloqueada (`blocked`) | En revisión, Resuelta |
| Resuelta (`resolved`) | Abierta (reapertura) |

## Ejercicio 5: diagnóstico de inconsistencias

**De dónde salen estas inconsistencias.** La aplicación guarda el estado de la incidencia y su log en una sola transacción: si uno de los dos falla, no se guarda ninguno. Por eso, mientras los cambios pasen por la aplicación, estas inconsistencias no deberían producirse. Aparecen cuando algo se la salta: una corrección a mano en la base de datos, un script, una importación o una versión anterior sin transacción.

`InconsistentDataSeeder` crea 15 incidencias coherentes y cuatro con un problema deliberado. El tercer caso del enunciado, «un log duplicado o incoherente», se simula en sus dos variantes:

| Caso | Ejemplo | Cómo se detecta | Cómo se soluciona |
| --- | --- | --- | --- |
| 1. Resuelta sin log de resolución | #16 | Su estado no coincide con el último log | Se crea el log que falta |
| 2. El estado no coincide con el último log | #17 | Igual que el anterior | Se crea el log que falta si ese paso está permitido. En la #17 no lo está, así que va a revisión manual |
| 3a. Log duplicado | #18 | Hay dos logs idénticos | Se borra la copia |
| 3b. Log incoherente: un salto en el historial | #19 | Un log no empieza en el estado donde terminó el anterior | **No se puede solucionar.** Solo se avisa: no se sabe qué pasos faltan, quién los hizo ni cuándo |

```sh
php artisan incidents:diagnose --dry-run   # solo informa, no escribe nada
php artisan incidents:diagnose             # aplica las reparaciones seguras
```

### Invariantes

El comando comprueba cinco invariantes, es decir, cinco condiciones que siempre deben cumplirse:

1. **I1.** Toda incidencia tiene al menos un log.
2. **I2.** El estado actual de la incidencia es igual al `new_value` de su último log de estado.
3. **I3.** En una incidencia resuelta, ese último log es el de su resolución.
4. **I4.** No hay dos logs idénticos de la misma incidencia.
5. **I5.** Cada log de estado empieza en el estado donde terminó el anterior.

### Consultas

Cada consulta busca lo contrario de una invariante; I2 e I3 comparten la misma. Son las que ejecuta `IncidentConsistencyService`, copiadas literalmente.

#### I1: sin ningún log

```sql
SELECT i.id, i.title
FROM incidents i
LEFT JOIN incident_logs l ON l.incident_id = i.id
WHERE l.id IS NULL
ORDER BY i.id
```

El `LEFT JOIN` conserva todas las incidencias y deja `l.id` a `NULL` en las que no tienen logs. Crear una incidencia siempre escribe uno, así que su ausencia indica que se insertó o se borró algo fuera de la aplicación. Los datos de ejemplo no incluyen ningún caso.

#### I2 e I3: el estado no coincide con el último log (#16 y #17)

```sql
WITH ultimo AS (
    SELECT incident_id,
           new_value,
           created_at,
           ROW_NUMBER() OVER (
               PARTITION BY incident_id
               ORDER BY created_at DESC, id DESC
           ) AS rn
    FROM incident_logs
    WHERE action IN ('created', 'status_changed', 'reopened')
)
SELECT i.id,
       i.title,
       i.status     AS estado_actual,
       i.updated_at AS incidencia_actualizada,
       u.new_value  AS ultimo_log_estado,
       u.created_at AS ultimo_log_fecha,
       TIMESTAMPDIFF(SECOND, u.created_at, i.updated_at) AS desfase_segundos
FROM incidents i
JOIN ultimo u ON u.incident_id = i.id AND u.rn = 1
WHERE NOT (i.status <=> u.new_value)
ORDER BY i.id
```

`ROW_NUMBER()` numera los logs de estado de cada incidencia del más reciente al más antiguo, y la consulta compara el primero con el estado actual. El estado y su log se escriben en la misma transacción, así que siempre deberían coincidir.

Los casos primero y segundo comparten consulta porque son el mismo invariante: el primero es el segundo restringido a estado resuelto. Se reportan por separado porque son dos síntomas distintos para quien opera, pero detectarlos con una sola consulta evita que una misma incidencia aparezca dos veces y resuelve además el caso de la reapertura, en el que existe un log de resolución antiguo que una comprobación por existencia daría por válido.

Tres detalles son deliberados:

- **Se filtra por `action`, no por `new_value IS NOT NULL`.** Si una acción futura guardara otra cosa en esa columna, como el nombre de la persona asignada, una comprobación de nulos lo tomaría por un estado y daría un falso aviso.
- **El desempate `id DESC` es necesario.** Dos logs pueden tener el mismo `created_at`, que solo llega al segundo. Sin el desempate, cualquiera de los dos podría salir como el último y el resultado no sería determinista.
- **Se compara con `<=>` y no con `<>`.** Con `<>`, un log de estado que hubiera perdido su `new_value` no aparecería nunca, porque comparar con `NULL` no da ni verdadero ni falso.

#### I4: logs duplicados (#18)

```sql
SELECT incident_id, action, old_value, new_value, user_name, created_at,
       COUNT(*)          AS veces,
       MIN(id)           AS conservar,
       JSON_ARRAYAGG(id) AS todos_los_ids
FROM incident_logs
GROUP BY incident_id, action, old_value, new_value, user_name, metadata, created_at,
         CAST(action AS BINARY), CAST(old_value AS BINARY),
         CAST(new_value AS BINARY), CAST(user_name AS BINARY)
HAVING COUNT(*) > 1
ORDER BY conservar
```

Agrupa los logs por todos sus campos salvo el `id`, y un grupo con más de una fila contiene copias. `conservar` es el log original, el de menor `id`, y los demás sobran.

**Dos precauciones, porque el resultado se usa para borrar.** Los `CAST(... AS BINARY)` evitan que «Ana» y «ana» cuenten como la misma persona, ya que la columna no distingue mayúsculas ni tildes. Se usa `JSON_ARRAYAGG` porque `GROUP_CONCAT` corta la lista a los 1024 bytes y podría dejar un `id` a medias.

#### I5: salto en el historial (#19)

```sql
WITH sin_copias AS (
    SELECT MIN(id) AS id, incident_id, old_value, new_value, created_at
    FROM incident_logs
    WHERE action IN ('created', 'status_changed', 'reopened')
    GROUP BY incident_id, action, old_value, new_value, user_name, metadata, created_at,
             CAST(action AS BINARY), CAST(old_value AS BINARY),
             CAST(new_value AS BINARY), CAST(user_name AS BINARY)
),
cadena AS (
    SELECT id, incident_id, old_value,
           LAG(new_value) OVER (
               PARTITION BY incident_id
               ORDER BY created_at, id
           ) AS estado_anterior
    FROM sin_copias
)
SELECT incident_id,
       id        AS log_id,
       old_value AS parte_de,
       estado_anterior
FROM cadena
WHERE NOT (old_value <=> estado_anterior)
ORDER BY incident_id, log_id
```

`LAG()` coloca junto a cada log el estado en el que terminó el anterior. Si no coincide con el estado del que parte, falta al menos un paso entre los dos. En la #19, el primer log termina en `open` y el siguiente parte de `blocked`.

Las consultas de I2 e I3 no ven este caso, porque solo miran el último log, y en la #19 ese sí coincide con el estado actual.

La primera parte de la consulta agrupa las copias exactas. Sin ella, un duplicado aparecería también aquí, porque parte del mismo estado que su original.

### Política de corrección

| Inconsistencia | Estrategia | Motivo |
| --- | --- | --- |
| I1: sin logs | Revisión manual | No queda ningún rastro a partir del cual reconstruir lo ocurrido |
| I2 o I3: la incidencia se modificó después de su último log y el paso que falta está permitido | Crear el log que falta | Se conocen el estado de partida y el de llegada |
| I2 o I3: el paso que falta no está permitido | Revisión manual | Sería inventar una transición que el sistema nunca habría aceptado |
| I2 o I3: la incidencia no se modificó después de su último log | Revisión manual | Nada indica que falte un log |
| I2 o I3: el estado o el log contienen un valor que no existe | Revisión manual | El propio valor es la inconsistencia |
| I4: log duplicado | Eliminar la copia | Es idéntica a la que se conserva, así que no se pierde información |
| I5: salto en el historial | Revisión manual | No se sabe cuántos pasos faltan, quién los hizo ni cuándo |

**Por qué se crea el log que falta.** Si la incidencia se modificó después de su último log y la transición está permitida, lo más probable es que falte ese log. No es seguro: el estado también pudo cambiarse por error. Por eso el log se crea marcado como reconstruido, para que cualquiera pueda revisarlo, y el estado de la incidencia no se toca. Este criterio vale mientras la aplicación solo modifique una incidencia al cambiar su estado, como ahora.

La columna «Desfase (s)» del comando muestra los segundos entre el último log y la última modificación de la incidencia. Es una pista para quien revisa, no el único criterio.

**Cómo queda marcado.** El log creado lleva `reconstructed: true` y `source: incidents:diagnose` en `metadata`. Su fecha es la de la reparación, porque la del cambio real se desconoce. El `updated_at` de la incidencia se guarda en `metadata` como pista.

### Lo que no se corrige

El comando **nunca modifica el estado de una incidencia**. Añadir un log marcado no borra nada; cambiar el estado destruiría información sin dejar rastro.

Tampoco reconstruye un paso que la máquina de estados no permite. Es el caso de la #17, que pasó de `open` a `blocked`: ya no sería recuperar un log perdido, sino inventar una transición.

La reconstrucción solo es defendible cuando el hueco está al final de la cadena: ahí se conocen el estado de partida, el de llegada y la ventana temporal en que ocurrió. En un salto intermedio, como el de la #19, no se sabe cuántos pasos se perdieron, en qué orden, quién los hizo ni cuándo. Por eso no se reconstruye: el comando lo notifica para revisión manual y no lo corrige nunca. Un log de auditoría con datos inventados es peor que uno con un hueco visible.

**Reaperturas.** Si una incidencia resuelta se reabre y vuelve a constar como resuelta sin log, el comando la detecta. Si su último log es la reapertura (`open`), va a revisión manual, porque `open → resolved` no está permitido. Si después se registró el paso a revisión, se reconstruye la resolución.

**Alcance del diagnóstico.** Está pensado para errores de mantenimiento, no para manipulaciones malintencionadas. Quien pueda escribir en la base de datos puede alterar una incidencia y sus logs de forma que todo parezca correcto, o borrar el historial completo. Eso no se resuelve con un diagnóstico, sino restringiendo permisos.

### La excepción a la inmutabilidad

Las tres estrategias que plantea el enunciado —crear logs, ajustar estados o marcar para revisión— no cubren el caso del log duplicado, que se resuelve eliminando la fila redundante. Es la única excepción deliberada a la inmutabilidad de la tabla de trazabilidad, y se aplica solo cuando las filas son idénticas en incidencia, acción, valores, usuario, metadatos y fecha. El comando imprime cada fila eliminada individualmente, para que la eliminación quede registrada en la salida.

### SQL para detectar, modelos para corregir

- Las detecciones son SQL directo para que la consulta documentada sea literalmente la que se ejecuta.
- Las correcciones pasan por los modelos para que tengan las mismas protecciones que el resto de la aplicación.

## Diferencias con el enunciado

### El estado se cambia desde la ficha, no desde el listado

- **Qué se pide:** una acción visible en la pantalla principal para cambiar el estado de una incidencia.
- **Qué se ha hecho:** cada incidencia del listado lleva a su ficha, con el botón «Gestionar» en escritorio o pulsando la tarjeta en móvil, y el cambio se hace allí.
- **Por qué:** el listado no muestra la descripción, los comentarios ni el historial de cambios. Por ejemplo, la incidencia #9 aparece como bloqueada y con un comentario, pero hay que abrirla para leer que el técnico no puede venir hasta el lunes. Desde el listado sería fácil darla por resuelta sin saberlo, y ese cambio quedaría firmado en un log que no se edita.
- **Qué se pierde:** cambiar varias incidencias seguidas exige abrir cada una. Se ha preferido una decisión informada a una más rápida.

### Autenticación

**Autenticación mínima de sesión.** El enunciado indica que la autenticación completa no es necesaria. Aun así he implementado un acceso de sesión mínimo, porque la trazabilidad es el núcleo de este ejercicio y un log cuyo actor es un campo de texto editable no garantiza nada: cualquiera puede firmar una acción con el nombre de otra persona. Con sesión, el actor de cada log y de cada comentario se lee del usuario autenticado dentro del servicio, y no puede suministrarse desde la petición.

Queda deliberadamente fuera: registro de usuarios, recuperación y cambio de contraseña, verificación por correo, edición de perfil, roles y permisos. Los usuarios se cargan desde el seeder y sus credenciales figuran en «Usuarios de prueba».

`requester_name` sigue siendo un campo libre: el solicitante es quien reporta la incidencia y no tiene por qué ser el usuario que la gestiona. En cambio, `assigned_to` solo admite el nombre de un usuario existente o quedar sin asignar.

Hay una excepción: los logs que reconstruye `incidents:diagnose` se firman como «Diagnóstico automático», porque el comando se ejecuta en la consola, sin sesión.

## Decisiones técnicas

- **El enum es la única fuente de verdad.** `IncidentStatus` define las transiciones, las etiquetas y los colores. Los `match` no tienen rama `default`, así que un estado nuevo sin tratar falla de forma visible. Las acciones de los logs están en `IncidentLogAction`.
- **Bloqueo de fila.** Dos peticiones simultáneas podrían leer el mismo estado, validarlo ambas y escribir logs contradictorios. `IncidentStatusService` vuelve a leer la incidencia con `lockForUpdate()` y comprueba la transición dentro de la transacción. La segunda petición espera, ve el estado ya cambiado y recibe un error en el formulario.
- **Validación en dos niveles.** El formulario da un error claro en el campo. El servicio repite la comprobación para cualquier código que no pase por el formulario.
- **`status` no admite asignación masiva.** Solo lo escribe el servicio, junto con su log.
- **Logs inmutables.** `incident_logs` no tiene `updated_at` y la aplicación nunca edita ni borra logs. La única excepción deliberada es la eliminación de duplicados exactos en el diagnóstico, que no pierde información y deja constancia en la consola.
- **Blade en lugar de Inertia.** Son dos pantallas con formularios. Blade las resuelve sin una segunda aplicación en el cliente ni compilación.
- **Bootstrap en lugar de Tailwind.** Aporta componentes, rejilla e iconos (Bootstrap Icons) desde un CDN, mientras que Tailwind necesita un paso de compilación para usarse bien en producción. Las versiones están fijadas y llevan hash de integridad. Los estilos propios están en `public/css/app.css`.
- **Sin capa de repositorios.** Solo hay una fuente de datos y Eloquent ya cubre el acceso. Los filtros son *scopes* del modelo.
- **Sin Node.** Se han eliminado `package.json`, `vite.config.js`, `.npmrc`, `resources/css` y `resources/js`, junto con los pasos de npm en `composer.json`.

### Limitaciones conocidas

**Horas en UTC.** Las fechas se guardan y se muestran en UTC, sin indicarlo en pantalla. En la España peninsular son una hora menos en invierno y dos en verano.

Estas tres tienen una solución clara que no se ha implementado a propósito:

- **Sin bloqueo optimista.** Si dos personas actúan una tras otra sobre la misma incidencia, ambos cambios se aplican siempre que las transiciones sean válidas. El historial sigue siendo correcto, pero la segunda persona no sabe que la incidencia cambió desde que la abrió. Se resolvería con una columna de versión o comprobando `updated_at` al enviar el formulario. No se ha hecho porque queda fuera del alcance del ejercicio y no afecta a la integridad de los datos.
- **Logs inmutables solo en la aplicación.** Quien tenga acceso directo a MySQL puede modificar `incident_logs`. El siguiente paso sería un *trigger* que lo impida o un usuario de base de datos con permisos restringidos. No se ha hecho porque el ejercicio no exige que el historial resista el acceso directo por SQL, y complicaría la instalación.
- **Sin paginación.** El listado carga todos los resultados. La solución es `paginate()`, pero el filtro rápido y sus contadores solo conocen las filas presentes en la página: pasarían a filtrar y contar solo esa página. Habría que calcular los contadores en el servidor y convertir el filtro rápido en una consulta. No se ha hecho porque con este volumen no aporta nada.

## Uso de IA

El resumen está en [ai-process/README.md](ai-process/README.md), que es el único archivo que hace falta leer. El resto de esa carpeta son anexos, como las [comprobaciones realizadas](ai-process/05-VERIFICATION.md).
