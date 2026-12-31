# Tablas dinámicas de ventas

Implementadas y comprobadas el 26/12/2026 en la demostración. Son tres objetos PivotTable reales de Excel, editables y actualizables desde las tablas de origen incluidas en el archivo. No necesitan macros ni una conexión a la base de datos.

## Descargar y probar

1. Entra como propietario en **SAS SAN Escritorio · DEMOSTRACIÓN**.
2. Abre **Reportes y Excel**. Puedes seleccionar **Almacén / tienda**, **Desde** y **Hasta** antes de descargar.
3. Descarga **Tablas dinámicas: día, producto y cajero** para obtener seis hojas: Resumen, Ventas, Detalle_ventas, Ventas_dia, Ventas_producto y Ventas_cajero. **Libro completo del negocio** incluye estas tres vistas dentro de sus 23 hojas, además de las 19 tablas estructuradas existentes.
4. Abre el archivo en Microsoft Excel. En las tres últimas hojas, usa los desplegables de filtro encima de los encabezados. Día permite filtrar almacén y cajero; Cajero permite filtrar día y almacén; Producto permite filtrar día, almacén y cajero.
5. Para cambiar el cruce de información, selecciona una celda del análisis y abre la lista de campos de la tabla dinámica. Puedes ordenar las filas y reorganizar los campos.
6. Usa **Datos → Actualizar todo** si modificas las tablas **SAS_ventas** o **SAS_detalle_ventas** dentro de una copia del archivo. Su origen es el nombre de la tabla, por lo que incluye nuevas filas agregadas a ella.

Las operaciones nuevas del sistema requieren **volver a descargar** el reporte. «Actualizar todo» recalcula la copia local; no consulta al sistema ni escribe sobre él. Los filtros de columna de las hojas de origen modifican sus subtotales y el Resumen, pero las tablas dinámicas tienen sus propios filtros y consideran todas sus filas de origen al actualizar.

## Qué representa cada análisis

| Vista | Filas | Medidas |
|---|---|---|
| Ventas_dia | Día de venta en Lima | Número de ventas, venta bruta, devoluciones, venta neta |
| Ventas_producto | Producto identificado por SKU y unidad vendida | Cantidad vendida, devuelta y neta; importe vendido, devuelto y neto |
| Ventas_cajero | Usuario que registró la venta, con identificador | Número de ventas, venta bruta, devoluciones, venta neta |

Solo se incluyen ventas POS confirmadas. Se cuenta una venta una vez, aunque tenga varios medios de pago. Una venta a crédito también pertenece a su emisor; este análisis no es una conciliación de efectivo ni de cobros posteriores. El cajero procede del primer evento de creación de la venta; si falta ese historial se muestra **Sin identificación histórica**.

Las fechas agrupan y filtran por la venta original en **America/Lima**. Las devoluciones son el importe acumulado asociado a esas ventas al descargar, incluso si se registraron después del período de venta; para estudiar la fecha de devolución utiliza la hoja Devoluciones del libro completo. La venta neta equivale a la venta bruta menos esas devoluciones. Los importes por producto proceden de sus líneas y no incluyen el cargo de entrega, que sí puede formar parte del total de la venta. No se suman kilos y unidades en un total general de cantidades.

Los importes conservan céntimos y las cantidades admiten tres decimales. Fechas ordenables, títulos, encabezados fijos, formato monetario, filas ordenadas, filtros y estilo nativo de tabla dinámica facilitan la revisión y la impresión horizontal. El formato de cada hoja se conserva al recalcular. No se han añadido gráficos ni segmentadores.

## Evidencia y protección de datos

La exportación conserva el filtro de empresa por RLS y los almacenes autorizados. El nuevo análisis y el libro completo están autorizados únicamente al propietario; los permisos limitados de caja y almacén permanecen vigentes. Las cachés contienen las mismas filas exportadas, con datos literales y XML escapado. No hay vínculos externos, consultas al abrir ni conexiones a servicios reales. La descarga desde la aplicación se registra en la auditoría de la demostración.

Se probaron ambas descargas desde el ejecutable. Microsoft Excel abrió normalmente el libro de 23 hojas, contó 19 tablas y tres PivotTables con dos cachés locales y verificó nueve ventas por **S/314.65**, filtros de día/cajero/almacén y cantidades por SKU y unidad. Al añadir temporalmente una venta de S/42.10 y una línea de 0.125kg, las tres vistas se actualizaron con cantidades e importes exactos. Se eliminaron esas filas de la copia y se cerró sin guardar. El análisis descargado filtrando el 22/12/2026 y la tienda de demostración mostró siete ventas por **S/232.62** en sus seis hojas. También se comprobó un período sin ventas: seis hojas, tres PivotTables actualizables y origen vacío; Excel puede mostrar celdas vacías cuando no hay datos.

Las regresiones PostgreSQL cubren fechas a ambos lados de medianoche de Lima, devolución de 0.350kg por S/3.43, venta neta S/19.60, emisor sin duplicarse por eventos o pagos, fallback histórico, filtros y permisos. Los encabezados y las relaciones de comentarios se conservan al añadir los PivotTables. Un origen vacío mantiene la fila estructural vacía de Excel y no inventa ventas.

Suite completa en PostgreSQL: **194 casos, 192 aprobados, dos omitidos y 2.165 aserciones**; cinco carreras y 13 pruebas Node aprobadas. Pint, PHPStan, comprobaciones de frontend, tipos y compilación aprobados. Se compararon **52 tablas empresariales con huellas idénticas antes y después**.

Evidencia privada reproducible en `.runtime/pivot-retail/`: exportadores READ ONLY, descargas, validaciones de Excel, pruebas automatizadas, vistas PDF y huellas de tablas empresariales. No se han realizado migraciones ni borrados, restablecimientos de cuentas, cambios de MFA, publicaciones o activaciones de integraciones. Los pendientes de SUNAT, periféricos físicos, instalador autónomo y aceptación empresarial de la auditoría anterior siguen pendientes.

[Abrir el Excel ficticio de ejemplo](../output/excel/SAS-SAN-demostracion-tablas-dinamicas.xlsx).
