# SAS SAN Escritorio — demostración Windows

La entrega vigente es el instalador independiente de escritorio Windows. Consulta [instalación y perfiles](INSTALACION_ESCRITORIO.md) para crear una central nueva. Esta página conserva las pruebas de la demostración portátil del repositorio, con su propio acceso directo y entorno.

Actualización vigente de Excel: **23 hojas, 19 tablas estructuradas y tres PivotTables por día, producto y cajero**, además del análisis independiente de seis hojas. Se comprobaron ambas descargas en el ejecutable y apertura, filtros y actualización en Microsoft Excel. [Uso y evidencia](TABLAS_DINAMICAS_EXCEL.md). La [auditoría anterior de Excel y escaneo](AUDITORIA_EXCEL_Y_POS_2026-12-23.md) conserva los pendientes de operación real. La [guía](MINIMARKET_ESCRITORIO.md) mantiene el recorrido seguro de demostración. El usuario todavía no dispone de lectora; la aceptación física sigue pendiente. Las cifras de 20 hojas en la aceptación original más abajo describen aquella versión.

## Ampliación minimarket vigente — 22/12/2026

[Guía paso a paso de productos, almacén, cobro y Excel](MINIMARKET_ESCRITORIO.md). Implementados productos por unidad, kg, litro, metro, caja, paquete y docena; recepción, traslado y recepción parcial en tienda; inventario/kardex; compras; lotes y vencimientos; POS; devoluciones/reembolsos y caja. El escritorio bloquea por servidor tienda virtual, registro de compradores, diseñador y offline web. El código web histórico se conserva fuera de `BUSINESS_RETAIL_ONLY` para no alterar la empresa existente.

Cantidades enteras en gramos/mililitros/milímetros o presentaciones completas y dinero en céntimos. Unidades y escala quedan registradas en ventas/recepciones/compras. No se permite cambiar la unidad de productos con movimientos. Los traslados conservan lotes/vencimientos; las salidas consumen primero el próximo vencimiento y rechazan mercadería vencida/bloqueada, usando medianoche de Lima. El peso se introduce manualmente al escanear.

Excel real mediante OpenSpout 5.16.0: Resumen y 19 hojas, períodos, cantidades según unidad, soles, códigos con ceros iniciales como texto y fórmulas desactivadas. Se genera dentro de la transacción RLS y se elimina el temporal privado al enviar; límite explícito de 100.000 filas por hoja. Caja/almacén/catálogo tienen reportes y alcance restringidos. Exportar, buscar productos/clientes y operar usan contadores independientes para evitar bloqueos cruzados.

Efectivo, Yape, Plin, tarjeta, transferencia, BCP y vale/voucher son registros manuales configurables. En retail el cajero confirma los digitales con referencia después de comprobarlos; solo efectivo modifica el arqueo. No hay cargos bancarios. El comprobante muestra cliente/DNI/RUC y marca **DE DEMOSTRACIÓN / SIN VALIDEZ FISCAL**. El puente Electron guarda únicamente PDF mediante diálogo nativo; valida origen, frame y ruta y vuelve a comprobar la navegación antes de escribir. No expone archivos ni comandos genéricos.

Migración incremental `2026_12_22_000019` aplicada **solo a sas_san_test como sas_owner**: unidades, costos, lotes y movimientos inmutables con FORCE RLS. Runtime sas_runtime sin BYPASSRLS. Sin `migrate:fresh`, reinicializaciones ni cambios de cuentas/MFA empresariales. Las **52 tablas de sas_san coinciden byte a byte** en los manifiestos antes/después, ambos SHA-256 `84cccf7de4d023ad45d2b4b63b8a7e964cf6794fefd5ee47a61960799d089953`.

Evidencia final:

- **191 casos PHP: 189 aprobados, 2 omitidos, 2.091 aserciones**. Incluyen peso/céntimos, compras parciales/reversos, devoluciones, FEFO, medianoche de Lima, permisos de Excel, descarga después de doce operaciones, RLS e inmutabilidad de lotes.
- Cinco carreras de procesos: última unidad, cupón, cobro, devolución y offline. Se conserva la regresión del offline histórico aunque no se ofrezca en escritorio retail.
- **13 pruebas Node**, formato/lint, tipos Vue, build, Pint y PHPStan aprobados. Auditorías Composer/npm app/npm escritorio sin avisos actuales; actualización compatible de Fortify/Commonmark y dependencias.
- Ejecutable Windows con propietario/MFA normales: configuración ficticia, dos productos por interfaz, ingreso5.500kg/12un, traslado4.000kg/6un con recepción parcial, escaneo2.350kg+2un, **S/30.03**, efectivo10.03+Yape10.00+tarjeta10.00, vuelto10.00. Stock: depósito1.500kg/6un, tienda1.650kg/4un. Reintento sin duplicar, venta sin stock rechazada, cierre y ausencia de errores JavaScript observados.
- PDF guardado con botón/puente nativo y Excel descargado desde Reportes. Un lector separado abrió sus **20 hojas** y contrastó códigos, peso, total, tres pagos y saldo3.150kg. Ejemplos ficticios: [Excel](../output/excel/SAS-SAN-demostracion-tablas-dinamicas.xlsx), [PDF](../output/pdf/Boleta_demo_minimarket.pdf).

Evidencia privada en `.runtime/retail-completo/`: `php-final.log`, `native-retail.log`, `acceptance-result.json`, `workbook-validation.json`, capturas, auditorías y `company-comparison.json`. Los productos de prueba se conservaron, sin limpiar ni recrear la demo. El Excel de ejemplo se descargó antes del cierre del turno; una descarga nueva de Caja incluye su cierre posterior.

Repetir con la app cerrada: `npm --prefix app/desktop run test:retail`. El lector independiente `app/desktop/verify-retail-workbook.php` recibe rutas del Excel y del JSON de aceptación, sin conectar a bases. Los accesos ficticios permanecen privados y no se regeneran ni incluyen en el ejecutable.

SUNAT real, configuración tributaria del catálogo, balanza/lector/impresora físicos, varias cajas en red, instalador autónomo firmado y adopción empresarial siguen pendientes de configuración y aceptación. No se publicó ni se activaron integraciones. El formato DEMO no es emisión fiscal. Los apartados siguientes conservan la primera versión y su evidencia histórica, actualizada por esta ampliación.

## Primera versión de escritorio — historial anterior

Aplicación Windows implementada para esta instalación, con ventana, icono y menú propios. Conserva Laravel/Vue/PostgreSQL. La aplicación abre exclusivamente la demostración `sas_san_test`; todavía no se ha habilitado el uso de la empresa real desde el escritorio.

## Abrir

Abrir **SAS SAN Escritorio Demo.lnk** en la carpeta del sistema. También puede ejecutarse:

```powershell
.\abrir-escritorio-demo.ps1
```

Ejecutable: `output/escritorio-demo/SAS SAN Demo-win32-x64/SAS SAN Demo.exe`. Mantener completa esa carpeta y el proyecto en su ubicación actual. El ejecutable utiliza el PHP/PostgreSQL portátil ya existente y una referencia local al proyecto; esta entrega no es un instalador autónomo para otras computadoras. Para el uso diario de esta copia no se necesita ejecutar Node ni abrir un navegador.

La sesión es independiente de la demostración del navegador. Usa los accesos ficticios del propietario ya preparados; no existen claves universales ni se cambiaron contraseñas o MFA. Si la sesión de aceptación sigue abierta, la aplicación entra directamente al POS de la demostración.

## Organización implementada

- **Inventario → Almacenes**: ubicaciones con nombre y sucursal; creación por propietario.
- **Inventario → Recepción de mercadería**: ingreso al almacén elegido, producto, unidades, costo, proveedor y referencia. Las recepciones de compras ya registradas se hacen desde Compras para evitar duplicar el ingreso.
- **Inventario → Traslados a tienda**: despacho desde origen, seguimiento de unidades en tránsito, recepción parcial o total y unidades dañadas bloqueadas. La tabla conserva historial y paginación.
- **Inventario → Existencias / Kardex**: saldos por almacén, disponibilidad, mínimos y movimientos; la paginación conserva la pestaña correspondiente.
- **Ventas / POS**: escáner y tabla de productos a la izquierda; líneas de venta, subtotal y cobro a la derecha. Una lectura seguida de Enter agrega una unidad. Al seleccionar una caja, se selecciona y fija su almacén de venta. El servidor vuelve a comprobar esa relación.
- **Caja**: apertura, ingresos/retiros según permisos, cobros, arqueo y cierre. El vuelto estimado se muestra durante el cobro y se confirma en la operación registrada.
- **Comprobante**: vista de operación y ticket interno imprimible. Se verificó generación de PDF desde Electron. No hay emisión SUNAT activa.

Menú Windows: F6 abre POS, F7 inventario y F9 caja. Los permisos del servidor siguen aplicándose aunque el usuario navegue por el menú de escritorio.

## Prueba manual con los datos ficticios

1. Confirma que la cabecera indique **ESCRITORIO · DEMOSTRACIÓN**.
2. En Inventario → Almacenes encontrarás **Depósito Demo Escritorio** y **Tienda Demo Escritorio**.
3. En Traslados a tienda puedes consultar el despacho y su recepción. Para una prueba nueva, recibe mercadería ficticia y registra un traslado; confirma la recepción antes de venderla.
4. En Caja abre tu propia caja, seleccionando **Tienda Demo Escritorio** y el fondo inicial que quieras usar en la demostración.
5. En POS selecciona esa caja. El almacén queda asociado automáticamente. Busca un producto ficticio o introduce su código y pulsa Enter por cada unidad.
6. Completa efectivo aplicado y recibido; revisa el vuelto y confirma. El stock se descuenta del almacén de la caja únicamente cuando se confirma el cobro.
7. Revisa la operación y el kardex. Cierra y arquea tu caja al terminar.

La aceptación dejó un producto nuevo de prueba en cada ejecución; los resultados y el último código utilizado están en el archivo privado `.runtime/desktop-demo/acceptance-result.json`. Las cajas usadas por la prueba se cerraron. No se eliminaron los productos ni se recreó la demostración.

## Aislamiento y arranque

Código de la ventana en `app/desktop/`. Al arrancar:

1. Comprueba la empresa ficticia existente, sin sembrar cuentas ni modificar sus claves.
2. Inicia el PostgreSQL existente si es necesario, sin `initdb`, reinicialización ni migraciones.
3. Fuerza `APP_ENV=testing`, PostgreSQL `sas_san_test`, `sas_runtime`, correo `array` y documentos internos; anula `DB_URL` y `DATABASE_URL` heredados.
4. Consulta base y rol efectivos y rechaza superusuario/BYPASSRLS antes de iniciar el servicio web.
5. Inicia su propio proceso PHP en `127.0.0.1:8110`. Verifica de nuevo el servicio mediante un nonce aleatorio propio del proceso. Un puerto ocupado por otro proceso no se reutiliza.
6. Usa perfil, cookies, sesiones, caché y registros separados bajo `.runtime/desktop-demo/`. Las imágenes ficticias siguen en el almacenamiento privado de pruebas existente.

Al cerrar termina su propio proceso PHP. No detiene el PostgreSQL compartido ni otros servidores. La ventana usa sandbox, aislamiento de contexto e integración Node desactivada; bloquea nuevas ventanas y solicitudes/navegaciones fuera del origen de la demostración. No expone un puente genérico de archivos o comandos.

La ruta de comprobación permanece oculta salvo modo de demostración, entorno testing y nonce correcto. No devuelve contraseñas ni secretos MFA. El proceso comercial no utiliza `sas_owner`; ese rol se conserva para migraciones y la comprobación independiente de solo lectura de la empresa.

## Evidencia

Pruebas comerciales PHP en PostgreSQL: **179 casos, 177 aprobados, 2 omitidos y 2.004 aserciones**. Cinco carreras de procesos aprobadas: última unidad, cupón, cobro, devolución y offline. Los dos casos omitidos corresponden al registro público de personal deshabilitado.

El recorrido automatizado abrió el ejecutable Windows real e inició sesión con contraseña y MFA del propietario ficticio. Verificó:

- Registro y consulta de almacenes; ingreso de 100 unidades.
- Despacho de 20: depósito 80, destino sin unidades recibidas y 20 en tránsito.
- Recepción parcial de 8; rechazo de 13 adicionales cuando solo quedaban 12; recepción posterior de esas 12.
- Tres lecturas del código, subtotal S/37.50 y stock de tienda todavía en 20 antes del cobro.
- Cobro con S/40.00 recibido, vuelto S/2.50, saldo final depósito 80 + tienda 17 = 97.
- Reintento del mismo cobro sin segundo cargo ni otra salida.
- Rechazo de una venta de 18 cuando tienda tenía 17, conservando las 80 unidades de depósito y el saldo de caja.
- Generación de ticket PDF interno y cierre de caja con el importe esperado.
- Ausencia de excepciones JavaScript observadas, aislamiento Node/sandbox y bloqueo de solicitudes hacia el servidor principal.

Cuatro pruebas Node comprueban el origen permitido, el rechazo de un servicio/base/rol distintos, la lectura literal de configuración y la sobrescritura de variables heredadas que pudieran apuntar a la empresa. Formato/lint, tipos de Vue, build, Pint y PHPStan se comprobaron por separado. La auditoría final de las dependencias de escritorio reporta cero avisos, incluidas herramientas de construcción: se retiró el empaquetador que incorporaba `plist` afectado y se usa empaquetado Windows desde los binarios oficiales de Electron con edición de recursos Windows.

Registros privados en `.runtime/desktop-demo/`: `php-tests.log`, `acceptance.log`, `acceptance-result.json`, capturas, `ticket-interno.pdf`, `desktop-unit.log`, `npm-audit.json`, análisis estático y huellas de la empresa. La comparación de las 52 tablas se registra en `company-comparison.json`. No se ejecutó `migrate:fresh`, no hubo migraciones y no se cambiaron cuentas, MFA o configuración privada de la empresa.

## Construir y repetir

Con el ejecutable cerrado:

```powershell
npm --prefix app/desktop ci
npm --prefix app/desktop test
npm --prefix app/desktop run package
npm --prefix app/desktop run test:acceptance
.\scripts\crear-acceso-escritorio.ps1
```

El empaquetado incluye únicamente ventana, configuración de paquete e icono, además del runtime oficial Electron. No copia el backend, `.env`, cuentas, bases o respaldos privados al ejecutable. La referencia al proyecto es local y no contiene credenciales. No se ha publicado la aplicación ni se ha preparado una entrega para otro propietario.

## Pendiente antes de uso real

El lector se simuló como teclado con Enter: queda la aceptación del lector USB real. El PDF se generó sin imprimir en una impresora física; faltan sus pruebas de papel, formato y reimpresión. No se probaron aquí varias computadoras/cajas en red, recuperación ante caída completa del equipo, instalador firmado, actualización en otra computadora ni emisión fiscal. Lotes y vencimientos de las imágenes continúan como ampliación pendiente.

La adopción por la empresa real requiere respaldo y restauración comprobados y una configuración de producción separada. Esta entrega de escritorio solo acepta la demostración por diseño. La arquitectura sigue el [empaquetado oficial de Electron](https://www.electronjs.org/docs/latest/tutorial/application-distribution) y su [guía de seguridad](https://www.electronjs.org/docs/latest/tutorial/security).
