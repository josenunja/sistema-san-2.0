# SAS SAN Escritorio

Aplicación Windows para la operación de un minimarket. Una instalación administra una empresa, almacenes y hasta tres cajas conectadas a la central en la red local. El código está en app/ y conserva Laravel, Vue, PostgreSQL y Electron.

## Instalar

La revisión **2.0.2 de escritorio** permite guardar productos con la presentación vacía. Descarga los archivos de la [entrega Windows](https://github.com/josenunja/sistema-san-2.0/releases/tag/escritorio-v2.0.2). La copia local se genera en `output/instalador-2.0.2-escritorio/`. Mantén **SAS-SAN-Instalar.exe** al lado de **SAS-SAN-componentes.zip**. El archivo **SHA256SUMS.txt** permite verificar ambos.

Ejecuta el instalador en una carpeta nueva. Selecciona **Central + Caja 1** o el puesto adicional que corresponda. Selecciona **Demostración aislada** para practicar con datos ficticios. [Instalación paso a paso y perfiles](docs/INSTALACION_ESCRITORIO.md).

## Operación

- **Productos e inventario** — códigos de barras, precios, unidades de venta, recepciones, traslados, lotes, vencimientos y kardex.
- **Ventas y caja** — escaneo, cobros y pagos mixtos registrados manualmente, crédito, turnos, arqueo, devoluciones y reembolsos.
- **Administración** — usuarios, permisos por almacén, auditoría, compras, clientes y reportes. Los comprobantes de escritorio son internos.
- **Reportes** — libro Excel de 23 hojas, 19 tablas estructuradas y tres tablas dinámicas por día, producto y cajero. [Guía de Excel](docs/TABLAS_DINAMICAS_EXCEL.md).
- **Respaldo** — copias programadas, destino externo y recuperación en una base nueva. [Guía de respaldo y restauración](docs/GUIA_RESPALDOS_Y_RECUPERACION.md).

El dueño tiene el perfil **Propietario**. **Caja**, **Almacén** y **Solo catálogo** son los perfiles delegados. Las funciones de finanzas corresponden al dueño en esta revisión. Control de inventario y almacén pueden tener cuentas personales distintas con el perfil **Almacén** y los almacenes autorizados.

Consulta [el recorrido de minimarket](docs/MINIMARKET_ESCRITORIO.md) y [la guía de escaneo](docs/ESCANEO_POS.md). Para una prueba con el celular, usa la [etiqueta de demostración](output/demostracion/etiqueta-caja-2986821930314.png) con salida de código y Enter.

## Desarrollo y verificación

El acceso **SAS SAN Escritorio Demo.lnk** abre la demostración del repositorio. Es una instalación distinta de la que se crea con el instalador. [Alcance y evidencia de las pruebas](docs/APP_ESCRITORIO.md).

El verificador del repositorio usa PostgreSQL sas_san_test y el rol restringido sas_runtime. Las migraciones usan sas_owner. Las restauraciones se hacen en una base nueva. Las claves, las bases y el contenido de .runtime son privados.

[Estado verificable](docs/PROGRESS.md) · [Seguridad](docs/SECURITY.md) · [Índice documental](docs/README.md)
