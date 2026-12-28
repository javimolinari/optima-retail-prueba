# Panel operativo de incidencias

Aplicación Laravel para registrar incidencias, moverlas por un ciclo de estados controlado y consultar quién cambió qué y cuándo. Incluye un comando que detecta incoherencias entre las incidencias y su historial.

## Requisitos

- PHP 8.4 con la extensión `pdo_mysql`
- Composer 2.x
- MySQL 8.x

No hace falta Node ni ningún paso de compilación. Bootstrap se carga desde un CDN, así que el navegador necesita conexión a internet.

## Instalación

1. Crea las dos bases de datos. La segunda solo la usan los tests, que la vacían en cada ejecución:

   ```sql
   CREATE DATABASE incidencias CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE incidencias_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Instala las dependencias y crea la configuración, desde la raíz del proyecto:

   ```sh
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. Ajusta `DB_HOST`, `DB_PORT`, `DB_USERNAME` y `DB_PASSWORD` en `.env`. El usuario debe tener permisos sobre ambas bases de datos.

4. Crea las tablas y carga los datos de ejemplo:

   ```sh
   php artisan migrate:fresh --seed
   ```

   `migrate:fresh` borra todas las tablas de `incidencias` antes de crearlas.

5. Arranca la aplicación, abre <http://localhost:8000> e inicia sesión con uno de los usuarios de prueba:

   ```sh
   php artisan serve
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

Usan MySQL y la base de datos `incidencias_testing` (definida en `phpunit.xml`), con las mismas credenciales de `.env`. No tocan los datos de `incidencias`.

## Cómo probarlo

Los pasos suponen datos recién cargados con `php artisan migrate:fresh --seed` y el servidor en marcha. Conviene seguirlos en orden.

Primero abre <http://localhost:8000/incidents>. Como no has iniciado sesión, se abre el formulario de acceso. Entra como `lucia.ferrer@example.com` y volverás al listado.

### Ejercicio 1: interfaz

1. Abre <http://localhost:8000/incidents>. Verás los contadores por estado, el buscador y 18 incidencias.
2. Abre las herramientas de desarrollo del navegador y elige un ancho de 768 px o menos. Cada fila de la tabla pasa a ser una tarjeta.
3. Pulsa **Nueva incidencia** y después **Crear incidencia** sin rellenar nada. Aparece un error en cada campo obligatorio.
4. Rellena título, prioridad y solicitante, y créala. Se abre la ficha #19, con «Incidencia creada» en el historial, a nombre de Lucía Ferrer.
5. Añade un comentario. También queda firmado por Lucía Ferrer, sin pedir ningún nombre.

### Ejercicio 2: base de datos y modelo de datos

1. Consulta las columnas, los índices y las claves foráneas creadas por las migraciones:

   ```sh
   php artisan db:table incidents
   php artisan db:table incident_logs
   php artisan db:table incident_comments
   ```

2. Abre <http://localhost:8000/incidents/15>, que está abierta. En **Nuevo estado** solo se ofrece «En revisión», porque no se puede resolver sin revisarla antes.
3. Elígelo y confirma en la ventana. Cambia el estado y aparece una entrada nueva en el historial, escrita en la misma transacción.
4. Elige «Resuelta» y confirma. Después elige «Abierta (reabrir)» y confirma. El último cambio queda registrado como «Reapertura», no como «Cambio de estado».

### Ejercicio 3: filtros en el servidor

1. En <http://localhost:8000/incidents>, elige la prioridad **Crítica** y pulsa **Buscar**. La URL incluye `priority=critical` y quedan 3 incidencias.
2. Abre <http://localhost:8000/incidents?q=50%25>. Solo aparece la incidencia #5: el símbolo `%` se busca como texto, no como comodín.

### Ejercicio 4: JavaScript

1. En <http://localhost:8000/incidents>, pulsa **Bloqueada** en «Filtro rápido sobre estos resultados». La lista cambia sin recargar y los contadores pasan a mostrar «2 de 2» y «0 de N».
2. Abre <http://localhost:8000/incidents/7> y elige «Bloqueada» en **Nuevo estado**. Se abre una ventana de confirmación. Si cancelas, no cambia nada y el selector vuelve al estado actual.

### Ejercicio 5: diagnóstico

1. Ejecuta la simulación, que no escribe nada:

   ```sh
   php artisan incidents:diagnose --dry-run
   ```

   Muestra tres hallazgos: #16, #17 y #18.
2. Aplica las reparaciones seguras:

   ```sh
   php artisan incidents:diagnose
   ```

3. Repite la simulación. Solo queda la #17, pendiente de revisión manual.
4. Abre <http://localhost:8000/incidents/16>. El registro reconstruido indica que lo escribió la herramienta y no una persona.

## Estados y transiciones

| Desde | Puede pasar a |
| --- | --- |
| Abierta (`open`) | En revisión |
| En revisión (`in_review`) | Bloqueada, Resuelta |
| Bloqueada (`blocked`) | En revisión, Resuelta |
| Resuelta (`resolved`) | Abierta (reapertura) |

## Ejercicio 5: diagnóstico de incoherencias

`InconsistentDataSeeder` crea 15 incidencias coherentes y tres con un problema deliberado: #16, #17 y #18. `incidents:diagnose` las busca comprobando cuatro invariantes, es decir, cuatro condiciones que siempre deben cumplirse.

### Invariantes

1. **I1.** Toda incidencia tiene al menos un registro.
2. **I2.** El estado actual de la incidencia es igual al `new_value` de su último registro con estado.
3. **I3.** Una incidencia resuelta tiene un registro de su resolución.
4. **I4.** No hay dos registros idénticos de la misma incidencia.

### Consultas

Cada consulta busca lo contrario de una invariante. Son las que ejecuta `IncidentConsistencyService`, copiadas literalmente.

Una misma incidencia puede incumplir dos invariantes a la vez. Para informar de ella una sola vez, I3 excluye lo que ya detecta I1, e I2 excluye lo que ya detecta I3.

#### I1: sin ningún registro

```sql
SELECT i.id, i.title
FROM incidents i
LEFT JOIN incident_logs l ON l.incident_id = i.id
WHERE l.id IS NULL
ORDER BY i.id
```

El `LEFT JOIN` conserva todas las incidencias y deja `l.id` a `NULL` en las que no tienen registros. Crear una incidencia siempre escribe uno, así que su ausencia indica que se insertó o se borró algo fuera de la aplicación. Los datos de ejemplo no incluyen ningún caso.

#### I2: estado distinto del último registro (#17)

```sql
WITH ranked AS (
    SELECT incident_id,
           new_value,
           ROW_NUMBER() OVER (
               PARTITION BY incident_id
               ORDER BY created_at DESC, id DESC
           ) AS rn
    FROM incident_logs
    WHERE new_value IS NOT NULL
)
SELECT i.id, i.status AS estado_actual, r.new_value AS ultimo_log
FROM incidents i
JOIN ranked r ON r.incident_id = i.id AND r.rn = 1
WHERE i.status <> r.new_value
  AND (
      i.status <> 'resolved'
      OR EXISTS (
          SELECT 1
          FROM incident_logs l
          WHERE l.incident_id = i.id AND l.new_value = 'resolved'
      )
  )
ORDER BY i.id
```

`ROW_NUMBER()` numera los registros de cada incidencia del más reciente al más antiguo, y la consulta compara el primero con el estado actual. El estado y su registro se escriben en la misma transacción, así que si difieren, uno de los dos se modificó por otra vía.

**El desempate `id DESC` es necesario.** Dos registros pueden tener el mismo `created_at`, que solo llega al segundo. Sin el desempate, cualquiera de los dos podría salir como el último y el resultado no sería determinista.

#### I3: resuelta sin registro de resolución (#16)

```sql
SELECT i.id, i.title
FROM incidents i
LEFT JOIN incident_logs l
       ON l.incident_id = i.id
      AND l.new_value = 'resolved'
WHERE i.status = 'resolved'
  AND l.id IS NULL
  AND EXISTS (SELECT 1 FROM incident_logs x WHERE x.incident_id = i.id)
ORDER BY i.id
```

El `LEFT JOIN` busca solo registros de resolución y `l.id IS NULL` se queda con las incidencias que no tienen ninguno. Toda resolución normal escribe ese registro, así que si falta, el estado se cambió por otra vía.

**La condición sobre `new_value` debe estar en el `ON`, no en el `WHERE`.** En el `WHERE` descartaría las filas con `NULL` que genera el `LEFT JOIN`. La consulta equivaldría a un `INNER JOIN` y no devolvería nada, sin dar ningún error.

#### I4: registros duplicados (#18)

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

Agrupa los registros por todos sus campos salvo el `id`, y un grupo con más de una fila contiene copias. `conservar` es el registro original, el de menor `id`, y los demás sobran.

**Dos precauciones, porque el resultado se usa para borrar.** Los `CAST(... AS BINARY)` evitan que «Ana» y «ana» cuenten como la misma persona, ya que la columna no distingue mayúsculas ni tildes. Se usa `JSON_ARRAYAGG` porque `GROUP_CONCAT` corta la lista a los 1024 bytes y podría dejar un `id` a medias.

### Política de corrección

| Incoherencia | Estrategia | Motivo |
| --- | --- | --- |
| I1: sin registros | Revisión manual | No queda ningún rastro a partir del cual reconstruir lo ocurrido |
| I2: estado distinto del último registro | Revisión manual | No se sabe cuál de los dos datos es el erróneo |
| I3: resuelta sin registro, y su último estado permite pasar a `resolved` | Crear el registro que falta | Solo falta un paso y se sabe cuál es |
| I3: resuelta sin registro, y su último estado no lo permite | Revisión manual | Falta más de un paso y habría que inventarlos |
| I4: registro duplicado | Eliminar la copia | Es idéntica a la que se conserva, así que no se pierde información |

El registro que se crea para I3 lleva `reconstructed: true` y `source: incidents:diagnose` en `metadata`. Su fecha es la de la reparación, porque la de la resolución real se desconoce. El `updated_at` de la incidencia se guarda en `metadata` como pista.

Si una incidencia se resolvió, se reabrió y vuelve a constar como resuelta sin un segundo registro, no incumple I3 sino I2, y va a revisión manual.

### Lo que no se corrige

Cuando el estado no coincide con el último registro, el comando avisa y no cambia nada. Corregirlo en cualquiera de los dos sentidos supondría decidir cuál de los dos datos miente, y nada en los datos respalda esa elección. Además, una corrección equivocada ocultaría el error real.

### La excepción a la inmutabilidad

Las tres estrategias que plantea el enunciado —crear logs, ajustar estados o marcar para revisión— no cubren el caso del log duplicado, que se resuelve eliminando la fila redundante. Es la única excepción deliberada a la inmutabilidad de la tabla de trazabilidad, y se aplica solo cuando las filas son idénticas en incidencia, acción, valores, usuario, metadatos y fecha. El comando imprime cada fila eliminada individualmente, para que la eliminación quede registrada en la salida.

### SQL para detectar, modelos para corregir

Las detecciones son SQL directo, para que lo documentado aquí sea lo que se ejecuta; las correcciones pasan por los modelos de Eloquent, para que tengan las mismas protecciones que el resto de la aplicación.

## Decisiones técnicas

- **El enum es la única fuente de verdad.** `IncidentStatus` define las transiciones, las etiquetas y los colores. Los `match` no tienen rama `default`, así que un estado nuevo sin tratar falla de forma visible.
- **Bloqueo de fila.** Dos peticiones simultáneas podrían leer el mismo estado, validarlo ambas y escribir registros contradictorios. `IncidentStatusService` vuelve a leer la incidencia con `lockForUpdate()` y comprueba la transición dentro de la transacción. La segunda petición espera, ve el estado ya cambiado y recibe un error en el formulario.
- **Validación en dos niveles.** El formulario da un error claro en el campo. El servicio repite la comprobación para cualquier código que no pase por el formulario.
- **`status` no admite asignación masiva.** Solo lo escribe el servicio, junto con su registro.
- **Registros inmutables.** `incident_logs` no tiene `updated_at` y la aplicación nunca edita ni borra registros. La única excepción deliberada es la eliminación de duplicados exactos en el diagnóstico, que no pierde información y deja constancia en la consola.
- **Blade en lugar de Inertia.** Son dos pantallas con formularios. Blade las resuelve sin una segunda aplicación en el cliente ni compilación.
- **Bootstrap en lugar de Tailwind.** Aporta componentes, rejilla e iconos (Bootstrap Icons) desde un CDN, mientras que Tailwind necesita un paso de compilación para usarse bien en producción. Las versiones están fijadas y llevan hash de integridad. Los estilos propios están en `public/css/app.css`.
- **Sin capa de repositorios.** Solo hay una fuente de datos y Eloquent ya cubre el acceso. Los filtros son *scopes* del modelo.
- **Sin Node.** Se han eliminado `package.json`, `vite.config.js`, `.npmrc`, `resources/css` y `resources/js`, junto con los pasos de npm en `composer.json`.

### Autenticación

**Autenticación mínima de sesión.** El enunciado indica que la autenticación completa no es necesaria. Aun así he implementado un acceso de sesión mínimo, porque la trazabilidad es el núcleo de este ejercicio y un registro cuyo actor es un campo de texto editable no garantiza nada: cualquiera puede firmar una acción con el nombre de otra persona. Con sesión, el actor de cada log y de cada comentario se lee del usuario autenticado dentro del servicio, y no puede suministrarse desde la petición.

Queda deliberadamente fuera: registro de usuarios, recuperación y cambio de contraseña, verificación por correo, edición de perfil, roles y permisos. Los usuarios se cargan desde el seeder y sus credenciales figuran en «Usuarios de prueba».

`requester_name` sigue siendo un campo libre: el solicitante es quien reporta la incidencia y no tiene por qué ser el usuario que la gestiona.

Hay una excepción: los registros que reconstruye `incidents:diagnose` se firman como «Diagnóstico automático», porque el comando se ejecuta en la consola, sin sesión.

### Limitaciones conocidas

Estas tres tienen una solución clara que no se ha implementado a propósito:

- **Sin bloqueo optimista.** Si dos personas actúan una tras otra sobre la misma incidencia, ambos cambios se aplican siempre que las transiciones sean válidas. El historial sigue siendo correcto, pero la segunda persona no sabe que la incidencia cambió desde que la abrió. Se resolvería con una columna de versión o comprobando `updated_at` al enviar el formulario. No se ha hecho porque queda fuera del alcance del ejercicio y no afecta a la integridad de los datos.
- **Registros inmutables solo en la aplicación.** Quien tenga acceso directo a MySQL puede modificar `incident_logs`. El siguiente paso sería un *trigger* que lo impida o un usuario de base de datos con permisos restringidos. No se ha hecho porque el ejercicio no exige que el historial resista el acceso directo por SQL, y complicaría la instalación.
- **Sin paginación.** El listado carga todos los resultados. La solución es `paginate()`, pero el filtro rápido y sus contadores solo conocen las filas presentes en la página: pasarían a filtrar y contar solo esa página. Habría que calcular los contadores en el servidor y convertir el filtro rápido en una consulta. No se ha hecho porque con este volumen no aporta nada.

## Uso de IA

El proceso está documentado en [ai-process/README.md](ai-process/README.md) y las comprobaciones realizadas, en [ai-process/verification.md](ai-process/verification.md).
