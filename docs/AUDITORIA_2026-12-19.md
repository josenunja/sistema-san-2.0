# Auditoría técnica y funcional local — 19/12/2026

**Revisión inicial conservada como evidencia histórica.** El usuario autorizó después su corrección. Para el estado vigente consultar [CORRECCIONES_Y_PRUEBAS_2026-12-19.md](CORRECCIONES_Y_PRUEBAS_2026-12-19.md): los 36 avisos se resolvieron y la batería se repitió. Los hallazgos y cifras siguientes describen el estado anterior, no pendientes que deban darse por abiertos automáticamente.

## Dictamen

La aplicación activa tiene una estructura reconocible de Laravel/Vue/PostgreSQL y sus pruebas ejecutadas aprobaron. Hay cobertura relevante de comercio, aislamiento por empresa, permisos, concurrencia, MFA y operación offline. **No corresponde declararla completamente configurada ni lista para publicación pública:** la consulta actual de Composer detecta avisos de seguridad y siguen pendientes configuración de cuentas, operación de respaldos y validación de infraestructura.

Esta es una revisión técnica local con evidencia reproducible, no una certificación independiente, una evaluación ASVS completa ni una garantía de ausencia de defectos. No se asigna un porcentaje de terminación sin una matriz completa de requisitos aceptados.

## Alcance y conservación de datos

- Se revisaron instrucciones de continuidad, documentación, estructura, rutas, controladores, servicios, migraciones, permisos, configuración, scripts de operación, workflows y pruebas de `app/`.
- Las pruebas de negocio y navegador usaron exclusivamente PostgreSQL `sas_san_test` como `sas_runtime`. No se utilizó SQLite, no se recreó el esquema ni se ejecutaron migraciones.
- La instalación principal `sas_san` se consultó en lectura. Se compararon conteos y huellas de las 52 tablas: coincidieron entre la referencia y el cierre. La referencia se tomó después de la primera batería PHP y antes de las pruebas de navegador/restauración; no es una captura anterior a la primera prueba.
- No se borraron datos comerciales ni se cambiaron cuentas, contraseñas, MFA, APP_KEY o configuración privada principal. No se publicaron cambios ni se activaron integraciones reales.
- Se crearon datos sintéticos y dos bases nuevas de restauración. Se conservaron respaldos y bases recuperadas. El servidor temporal de aceptación del puerto 8101 se cerró, incluido su proceso intermediario; se conservó el servidor previamente existente en 8002.
- Las carpetas `copias/` se inspeccionaron como entregas históricas; no se ejecutó una batería independiente en cada copia. Tampoco se trataron respaldos, binarios y archivos privados de `.runtime/` como código de aplicación.

## Resultados ejecutados

| Comprobación | Resultado actual |
|---|---|
| `verificar.ps1`, batería PHP completa | 160 casos: **158 aprobados, 2 omitidos**, 1.477 aserciones; cero fallos. |
| Concurrencia con procesos independientes | Cinco escenarios aprobados: última unidad, cupón, pago, devolución y offline; un efecto comercial por operación. |
| Guardas del ejecutor | Tres rechazos esperados aprobados: base principal, rol owner y entorno incorrecto, antes de ejecutar las pruebas. |
| Playwright / Microsoft Edge | **6 recorridos aprobados** en aproximadamente 2,4 minutos sobre servidor temporal aislado. |
| Formato y lint frontend | 110 archivos con formato correcto; 94 sin errores ni advertencias de lint. |
| TypeScript | `npm run types:check` aprobado. |
| Pruebas Node | 4 pruebas aprobadas. |
| Compilación | `npm run build` aprobado; aviso no bloqueante por el paquete opcional `fontaine`. |
| Pint / PHPStan | Aprobados; PHPStan con cero errores. |
| Composer validate | `--strict` aprobado. |
| Composer audit | **No aprobado: 36 avisos en 9 paquetes**, 13 altos, 17 medios y 6 bajos; sin paquetes abandonados. |
| npm audit | Aprobado: cero vulnerabilidades reportadas. |
| Detector de archivos privados | 433 archivos revisados sin patrones detectados; alcance acotado. |
| Sintaxis PowerShell | 17 scripts principales/comunes analizados; cero errores de sintaxis. No equivale a ejecutar todas sus opciones. |
| Enlaces documentales | 47 destinos locales revisados en 27 archivos Markdown, sin destinos inexistentes; no se validaron anclas ni todos los enlaces externos. |
| `git -C app diff --check` | Aprobado sobre los cambios rastreados del Git heredado. |
| Diagnóstico local `business:doctor` | PostgreSQL, clave, GD, Sodium, almacenamiento, rol restringido y migraciones completos. |
| Respaldo/restauración de prueba anterior | Aprobado en `sas_san_restore_6f984da03d95`; conteos/sumas y 4 archivos privados coincidentes; lectura sin contexto RLS denegada. |
| Respaldo comercial v2 | Aprobado usando los scripts actuales en una carpeta de instalación aislada: manifiesto, copia secundaria idéntica, base nueva, **52 tablas con huellas idénticas y 4 archivos privados coincidentes**. |

Los dos casos PHP omitidos corresponden al registro público de personal deshabilitado deliberadamente. El registro de compradores sí cuenta con pruebas.

Los seis recorridos de navegador comprobaron acceso administrativo desde tienda pública, catálogo móvil/carrito/cotización, contraseña y MFA, alta mínima de producto y fotos, pantallas operativas/búsqueda, venta offline con recarga/sincronización y activación de MFA de un propietario sintético nuevo. Son recorridos definidos, no una prueba de cada combinación posible de pantallas, datos y dispositivos.

Las primeras ejecuciones bajo aislamiento no pudieron leer `vendor/autoload.php` y `phpstan.neon`, y no resolvieron DNS para las auditorías. Se repitieron con el acceso necesario y los resultados definitivos son los de la tabla. PostgreSQL ya estaba disponible fuera del aislamiento; un intento redundante de inicio no pudo abrir el log, sin reinicializar ni sustituir el clúster. El intento inicial de navegador preservó el puerto ocupado 8002 y se repitió en 8101. Estas incidencias no se presentan como fallos funcionales de la aplicación.

## Hallazgos y prioridades

### A-01 · Alta — dependencias con avisos actuales

La auditoría limpia del 13/12 no se mantiene al consultar el 19/12. El lockfile actual contiene paquetes señalados por los proveedores:

| Paquete | Avisos |
|---|---:|
| guzzlehttp/guzzle | 1 |
| symfony/error-handler | 1 |
| symfony/http-foundation | 8 |
| symfony/http-kernel | 7 |
| symfony/mailer | 2 |
| symfony/mime | 5 |
| symfony/routing | 3 |
| symfony/serializer | 7 |
| vlucas/phpdotenv | 2 |

Ejemplos contrastados con fuentes oficiales: Guzzle 8.7.0 está dentro del rango señalado por [GHSA-jxpx-53gf-mvvw](https://github.com/guzzle/guzzle/security/advisories/GHSA-jxpx-53gf-mvvw); el proveedor publica corrección en 8.8.1. Symfony HttpFoundation 8.2.1 está dentro del rango de [CVE-2026-149603](https://symfony.com/cve-2026-149603), corregido en 8.2.2 para esa rama. Estos ejemplos no sustituyen la resolución del conjunto de avisos.

Acción: actualizar de forma controlada los paquetes afectados y sus dependencias compatibles, sin exclusiones de avisos; repetir auditorías, batería PHP, concurrencia, build y navegador. No se demostró explotación ni se evaluó la aplicabilidad individual de los 36 avisos. No se modificaron dependencias en esta revisión.

Composer portátil 2.8.12 también emitió una advertencia por correcciones de seguridad. Debe renovarse con una versión mantenida desde la [fuente oficial de Composer](https://getcomposer.org/download/), antes de preparar entregas nuevas. Las imágenes Docker y binarios del paquete necesitan su propia revisión; la auditoría de paquetes PHP no los cubre.

### A-02 · Alta para entrega — copias y paquetes anteriores

Las cinco carpetas con lockfile inspeccionadas (`aceptacion-local-20261031`, `entrega-local-comercial-20261031`, `ropa`, `panaderia`, `mecanica`) conservan Laravel 13.37.0 frente a 13.46.0 en `app/`. `entrega-comercial-20261030` contiene a su vez varias copias y no se validó como una instalación única.

No trasladar los resultados actuales a esos paquetes. Tras corregir las dependencias, generar una entrega nueva desde una revisión identificada, con manifiesto/checksum, exclusión de datos privados y prueba de instalación/recuperación en equipo limpio. Conservar el historial no supone que sea una entrega vigente. Tampoco se inspeccionaron ni revalidaron los ZIP publicados de GitHub.

### A-03 · Alta operativa — cuentas sin segundo factor confirmado

La consulta local encontró 2 usuarios y **0 con `two_factor_confirmed_at`**. La exigencia de MFA está activa. Esto deja pendiente que las personas titulares configuren su segundo factor y custodien los códigos de recuperación para acceder a gestión. Las pruebas sintéticas demuestran que el recorrido funciona; no configuran la seguridad de las cuentas reales.

Acción: cada titular completa Seguridad y verifica su acceso con su propio dispositivo. No generar contraseñas universales ni desactivar MFA para facilitar la entrega.

### A-04 · Alta operativa — respaldo automático y fuera del equipo sin acreditar

No se encontraron tareas Windows con nombre `SAS_SAN*`. No se descarta una tarea o servicio externo con otro nombre, pero no se acreditó uno. Las restauraciones locales aprobaron; la segunda copia de la prueba v2 estaba en el mismo disco y demuestra el funcionamiento del script, no recuperación ante pérdida del equipo.

Acción: elegir destino físicamente separado, custodiar la clave por separado, programar el respaldo y comprobar una ejecución y restauración desde ese destino. Definir responsable, frecuencia y conservación. La tarea incluida requiere equipo encendido y sesión del usuario iniciada; documentar ese límite. No se registraron tareas nuevas durante la auditoría.

### A-05 · Alta antes de alojamiento público — configuración local

La configuración efectiva es `native`, debug activo, HTTP, cookie Secure sin activar, correo por log y contraseña común entre owner/runtime. Estos valores corresponden al entorno local revisado. El runtime sí carece de superusuario/BYPASSRLS y las 38 tablas protegidas conservan FORCE RLS.

Acción para un entorno público: secretos distintos por rol, `production`, debug desactivado, HTTPS y cookies seguras, proxy/hosts validados, PostgreSQL privado y web/worker/scheduler supervisados. Completar correo real, respaldo externo, monitorización y prueba de recuperación. Los archivos de producción preparan parte de estos controles, pero no se desplegaron ni validaron en un servidor contratado.

Al inspeccionar los puertos, 8000 no estaba escuchando. Esto no impidió las pruebas aisladas ni el diagnóstico de base. Para uso diario se debe iniciar la instalación principal mediante su procedimiento; no se ejecutó `iniciar.ps1` durante la auditoría porque también aplica migraciones.

### A-06 · Media — estructura del repositorio y mantenimiento

La raíz actual no es un repositorio Git. `app/.git` conserva el remoto del starter Laravel y numerosos cambios locales; la copia de publicación del proyecto está en `.runtime/publicacion-github`, según la continuidad del proyecto. Es fácil confundir la carpeta activa con la fuente publicable. Hay además dos workflows con alcance distinto: la raíz incluye navegador e imágenes, mientras el heredado en `app/.github/` no contiene esos jobs.

Acción: establecer una sola copia Git de trabajo para la raíz completa, con diferencias revisadas y exclusiones de secretos verificadas; resolver la duplicidad de workflows y verificar CI remoto para la revisión concreta. No se cambiaron remotos, se hicieron commits ni se publicó en esta revisión.

La separación Laravel de rutas/controladores/servicios/configuración/migraciones y Vue de páginas/componentes/tipos es coherente. Las páginas `StoreOnboarding.vue`, `Business.vue` y `Catalog.vue` superan aproximadamente 1.500 líneas no vacías cada una; `BusinessController` reúne varias áreas comerciales. Conviene dividirlas por responsabilidad de manera gradual, conservando comportamiento y pruebas. Es un riesgo de mantenimiento, no un fallo funcional demostrado.

La portada de plataforma consulta y reúne catálogos tienda por tienda. Falta medir crecimiento de consultas/memoria/latencia con muchos negocios y productos, así como contención de las operaciones serializadas por empresa. No se garantiza capacidad por haber pasado las pruebas de consistencia.

### A-07 · Media — documentación contradictoria

Había descripciones de la primera entrega que negaban stock/carrito, versiones antiguas presentadas sin contexto, instrucciones opuestas sobre el modo predeterminado y pendientes ya implementados mezclados con el estado actual.

Se añadió un índice documental y se actualizaron arquitectura, modelo de datos, dependencias, conexiones externas y entradas de continuidad/seguridad/progreso. Se aclaró en README que el código actual arranca en plataforma y `single` es una modalidad explícita. Los informes fechados conservan su valor histórico y sus resultados no se vuelven a presentar como vigentes.

## Qué falta configurar o aceptar

| Apartado | Situación / siguiente acción |
|---|---|
| Cuenta administradora y personal | Completar MFA propio y guardar recuperación; verificar permisos reales con sus titulares. |
| Inicio de la instalación principal | Iniciar y comprobar web, worker y scheduler mediante procedimiento de operación; 8000 no estaba escuchando en la inspección. |
| Datos del negocio | Revisar con el propietario identidad, horarios, catálogo, stock inicial, almacenes, equipo, precios y crédito. No se inspeccionaron datos privados para declararlos completos. |
| Entrega y cobro manual | Revisar tarifas/zonas/franjas e instrucciones Yape/BCP de cada tienda; la funcionalidad está probada, la configuración comercial real no fue aceptada. |
| Respaldos | Definir destino externo, custodia de clave, tarea diaria, alertas y prueba desde el destino. |
| Correo real | Elegir proveedor/remitente y comprobar invitaciones, verificación y recuperación en staging. El log local no entrega correo. |
| Alojamiento público | Contratar infraestructura/dominio y validar TLS, DNS, cookies, secretos, supervisión y actualizaciones. |
| Facturación electrónica | Proveedor, sandbox, credenciales y aceptación real pendientes; se mantiene el alcance de documentos internos. |
| Pasarela y webhooks | No activados; elegir proveedor si se necesitan pagos automáticos y desarrollar/verificar esa integración. |
| WhatsApp | Enlace manual disponible; API y automatización requieren integración adicional si se contratan. |
| Operación offline | Recorrido básico aprobado; probar dispositivos reales, varias pestañas, reinicio prolongado, cuotas y recuperación de pendientes. |
| Periféricos | Aceptación en impresora, lector y equipo del cliente; no se probó hardware físico. |
| Calidad productiva | Carga con volumen representativo, accesibilidad sistemática, otros navegadores/dispositivos, alertas y prueba de continuidad. |
| Entrega y CI | Paquete nuevo posterior a las correcciones y CI remoto de esa revisión; no basta el ZIP anterior. |

No son simples campos de configuración las suscripciones automáticas con trial/gracia, cuotas de almacenamiento, CRM avanzado, permisos por sucursal distintos del alcance por almacén o módulos especializados de recetas/taller. Requieren definir alcance y desarrollo si se desean; no bloquean por sí mismos una instalación comercial local con el alcance ya pactado.

## Orden de cierre recomendado

1. Actualizar Composer y resolver los avisos PHP; repetir la regresión y auditorías.
2. Completar MFA de titulares y verificar el arranque y operación principal.
3. Configurar respaldo fuera del equipo, programarlo y recuperar desde allí.
4. Consolidar la copia Git de trabajo y preparar un paquete nuevo probado en limpio.
5. Hacer aceptación con datos, periféricos y dispositivos del cliente. Si se decide alojamiento público, completar primero la infraestructura y servicios externos pendientes.

## Evidencia y cambios de esta revisión

Registros privados en `.runtime/auditoria-2026-12-19/`: `php-tests.log`, `test-guards.log`, `browser.log`, `frontend-check.log`, `frontend-types.log`, `node-tests.log`, `pint.log`, `phpstan.log`, `build.log`, `composer-validate.log`, `composer-audit.json`, `dependency-summary.json`, `npm-audit.json`, `public-files.log`, `powershell-syntax.json`, `doc-links.json`, `restore.log`, `client-backup.log`, `client-restore-result.json`, `diagnostic.json`, `company-before.json`, `company-after.json` y `server-cleanup.log`.

Se actualizaron documentos y se recompilaron assets; no se modificó la lógica funcional ni se actualizaron dependencias. Las credenciales de aceptación, configuraciones privadas y respaldos permanecen fuera de los documentos públicos. El harness comercial v2 conserva una configuración sintética privada dentro de esa carpeta; no distribuir `.runtime/`.

No se ejecutaron CI remoto, construcciones/escaneo de imágenes Docker nuevas, pruebas de carga, una evaluación de accesibilidad completa, pruebas físicas de periféricos, integraciones reales ni aceptación de todos los navegadores offline. Los nuevos scripts auxiliares de evidencia no constituyen una batería de pruebas de toda la infraestructura de despliegue.
