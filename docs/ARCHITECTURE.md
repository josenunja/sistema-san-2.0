# Arquitectura

Revisada contra el código local el 19/12/2026. Monolito Laravel 13 con Vue 3 e Inertia 3 y persistencia PostgreSQL. La aplicación activa está en `app/`; las copias y paquetes históricos no son módulos del sistema.

## Recorrido de una petición

Fortify gestiona autenticación, verificación de correo, recuperación y segundo factor. La política propia exige MFA al personal por defecto y siempre en producción. El comprador no obtiene una membresía de personal al registrarse.

Las rutas están en `app/routes/`. Los controladores validan entradas y permisos. `ResolveTenant` comprueba empresa activa, membresía y acceso de gestión, y establece `app.tenant_id` mediante `set_config(..., true)` en una transacción. Los permisos específicos de propietario, catálogo, caja y almacén se aplican también en controladores y servicios. La limpieza del contexto se comprueba con pruebas PostgreSQL.

El registro de empresas y las membresías permiten resolver el acceso antes de seleccionar empresa. Los datos comerciales usan `FORCE ROW LEVEL SECURITY`; la inspección local contó 38 tablas protegidas. La aplicación y las pruebas comerciales usan `sas_runtime` sin superusuario ni BYPASSRLS. Las migraciones pertenecen a `sas_owner`.

## Dominios implementados

`app/app/Services/` agrupa comercio, compras, precios programados, invitaciones, límites, permisos de almacén, fotos, entrega y venta offline. Incluye stock, reservas, pedidos, POS, caja, crédito, devoluciones y compensaciones. El dinero se conserva en céntimos enteros. Las operaciones usan transacciones, bloqueo e idempotencia; los libros confirmados se compensan en lugar de borrarse.

`app/resources/js/` contiene páginas, componentes, composables y tipos. Inertia enlaza los controladores con Vue. `app/public/offline*` contiene los recursos PWA. Las fotos y constancias se sirven mediante rutas controladas y almacenamiento privado. Los contratos fiscales permanecen sin proveedor configurado.

`BUSINESS_MODE=platform` es el valor predeterminado. `single` limita la instalación a su empresa, pero el aislamiento físico exige además base, claves, cookies y archivos propios.

## Ejecución y verificación

El entorno nativo usa PHP/PostgreSQL portátiles en `.runtime/`. `iniciar.ps1` inicia web, worker y scheduler, y también puede ejecutar migraciones incrementales; para una revisión de solo lectura no debe usarse como simple diagnóstico.

`compose.yaml` y el Dockerfile de desarrollo son distintos de `compose.production.yaml`, `Dockerfile.production` y Caddy. Estos últimos preparan PHP-FPM como `www-data`, proxy HTTPS, secretos por archivo y servicios de trabajo. Tener esos archivos no acredita un despliegue público verificado. Caché de archivos y cola PostgreSQL son la configuración actual; Redis no es requisito para ejecutar las pruebas locales.

`app/tests/` contiene PHPUnit, Playwright y pruebas Node. `verificar.ps1` exige PostgreSQL `sas_san_test` con runtime restringido; las pruebas reutilizan el esquema y no usan SQLite ni lo recrean. La única definición activa de CI es `.github/workflows/tests.yml` de la raíz completa; el duplicado heredado dentro de `app/.github/` se retiró el 19/12/2026 para evitar divergencias.

## Mantenimiento pendiente

La separación principal es coherente con Laravel. Algunas páginas Vue y el controlador operativo reúnen varios dominios y conviene dividirlos gradualmente, conservando las pruebas. La portada de plataforma agrega catálogos por tienda; falta medir consultas, memoria y latencia con volumen representativo. Ver [auditoría y prioridades](AUDITORIA_2026-12-19.md).
