# Uso de IA en esta prueba

- **Encargo:** [SPEC.md](SPEC.md) es la especificación inicial y [SPEC_STAGE_2.md](SPEC_STAGE_2.md), las instrucciones para completar las etapas y verificar el resultado.
- **Normas del autor:** [ENGINEERING-STANDARDS.md](ENGINEERING-STANDARDS.md) contiene las generales y [LARAVEL-CONVENTIONS.md](LARAVEL-CONVENTIONS.md), las específicas de Laravel y PHP.

## Herramientas

- Claude Code (extensión de VS Code), con el modelo Claude Opus 5.6.
- [PENDIENTE: indica aquí cualquier otra herramienta que hayas usado.]

## Resumen de los prompts principales

1. **Especificación.** [SPEC.md](SPEC.md) fija el modelo de datos, la máquina de estados, las restricciones técnicas, la lista de archivos y la política de diagnóstico.
2. **Plan previo.** La especificación exigía un plan antes de escribir código. La IA lo presentó junto con seis problemas detectados en el propio encargo.
3. **Aprobación con correcciones.** Se aprobaron las seis propuestas y se pidió leer el nombre de la aplicación con `config('app.name')`, explicar la regla de reapertura y documentar la base de datos de tests.
4. **Ejecución por etapas y verificación.** Se pidió completar las cinco etapas con un commit por cada una, intentar romper la aplicación y auditar la seguridad. Las instrucciones están en [SPEC_STAGE_2.md](SPEC_STAGE_2.md) y el resultado, en [verification.md](verification.md).
5. **Revisión final.** El autor pidió unificar en una clase base la corrección que la IA había repetido en tres archivos, añadir páginas de error en español, documentar tres limitaciones y comprobar los siete puntos del ejercicio 2.
6. **Convenciones de Laravel.** Se pidió activar `preventLazyLoading()` y ajustar las reglas de validación a las convenciones del autor.
7. **Tercera fase.** Se pidió un acceso de sesión mínimo para que el historial identifique a usuarios reales, corregir la vista en móvil a partir de un diagnóstico y mejorar el aspecto.

## Problemas del encargo detectados por la IA

- Los tests estaban configurados para SQLite, pero el entorno solo tenía el controlador de MySQL. Ahora usan `incidencias_testing`.
- `composer.json` seguía llamando a `npm` después de retirar Node.
- `CLAUDE.md` pedía instalar Laravel Boost, en contra de la especificación. No se instaló.
- La especificación no decía qué hacer con una incidencia sin historial. Se deja para revisión manual.
- «Resuelta sin registro de resolución» era ambiguo tras una reapertura. Solo se reconstruye si nunca hubo una resolución registrada.
- Dos peticiones simultáneas podían acabar en un error 500. El controlador lo convierte en un error del formulario.

## Partes generadas con IA

La IA generó el código de la aplicación, las migraciones, las vistas, el JavaScript, los datos de ejemplo, el comando, los tests y la primera versión de la documentación. La especificación y las decisiones de aprobación son del autor.

[PENDIENTE: confirma o corrige esta descripción, incluido cómo se redactó la especificación.]

## Errores encontrados en el resultado de la IA

- **Fechas desplazadas en los datos de ejemplo.** El seeder calculaba cada fecha a partir del reloj simulado de la incidencia anterior y algunas acababan meses atrás. Se detectó al leer la salida del diagnóstico y se corrigió restableciendo el reloj.
- **Etiqueta «Baja» casi invisible.** Era gris claro sobre blanco. Se vio en una captura de pantalla y se añadió un borde.
- **Error 500 al enviar listas en campos de texto.** Se detectó en la verificación final. La primera corrección no funcionó y hubo que hacer una segunda. Los detalles están en [verification.md](verification.md).
- **Tarjetas que no aparecían a 768 px.** La IA usó un límite de 767,98 px y dio la vista por comprobada sin mirar qué diseño salía justo a 768 px. Lo detectó el autor.
- **Ejercicio 2 mal interpretado.** La especificación no lo definía y la IA supuso que trataba de los cambios de estado. El autor aclaró que es la base de datos y el modelo de datos, y se corrigió el README.
- [PENDIENTE: añade los errores que encuentres en tu propia revisión.]

## Cambios y correcciones manuales

[PENDIENTE: enumera lo que hayas cambiado a mano, con el archivo y el motivo.]

## Notas de revisión del autor

[PENDIENTE: qué partes has revisado línea por línea, qué has comprobado tú y qué harías de otra forma.]
