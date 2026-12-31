# Propuesta: SAS SAN Escritorio

Documento histórico del diseño inicial. La aplicación Windows de demostración ya se implementó después de esta propuesta: consultar [estado actual, uso y evidencia](APP_ESCRITORIO.md). El boceto y las listas de pendientes de este documento corresponden a la fase de diseño y no sustituyen ese estado vigente. Se revisaron las 13 imágenes del primer ZIP y las seis del segundo ZIP facilitados por el usuario. Durante esa fase de diseño no se modificó código operativo ni se conectó a la base empresarial.

El objetivo es una aplicación Windows instalada, con acceso directo, ventana propia y operación de ventas, inventario y caja desde el equipo. Se conserva Laravel/Vue/PostgreSQL conforme a las instrucciones del proyecto.

## Qué muestran las referencias

Las capturas corresponden a una transmisión de otro programa. Se usan como referencia visual y funcional. La publicidad, los comentarios de la transmisión y los datos comerciales visibles no son instrucciones para SAS SAN ni acreditan prestaciones verificadas de ese programa.

| Captura: hora y sufijo del nombre | Elementos observados |
| --- | --- |
| 8.43.59, sin sufijo | Vista previa del ticket; opciones A4, 80 mm y PDF. |
| 8.43.59 (1) | Ventana de pago: comprobante, medio, descuento, crédito, fraccionamiento y vuelto. |
| 8.43.59 (2) | Edición de cantidad y precio, unidad, lote/vencimiento y aviso de disponibilidad insuficiente. |
| 8.43.59 (3) y (4) | Detalle del mismo producto, lote, stock y subtotal por cantidad. |
| 8.43.59 (5) y (6) | Punto de venta: buscador y tabla de productos a la izquierda; venta y total a la derecha; turno y estado de caja arriba. |
| 8.44.00, sin sufijo, y (1) | Kardex: operación, referencia, motivo, lote, vencimiento, ingresos, salidas y saldo. |
| 8.44.00 (2) | Inventario: ficha lateral, ubicación, stock, estados y acceso al kardex. |
| 8.44.00 (3) | Búsqueda de inventario mediante código de barras. |
| 8.44.00 (4) | Ticket presentado para impresión en navegador. |
| 8.44.00 (5) | Exportación a Excel con hojas de resumen, ingresos, salidas y kardex. |

## Organización propuesta

Menú lateral con iconos y nombres visibles; las opciones se filtran por permisos comprobados en el servidor. Cabecera con empresa, local, caja/turno, usuario, ambiente y estado del servicio local. El cajero entra directamente a Ventas; el propietario tiene acceso al resumen administrativo.

| Módulo | Contenido propuesto |
| --- | --- |
| Inicio | Ventas y cobros del día, cajas abiertas, alertas de stock y vencimientos cuando estos se implementen. |
| Ventas / POS | Escanear, buscar, añadir, cambiar cantidades autorizadas, suspender/recuperar venta y cobrar. |
| Caja | Apertura, movimientos con motivo, cobros por medio, arqueo, diferencia y cierre por turno. |
| Productos | Nombre, SKU, código de barras, categoría, unidad, costo, precios, fotos y stock mínimo. |
| Inventario | Existencias por almacén y ubicación, entradas, transferencias, ajustes, conteos y kardex. Lotes y vencimientos requieren ampliar y validar el modelo actual. |
| Compras y proveedores | Compra, recepción parcial, costo y reposición; registro de proveedor. |
| Clientes | Datos de identificación, historial, crédito y abonos según permisos. |
| Ventas realizadas | Consulta, devolución, reembolso y reimpresión auditada. |
| Reportes | Ventas, cobros, compras, márgenes y movimientos; exportaciones según alcance validado. |
| Configuración | Empresa, empleados, permisos, impresoras, respaldos y actualizaciones. |

El catálogo online y los pedidos web no deben ocupar la pantalla principal del cajero. Su disponibilidad futura es una decisión de producto; esta propuesta no borra datos ni elimina módulos existentes.

## Almacenes dentro de Inventario

Ampliación de orientación a partir del segundo ZIP: se revisaron otras seis imágenes, de historial de ventas, comprobante, POS (dos capturas), resumen y acceso. No muestran una pantalla específica de almacenes ni permiten acreditar cómo funciona el traslado en el programa de referencia. Sus anuncios y comentarios no son instrucciones del usuario.

La estructura recomendada es un módulo **Inventario** con estas opciones: Existencias, Almacenes, Recepciones, Traslados, Conteos/ajustes y Kardex. Compras conserva el documento del proveedor y enlaza con la recepción; no se registran dos ingresos para la misma mercadería.

- **Producto**: ficha única, SKU, código y precio. No se duplica el producto para cada almacén.
- **Almacén**: lugar donde se controla stock. Puede ser el depósito principal, la tienda/sala de ventas u otra sucursal. Un estante es una ubicación interna; no necesita ser un almacén independiente.
- **Inventario**: cantidades y movimientos de cada producto en cada almacén.
- **Traslado/reposición**: lo que el usuario llama «jalar» mercadería. Sale del origen, queda en tránsito cuando corresponde y entra al destino al confirmar la recepción. No es compra ni venta y no aumenta el total empresarial.
- **Caja**: cobra ventas. Cada puesto debe quedar asociado al almacén de venta correspondiente; varias cajas de la misma tienda pueden compartir ese stock. El diseño propone una asignación clara, en lugar de exigir que el cajero escoja arbitrariamente un almacén en cada venta.

Ejemplo ficticio: se reciben 100 unidades en el depósito. Se despachan 20 hacia tienda: depósito 80, tránsito 20, tienda 0. Tras recibirlas: depósito 80, tránsito 0, tienda 20. Se cobran 3 en tienda: depósito 80, tienda 17, total empresarial 97. Escanear solo prepara la venta; cobrar confirma la salida. No se deben descontar simultáneamente depósito y tienda por la misma venta.

Si no hay depósito separado, basta un único almacén «Tienda principal» y no se necesitan traslados artificiales. Para depósito más sala de ventas, se controlan los dos saldos. El POS debe vender del saldo disponible de su tienda; si falta, se repone mediante traslado con permisos y recepción. La reposición no se simula copiando existencias.

Revisión estática del código actual: `Commerce::transfer` registra salida a tránsito y `receiveTransfer` registra recepción; `stock_positions` separa existencias por empresa/almacén/producto. `Business.vue` ya ofrece crear almacén, recibir, trasladar y recibir traslado, y POS permite seleccionar almacén. Existe una prueba de recepción parcial y conservación de unidades en `CommerceTest.php`. No se ejecutó esa prueba de nuevo durante esta orientación, ni se crearon almacenes reales. Quedan pendientes la presentación de escritorio y validar la asignación de caja/local en el diseño final.

## Pantalla de ventas (distribución propuesta)

El boceto está en [sas-san-escritorio.svg](../output/diseno/sas-san-escritorio.svg). Es una imagen de diseño con datos ficticios, no una captura de una conversión ejecutada.

- Izquierda: escaneo enfocado por defecto, búsqueda por nombre/SKU y productos con precio y stock. Una lectura normal añade una unidad sin abrir ventanas; los detalles se abren únicamente al solicitarlos.
- Derecha: líneas de la venta, cantidad, precio, subtotal, cliente, total grande y botón Cobrar.
- Cobro: modal de medio de pago, importe recibido, vuelto y confirmación; condiciones de crédito y pagos digitales conservan los permisos del servidor.
- Después del cobro confirmado: venta y movimiento de caja registrados, stock descontado una sola vez y opción de ticket/reimpresión. Un fallo de impresión no debe repetir el cobro.
- Atajos propuestos, todavía sin implementar: F2 buscar, F4 cliente y F8 cobrar. Se deben comprobar con el lector y teclado reales antes de aceptarlos.

## Arquitectura recomendada

Electron es la opción propuesta para la ventana Windows y las funciones del equipo. La interfaz sigue construida con Vue; las reglas de negocio permanecen en Laravel y los datos en PostgreSQL. Ser una aplicación de escritorio no obliga a reescribir esas partes. Electron utiliza tecnologías web dentro de una aplicación instalada; no equivale a una reescritura en controles nativos de Windows.

```text
Acceso directo SAS SAN
          |
Aplicación Windows (Electron + interfaz Vue)
          |
Servicio local Laravel / PHP
          |
PostgreSQL local
```

En una sola computadora los servicios se preparan y arrancan desde la aplicación, sin exigir una consola al operador. El arranque debe comprobar que el servicio corresponde a la instalación esperada; no debe cambiar automáticamente una base o iniciar migraciones privilegiadas desde el proceso de caja.

Para varias cajas conectadas a la red del local, cada computadora tendrá su aplicación y todas usarán un único servicio Laravel con una única base. Las cajas no recibirán credenciales SQL ni mantendrán copias independientes del stock. El acceso de red requiere configurar y probar HTTPS, autenticación y permisos; no se abre PostgreSQL a los puestos de caja.

La instalación definitiva debe separar archivos del programa de los datos persistentes. Una actualización no debe sobrescribir la base, archivos privados ni claves. El instalador no debe incluir cuentas o bases de esta computadora. La firma y distribución de un instalador quedan pendientes; no se ha generado un ejecutable o instalador en esta revisión.

### Uso sin internet

Con servicios y base en el local, las operaciones locales se diseñan para no depender de internet. Se deben incluir los recursos visuales y probar el arranque y el ciclo de venta con internet desconectado. Si hay varias cajas, la computadora servidora y la red local deben seguir disponibles. Perder el servidor es distinto de perder internet: el módulo offline existente tiene su propio mecanismo de asignación y conciliación, que debe conservarse y probarse específicamente en el escritorio.

La emisión fiscal y los servicios externos no se vuelven offline por instalar una aplicación. Hoy SAS SAN entrega documentos internos y no tiene emisión SUNAT activa. No se presentarán tickets internos como boletas o facturas aceptadas por SUNAT. Esa integración y su validación requieren un alcance posterior y autorización explícita.

### Seguridad y datos

La ventana debe usar aislamiento de contexto, sandbox, integración Node desactivada en el contenido y navegación restringida. Cualquier puente de impresión/archivos debe validar el origen y sus parámetros. No se dará al contenido acceso genérico al sistema de archivos o a ejecutar comandos. Referencia: [seguridad oficial de Electron](https://www.electronjs.org/docs/latest/tutorial/security).

Se mantienen MFA, roles y controles de negocio. El servicio utiliza `sas_runtime` sin superusuario ni BYPASSRLS; las migraciones se realizan por un proceso separado como `sas_owner`. Los importes siguen siendo enteros en céntimos. La aplicación de escritorio no sustituye estas protecciones.

## Qué se conserva y qué falta

Ya existe una base funcional de productos/códigos, ventas POS, caja, inventario, compras, clientes y permisos. El escaneo seguido de Enter, acumulación de total y descuento al cobrar tienen evidencia previa en la demostración; véase [ESCANEO_POS.md](ESCANEO_POS.md). Esa evidencia no prueba una aplicación Electron, impresoras o lectores físicos.

Faltan la aplicación Windows y su ciclo de servicios, la adaptación de pantallas, impresión integrada y empaquetado/actualización. Lotes/vencimientos, ubicaciones detalladas, precios por presentación, suspensión de ventas y paridad exacta con las exportaciones de las imágenes necesitan revisar el modelo y validar cada ampliación; no se asumen terminados por aparecer en la referencia.

## Orden de implementación y aceptación

1. Crear la ventana Windows de demostración, perfil propio, navegación restringida y arranque controlado de servicios. No incluir secretos del repositorio o del equipo en el paquete.
2. Adaptar POS a la distribución propuesta y verificar escaneo repetido, cola de lecturas, sumas, vuelto, falta de stock y reintentos sin doble cobro.
3. Organizar inventario/kardex y caja; definir y migrar de forma incremental las ampliaciones necesarias, ensayándolas primero con datos ficticios.
4. Integrar la impresora seleccionada: 58/80 mm, selección de impresora, reimpresión y fallo de papel. Probar también el lector físico; no basta con simular Enter.
5. Preparar el instalador y probar instalación limpia, actualización conservando datos, cierre/reinicio, internet desconectado y restauración en una base nueva. La demo usa exclusivamente `sas_san_test`; nunca se valida aislamiento con SQLite.
6. Antes de usar la empresa real: respaldar, comprobar recuperación y ejecutar una actualización incremental revisada. No se borran ventas, no se restablecen contraseñas/MFA y no se ejecuta `migrate:fresh` sobre la empresa.

La revisión actual solo produjo esta especificación y el boceto; no ejecutó pruebas funcionales nuevas del programa porque no cambió código operativo. No se activaron integraciones, no se publicaron archivos y no se accedió a los datos de la empresa.
