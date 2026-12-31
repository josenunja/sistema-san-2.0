# Conexiones externas

Estado revisado el 19/12/2026. La aplicación principal usa PostgreSQL nativo portátil en loopback; Docker es una modalidad alternativa con datos propios. No se activaron servicios reales durante la auditoría.

| Servicio | Estado y configuración que falta |
|---|---|
| Correo | `MAIL_MAILER=log` local. Configurar proveedor, remitente y credenciales, y comprobar invitación, verificación y recuperación en staging antes de usar correo real. |
| Pagos | Efectivo y revisión manual de constancias Yape/BCP implementados. Cada tienda debe definir sus instrucciones; no hay conciliación bancaria automática ni pasarela/webhooks activados. |
| WhatsApp | Enlaces click-to-chat implementados. El comprador decide abrir/enviar; no hay WhatsApp API ni envío automático. |
| SUNAT | Contrato de proveedor desactivado y documentos internos por defecto. Falta contratar proveedor, configurar sandbox/credenciales y validar emisión real antes de ofrecerla. |
| Hosting, dominio y TLS | Archivos de despliegue disponibles. Falta entorno contratado y validación de DNS, propiedad de dominio, certificados, proxy, cookies seguras y operación supervisada. |
| Respaldo externo | Respaldo local y recuperación aislada probados. Falta destino físicamente separado, custodia de clave, programación y recuperación desde ese destino. No se acreditó S3, PITR ni WAL remoto. |
| Observabilidad | Logs y auditoría locales. Faltan monitorización externa, alertas operativas y seguimiento de disponibilidad/capacidad. |

El diagnóstico no encontró tareas Windows con nombre `SAS_SAN*`. Esto no descarta un mecanismo externo con otro nombre; no se acreditó ninguno en esta revisión. La elección del destino y la programación deben quedar registradas con evidencia.

Antes de habilitar una conexión: registrar responsable, secretos fuera del código, pruebas de sandbox, reversión y autorización de publicación. Las instrucciones de configuración no equivalen a un servicio ya contratado ni validado.
