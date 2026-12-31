# Escaneo automático en el punto de venta

El campo **Buscar en todo el catálogo o leer código de barras** agrega una unidad a la venta por cada código seguido de Enter en Punto de venta. Se puede utilizar un lector USB configurado como teclado con sufijo Enter, o escribir el código y pulsar Enter para comprobar el flujo.

## Operación

1. Abrir la caja y entrar en Punto de venta con el perfil autorizado.
2. Colocar el cursor en el buscador y escanear el código de barras registrado en el producto. También se admite el SKU exacto.
3. Cada lectura agrega una unidad. Si el producto ya está en la venta, aumenta su cantidad. La cantidad elegida para agregar manualmente productos no multiplica los escaneos.
4. El carrito muestra cantidad, precio unitario, importe de cada línea y subtotal de productos. Las ofertas vigentes se obtienen del servidor; los cupones conservan su recálculo al confirmar.
5. Seleccionar el almacén y la caja, completar los datos de cobro y confirmar la venta. El servidor conserva la validación de precios, permisos, stock, pago e idempotencia.

Escanear solamente arma el carrito del navegador. No reserva ni descuenta existencias. Al confirmar correctamente el cobro se registra la venta y se descuenta el stock en la transacción comercial existente. Si falta stock, la operación se revierte y no registra el cobro.

## Lecturas y errores

- Las lecturas consecutivas se capturan y procesan en orden, incluso si la consulta de un producto tarda. El campo queda disponible para la siguiente lectura y el cobro permanece deshabilitado mientras haya lecturas pendientes.
- Una lectura busca coincidencias exactas de código de barras o SKU, conservando los ceros iniciales. El código de barras tiene prioridad si coincide con el SKU de otro producto. Un prefijo de código no agrega un producto por coincidencia parcial.
- Un código inexistente muestra su aviso y no cambia el carrito. Los errores de consulta también se muestran sin agregar unidades.
- Se conservan la búsqueda manual por nombre y la selección manual. Inventario y Compras siguen utilizando el buscador para seleccionar productos, sin activar la adición automática de la caja.
- La búsqueda permanece autenticada, limitada a la empresa de la ruta y protegida por RLS. Excluye productos archivados. Su límite se ajustó a 600 consultas por minuto para admitir lecturas continuas; no se cambiaron los límites de operaciones de escritura.

## Evidencia en la demostración

La aceptación se ejecutó sobre `http://localhost:8102`, con PostgreSQL `sas_san_test` y el runtime restringido. Se reutilizaron los accesos privados de la demostración por perfiles; los productos creados para la prueba son ficticios.

El recorrido de navegador comprobó lo siguiente:

| Paso | Resultado observado |
|---|---|
| Preparación | Producto A: S/12.50, 6 unidades. Producto B: S/7.25, 5 unidades. |
| Lecturas rápidas con la primera consulta retenida | Las tres lecturas se conservaron y el cobro permaneció deshabilitado mientras estaban pendientes. |
| Tres lecturas de A y dos de B, incluyendo SKU | Carrito con 3 A y 2 B; subtotal S/52.00, aunque el selector manual de cantidad estaba en 5. |
| Prefijo de un código inexistente | Aviso visible y subtotal sin cambios. |
| Existencias antes del cobro | A conservó 6 unidades y B conservó 5. |
| Cobro de S/52.00 con S/60.00 recibidos | Venta confirmada, un pago verificado y vuelto S/8.00. |
| Existencias después del cobro | A quedó en 3 unidades y B en 3, sin reservas residuales. |
| Reintento del mismo cobro con su clave | No se duplicaron el ingreso ni el descuento de stock. |
| Intento posterior de vender 4 A cuando quedaban 3 | Rechazo por falta de stock, sin cobro ni descuento adicional. |

La prueba utilizó eventos de teclado equivalentes a código + Enter; no se afirma haber conectado o validado un lector físico específico. Sigue pendiente la aceptación con el lector del negocio.

## Verificaciones y conservación de datos

- Batería PHP completa: 175 casos, 173 aprobados y 2 omitidos por el registro público de personal deshabilitado; 1.963 aserciones.
- Dos regresiones nuevas verifican coincidencias exactas, prioridad frente a nombres/SKU coincidentes, códigos parciales, productos archivados, empresa ajena y longitud inválida.
- Cinco carreras independientes aprobadas: stock, cupón, pago, devolución y offline.
- Un recorrido nuevo de Playwright aprobado con el flujo completo descrito, sin excepciones JavaScript observadas.
- Formato/lint, TypeScript, build, Pint, PHPStan y `git diff --check` aprobados.

Las 52 tablas públicas de `sas_san` se compararon antes y después mediante conteos y huellas de filas en transacciones de solo lectura; coincidieron exactamente. No se ejecutaron migraciones, no se cambiaron cuentas reales, MFA, claves o configuración privada y no se activaron integraciones fiscales ni se publicó el cambio.

Los registros privados están en `.runtime/escaneo-pos/`: `php-tests.log`, `browser-scan.log`, `build.log`, `company-before.json`, `company-after.json`, `result-demo.json` y `caja-antes-del-cobro.png`. El primer intento de la nueva aceptación se detuvo al exigir HTTP 200 para el cierre de sesión, que devuelve HTTP 204 correctamente; se ajustó esa expectativa del test y el recorrido completo aprobó. Los datos y accesos de demostración no forman parte de una entrega para clientes.

La demostración permanece en 8102. Al probar desde una pestaña abierta previamente, recargar para obtener los recursos compilados actualizados. Esta ampliación no modifica la emisión fiscal: se mantienen los documentos internos y los límites de integración documentados.
