# Ventas, almacén e inventario de escritorio

Esta copia abre **exclusivamente la demostración**. Inicia `SAS SAN Escritorio Demo.lnk` o `abrir-escritorio-demo.ps1` desde la carpeta del sistema. La cabecera debe indicar **ESCRITORIO · DEMOSTRACIÓN**. Usa el acceso del propietario de demostración que ya tienes; no se cambiaron su contraseña ni su MFA.

## Cómo está organizado

| Opción | Para qué sirve |
|---|---|
| Productos | Código de barras, SKU, nombre, categoría, presentación, unidad de venta, precio y mínimo. Editar y archivar sin borrar historial. |
| Inventario → Almacenes | Depósito y tienda con existencias separadas. El catálogo del producto es único. |
| Recepción de mercadería | Ingreso de cantidad, costo, proveedor, referencia y, cuando corresponda, lote y vencimiento. |
| Traslados a tienda | Sale del depósito y queda en tránsito hasta confirmar la recepción en tienda; admite entregas parciales y daño. |
| Existencias / Kardex | Stock, disponibilidad, mínimos y movimientos por ubicación. |
| Lotes y vencimientos | Saldos por lote. Se consumen primero los lotes que vencen antes; los vencidos o bloqueados no se venden. |
| Compras y proveedores | Proveedores, documentos con varios productos, confirmación, recepción parcial y reversos auditados. Recibir desde Compras evita duplicar un ingreso. |
| Punto de venta | Escaneo, cantidades, total, cliente/DNI/RUC, cobro mixto y comprobante. |
| Caja | Fondo inicial, cobros, ingresos/retiros según permisos, arqueo y cierre. |
| Ventas realizadas | Historial, comprobante, devoluciones y reembolsos según permisos. |
| Empresa y usuarios | Nombre, dirección, datos del comprobante, medios de pago y personal. Los cambios sensibles requieren contraseña reciente. |
| Reportes y Excel | Descargas por sección o libro completo. |

El escritorio no permite abrir la tienda virtual, el registro de compradores, el diseñador de páginas ni el módulo web offline. No se borró el historial anterior.

## Registrar un producto y llevarlo a caja

1. En **Productos → Nuevo producto**, registra un nombre ficticio y un código de prueba que no esté usado.
2. Para pollo por peso selecciona **Kilogramo (kg)**, presentación **Granel** y el precio por kilo, por ejemplo **9.80**. No escribas un precio por gramo. Para una botella o paquete con precio fijo elige **Unidad**, **Paquete** o **Caja**, según cómo lo vendas.
3. En **Inventario → Recepción de mercadería → Recibir mercadería**, selecciona **Depósito Demo Escritorio**, el producto, **5.500 kg**, costo por kilo, proveedor y referencia ficticios. Puedes agregar lote y vencimiento.
4. En **Traslados a tienda → Enviar traslado**, envía **4.000 kg** a **Tienda Demo Escritorio**.
5. Usa **Recibir traslado** para confirmar esos **4.000 kg**. Antes de recibir, la cantidad sigue en tránsito y no está disponible para vender en la tienda.
6. En **Caja**, abre tu caja de **Tienda Demo Escritorio**. En **Punto de venta**, selecciónala: el almacén queda asociado automáticamente.
7. En el campo de búsqueda/escaneo, introduce el código y pulsa **Enter**. Para productos enteros, cada lectura agrega una unidad. Para kilos/litros/metros aparece la cantidad: escribe, por ejemplo, **2.350** y pulsa **Enter**.
8. Revisa el subtotal. Puedes quitar líneas sin cobrar. El stock todavía no cambia.
9. Completa el cliente y DNI/RUC cuando corresponda, selecciona el documento de demostración y registra el pago. Para probar efectivo, escribe el importe aplicado y lo recibido; el sistema calcula el vuelto.
10. Pulsa **Confirmar venta**. Solo al confirmarse se descuenta el stock de la tienda. Abre **Ver última operación** para revisar el detalle, imprimir o **Guardar comprobante PDF**.
11. Revisa el kardex y el saldo. Termina con el arqueo y cierre de caja.

Se admiten tres decimales para kg, litros y metros. Unidades, cajas, paquetes y docenas usan cantidades enteras. Cada presentación con código/precio propio se registra como un SKU separado; abrir una caja para convertirla en unidades no es una conversión automática implementada.

### Productos ficticios ya preparados

La aceptación dejó estos productos en **Tienda Demo Escritorio**, sin borrar las pruebas anteriores:

| Producto | Código para copiar en escaneo | Precio | Saldo en tienda al terminar la prueba |
|---|---|---|---|
| Pollo fresco DEMO 1797966516952 | `0017979665169521` | S/9.80 por kg | 1.650 kg |
| Abarrote DEMO 1797966516952 | `0017979665169522` | S/3.50 por unidad | 4 unidades |

Para probar con esos saldos, abre una nueva caja de esa tienda, escanea el pollo e introduce **0.500 kg**, y después escanea una unidad del abarrote: total **S/8.40**. Con efectivo aplicado8.40 y recibido10.00 el vuelto es **S/1.60**. El pollo debe quedar en1.150kg y el abarrote en3un. El lote del pollo vence el29/12/2026; si ya venció, el rechazo es correcto: registra una nueva recepción con su lote real y fecha vigente, sin modificar el vencimiento del lote anterior.

## Probar pago mixto

El ejemplo **2.350 kg × S/9.80 + 2 unidades × S/3.50** suma **S/30.03**. Puedes aplicar **S/10.03 en efectivo**, recibir **S/20.03**, agregar **Yape S/10.00** y **Tarjeta S/10.00** con referencias ficticias y marcar la comprobación de esos pagos. El vuelto es **S/10.00**. El cajón aumenta **S/10.03**; los otros **S/20.00** aparecen separados por medio de pago.

Se pueden habilitar efectivo, Yape, Plin, tarjeta, transferencia, BCP y vale/voucher. Son registros manuales; el sistema no consulta cuentas ni efectúa cargos bancarios. En la demostración usa referencias ficticias. En operación real un pago digital se registra después de comprobarlo en la cuenta o terminal.

## Descargar a Excel

La versión actual genera tablas estructuradas reales: usa la flecha de cada encabezado para filtrar u ordenar. La fila inferior muestra cuántas filas quedan visibles y recalcula los importes con el filtro; Resumen sigue el filtro de Ventas. Se fijan encabezados e identificación al desplazarse. Las fechas son ordenables y los códigos conservan ceros iniciales. Puedes seleccionar almacén/tienda además del período antes de descargar. Para incorporar ventas nuevas vuelve a descargar: el Excel no sincroniza cambios con el sistema. Los cuadros PivotTable son una ampliación distinta y todavía no se incluyen. Consulta [la auditoría y pendientes](AUDITORIA_EXCEL_Y_POS_2026-12-23.md).

1. Abre **Reportes y Excel**.
2. Si necesitas un período, completa **Desde** y **Hasta**. Las fechas usan hora de Lima.
3. En **Libro completo del negocio**, pulsa **Descargar Excel .xlsx**; también puedes elegir una sección.
4. Abre el archivo descargado en Excel o una aplicación compatible.

El libro tiene **23 hojas**: Resumen, Productos, Almacenes, Inventario, Valorización, Proveedores, Clientes, Compras, Recepciones, Traslados, Lotes, Kardex, Ventas, Detalle_ventas, Pagos, Creditos, Devoluciones, Reembolsos, Caja, Movimientos_caja, Ventas_dia, Ventas_producto y Ventas_cajero. Las tres últimas son tablas dinámicas nativas. También puedes descargar **Tablas dinámicas: día, producto y cajero** como análisis independiente de seis hojas. [Filtros, actualización y criterios de cálculo](TABLAS_DINAMICAS_EXCEL.md).

Las cantidades se exportan en kg/L/m/unidades según el producto y los importes en soles. Los códigos conservan sus ceros iniciales. Las fechas filtran movimientos; maestros, inventario, valorización, lotes y créditos muestran el estado actual. El costo promedio incluye mercadería en tránsito y señala cuando falta completar costos. Cada hoja admite hasta 100.000 filas: si se supera, se solicita reducir el período; no se entrega un archivo truncado.

El propietario descarga el libro completo. Caja descarga sus ventas/pagos/turnos autorizados; almacén descarga sus movimientos e inventario permitido; catálogo descarga productos. Los permisos se comprueban en el servidor.

## Alcance de esta entrega

Los comprobantes PDF/impresos son **DE DEMOSTRACIÓN, SIN VALIDEZ FISCAL, NO ENVIADOS A SUNAT**. Se conserva la separación entre esta copia y la empresa real. SUNAT requiere configurar y validar la emisión con el proveedor elegido; no se activó esa integración.

El lector se prueba como entrada de teclado con Enter y el peso se introduce manualmente. Queda validar el lector USB, el protocolo de una balanza y la impresora físicos que se vayan a usar. El ejecutable utiliza el entorno portátil de este equipo; todavía no es un instalador autónomo firmado para otra computadora ni una instalación validada para varias cajas en red. El catálogo admite los productos que registres; no descarga una base universal de productos de supermercados.

Para evidencia técnica y repetición de pruebas, consulta [APP_ESCRITORIO.md](APP_ESCRITORIO.md).
