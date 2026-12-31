# Correcciones y pruebas del 13 de diciembre de 2026

Se corrigieron los cuatro hallazgos de `REVISION_FUNCIONAL_2026-12-13.md` y se repitió la verificación local. La batería PHP completa, navegador, concurrencia, análisis estático, compilación, auditorías y restauración finalizaron satisfactoriamente con el alcance indicado aquí.

## Conservación de la empresa

Antes del trabajo se creó el respaldo cifrado local `sas_san-20261213-125442-7d6491.ssbk`, conservado en `.runtime/backups/`. Además se registraron conteos y huellas de filas de las 52 tablas públicas de `sas_san`, dentro de una transacción de solo lectura. La comparación al terminar dio exactamente el mismo resultado para las 52 tablas.

No se ejecutaron migraciones ni `migrate:fresh`; no se borraron datos de la empresa, no se cambiaron cuentas/MFA/contraseñas ni APP_KEY y no se modificaron configuraciones privadas. Las pruebas de negocio utilizaron PostgreSQL `sas_san_test` y `sas_runtime`, sin superusuario ni BYPASSRLS. Las pruebas de eliminación utilizaron exclusivamente cuentas sintéticas dentro de transacciones revertidas. La comprobación negativa contra el nombre `sas_san` fue rechazada por el ejecutor antes de iniciar transacciones o ejecutar las pruebas.

El diagnóstico final de la instalación principal confirmó base/esquema disponibles, runtime restringido, clave configurada, GD/Sodium y almacenamiento escribible. No se publicó código ni se activaron integraciones reales.

## Correcciones aplicadas

### Eliminación de cuenta

`ProfileController::destroy()` conserva las comprobaciones de membresía, último propietario e historial. Después de eliminar correctamente la cuenta utiliza `Auth::logoutCurrentDevice()`, que cierra la sesión sin rotar `remember_token` mediante un guardado del modelo eliminado. Después invalida la sesión y regenera el token CSRF como antes.

Se ampliaron las regresiones de Perfil: eliminación con y sin remember_token, rechazo de eliminación de un miembro de empresa, rechazo del último propietario de plataforma y rechazo por referencias históricas sin cerrar la sesión. Los nueve casos de Perfil aprobaron con 52 aserciones.

### Dependencias de seguridad

Se actualizaron los paquetes señalados y sus dependencias necesarias, con scripts de Composer deshabilitados durante la actualización. Se conservaron Laravel 13, Vue 3, PHP 8.4 y PostgreSQL. Los lockfiles previos se guardaron en el directorio privado de esta corrección.

| Paquete principal | Antes | Después |
|---|---|---|
| Laravel | 13.37.0 | 13.46.0 |
| Laravel Pint | 1.32.1 | 1.32.3 |
| Guzzle | 8.2.0 | 8.7.0 |
| CommonMark | 2.10.3 | 2.10.12 |
| Carbon | 3.14.2 | 3.15.2 |
| CBOR PHP | 3.4.2 | 3.5.0 |
| PKI Framework | 1.6.3 | 1.6.4 |
| WebAuthn | 5.3.9 | 5.3.19 |
| Symfony HttpFoundation | 8.1.9 | 8.2.1 |
| Symfony HttpKernel / Routing / Serializer / YAML | 8.1.9 | 8.1.14 |
| Symfony Mailer | 8.1.7 | 8.1.14 |
| Vite+ | 1.4.0 | 1.10.0 |
| Vitest | 5.0.5 | 5.1.2 |
| ws | 8.22.0 | 8.23.2 |

El alias npm `vite` se coordinó con el core `@voidzero-dev/vite-plus-core` 8.4.2000 requerido por Vite+ 1.10.0. Se instalaron las dependencias npm con `--ignore-scripts`, se regeneró el manifiesto de paquetes Laravel y se recompilaron los assets. El cambio de formato en `sas-design.css` contiene únicamente diferencias de espacios en blanco, comprobado por comparación del contenido sin esos espacios.

`composer audit --locked` y `npm audit` finalizaron con código 0 y sin avisos. No se añadieron exclusiones de vulnerabilidades ni se usaron instalaciones forzadas para eludir incompatibilidades. Este resultado corresponde a la consulta del día y no garantiza ausencia de avisos futuros.

### Batería completa y protección del ejecutor

Los doce archivos de pruebas heredadas que utilizaban `RefreshDatabase` ahora usan `DatabaseTransactions`. El esquema se prepara previamente con migraciones como `sas_owner`; las pruebas no lo recrean.

Antes de iniciar los traits de prueba, `Tests\TestCase::createApplication()` verifica entorno `testing`, conexión PostgreSQL, base configurada y base efectiva `sas_san_test`, usuario efectivo `sas_runtime` y ausencia de privilegios de superusuario/BYPASSRLS. También prohíbe los comandos destructivos de Laravel durante las pruebas.

`verificar.ps1` ejecuta toda la batería por defecto, permite `-Filter` solo como opción de diagnóstico, configura servicios locales de pruebas y restaura las variables de entorno de la consola al terminar. Los dos workflows de pruebas se actualizaron para ejecutar toda la batería como runtime después de preparar el esquema como owner. Se añadieron las regresiones Node al workflow y al comando `npm run test:scripts`.

Se comprobaron por procesos separados tres rechazos esperados: nombre de base de empresa, rol `sas_owner` y entorno `native`. Los tres fueron rechazados antes de ejecutar las pruebas. Los workflows se revisaron localmente; no se afirma una ejecución nueva en GitHub porque no se publicó el cambio.

### Verificador de archivos

`check-public-files.cjs` acepta `.env.example` tanto en la raíz como dentro de `app/`, mantiene el rechazo de configuraciones y directorios privados y revisa también las fuentes nuevas no ignoradas por Git. Una plantilla dentro de `secrets/` sigue rechazada.

Cuatro pruebas Node verificaron plantillas válidas, archivos privados/respaldos rechazados, directorios privados rechazados e identificación de un patrón sintético de credencial en una fuente nueva. La ejecución local revisó 433 archivos sin detectar patrones de claves o rutas privadas. Sigue siendo una comprobación acotada, no una certificación de ausencia de secretos.

## Verificación final

| Comprobación | Resultado |
|---|---|
| `verificar.ps1`, sin filtro ni bootstrap temporal | 160 casos: 158 aprobados y 2 omitidos; 1.477 aserciones; cero fallos |
| Concurrencia independiente | Última unidad, cupón, pago, devolución y offline aprobados |
| Rechazo de destinos inseguros de pruebas | 3 escenarios aprobados |
| Playwright sobre Microsoft Edge | 6 recorridos aprobados en aproximadamente 2,3 minutos |
| Catálogo adicional a 390 y 1440 px | HTTP 200, sin desbordamiento ni excepciones JavaScript no capturadas observadas |
| `npm run test:scripts` | 4 pruebas aprobadas |
| Formato / lint | 110 archivos con formato correcto; 94 sin errores ni advertencias de lint |
| TypeScript | Aprobado |
| Build | Aprobado con las dependencias actualizadas |
| Pint / PHPStan / Composer validate | Aprobados; PHPStan sin errores |
| Composer audit / npm audit | Sin avisos, códigos de salida 0 |
| Verificador de archivos / `git diff --check` | Aprobados |
| Datos de empresa | Las 52 tablas coinciden antes y después |
| Respaldo/restauración de prueba | Aprobados sobre base nueva, sin sobrescribir datos existentes |

Los dos casos omitidos son el registro público de personal deshabilitado deliberadamente. El registro de compradores sigue cubierto por las pruebas comerciales.

Los recorridos de navegador cubrieron acceso desde tienda pública, catálogo móvil y carrito/cotización, MFA, alta de producto y fotos, pantallas operativas/búsqueda, venta offline con recarga y sincronización sin duplicación y alta de MFA de un propietario nuevo. La captura adicional del catálogo utilizó datos sintéticos.

La restauración final creó `sas_san_restore_e6100f9a81f4`, desde `sas_san_test`. Coincidieron los conteos y sumas contemplados por el script: 174 empresas sintéticas, 241 productos, 176 pedidos, 556 movimientos y 80 ventas; también se verificaron 3 archivos privados y el rechazo de lectura sin contexto RLS. Duración de la muestra: 5,44 segundos. No se sobrescribieron `sas_san` ni `sas_san_test`; se conservaron la base restaurada y el respaldo.

## Evidencia y límites

Los registros privados y las comparaciones están en `.runtime/correcciones-2026-12-13/`, incluidos `pruebas-completas.log`, `browser.log`, `test-guards.log`, `composer-audit-final.json`, `npm-audit-final.json`, `phpstan-final.log`, `build.log`, `restauracion-final.log`, `company-before.json` y `company-after.json`. No distribuir archivos de acceso de prueba, respaldos ni configuraciones privadas junto con el código.

El servidor temporal de aceptación se cierra al terminar; PostgreSQL local se conserva disponible. El build mantiene un aviso no bloqueante sobre el paquete opcional `fontaine` para optimizar fuentes de respaldo.

No se realizaron nuevas construcciones Docker ni CI remoto, pruebas de carga, aceptación de periféricos, despliegue HTTPS o integraciones reales. Tampoco se certifican todos los dispositivos/navegadores offline, correo real, pasarelas, SUNAT, respaldo externo o recuperación ante pérdida total del disco. Las correcciones y verificaciones descritas quedan completadas para esta copia local.
