# Correcciones y pruebas — 19/12/2026

## Resultado

Se corrigieron los **36 avisos de seguridad PHP** encontrados en la auditoría inicial. Composer audit del lockfile y de la instalación informa cero avisos y cero paquetes abandonados; npm audit informa cero vulnerabilidades. Se mantuvieron Laravel 13.46.0, Vue 3, PHP 8.4 y PostgreSQL 18.6. No se añadieron exclusiones de avisos ni se deshabilitó el bloqueo de seguridad del gestor.

Se repitieron las pruebas de aplicación, concurrencia, navegador, análisis y restauración. Las 52 tablas públicas de la empresa coinciden con la referencia tomada antes de modificar dependencias; `.env.native` coincide exactamente con el contenido del respaldo previo. No se borraron datos comerciales, no se migró la base principal ni se cambiaron cuentas, contraseñas, MFA o APP_KEY. No se publicó ni activó ningún servicio real.

La [auditoría inicial](AUDITORIA_2026-12-19.md) se conserva como evidencia anterior. Las tareas que necesitan datos personales, dispositivos o infraestructura están ordenadas en [PENDIENTES_CONFIGURACION.md](PENDIENTES_CONFIGURACION.md).

## Dependencias corregidas

| Paquete | Antes | Después |
|---|---|---|
| guzzlehttp/guzzle | 8.7.0 | 8.8.1 |
| guzzlehttp/psr7 | 3.6.1 | 3.7.0 |
| symfony/error-handler | 8.1.8 | 8.2.2 |
| symfony/http-foundation | 8.2.1 | 8.2.2 |
| symfony/http-kernel | 8.1.14 | 8.1.15 |
| symfony/mailer | 8.1.14 | 8.1.15 |
| symfony/mime | 8.1.10 | 8.2.2 |
| symfony/routing | 8.1.14 | 8.1.15 |
| symfony/serializer | 8.1.14 | 8.1.15 |
| vlucas/phpdotenv | 5.7.0 | 5.8.1 |

La resolución e instalación se ejecutaron con `--with-all-dependencies --minimal-changes --no-scripts --no-plugins`, después de revisar la simulación. No hubo instalaciones nuevas ni eliminaciones de paquetes. El manifiesto Laravel se regeneró explícitamente con `package:discover`; no se ejecutaron los scripts de actualización/publicación de recursos de Composer. Los 140 paquetes PHP instalados coinciden en versión con el lockfile.

Composer portátil pasó de 2.8.12 a **2.11.4**, descargado de la [fuente oficial](https://getcomposer.org/download/). Se comprobó el SHA-256 publicado `564e8ef1c09f08d3e3244b652e61379ee5153a8ea014debce0490ac9f81ec8de`. La versión efectiva se verificó con OPcache de CLI desactivado para evitar reutilizar código anterior en caché. La copia antigua y los lockfiles previos se conservaron para diagnóstico/reversión.

La CI usa Composer 2.11.4 y ambos Dockerfiles referencian `composer:2.11.4` con el digest oficial consultado `sha256:d301f89c4b4af25be5c735b80cac42e3caaa06c638006b10fa81ab39c4d92646`. Docker no estaba disponible y no se afirma construcción o escaneo de imágenes nuevas. Los resultados de auditoría corresponden al día de consulta, no garantizan ausencia de avisos futuros.

## Orden y correcciones complementarias

- Se retiró `app/.github/workflows/tests.yml`, duplicado del starter. La definición de CI vigente es `.github/workflows/tests.yml` de la raíz completa, que incluye PHP, concurrencia, frontend, navegador e imágenes.
- El detector de archivos publicables ahora ignora archivos rastreados que ya se retiraron del árbol de trabajo. Se añadió una prueba que evita que retirar el workflow cause un error de lectura, manteniendo los rechazos de configuraciones privadas, respaldos y patrones de credenciales.
- Se configuró `optimizedFallbacks: false` para la fuente usada; no se instala una dependencia opcional solo para esa optimización y la compilación ya no emite el aviso de `fontaine`.
- `preparar-entrega-local.ps1` acepta y transmite `-Modo platform|single`. Las guías generadas describen el modo seleccionado y `armar-entorno-portatil.ps1` conserva ese valor en lugar de forzar plataforma. Las instalaciones existentes conservan su configuración.
- Las copias nuevas incluyen README, AGENTS, exclusiones Git, atributos y el manual PDF disponible, además del código y documentos. Se preservan las exclusiones de datos, claves y configuración privada.
- La prueba del instalador detectó una espera al arrancar PostgreSQL cuando la salida del instalador está redirigida a un log: el proceso de base heredaba la tubería. Se corrigió el arranque del instalador con salida propia y espera únicamente de `pg_ctl`, sin esperar la vida completa del servidor. El primer intento se conservó como incidencia y no se presenta como aprobado.
- README, arquitectura, seguridad, dependencias, progreso y contexto distinguen ahora el cierre de la auditoría inicial y los pendientes personales/externos. No se reescribieron las páginas comerciales grandes ni se migraron los repositorios Git.

## Verificación repetida

| Comprobación | Resultado |
|---|---|
| PHP completo / `verificar.ps1` | 160 casos: **158 aprobados, 2 omitidos**, 1.477 aserciones, cero fallos. |
| Concurrencia | Cinco carreras aprobadas: última unidad, cupón, pago, devolución y offline. |
| Guardas del ejecutor | Tres rechazos esperados aprobados: base real, owner y entorno incorrecto. |
| Playwright / Edge | **6 recorridos aprobados**, aproximadamente 2,2 minutos. |
| Formato / lint | 110 archivos con formato correcto; 94 sin errores ni advertencias. |
| TypeScript | Aprobado. |
| Pruebas Node | **5 aprobadas**, incluida la regresión de archivo rastreado eliminado. |
| Build | Aprobado, sin el aviso de `fontaine`. |
| Pint / PHPStan | Aprobados; cero errores PHPStan. |
| Composer validate / requisitos PHP | Aprobados. |
| Composer audit de lockfile / instalación | Ambos con cero avisos y cero paquetes abandonados. |
| npm audit | Cero vulnerabilidades. |
| Configuración | Tres YAML válidos, una sola definición de CI y 140 paquetes instalados coincidentes con el lockfile. |
| Scripts y documentación | 17 scripts PowerShell sin errores de sintaxis; enlaces locales de documentación comprobados. |
| Detector acotado de archivos | 432 archivos revisados sin patrones detectados en el Git de `app/`. No certifica ausencia integral de secretos. |
| Respaldo/restauración anterior | Aprobado en una base nueva, conteos/sumas y 5 archivos privados coincidentes, lectura sin contexto RLS denegada. |
| Respaldo/restauración comercial v2 | Aprobado en otra base nueva: copia secundaria idéntica, manifiesto, huellas de las 52 tablas y 5 archivos privados coincidentes. |
| Conservación de empresa | 52 tablas idénticas a la referencia anterior al trabajo; configuración privada idéntica al respaldo previo. |
| Instalación nueva aislada | Modo single conservado, migraciones completas, runtime restringido, `business:doctor` aprobado y catálogo/login HTTP 200. |

Los casos PHP omitidos son el registro público de personal deshabilitado deliberadamente. El registro de compradores sigue cubierto. El navegador comprobó acceso desde tienda pública, móvil/carrito/cotización, contraseña/MFA, producto/fotos, pantallas operativas/búsqueda, offline con recarga/sincronización y alta de MFA de un propietario sintético.

Las pruebas comerciales usaron solo `sas_san_test` como `sas_runtime`, sin superusuario/BYPASSRLS. No se usó SQLite ni se recreó el esquema de esa base. Las restauraciones crearon `sas_san_restore_1ec24cd2c679` y `sas_san_restore_139112c05bef`, sin sobrescribir bases existentes; la muestra sintética contenía 190 empresas, 289 productos, 188 pedidos, 630 movimientos y 86 ventas. Una segunda carpeta en el mismo disco valida el script, no recuperación ante pérdida del equipo.

## Instalador y entrega local

La aceptación del instalador aprobó en `.runtime/correcciones-2026-12-19/acceptance-single`, con clúster independiente en 55452 y base `sas_san_test`. Aplicó las 23 migraciones sobre ese clúster nuevo como owner, conservó `BUSINESS_MODE=single` y verificó `sas_runtime` sin superusuario/BYPASSRLS. Con dos productos sintéticos, `business:doctor` aprobó y catálogo/login devolvieron HTTP 200 en 8103. Se cerraron el servidor HTTP y el clúster aislado, conservando sus archivos y datos de prueba.

El primer arranque con salida redirigida quedó a la espera y se corrigió el manejo del proceso. Un segundo intento de fixture fue rechazado correctamente por solicitar entorno `native`; se corrigió el harness para ejecutar el generador sintético en `testing`. Ninguno borró datos ni se contabilizó como aprobación. La aceptación final está en `single-package-result.json` y `single-package.log`.

La entrega limpia nueva está preparada en `copias/entrega-local-seguridad-20261219`, en modo plataforma. Contiene el código, dependencias corregidas, binarios portátiles y documentación. La verificación comprobó 501 archivos de aplicación coincidentes con la copia probada, metadatos/lockfile/dependencias coincidentes, ausencia de rutas privadas y plantillas sin claves. `MANIFIESTO_ENTREGA.json` registra los hashes SHA-256 de los 15.083 archivos originales de la entrega. La validación del instalador se hizo en la copia separada de modo single indicada arriba; no se presenta como aceptación de todos los equipos de destino.

La entrega se proporciona en carpeta. Dos intentos de compresión, dentro del workspace y en la carpeta temporal, avanzaron demasiado despacio y se cerraron conservando sus archivos parciales en la evidencia privada. No hay ZIP terminado ni checksum de ZIP que deba darse por válido. Esto no afecta al manifiesto ni al uso de la carpeta verificada; no se publicaron archivos.

Los paquetes de octubre conservan su versión original como historial. No se deben usar sus nombres o sus auditorías como evidencia de esta corrección. La copia instalada de aceptación contiene datos sintéticos y secretos propios y no se distribuye como una entrega limpia.

## Conservación y evidencia

Antes de actualizar se guardó el respaldo cifrado `sas_san-20261219-113343-75e30c.ssbk` en `.runtime/backups/`. El snapshot de las 52 tablas se tomó antes de las correcciones; la comparación posterior coincide. La comparación de configuración se hizo contra el respaldo original sin mostrar su contenido y retirando el archivo temporal de verificación. No se regeneró ninguna clave existente.

Registros privados en `.runtime/correcciones-2026-12-19/`: plan/instalación de Composer, cambios de versiones, auditorías de lockfile e instalación, auditoría npm, batería PHP, carreras, guardas, navegador, análisis, build, configuración, restauraciones, instalación aislada, referencias de empresa y comparación de `.env.native`. Las credenciales de demostración y configuraciones privadas están excluidas del código y no deben distribuirse.

## Pendientes y límites

Siguen pendientes el MFA de los titulares reales, destino externo/programación de respaldo, aceptación comercial y periféricos. La instalación local conserva debug/HTTP, correo por log y contraseñas SQL compartidas tal como estaban; cambiar a un entorno público requiere secretos separados y validación específica. No se modificaron esos valores ni se habilitaron SMTP, SUNAT, pasarela, WhatsApp API o publicación.

No se ejecutaron CI remoto, construcción/escaneo de imágenes Docker, pruebas de carga, accesibilidad integral ni aceptación completa de todos los dispositivos offline. El error de Docker fue ausencia del pipe del motor, sin resetear ni borrar sus datos. Los resultados locales no equivalen a certificación de seguridad o preparación productiva integral.
