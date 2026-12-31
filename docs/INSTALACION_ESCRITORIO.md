# Instalación Windows de SAS SAN

La entrega es para un minimarket que opera en la aplicación de escritorio. La central administra una empresa y puede atender hasta tres puestos en una red local. Incluye productos, inventario, compras, ventas presenciales, caja, clientes, devoluciones, reembolsos, reportes y respaldo. Los comprobantes de operación son internos.

## Instalar en una carpeta nueva

1. Mantén **SAS-SAN-Instalar.exe** y **SAS-SAN-componentes.zip** en la misma carpeta. **SHA256SUMS.txt** identifica los dos archivos de la misma revisión.
2. Ejecuta el instalador y elige **Central + Caja 1**. Selecciona una carpeta nueva en el disco local. Para una sola computadora conserva la dirección `127.0.0.1`. Para dos o tres computadoras usa la dirección fija de la central en la red local.
3. Marca **Demostración aislada** si vas a ensayar con datos ficticios. Para una central nueva de operación, indica la carpeta del USB o disco externo destinado a los respaldos.
4. Abre **SAS SAN Caja 1** desde la carpeta instalada. Crea la empresa y la cuenta del dueño. Completa la verificación en dos pasos en **Seguridad** y guarda los códigos de recuperación.
5. Para los otros puestos, usa **Caja 2** o **Caja 3** en el instalador de ese equipo e indica el archivo **Conectar-cajas.json** exportado por la central. Cada cajero entra con su propia cuenta.

El instalador crea una instalación nueva. Para actualizar una central que ya tiene datos, prepara una copia y valida su restauración antes de sustituir componentes. En la red local, la central debe estar encendida y con sesión de Windows activa. Ante una desconexión, el puesto conserva el carrito y espera recuperar la conexión con la central para cobrar.

## Usuarios y responsabilidades

El dueño invita a cada persona desde **Empresa y usuarios → Mi equipo**. Cada miembro usa sus propias credenciales y activa la verificación en dos pasos. El dueño puede limitar **Caja** y **Almacén** a los almacenes que corresponden a su trabajo.

| Puesto en el negocio | Perfil disponible | Acceso |
|---|---|---|
| Dueño o administrador general | **Propietario** (`owner`) | Administra la empresa y el equipo. Controla compras, inventario, precios, caja, ajustes, devoluciones, reembolsos, auditoría y reportes completos. |
| Caja | **Caja** (`cashier`) | Abre y cierra su turno, vende, registra pagos y clientes, y consulta ventas y reportes dentro de su alcance. El dueño autoriza las devoluciones y reembolsos. |
| Control de inventario | **Almacén** (`warehouse`) | Consulta existencias, lotes, vencimientos y kardex. Este perfil también permite recepción y traslado en los almacenes asignados. El dueño aprueba conteos y ajustes. |
| Almacén | **Almacén** (`warehouse`) | Recibe mercadería, despacha y recibe traslados. Usa una cuenta personal y el alcance de almacén que corresponda. |
| Productos y precios | **Solo catálogo** (`catalog`) | Gestiona la ficha de producto, el código, el precio y las fotos. Las operaciones de inventario y caja requieren sus propios perfiles. |
| Finanzas | **Responsabilidad del dueño en esta versión** | El dueño revisa arqueos, ingresos, gastos, reembolsos y reportes, y puede entregar las exportaciones al responsable de finanzas. Un acceso financiero independiente o un control de inventario de solo lectura requieren perfiles adicionales. |

## Comprobaciones para una entrega

- Configurar usuarios, almacenes, medios de pago manuales, productos, costos y stock de apertura.
- **Presentación** es opcional. Puedes escribir un detalle como «Botella 500 ml», dejarlo en blanco o borrarlo al editar el producto.
- Aceptar lectora o celular, impresora y cajón con los equipos que se usarán en caja.
- Probar ventas y cierres en los puestos que se van a usar, incluido el corte y retorno de la conexión en instalaciones con varios equipos.
- Comprobar el respaldo en el destino externo de la empresa y restaurarlo en una base nueva.

Consulta el [recorrido de minimarket](MINIMARKET_ESCRITORIO.md), los [reportes Excel](TABLAS_DINAMICAS_EXCEL.md) y el [estado de verificación](PROGRESS.md).
