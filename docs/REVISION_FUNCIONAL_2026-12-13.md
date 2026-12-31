# Revisión funcional del 13 de diciembre de 2026

**Cierre posterior:** el usuario autorizó corregir los hallazgos. Quedaron corregidos y se repitieron las verificaciones, con 158 pruebas PHP aprobadas, 2 omitidas y auditorías sin avisos. El resultado vigente está en [CORRECCIONES_Y_PRUEBAS_2026-12-13.md](CORRECCIONES_Y_PRUEBAS_2026-12-13.md). El contenido siguiente conserva la evidencia inicial anterior a las correcciones.

Se revisaron la documentación, dependencias, rutas, controles de acceso, servicios comerciales, almacenamiento, modo offline y herramientas de operación de la copia local. Se ejecutaron pruebas con PostgreSQL real y recorridos de navegador. Los flujos comerciales comprobados funcionan, pero la revisión **no queda completamente aprobada**: hay un fallo reproducible al eliminar cuentas y avisos de seguridad en las dependencias.

Esta entrega de revisión documenta resultados; no corrige el código funcional ni actualiza dependencias. Se recompilaron los recursos de la interfaz y se añadieron ejecutores temporales privados para ampliar la verificación.

## Entorno y protección de datos

- Código en `app/`, PHP 8.4.26, Laravel 13.37.0, Inertia Laravel 3.5.1, Fortify 1.41.0, Vue 3.5.44, TypeScript 5.9.3 y Node 22.19.0.
- PostgreSQL local estaba detenido. Se inició el clúster existente en `127.0.0.1:55432`; completó su recuperación automática tras un cierre anterior interrumpido. No se borró ni reinicializó el clúster.
- Las pruebas funcionales y de navegador utilizaron exclusivamente `sas_san_test`, `sas_runtime` y almacenamiento privado de pruebas. Se comprobaron `rolsuper=false` y `rolbypassrls=false`.
- La instalación principal `sas_san` se consultó en modo de solo lectura. Antes y después se observaron 2 usuarios, 1 empresa y 23 migraciones. No se cambiaron sus cuentas, contraseñas, MFA ni datos comerciales.
- El diagnóstico principal confirmó esquema completo, extensiones GD/Sodium, almacenamiento escribible y runtime restringido. Se observaron 38 tablas con RLS y FORCE RLS.
- No se ejecutaron migraciones ni `migrate:fresh`. No se publicaron cambios ni se activaron correo, pagos, SUNAT u otros servicios reales.

## Resultados comprobados

| Comprobación | Resultado |
|---|---|
| `verificar.ps1` | 116 pruebas aprobadas, 1.312 aserciones |
| Concurrencia con procesos independientes | 5 escenarios aprobados: última unidad, cupón, cobro, devolución y offline |
| Batería PHP completa, con esquema de pruebas ya preparado | 156 pruebas: 153 aprobadas, 1 fallo y 2 omitidas; 1.446 aserciones; sin errores de ejecución |
| Navegador, Microsoft Edge con Playwright | 6 recorridos aprobados en aproximadamente 2 minutos |
| Formato/lint de interfaz | 109 archivos formateados correctamente; 93 archivos sin errores de lint |
| TypeScript | `npm run types:check` aprobado |
| Compilación | `npm run build` aprobado; aviso no bloqueante sobre el paquete opcional `fontaine` |
| PHP | Pint aprobado; PHPStan sin errores; Composer validate aprobado |
| Inspección adicional del catálogo | HTTP 200, sin desbordamiento a 390/1440 px ni excepciones JavaScript no capturadas en esas visitas |
| Respaldo cifrado y restauración | Aprobados en una base nueva; conteos, sumas comprobadas y 2 archivos privados coincidentes; lectura sin contexto RLS denegada |
| Auditorías de dependencias | No aprobadas: avisos pendientes detallados más abajo |
| Verificador local de archivos publicables | Falló por un falso positivo con `.env.example` en la raíz del Git local de `app/` |

Los seis recorridos de navegador verificaron: acceso del propietario desde la tienda y ausencia de administración para visitantes; catálogo móvil/carrito/cotización; contraseña y MFA; alta de producto y carga/edición de foto; pantallas de inventario/compras/POS/caja/promociones y búsqueda; venta offline con recarga y sincronización sin duplicación; y acceso de un propietario nuevo desde Perfil, alta de MFA y entrada a administración. Algunos de estos pasos forman parte del mismo recorrido.

Las pruebas comerciales incluyen compras, recepciones, inventario, pagos mixtos, vuelto, crédito, abonos, devoluciones, cierres/reaperturas, reportes, permisos, aislamiento entre empresas, invitaciones y configuración de tienda. Que pasen estos casos no demuestra que todas las combinaciones posibles sean correctas.

Las dos pruebas omitidas pertenecen al registro público de personal, deshabilitado deliberadamente. El registro de compradores se comprueba mediante los casos comerciales correspondientes.

La batería completa contiene pruebas heredadas con `RefreshDatabase`, que normalmente solicitan reconstruir el esquema. Para esta revisión se utilizó un bootstrap temporal que primero comprobó por PDO el entorno `testing`, PostgreSQL `sas_san_test` y el rol restringido, y después marcó el esquema como ya migrado. Las transacciones de cada prueba se conservaron. No se validó una instalación desde cero con ese ejecutor. Se repitió la batería después de corregir el arranque del ejecutor temporal; el resultado final no presentó los avisos de pruebas riesgosas generados por la primera versión del ejecutor.

## Hallazgos pendientes, por prioridad

### 1. Prioridad alta: dependencias con avisos vigentes

`composer audit --locked` devolvió 77 avisos en 14 paquetes: 14 de severidad alta, 52 media y 11 baja. De ese conjunto, 75 avisos corresponden a 12 paquetes incluidos en las dependencias de ejecución; los otros 2 corresponden a desarrollo. Entre los paquetes señalados están Laravel, componentes Symfony y bibliotecas relacionadas con WebAuthn. Estas cifras son las entradas devueltas por la auditoría, no un recuento de fallos distintos explotados en esta aplicación.

`npm audit` señaló 2 paquetes con severidad alta: `vite-plus` 1.4.0 y `ws` 8.22.0. El primero figura como dependencia de desarrollo y el segundo como `devOptional` en el lockfile. No se comprobó la explotación de estos avisos ni su alcance en cada ruta de la aplicación.

Acción pendiente: actualizar de forma controlada las dependencias afectadas, manteniendo Laravel/Vue/PostgreSQL y coordinando el alias de Vite con Vite+, y repetir auditorías, compilación y regresión. Los informes anteriores de octubre sin vulnerabilidades no describen el resultado actual. No se aplicó `audit fix` ni se cambiaron versiones en esta revisión.

### 2. Prioridad media: eliminar la cuenta puede volver a crearla

Ubicación: `app/app/Http/Controllers/Settings/ProfileController.php`, líneas 67 y 74.

El controlador elimina el modelo y después ejecuta `Auth::logout()`. Cuando existe `remember_token`, el cierre de sesión lo rota mediante `EloquentUserProvider::updateRememberToken()`, que llama a `save()` sobre el mismo modelo ya eliminado. El modelo vuelve a insertarse: la sesión se cierra y se redirige a la portada, pero la cuenta continúa existiendo.

Reproducción: `Tests\Feature\Settings\ProfileUpdateTest::test_user_can_delete_their_account`. Falló en las dos ejecuciones completas, al comprobar que `fresh()` debía devolver `null`. La prueba utiliza una cuenta sintética sin membresías; las protecciones que impiden borrar propietarios o cuentas con historial comercial deben mantenerse.

Acción pendiente: ajustar la secuencia de cierre de sesión/eliminación para impedir ese guardado posterior y comprobar tanto el caso con token como el caso sin token, conservando las restricciones históricas y de último propietario.

### 3. Prioridad media: la verificación habitual no cubre toda la batería

`verificar.ps1` ejecuta una selección de nombres de prueba. No incluye `Settings\ProfileUpdateTest`, que contiene el fallo anterior. El workflow raíz también usa un filtro y omite las clases de Auth/Settings, además de `MfaRequirement` y `MarketplaceHome`, que sí entran en el script local.

Por ello, un resultado satisfactorio de la verificación comercial no equivale a una batería completa aprobada. Las pruebas heredadas con `RefreshDatabase` también necesitan adaptarse a la separación entre migraciones como `sas_owner` y ejecución como `sas_runtime`, sin entregar permisos de esquema al runtime.

Acción pendiente: preparar el esquema de pruebas con el rol de migraciones, ejecutar todos los casos con rol restringido y aislamiento transaccional, añadir guardas de base/rol antes de cualquier mutación y ampliar la cobertura del workflow.

### 4. Prioridad baja: falso positivo en el verificador de archivos

Ubicación: `app/scripts/check-public-files.cjs`, línea 22. La excepción comprueba `endsWith('/.env.example')`, que acepta `app/.env.example` pero no el nombre raíz `.env.example` del repositorio Git local situado en `app/`.

El comando local termina con `.env.example: archivo privado o generado`. No demuestra una filtración. Además, el script examina únicamente archivos seguidos por Git; la copia de trabajo contiene numerosas fuentes nuevas sin seguimiento en ese Git heredado. No debe confundirse esa comprobación con una revisión completa de los archivos actuales ni con el estado del repositorio de publicación ubicado aparte.

Acción pendiente: aceptar explícitamente la plantilla en ambas ubicaciones y conservar el rechazo de configuraciones privadas reales. Validar el conjunto exacto de archivos que se pretenda publicar cuando haya una nueva instrucción de publicación.

## Recuperación y evidencias

La prueba de restauración creó `sas_san_restore_9e499e471098`, sin sobrescribir `sas_san` ni `sas_san_test`. Comparó 162 empresas sintéticas, 218 productos, 165 pedidos, 510 movimientos, 75 ventas y las sumas de existencias/caja/pagos contempladas por el script. Verificó 2 archivos privados y el rechazo de lectura de productos sin contexto con el runtime. El proceso tardó 5,94 segundos en esta muestra; no establece tiempos de recuperación para una empresa real. La base restaurada y el respaldo cifrado se conservaron.

Los registros privados están en `.runtime/revision-2026-12-13/`: `pruebas-negocio.log`, `phpunit-full-final.log`, `phpunit-full-final.xml`, `browser.log`, `restauracion.log`, `composer-audit.json` y `npm-audit.json`. Las capturas `catalogo-390.png` y `catalogo-1440.png` corresponden exclusivamente a datos sintéticos. No distribuir los archivos de acceso o los registros privados junto con el código.

## Alcance que no se certifica

No se ejecutaron nuevas construcciones/instalaciones Docker, pruebas de carga, aceptación de impresoras/lectores, pruebas offline en todos los navegadores o dispositivos, auditoría independiente de seguridad ni despliegue HTTPS. No se comprobó correo real, pasarelas, emisión SUNAT, respaldo externo o recuperación ante pérdida total del equipo. La interfaz principal permanece configurada para uso local con debug habilitado; eso no valida una configuración de producción.

El resultado permite afirmar que los recorridos comprobados funcionan en el entorno local. Permanecen pendientes el defecto de eliminación de cuentas, la actualización de dependencias y las correcciones del proceso de verificación.
