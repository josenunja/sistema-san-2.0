# Auditoría funcional de Excel, escaneo y pendientes

**Actualización posterior:** se implementaron las [tres PivotTables por día, producto y cajero](TABLAS_DINAMICAS_EXCEL.md), comprobadas en demostración y Microsoft Excel el 26/12/2026. El libro ahora tiene 23 hojas. Las referencias siguientes a «sin PivotTables» corresponden al estado auditado antes de esa ampliación; la petición de tablas dinámicas queda atendida. Gráficos, segmentadores y los pendientes de operación real siguen fuera de esta entrega.

Pruebas funcionales del 23/12/2026 y revisión complementaria del 26/12/2026 sobre la aplicación de escritorio y datos ficticios en `sas_san_test`. El usuario confirmó que todavía no tiene lectora. Esta revisión distingue funciones comprobadas, pruebas de laboratorio y aceptación física pendiente; no es una certificación independiente de producción.

## Resultado del Excel

El exportador ahora genera **20 hojas y 19 tablas estructuradas nativas de Microsoft Excel**. Resumen es la hoja de indicadores; las otras hojas tienen su propia tabla. No se añadieron PivotTables: son una herramienta distinta para agrupar y cruzar información.

| Comprobación | Resultado |
|---|---|
| Tablas reales | Excel reconoció 19 objetos de tabla, no solo celdas coloreadas. |
| Filtros y orden | Filtro por cada encabezado. Las fechas se guardan como fechas numéricas ordenables. |
| Filtros antes de descargar | Desde/Hasta y almacén o tienda, dentro de los permisos del usuario. Los traslados incluyen el almacén como origen o destino, manteniendo autorización de ambos extremos. |
| Encabezados | Títulos, empresa, fecha de generación, período y ubicación. Primera columna identificadora y siete filas superiores fijadas en las tablas. |
| Presentación | Filas alternadas, anchos/alturas, moneda en soles, cantidades fraccionadas con tres decimales y encabezados de impresión. |
| Códigos | Texto explícito; Microsoft Excel conservó el código completo con sus ceros iniciales. |
| Totales | `SUBTOTAL` responde al filtro y al crecimiento de la tabla. No se suman precios unitarios ni se mezclan kilos y unidades en un total de cantidades. |
| Resumen | Cantidad e importe de ventas visibles vinculados a la tabla Ventas. |
| Fórmulas ajenas | Los nombres/códigos del catálogo se escriben como datos literales, aunque comiencen con `=`. Solo las fórmulas fijas del exportador se ejecutan. |

En una instancia independiente de Microsoft Excel se abrió el archivo en solo lectura, con macros desactivadas: 20 hojas, 19 tablas y cero errores de fórmula encontrados. El total general era **S/314.65**. Al filtrar la venta de prueba, el total y el resumen mostraron **S/30.03** y una fila visible. Al quitar el filtro volvió el total general. Se agregó una fila ficticia por S/42.10 dentro de esa copia y el total se actualizó; la fila se eliminó y se cerró sin guardar. Se verificaron también el tipo texto de los códigos, fechas numéricas y paneles fijos.

El libro es una exportación del momento indicado en su cabecera. Los filtros y totales funcionan dentro de Excel; las ventas posteriores requieren una nueva descarga. Editar el archivo no modifica el programa ni sincroniza cambios con el inventario. Productos, clientes, proveedores y costos promedio son maestros generales; el almacén filtra existencias y operaciones.

Las 20 hojas se renderizaron y revisaron visualmente; se comprobaron también estructura XML y fórmulas. La comprobación auxiliar genérica de estilo conserva observaciones sobre tema global, alineación de columnas vacías, medición del margen e igualdad exacta de metadatos de impresión; no se presenta como aprobada al 100 %. La apertura, tablas, tipos, filtros y recálculo sí se verificaron directamente en Microsoft Excel. Algunos previsualizadores convierten visualmente códigos largos a notación científica; la comprobación de valor y texto mostrados por Microsoft Excel confirmó que el archivo conserva los ceros y todos los dígitos.

## Escaneo y precio de cobro

El sistema está preparado para entrada de una lectora **USB HID en modo teclado, con Enter al final de cada lectura**. Esa conexión envía el código como si se escribiera; el programa busca la coincidencia exacta de la empresa actual y obtiene su precio registrado. El [fabricante documenta el modo USB HID y su diferencia con puerto serie](https://support.zebra.com/article/000019965?language=en_US). Revisar estas características y las simbologías de los productos al elegir el equipo; no se ha comprado ni probado un modelo físico.

Se verificó en el ejecutable:

1. Un código desconocido muestra error y no agrega un producto.
2. Dos lecturas rápidas del pollo permanecen en cola: se ingresan 1.000 kg y 1.350 kg, sin perder la segunda lectura. El campo de escaneo recupera el foco.
3. Se añaden dos unidades a S/3.50. El pollo cuesta S/9.80 por kg: **2.350 kg + 2 unidades = S/30.03**.
4. Se registran efectivo S/10.03, Yape S/10.00 y tarjeta S/10.00, recibido S/20.03 y vuelto S/10.00. Los pagos digitales son registros manuales verificados por el operador.
5. El stock cambia al confirmar la venta: depósito 1.500 kg/6 unidades, tienda 1.650 kg/4 unidades. Un reintento no duplica el cobro y una venta sin stock se rechaza.
6. Se guarda el comprobante de demostración, se descarga el Excel y se cierra la caja.

Una prueba adicional del servidor intentó enviar un precio de un céntimo para un producto registrado a S/3.50: el cobro insuficiente se rechazó sin venta ni descuento de stock. Al pagar el importe correcto se registraron dos unidades por S/7.00, usando S/3.50 como precio unitario. El precio enviado desde la pantalla no sustituye al del servidor.

Escanear agrega y suma. El operador confirma el cobro; la lectora no carga una tarjeta ni consulta una cuenta bancaria. Actualmente se ingresa el peso manualmente. Los códigos de balanza que incorporan peso o precio requieren un decodificador configurable adicional.

## Lo que falta, por prioridad

| Prioridad | Pendiente | Criterio para considerarlo terminado |
|---|---|---|
| Antes de uso empresarial | Emisión real y clasificación tributaria del catálogo | Configurar y validar proveedor fiscal y los casos reales de los productos. Hoy los documentos son DEMO, sin validez fiscal ni envío SUNAT. |
| Antes de uso empresarial | Respaldo fuera del equipo y recuperación | Destino independiente, programación, control de ejecución y restauración comprobada de la versión actual. Las huellas comparativas no sustituyen un respaldo. |
| Antes de uso empresarial | Instalación de producción separada | Preparar instalador/configuración operativa y probar reinicio, recuperación y permisos en el equipo de destino. El ejecutable actual depende del proyecto y entorno portátil de este equipo y solo permite demo. |
| Antes de abrir caja física | Lectora y etiquetas reales | Elegir USB HID con sufijo Enter y probar códigos reales, repeticiones, ceros, códigos desconocidos y lectura rápida. El usuario aún no dispone del equipo. |
| Antes de imprimir en caja | Impresora y cajón | Aceptar impresora térmica, ancho, cortes, reimpresión y apertura del cajón según sus protocolos. PDF y diálogo de impresión no equivalen a esta prueba. |
| Para peso automático | Balanza y etiquetas de peso/precio | Definir dispositivo/protocolo o prefijos de las etiquetas y desarrollar/pruebar la integración. Hoy se introduce la cantidad manualmente. |
| Para varias cajas | Despliegue en red y recuperación | Validar servidor, puestos reales, permisos, concurrencia, corte/reconexión y recuperación. Las carreras de laboratorio no acreditan esa instalación. |
| Mejora de análisis | PivotTables y gráficos por día/producto/cajero | Diseñar resúmenes, filtros de análisis y actualización de su fuente. La versión actual tiene tablas estructuradas con filtros y subtotales, sin PivotTables. |
| Mejora operativa | Conversión de caja/paquete a unidades | Reglas de equivalencia, costo y trazabilidad; ahora cada presentación se maneja como SKU separado. |
| Mejora operativa | Importación masiva de XLSX | Vista previa, validaciones, duplicados y confirmación. La nueva descarga no funciona como importador de Excel. |
| Si se requiere contabilidad de compras | Cuentas por pagar a proveedores y conciliación bancaria | Diseñar y probar saldos, vencimientos, abonos y conciliación; el módulo actual gestiona compra/recepción/costos, no un ciclo contable completo. |
| Si se requiere automatizar cobros | Integración bancaria o terminal | Proveedor, credenciales y pruebas de confirmación/reintentos. Hoy Yape, Plin, tarjetas y transferencias se registran manualmente. |

El flujo principal de demostración —producto, almacén, traslado, stock, escaneo, cobro, comprobante y caja— quedó probado. El paso a la empresa real requiere completar los pendientes aplicables y una adopción autorizada; no se realizó durante esta revisión.

## Evidencia técnica

Batería completa PostgreSQL: **193 casos, 191 aprobados, 2 omitidos y 2.120 aserciones**, más cinco carreras de procesos. Después de los últimos ajustes de presentación se repitieron los 14 casos de la ampliación y las cinco carreras. Trece pruebas Node, tipos Vue, compilación, formato y PHPStan comprobados. La aceptación usa la cuenta/MFA ficticios existentes; no cambia sus claves ni crea cuentas nuevas.

Evidencia privada en `.runtime/excel-profesional/`: `php-final.log`, `retail-final.log`, `native-retail.log`, `excel-validation.json`, `workbook-validation.json`, verificaciones de estructura/fórmulas/estilo, capturas y manifiestos de la empresa. No se introdujeron migraciones ni integraciones reales en esta ampliación del Excel.

Se compararon las **52 tablas empresariales** antes y después en transacciones de solo lectura: manifiestos idénticos, SHA-256 `84cccf7de4d023ad45d2b4b63b8a7e964cf6794fefd5ee47a61960799d089953`. PostgreSQL se inició sobre su clúster existente, sin reinicialización ni migraciones.

[Guía de operación](MINIMARKET_ESCRITORIO.md) y [alcance del escritorio](APP_ESCRITORIO.md).
