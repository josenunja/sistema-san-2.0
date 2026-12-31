# Documentación de SAS SAN

## Estado actual

- [Instalación Windows, operación en red local y perfiles de usuario](INSTALACION_ESCRITORIO.md). Punto de partida para la entrega vigente de escritorio.
- [Tablas dinámicas por día, producto y cajero](TABLAS_DINAMICAS_EXCEL.md): ampliación vigente de 23 hojas, 19 tablas estructuradas y tres PivotTables, probadas en la app y Microsoft Excel.

- [Auditoría de Excel profesional, escaneo y lo que falta](AUDITORIA_EXCEL_Y_POS_2026-12-23.md): 19 tablas nativas, filtros, subtotales, prueba en Microsoft Excel y prioridades para operación real.

- [Minimarket de escritorio: productos por peso, almacenes, cobro y Excel de 20 hojas](MINIMARKET_ESCRITORIO.md). Guía de la ampliación comprobada el 22/12/2026.

- [Aplicación Windows de demostración implementada: uso, pruebas y límites](APP_ESCRITORIO.md). Solo conecta a `sas_san_test`; conserva la empresa real.
- [Diseño inicial de escritorio y referencias de las imágenes](PROPUESTA_APP_ESCRITORIO.md).
- [Última aceptación por perfiles y primera instalación](ACEPTACION_PERFILES_2026-12-19.md).
- [Entrega a un nuevo propietario, sin heredar cuentas o claves](ENTREGA_NUEVO_PROPIETARIO.md).

- [Correcciones y repetición de pruebas del 19/12/2026](CORRECCIONES_Y_PRUEBAS_2026-12-19.md).
- [Auditoría inicial del 19/12/2026, anterior a las correcciones](AUDITORIA_2026-12-19.md).
- [Contexto de continuidad](PROJECT_CONTEXT.md), [historial de progreso](PROGRESS.md) y [controles de seguridad](SECURITY.md).
- [Arquitectura](ARCHITECTURE.md), [modelo de datos](DATA_MODEL.md) y [dependencias](DEPENDENCIES.md).

Las revisiones fechadas son evidencia de su fecha. Para decidir qué falta hoy, partir de la auditoría más reciente y de los pendientes explícitos; los resultados antiguos no acreditan versiones, configuración ni auditorías actuales.

## Instalación y operación

- [Instalación de escritorio, usuarios y comprobaciones para la entrega](INSTALACION_ESCRITORIO.md).
- [Operación de minimarket](MINIMARKET_ESCRITORIO.md), [escaneo en caja](ESCANEO_POS.md) y [respaldos y recuperación](GUIA_RESPALDOS_Y_RECUPERACION.md).

## Historial técnico

- [Especificación anterior](ESPECIFICACION_MEJORADA.md), [requisitos originales](REQUISITOS_ORIGINALES.md) y [configuración de entregas anteriores](PENDIENTES_CONFIGURACION.md).
- [Correcciones del 13/12/2026](CORRECCIONES_Y_PRUEBAS_2026-12-13.md), posteriores a la [revisión inicial de esa fecha](REVISION_FUNCIONAL_2026-12-13.md).

El código activo está en `../app/`. `../copias/` conserva entregas históricas y aceptación; `../.runtime/` contiene servicios, evidencias y secretos privados. No se deben distribuir esas carpetas como código fuente ni confundir sus versiones con la aplicación activa.
