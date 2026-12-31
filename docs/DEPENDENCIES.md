# Dependencias y fuentes

## Corrección vigente del 19/12/2026

Los 36 avisos de la revisión inicial se resolvieron actualizando diez paquetes, manteniendo Laravel 13.46.0. Composer audit de lockfile e instalación reportó cero avisos y cero paquetes abandonados; npm audit reportó cero vulnerabilidades. Composer portátil es 2.11.4, descargado de la fuente oficial y verificado por SHA-256. CI usa esa versión y los Dockerfiles referencian su imagen por versión y digest verificados. Docker no estaba disponible para reconstruir las imágenes.

Versiones cambiadas y validación completa en [CORRECCIONES_Y_PRUEBAS_2026-12-19.md](CORRECCIONES_Y_PRUEBAS_2026-12-19.md). No se añadieron exclusiones de avisos ni se deshabilitó el bloqueo de seguridad del gestor. Los datos y claves existentes se conservaron.

## Auditoría inicial del 19/12/2026, antes de corregir

Versiones locales: Laravel 13.46.0, PHP portátil 8.4.26 y PostgreSQL 18.6; Vue 3/Inertia 3. Lockfiles: `app/composer.lock` y `app/package-lock.json`. Herramientas frontend declaradas: Vite+ 1.10.0, core 8.4.2000, Vitest 5.1.2 y Playwright 1.64.1.

La auditoría actual de Composer detectó **36 avisos en 9 paquetes: 13 altos, 17 medios y 6 bajos**, sin paquetes abandonados. npm audit informó cero vulnerabilidades. Composer portátil 2.8.12 emitió además una advertencia de actualización por correcciones de seguridad. Estos resultados sustituyen las afirmaciones anteriores de auditoría limpia para decidir el estado actual.

Paquetes señalados: Guzzle, Symfony ErrorHandler/HttpFoundation/HttpKernel/Mailer/Mime/Routing/Serializer y phpdotenv. Se deben actualizar de forma controlada y repetir la batería. No se actualizaron dependencias durante esta auditoría ni se demostró explotación. Informe y fuentes en [AUDITORIA_2026-12-19.md](AUDITORIA_2026-12-19.md).

## Selección inicial e historial de octubre de 2026

Los valores siguientes describen la selección inicial; no son las versiones actuales.
- Starter oficial: https://github.com/laravel/vue-starter-kit (HEAD descargado el 17/10/2026; historial conservado en app/.git).
- Documentación Laravel 13: https://laravel.com/framework/docs/13.x/installation y https://laravel.com/framework/docs/13.x/starter-kits.
- PHP efectivo 8.4.26 en php:8.4-cli-bookworm. Dockerfile únicamente para desarrollo.
- PostgreSQL 18.6 seleccionado desde https://www.postgresql.org/support/versioning/.
- Laravel resuelto 13.37.0, Inertia Laravel 3.5.1, Fortify 1.41.0; versiones transitivas en composer.lock.
- Vite Plus fijado 0.3.3 tras auditoría; versiones frontend en package-lock.json.
- Node host 22.19.0, npm 10.9.3, Git 2.51.0, Docker Engine 29.8.2.

No se han auditado imágenes ni completado revisión de licencias. Redis pendiente de incorporación. Las etiquetas de imágenes de desarrollo aún no están fijadas por digest en Dockerfile; producción requiere fijación y revisión específica.

La compilación requirió alinear vite con npm:@voidzero-dev/vite-plus-core@0.3.3 y overrides; configuración tomada del README incluido en vite-plus. npm ci normal funciona con los lockfiles resultantes. El parche PostgreSQL 18.6 se comprobó mediante SHOW server_version.
