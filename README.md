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

## Diagnóstico de incoherencias

`InconsistentDataSeeder` crea 15 incidencias coherentes y tres con un problema deliberado. Las consultas siguientes son equivalentes a las de `IncidentConsistencyService`.

### 1. Resuelta sin registro de resolución (#16)

```sql
SELECT i.id
FROM incidents i
WHERE i.status = 'resolved'
  AND EXISTS (SELECT 1 FROM incident_logs l WHERE l.incident_id = i.id)
  AND NOT EXISTS (SELECT 1 FROM incident_logs l WHERE l.incident_id = i.id AND l.new_value = 'resolved');
```

**Por qué la encuentra:** toda resolución normal escribe un registro con `new_value = 'resolved'`. Si la incidencia está resuelta y ese registro no existe, el estado se cambió por otra vía.

**Qué se hace:** se reconstruye el registro si el último estado registrado permite pasar a `resolved`. Si no lo permite, falta más de un paso y se deja para revisión manual. El registro reconstruido:

- lleva `reconstructed: true` y `source: incidents:diagnose` en `metadata`;
- tiene la fecha de la reparación, porque la de la resolución real se desconoce. El `updated_at` de la incidencia se guarda en `metadata` como pista.

**Regla para las reaperturas:** solo se reconstruye una incidencia resuelta que **nunca** ha tenido un registro de resolución. Si ya se resolvió antes, se reabrió y vuelve a constar como resuelta sin registro, va siempre a revisión manual como estado distinto del último registro.

### 2. Estado distinto del último registro (#17)

```sql
SELECT i.id, i.status, l.new_value
FROM incidents i
JOIN incident_logs l ON l.id = (
    SELECT id FROM incident_logs
    WHERE incident_id = i.id
    ORDER BY created_at DESC, id DESC
    LIMIT 1
)
WHERE NOT (l.new_value <=> i.status);
```

**Por qué la encuentra:** el estado y su registro se escriben en la misma transacción, así que el último `new_value` debe coincidir siempre con el estado actual. `<=>` compara también los valores nulos.

Esta consulta devuelve además la #16. El servicio excluye los casos del apartado anterior para informar de cada incidencia una sola vez.

**No se corrige automáticamente:** no hay información suficiente para saber si el dato erróneo es el estado o el registro. Elegir uno podría ocultar el error real.

### 3. Registro duplicado (#18)

```sql
SELECT dup.id, dup.incident_id
FROM incident_logs dup
WHERE EXISTS (
    SELECT 1 FROM incident_logs o
    WHERE o.incident_id = dup.incident_id
      AND o.id < dup.id
      AND o.created_at = dup.created_at
      AND CAST(o.action AS BINARY) = CAST(dup.action AS BINARY)
      AND CAST(o.old_value AS BINARY) <=> CAST(dup.old_value AS BINARY)
      AND CAST(o.new_value AS BINARY) <=> CAST(dup.new_value AS BINARY)
      AND CAST(o.user_name AS BINARY) = CAST(dup.user_name AS BINARY)
      AND o.metadata <=> dup.metadata
);
```

**Por qué la encuentra:** busca registros con otro anterior idéntico en todos los campos y devuelve solo los sobrantes. La comparación binaria evita que «Ana» y «ana» cuenten como la misma persona.

**Qué se hace:** se elimina la copia y se imprime cada fila borrada con su incidencia, identificador, acción y fecha.

### Sin historial

Una incidencia sin ningún registro también es una anomalía, porque la creación siempre escribe uno. El comando la detecta y la deja para revisión manual. Los datos de ejemplo no incluyen ninguna.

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
