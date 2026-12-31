# Configuración y aceptación pendientes

Para la entrega vigente de escritorio utiliza las [comprobaciones de instalación Windows](INSTALACION_ESCRITORIO.md). Esta revisión conserva el alcance y los pendientes registrados para instalaciones anteriores.

Actualizado el 19/12/2026 después de la auditoría y su corrección. Este documento ordena las tareas que necesitan datos, dispositivos o infraestructura reales. No se deben marcar como terminadas por haber pasado una prueba con datos sintéticos.

La revisión posterior por perfiles está en [ACEPTACION_PERFILES_2026-12-19.md](ACEPTACION_PERFILES_2026-12-19.md). El titular indicado ya tiene administración/propiedad/correo verificado y conserva su contraseña; debe completar personalmente MFA. Los accesos adicionales para probar caja, almacén, catálogo y compradores están en la demostración aislada, no son empleados/clientes reales. La entrega inicia sin esas cuentas y permite el alta del nuevo propietario, comprobada desde cero.

## Instalación local

| Prioridad | Tarea | Responsable / evidencia para cerrar |
|---|---|---|
| Alta | Activar MFA de las dos cuentas locales | Cada titular desde Seguridad; comprobar acceso y custodiar sus códigos de recuperación. No desactivar el control ni crear claves universales. |
| Alta | Elegir un destino de respaldo fuera del equipo | Propietario/operador: disco físicamente separado o almacenamiento contratado, permisos y custodia independiente de `backup.key`. |
| Alta | Programar y comprobar el respaldo | Operador: usar `programar-respaldo.ps1` una vez elegido el destino, revisar tarea/estado y recuperar en una base nueva desde esa copia. Aún no hay tarea `SAS_SAN*` acreditada. |
| Alta | Verificar operación diaria | Operador: iniciar instalación principal, comprobar web, worker y scheduler. `iniciar.ps1` puede aplicar migraciones; no ejecutarlo como diagnóstico de solo lectura. |
| Normal | Revisar configuración comercial | Propietario: identidad, contacto, horarios, tarifas/zonas/franjas, instrucciones de pago manual y límites. Las pruebas no aceptan automáticamente sus datos reales. |
| Normal | Cargar y conciliar datos iniciales | Propietario: productos, variantes, stock/costos, almacenes y equipo; contrastar saldos y permisos. |
| Normal | Aceptar dispositivos y periféricos | Propietario/operador: impresora, lector y equipos reales, incluyendo operación offline y recuperación de pendientes. |
| Antes de entregar | Identificar la revisión y el paquete vigente | Operador: usar una entrega nueva con lockfiles corregidos, checksum y prueba de instalación; conservar los paquetes antiguos como historial. |

La tarea de respaldo incluida necesita equipo encendido, usuario con sesión iniciada y destino disponible. No hay garantía de ejecución por crear la tarea. Las dos restauraciones de laboratorio no sustituyen recuperar desde el destino externo elegido.

La entrega limpia corregida está en `copias/entrega-local-seguridad-20261219` de la carpeta de trabajo, separada de la instalación sintética de aceptación. El informe de correcciones registra su alcance; aún debe aceptarse en el equipo del cliente. No reemplazar una instalación existente copiando configuraciones de ese paquete.

## Solo si se decide publicar o conectar servicios

| Apartado | Requisitos de cierre |
|---|---|
| Infraestructura | Servidor contratado, DNS/propiedad de dominio, TLS, proxy/hosts, firewall, PostgreSQL privado y servicios supervisados. |
| Secretos y configuración | Entorno `production`, debug desactivado, cookies seguras y secretos distintos por rol. La instalación local conserva sus claves para no interrumpir el acceso. |
| Correo | Proveedor y remitente verificados; probar invitaciones, verificación y recuperación en staging. El mailer actual continúa en log/array según entorno. |
| Recuperación y observabilidad | Copias fuera del host, restauración comprobada, responsable, alertas y objetivos medidos de recuperación. |
| Imágenes y CI | Construir/escanear imágenes nuevas y ejecutar CI remoto para la revisión concreta. Los resultados locales no sustituyen esos jobs. |
| Capacidad y calidad | Carga con datos representativos, revisión sistemática de accesibilidad y matriz de navegadores/dispositivos. |
| Emisión fiscal | Contratar proveedor y validar sandbox/credenciales antes de emisión real. Se mantienen documentos internos y proveedor desactivado. |
| Pagos/WhatsApp automáticos | Elegir proveedor y desarrollar/validar integración si se necesitan. Hoy son cobros revisados manualmente y enlaces de WhatsApp. |

No se activaron servicios de esta tabla ni se inventaron datos de configuración. Las suscripciones automáticas, CRM avanzado, recetas/taller y permisos por sucursal son desarrollo adicional si se contratan, no campos que puedan completarse con valores ficticios.

## Orden técnico

La definición de CI es únicamente `.github/workflows/tests.yml` de la raíz. El duplicado del starter se retiró. La carpeta activa conserva su Git heredado dentro de `app/`; la copia de publicación sigue en `.runtime/publicacion-github`. No publicar desde el remoto del starter ni mezclar configuraciones privadas al consolidar una futura copia Git de trabajo. Esta corrección no migra los repositorios ni publica cambios.

La división gradual de páginas Vue grandes y del controlador de operaciones permanece como mejora de mantenimiento. No se hizo una reescritura de esos módulos durante la corrección de seguridad.
