# Uso de IA en esta prueba

**Basta con leer este archivo.** Resume las herramientas, los prompts, lo que generó la IA, los errores encontrados y los cambios manuales. Los demás documentos son anexos para quien quiera ver el detalle, numerados en el orden en que se usan:

| N.º | Documento | Contenido |
| --- | --- | --- |
| 00 | [Normas de ingeniería](00-ENGINEERING-STANDARDS.md) | Reglas generales del autor |
| 01 | [Convenciones de Laravel](01-LARAVEL-CONVENTIONS.md) | Reglas específicas de Laravel y PHP |
| 02 | [Encargo inicial](02-SPEC-INITIAL-BUILD.md) | Especificación original y cambios al aprobar el plan |
| 03 | [Verificación y cambios posteriores](03-SPEC-VERIFICATION-AND-CHANGES.md) | Segunda especificación y todo lo pedido después |
| 04 | [Revisión previa a la entrega](04-PRE-DELIVERY-CHECK.md) | Lista de comprobaciones finales |
| 05 | [Verificación](05-VERIFICATION.md) | Qué se comprobó y con qué resultado |

## Herramientas

- Claude Code (extensión de VS Code), con el modelo Claude Opus 5.6.

## Resumen de los prompts principales

1. **Especificación.** [02-SPEC-INITIAL-BUILD.md](02-SPEC-INITIAL-BUILD.md) fija el modelo de datos, la máquina de estados, las restricciones técnicas, la lista de archivos y la política de diagnóstico.
2. **Plan previo.** La especificación exigía un plan antes de escribir código. La IA lo presentó junto con seis problemas detectados en el propio encargo.
3. **Aprobación con correcciones.** Se aprobaron las seis propuestas y se pidió leer el nombre de la aplicación con `config('app.name')`, explicar la regla de reapertura y documentar la base de datos de tests.
4. **Ejecución por etapas y verificación.** Se pidió completar las cinco etapas con un commit por cada una, intentar romper la aplicación y auditar la seguridad. Las instrucciones están en [03-SPEC-VERIFICATION-AND-CHANGES.md](03-SPEC-VERIFICATION-AND-CHANGES.md) y el resultado, en [05-VERIFICATION.md](05-VERIFICATION.md).
5. **Revisión final.** El autor pidió unificar en una clase base la corrección que la IA había repetido en tres archivos, añadir páginas de error en español, documentar tres limitaciones y comprobar los siete puntos del ejercicio 2.
6. **Convenciones de Laravel.** Se pidió activar `preventLazyLoading()` y ajustar las reglas de validación a las convenciones del autor.
7. **Tercera fase.** Se pidió un acceso de sesión mínimo para que el historial identifique a usuarios reales, corregir la vista en móvil a partir de un diagnóstico y mejorar el aspecto.
8. **Diagnóstico en SQL.** Se pidió reescribir las detecciones en SQL directo y, después, corregir su lógica para comparar el estado solo con el último registro.
9. **Cambios de interfaz.** En varios mensajes se pidió agrupar los paneles, cambiar el estado desde un modal, navegar entre incidencias en móvil, asignar solo a usuarios existentes y rediseñar las tarjetas.
10. **Contraste con el enunciado.** Se pidió comparar el proyecto con el texto completo de la prueba y debatir cada diferencia antes de cambiar nada. El autor decidió mantener el cambio de estado en la ficha y explicar el motivo.

## Problemas del encargo detectados por la IA

- Los tests estaban configurados para SQLite, pero el entorno solo tenía el controlador de MySQL. Ahora usan `incidencias_testing`.
- `composer.json` seguía llamando a `npm` después de retirar Node.
- `CLAUDE.md` pedía instalar Laravel Boost, en contra de la especificación. No se instaló.
- La especificación no decía qué hacer con una incidencia sin historial. Se deja para revisión manual.
- «Resuelta sin registro de resolución» era ambiguo tras una reapertura. Al principio solo se reconstruía si nunca hubo una resolución registrada; ahora se compara con el último registro.
- Dos peticiones simultáneas podían acabar en un error 500. El controlador lo convierte en un error del formulario.

## Partes generadas con IA

La IA generó el código de la aplicación, las migraciones, las vistas, los datos de ejemplo, el comando, los tests y la primera versión de la documentación, siguiendo las especificaciones incluidas en la carpeta `ai-process`. La especificación y las decisiones de aprobación son del autor.

## Errores encontrados en el resultado de la IA

- **Fechas desplazadas en los datos de ejemplo.** El seeder calculaba cada fecha a partir del reloj simulado de la incidencia anterior y algunas acababan meses atrás. Se detectó al leer la salida del diagnóstico y se corrigió restableciendo el reloj.
- **Etiqueta «Baja» casi invisible.** Era gris claro sobre blanco. Se vio en una captura de pantalla y se añadió un borde.
- **Error 500 al enviar listas en campos de texto.** Se detectó en la verificación final. La primera corrección no funcionó y hubo que hacer una segunda. Los detalles están en [05-VERIFICATION.md](05-VERIFICATION.md).
- **Tarjetas que no aparecían a 768 px.** La IA usó un límite de 767,98 px y dio la vista por comprobada sin mirar qué diseño salía justo a 768 px. Lo detectó el autor.
- **El diseño no tenía la estructura deseada.** La especificación inicial no lo definía y la IA generó diseños con los pesos visuales mal distribuidos, pocos contenedores visiblemente separados y componentes que no se adaptaban a la versión móvil. Gran parte del diseño se modificó en iteraciones posteriores, junto con pruebas manuales.

## Cambios y correcciones manuales

Las correcciones manuales que hice en distintas iteraciones con el modelo de IA fueron, sobre todo, en el diseño y la interacción de la aplicación. Después de planear, diseñar y ejecutar los cuatro primeros SPEC de la carpeta `ai-process`, probé manualmente el diseño y la experiencia de usuario. Esas iteraciones se hicieron directamente en el chat con el modelo, sin SPEC. Para proyectos más grandes, una vez conseguido el diseño deseado, generaría SPEC de diseño a partir de los detalles obtenidos, para replicarlos en otros módulos de la misma aplicación.

## Notas de revisión del autor

Lo que revisé línea por línea fue la construcción de la base de datos: el nombre de cada tabla, las columnas, los índices y las claves foráneas, para confirmar que se ajustaba a lo solicitado.

## Oportunidades de mejora para futuras implementaciones

- **Especificar el diseño desde el comienzo.** Un SPEC de diseño, con la estructura y el comportamiento en móvil definidos de forma explícita, habría mejorado los primeros resultados y reducido las correcciones posteriores.
- **Definir antes las reglas del diagnóstico.** Concretar con ejemplos qué es una inconsistencia y con qué log se compara el estado habría evitado corregir la lógica después de reescribirla en SQL.
- **Indicar la base de datos de los tests.** La especificación fijaba MySQL para la aplicación, pero no para los tests, que Laravel configura por defecto con SQLite.
