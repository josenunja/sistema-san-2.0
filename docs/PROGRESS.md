# Estado verificable e historial del proyecto

## Escritorio 2.0.2 — presentación opcional

El catálogo de escritorio guarda la presentación en blanco tanto al crear un producto como al borrar ese dato al editarlo. Cuando la solicitud omite el campo, conserva el valor anterior. La corrección se comparte entre alta y edición y utiliza el valor vacío que acepta la columna existente, sin migraciones.

Se instaló la revisión en una central nueva con su propio PostgreSQL `sas_san_test`. Desde Caja 1 se creó el producto con presentación vacía, se guardó un texto, se borró y se verificó que el campo siguiera vacío tras recargar. Se recibió stock, se cobró una unidad por S/3.50 y el saldo bajó de 5 a 4. También se comprobaron MFA, el panel de Excel y el bloqueo de ocho rutas fuera del escritorio. El instalador verificó sus componentes y terminó con código 0. Evidencia privada en `.runtime/instalador-2.0.2/`.

Verificación local de publicación con 194 casos PHP aprobados, dos omitidos, 2.189 aserciones, cinco pruebas de concurrencia y 14 pruebas Node aprobadas. El flujo de CI crea el rol restringido antes de las migraciones que conceden permisos a ese rol.

La auditoría de publicación señaló seis dependencias Composer y tres paquetes de la compilación Node. Se actualizaron a versiones compatibles, conservando Laravel 13.46.0 y Electron 45.8.2. Las auditorías verificadas de Composer, npm y Electron quedaron sin avisos. La descarga se reconstruyó con los paquetes PHP de producción y el frontend actualizado, y se repitieron las pruebas PostgreSQL y de Node.

La revisión local está en `output/instalador-2.0.2-escritorio/`. El instalador carece de firma Authenticode. Quedan la conexión del celular o lector y la aceptación con los equipos y el respaldo externo del negocio. El alcance y las cuentas siguen descritos en [Instalación Windows](INSTALACION_ESCRITORIO.md).

## Instalador Windows 2.0.1 y alcance de escritorio — 30/12/2026

Entrega local en `output/instalador-2.0.1-escritorio/`. Se incorporó el frontend con la corrección visual del código de autenticación. El instalador ahora termina al cerrar el proceso de configuración aunque el supervisor de la central conserve un descriptor de salida. No se alteraron las operaciones de venta, caja, inventario o almacén. Los SHA-256 del ejecutable y del ZIP se verificaron, junto con 15.077 componentes en el manifiesto. El ejecutable de instalación carece de firma Authenticode.

En una carpeta nueva, el instalador final salió con código 0 y la central siguió disponible. PostgreSQL solo en el clúster de prueba `sas_san_test` como `sas_runtime`. Se creó un dueño ficticio desde el ejecutable, se activó su segundo factor y se comprobó el acceso con un código válido y casillas sin superposición a 1100 y 390 píxeles. Ocho rutas ajenas al alcance de escritorio devolvieron 404. En Caja 1, una lectura simulada trajo el precio de S/3.50, se confirmó la venta y el stock bajó de 5 a 4. Se verificó el efectivo esperado, se cerró el turno y se abrió el panel de Excel. La ficha de prueba necesitó una presentación escrita. Si se deja ese campo vacío, esta versión rechaza el guardado por una restricción de la base. Evidencia en `.runtime/instalador-2.0.1/`.

El instalador rechazó la carpeta ya ocupada y la identidad de la demostración conservó el mismo hash. Al cerrar la prueba se detuvieron solo sus servicios y se retiraron sus tareas temporales, conservando la base. El alcance activo y la documentación principal quedan en escritorio. [Instalación Windows y perfiles](INSTALACION_ESCRITORIO.md) distingue Propietario, Caja, Almacén y Solo catálogo, con las responsabilidades de inventario y finanzas aplicables a esta versión. La aceptación nueva cubre la central con Caja 1. La evidencia previa de tres clientes corresponde al laboratorio del 27/12. Quedan las pruebas con periféricos y en la red del negocio.

## Caja y presentación del código de autenticación — 30/12/2026

En el ejecutable de demostración se registró una venta de dos botellas por S/7.00 y una devolución física parcial por S/3.50. Quitar otro artículo antes del cobro redujo el subtotal de S/10.50 a S/7.00 sin afectar existencias. La venta y la devolución dejaron 7 botellas en tienda. El reembolso posterior por efectivo se registró contra la misma venta en un turno ficticio, con salida de S/3.50 y efectivo esperado de S/10.00 a S/6.50. El saldo a favor del comprador quedó en cero. El reembolso conservó 7 botellas en tienda y 14 en depósito. Evidencia en `.runtime/devolucion-escritorio-20261230/` y `.runtime/reembolso-escritorio-20261230/`. Solo se operó sobre `sas_san_test`.

El tema del formulario de acceso pintaba el campo de captura del código encima de las seis casillas. Se excluyó ese campo de los estilos para entradas visibles y se añadió una comprobación de regresión al recorrido comercial en navegador. En el ejecutable se comprobaron las seis casillas a 1100 y 390 píxeles, el cambio entre los modos de recuperación y autenticación, y el acceso con un código válido de la cuenta ficticia. Compilación, formato, lint y tipos aprobados. El cambio está en los recursos locales compilados.

El paquete autónomo Windows x64 de `output/instalador-2.0.0-entrega/` es anterior a esta corrección visual. Su aceptación del 27/12 registró tres clientes Electron en un laboratorio, sincronización de almacén, reconexión, una tarea automática de respaldo y restauración a una base nueva. Queda por aceptar en equipos y red físicos, comprobar el USB de respaldo del negocio y validar la firma de distribución. Los comprobantes fiscales, periféricos y servicios externos siguen pendientes según el alcance de la instalación.

## Tres tablas dinámicas reales — 26/12/2026

Implementados análisis por día, producto/unidad y cajero mediante objetos PivotTable OOXML, con filtros de fecha/cajero/almacén y actualización desde tablas locales extensibles. Libro completo: **23 hojas, 19 tablas estructuradas y tres PivotTables**; nuevo reporte propietario `analisis`: seis hojas. Se conserva Laravel/Vue/PostgreSQL y OpenSpout; exportar no requiere Office. Fecha Lima, primer emisor sin duplicar pagos, devoluciones de línea exactas y neto; se evita sumar cantidades kg/un en un total. [Guía, criterios y evidencia](TABLAS_DINAMICAS_EXCEL.md).

Ambas descargas se comprobaron desde el ejecutable y en Microsoft Excel sin reparaciones. Libro completo: nueve ventas por S/314.65, tres filtros funcionales, cantidades por producto, ampliación de ambas fuentes con venta ficticia S/42.10 y línea 0.125kg, recálculo exacto y cierre sin guardar. Análisis filtrado de día/tienda: siete ventas por S/232.62. Período vacío conserva seis hojas y tres PivotTables actualizables. Se revisaron las tres vistas PDF generadas por Excel, con títulos, encabezados fijos, fechas y estilos nativos. Se corrigieron relaciones de comentarios al empaquetar y representación de campos vacíos; regresiones incluidas.

Suite completa PostgreSQL: **194 casos, 192 aprobados, dos omitidos, 2.165 aserciones**; cinco carreras y 13 pruebas Node aprobadas. Focal: 15 casos/161 aserciones. Pint, PHPStan, frontend, tipos y compilación aprobados. Lector independiente contrastó las 23 hojas, códigos con ceros iniciales, venta ponderada S/30.03, tres pagos y stock3.150kg. **52 tablas empresariales con huellas idénticas antes/después**. Evidencia privada `.runtime/pivot-retail/`; ejemplo nuevo en `output/excel/SAS-SAN-demostracion-tablas-dinamicas.xlsx` (el archivo anterior en uso se conserva). Sin migraciones, borrado de datos, cambios de credenciales/MFA, publicaciones o integraciones reales. El lector físico, SUNAT, instalador autónomo y aceptación empresarial siguen pendientes. Los estados de 20 hojas y ausencia de PivotTables siguientes son históricos.

## Excel profesional y revisión del escaneo

[Informe de auditoría y prioridades pendientes](AUDITORIA_EXCEL_Y_POS_2026-12-23.md). Implementadas 19 tablas estructuradas en el libro de 20 hojas, filtros por columna, fechas tipadas, códigos de texto, paneles fijos, subtotales y resumen que siguen el filtro, y selección de almacén antes de descargar. Microsoft Excel comprobó los objetos nativos, filtro de una venta por S/30.03, resumen coincidente, restauración y crecimiento de la tabla. Se corrigieron pausa de cola de escaneos al ingresar pesos y recuperación de foco. El ejecutable probó dos lecturas rápidas, pesos 1.000+1.350kg, dos unidades, total S/30.03, pagos, stock, PDF y Excel; el servidor rechaza alterar el precio desde el cliente. Suite completa: 193 casos, 191 aprobados, 2 omitidos, 2.120 aserciones; cinco carreras y 13 Node. Repetición focal final: 14 casos y cinco carreras. Archivo público actualizado en `output/excel/SAS-SAN-demostracion.xlsx`. No se implementaron PivotTables ni se acreditó un lector físico: el usuario aún no dispone del equipo. Las observaciones auxiliares de estilo y los pendientes de uso real quedan en el informe; sin migraciones ni activación de servicios externos.

## Ampliación minimarket — comprobada el 22/12/2026

Implementados y comprobados productos por unidad/kg/l/m/caja/paquete/docena, almacén/traslado/tienda, FEFO/lotes/vencimientos, compras y costos exactos, POS, pagos mixtos manuales, caja por medio, comprobantes DEMO PDF y XLSX de 20 hojas. Tienda virtual y diseñador bloqueados en escritorio. Migración000019 solo en `sas_san_test` como `sas_owner`; empresa sin migrar. **191 casos PHP: 189 aprobados, 2 omitidos, 2.091 aserciones**, cinco carreras y 13 Node; frontend/tipos/build/Pint/PHPStan y auditorías sin avisos. El ejecutable comprobó ingreso/traslado/recepción parcial, venta de 2.350 kg + 2 unidades por S/30.03 con tres pagos, vuelto S/10.00, saldos exactos, reintento/rechazo sin stock, cierre, PDF y descarga Excel. Un lector independiente contrastó las 20 hojas y sus valores. Corregido bloqueo429 de Excel al compartir contador con operaciones/escaneos, con regresión HTTP. **52 tablas empresariales idénticas** antes/después. Evidencia `.runtime/retail-completo/`, [guía](MINIMARKET_ESCRITORIO.md) y [alcance](APP_ESCRITORIO.md). Sin borrar datos/cuentas, activar integraciones ni publicar. SUNAT real, periféricos, instalador autónomo, red y adopción empresarial siguen pendientes.

## Aplicación Windows de demostración implementada

[Estado, apertura y evidencia](APP_ESCRITORIO.md). Ejecutable Electron con icono/menús propios y arranque de PHP local guardado por entorno, base, rol y nonce. Solo usa `sas_san_test`; no migra ni recrea bases. Se organizaron almacenes, recepción y traslados con historial/paginación dentro de Inventario y se adaptó POS, stock por tienda, almacén asociado a caja y vuelto estimado. El flujo del ejecutable comprobó ingreso100, traslado20, recepción parcial/total, venta3 por S/37.50, vuelto2.50, stock80+17, rechazo de sobrerecepción y venta por18 con solo17, reintento sin duplicar, ticket PDF y cierre de caja. 179 casos PHP (177 aprobados, 2 omitidos), 2.004 aserciones, cinco carreras y cuatro pruebas Node. Sin nuevas migraciones, integraciones o publicación. El instalador autónomo y la aceptación física de periféricos siguen pendientes; esta versión de escritorio es de demostración para este equipo.

## Propuesta de aplicación Windows

Se incorporó orientación a partir de seis capturas adicionales: Almacenes dentro de Inventario, recepción y reposición mediante traslados, saldo separado de depósito/tienda y venta desde la tienda. Se comprobó su base existente mediante lectura de `Commerce.php`, `Business.vue`, migración de posiciones y prueba de traslados; no se ejecutaron pruebas ni operaciones de negocio nuevas.

Se revisaron las 13 imágenes facilitadas en el ZIP y se documentaron la distribución de POS, inventario/kardex, cobro y comprobantes. [Propuesta de escritorio](PROPUESTA_APP_ESCRITORIO.md) y boceto `output/diseno/sas-san-escritorio.svg`: diseño con datos ficticios, sin código operativo nuevo ni consultas a la base empresarial. No hay ejecutable o instalador generado. La conversión, las ampliaciones de inventario, impresión, periféricos y aceptación offline quedan pendientes. Se conserva Laravel/Vue/PostgreSQL y la separación de demostración/empresa.

## Escaneo automático en caja

Se implementó la petición de agregar una unidad por lectura de código + Enter, agrupar códigos repetidos y mostrar precios unitarios/importes/subtotal en POS. Las lecturas rápidas se procesan en orden y el cobro espera a que terminen. El lookup exacto prioriza código de barras sobre SKU, conserva ceros iniciales y no elige coincidencias parciales; mantiene autenticación, aislamiento por empresa y RLS. El descuento de stock utiliza la transacción existente al confirmar el cobro. Inventario/Compras conservan la selección manual del buscador.

Evidencia en [ESCANEO_POS.md](ESCANEO_POS.md): 175 casos PHP (173 aprobados, 2 omitidos), 1.963 aserciones y cinco carreras aprobadas. Un nuevo recorrido en la demostración 8102 verificó lecturas rápidas, código inexistente, 3 productos de S/12.50 y 2 de S/7.25 por S/52.00, stock sin cambios antes de cobrar, descuento correcto al confirmar, reintento sin duplicación y rechazo por stock insuficiente. Formato/lint, tipos, build, Pint y PHPStan aprobados. Las 52 tablas reales coincidieron antes/después; no hubo migraciones ni cambios de cuentas, claves o integraciones reales. La prueba simula lector por teclado; queda pendiente probar el dispositivo físico del negocio.

## Aceptación de perfiles y nuevo propietario — 19/12/2026, revisión posterior

Se comprobaron administrador general, propietario, caja, almacén, catálogo, comprador online y cliente presencial. Se corrigieron el destino de acceso del comprador sin membresía, las páginas antiguas de historial, el contraste de cuenta y el desbordamiento del POS móvil. La batería completa final aprobó 171 pruebas y omitió 2, con 1.947 aserciones y cinco carreras. Los 13 casos nuevos incluyen 84 accesos de gestión, autorización de 35 acciones por seis perfiles, caja propia, pagos, crédito, historial privado y compras del mismo cliente por ambos canales.

Playwright aprobó conjuntamente 14 recorridos. Una prueba adicional partió de una base vacía en un clúster nuevo 55453 y terminó con un solo propietario, empresa, membresía y MFA: no heredó las cuentas actuales ni las de demostración. Fuente y evidencia en [ACEPTACION_PERFILES_2026-12-19.md](ACEPTACION_PERFILES_2026-12-19.md). La demostración solicitada se mantiene separada en 8102, con claves privadas aleatorias; las cuentas reales no se alteraron. Se conservan las limitaciones de infraestructura, respaldo externo, aceptación de equipos y MFA personal. La entrega de plataforma pide al nuevo titular sus propios datos de negocio.

## Correcciones de seguridad y regresión — 19/12/2026

Se corrigieron los 36 avisos de la auditoría mediante diez actualizaciones compatibles. Composer 2.11.4 con SHA-256 oficial verificado, auditorías de lockfile/instalación sin avisos ni paquetes abandonados y npm sin vulnerabilidades. Se mantuvieron Laravel 13.46.0, Vue y PostgreSQL. Se retiró la CI duplicada, se ajustó la configuración opcional de fuentes y se añadió una regresión del detector para archivos rastreados eliminados. El preparador distingue plataforma/una empresa y el instalador conserva el modo elegido; las copias nuevas incluyen la documentación raíz y las exclusiones Git.

La batería PHP aprobó 158 pruebas y 2 omitidas con 1.477 aserciones; cinco carreras, tres guardas y seis recorridos Playwright aprobados. Cinco pruebas Node, formato/lint, tipos, build, Pint, PHPStan, requisitos de PHP y validación de YAML/lockfile aprobados. Dos restauraciones aisladas aprobadas, incluida v2 con 52 tablas y cinco archivos privados coincidentes. Las 52 tablas reales y `.env.native` coinciden con la referencia/respaldo anteriores al trabajo. No se migró la base real ni se cambiaron cuentas, claves o MFA.

Cierre y alcance en [CORRECCIONES_Y_PRUEBAS_2026-12-19.md](CORRECCIONES_Y_PRUEBAS_2026-12-19.md); tareas personales/externas en [PENDIENTES_CONFIGURACION.md](PENDIENTES_CONFIGURACION.md). Los registros privados están en `.runtime/correcciones-2026-12-19/`. No se publicaron cambios ni se activaron servicios reales. Docker no estaba disponible para construcción/escaneo de imágenes o pruebas de contenedores.

Aceptación del instalador: paquete separado en modo single, clúster nuevo en 55452 y sas_san_test, 23 migraciones completas, runtime restringido, dos productos sintéticos, doctor aprobado y catálogo/login HTTP 200. Se corrigió la espera de `pg_ctl` al redirigir la salida del instalador y se cerraron sus servicios de prueba. La entrega limpia de modo plataforma está en `copias/entrega-local-seguridad-20261219`, sin los datos de esa aceptación y con manifiesto SHA-256. Se entrega en carpeta: los intentos de ZIP lentos se cerraron y se conservaron sus parciales privados; no hay ZIP final verificado.

## Auditoría técnica y funcional — 19/12/2026

Informe vigente en [AUDITORIA_2026-12-19.md](AUDITORIA_2026-12-19.md). Batería PHP completa: 158 aprobadas y 2 omitidas, 1.477 aserciones; cinco carreras y tres rechazos del ejecutor aprobados. Playwright: seis recorridos aprobados. Formato/lint, TypeScript, cuatro pruebas Node, build, Pint, PHPStan y Composer validate aprobados. Sintaxis de 17 scripts PowerShell sin errores.

Composer audit detectó 36 avisos en 9 paquetes (13 altos, 17 medios, 6 bajos); npm audit sin vulnerabilidades. No se actualizaron paquetes. Dos restauraciones aisladas aprobadas, incluida herramienta comercial v2 con copia secundaria y comparación de las 52 tablas/cuatro archivos privados. La base real coincidió entre la referencia de lectura tomada tras la batería PHP y el cierre; no se ejecutaron migraciones ni cambios de cuentas/configuración privada.

Configuración pendiente: dos cuentas sin MFA confirmado, ningún respaldo Windows `SAS_SAN*` registrado, destino externo sin acreditar y secretos SQL compartidos en local. Se conservan límites de producción. Las copias históricas inspeccionadas siguen en Laravel 13.37.0 y no heredan esta validación. Se ordenó la documentación con índice, arquitectura vigente y distinción entre evidencia histórica y actual. Registros privados en `.runtime/auditoria-2026-12-19/`; servidor temporal cerrado y servicios previos conservados. No se publicó ni activó una integración real.

Las secciones posteriores son un historial por fecha y pueden describir estados ya superados. El índice de documentación y la auditoría más reciente indican el estado vigente.

## Mejoras de tienda, caja e inventario del 05/11/2026

Los horarios guardan booleanos y el editor y la tienda interpretan también las versiones antiguas guardadas como cadenas. La ficha pública adapta el contraste al tema oscuro. Caja permite elegir entrega inmediata o recojo pendiente. La entrega inmediata se registra en la misma operación y añade un evento al historial. Las ventas anteriores conservan el estado de entrega registrado.

Pedidos permite filtrar por fechas de Lima, canal, estado del pedido, pago y entrega. Inventario pagina las existencias, obtiene los nombres de los productos de cada registro y ofrece la vista Por reponer para productos activos registrados en cada almacén. Resumen incorpora el reparto de ventas confirmadas por canal y los diez productos con mayor importe después de descuentos, ambos antes de devoluciones. El ranking excluye el importe de entrega y solo muestra margen con costo completo. La deuda se calcula en una consulta agrupada que toma los pagos verificados.

En PostgreSQL `sas_san_test` con `sas_runtime` aprobaron 116 pruebas, 1312 aserciones y cinco carreras. Pint, PHPStan, formato, lint, tipos de Vue y compilación aprobaron. Playwright en el puerto 8104 comprobó la ficha en ambos temas a 390 px, el borrador con seis días abiertos y uno cerrado, las dos modalidades de entrega en ventas ficticias, los filtros de pedidos y reposición y el nuevo desglose del resumen. Pedidos, Inventario y Resumen se comprobaron sin desbordamiento a 390 px. No se requirieron migraciones.

## Revisión de tienda y operación del 05/11/2026

Playwright reprodujo tres problemas en el servidor aislado del puerto 8104, con PostgreSQL `sas_san_test` y datos ficticios. La ficha pública conserva el texto oscuro del título sobre fondo oscuro. El editor mostró un día cerrado y la vista previa privada mostró siete después de guardar el borrador, porque el formulario conserva `closed` como cadenas `"0"` y `"1"` que Vue interpreta como verdaderas. Una venta de caja confirmada quedó con entrega pendiente y mostró el mensaje de preparación de pedido. La revisión no cambió el código de la aplicación ni los datos reales.

La lectura del código identificó dos pendientes de escala. La tabla de existencias intenta obtener el nombre de cada producto a partir de una lista inicial limitada a 500 productos activos. El resumen carga todo el historial confirmado y consulta por separado los pagos de cada venta para calcular la deuda. Falta medir el rendimiento con un volumen representativo. La lista de pedidos puede incorporar estado de entrega y filtros, el inventario puede reunir las alertas de reposición que ya aparecen en el catálogo y el resumen puede añadir ventas por canal y por producto.

## Panel de ventas con comparaciones e indicadores

El resumen del propietario tiene un diseño adaptable, filtro por fechas, indicadores de ventas netas, cobros, cantidad de ventas y ticket promedio. Incluye evolución interactiva de ventas confirmadas, variación frente a un período previo de igual duración, margen bruto, devoluciones sobre ventas brutas y reparto de cobros verificados por método. Los importes siguen en céntimos y los límites de los períodos se aplican en hora de Lima. La variación queda sin porcentaje cuando el período anterior no tiene ventas netas positivas.

Validación en PostgreSQL `sas_san_test` como `sas_runtime`. Aprobaron 114 pruebas y 1236 aserciones, incluidas ventas en los límites de día y cobros verificados separados de los pendientes. Aprobaron cinco pruebas de concurrencia, PHPStan, formato, lint, TypeScript y compilación. Playwright comprobó el filtro, la gráfica, los porcentajes, el estado vacío y el diseño en escritorio y móvil con cifras ficticias. Capturas en `output/demostracion/dashboard-ventas.png` y `output/demostracion/dashboard-ventas-movil.png`.

## Demostración de inventario y venta en caja

En el servidor aislado del puerto 8103, Playwright inició sesión con MFA como propietario ficticio de Casa Olivo Demo. Desde las pantallas de la aplicación publicó Camiseta Olivo a S/ 35.00, recibió 20 unidades, abrió caja con S/ 100.00 y confirmó una venta en efectivo de tres unidades por S/ 105.00. El historial registró la recepción y la salida. Inventario mostró 17 unidades físicas y disponibles y la tienda pública mostró las mismas 17 en una sesión de visitante. Evidencia en `output/demostracion/inventario-demo-saldo-17.png` y `output/demostracion/inventario-demo-venta-105.png`. Los registros son ficticios y se guardaron en `sas_san_test` con `sas_runtime`.

## Vitrina pública para tiendas nuevas

El catálogo público y la vista previa guardada usan una portada con identidad de la tienda. El área visual muestra la portada configurada, una foto de un producto disponible o el logotipo y la inicial de la marca, en ese orden. La portada respeta los estilos seleccionados y ofrece accesos al catálogo, entrega y seguimiento. Una tienda sin productos publicados presenta un estado de bienvenida. Una búsqueda vacía ofrece volver al catálogo y el carrito previo sigue accesible si contiene artículos.

Compilación, formato, lint y TypeScript aprobados. Playwright comprobó la vitrina vacía y con un producto ilustrado, tamaños de escritorio y móvil, navegación, búsqueda sin coincidencias, carrito y cotización. Las tiendas de demostración se crearon en `sas_san_test` como `sas_runtime` y se sirvieron en el puerto 8103. Las capturas están en `output/demostracion`.

## Cambios de GitHub incorporados localmente el 05/11/2026

La copia Git de trabajo avanzó de `1210211` a `5a0933c` en `origin/main`. Se incorporaron los 22 archivos de `db871f3`, `03146aa` y `5a0933c` al proyecto local. La comparación de los 490 archivos de la revisión coincidió antes de añadir esta entrada. La rama de endurecimiento ya era ancestro de `main`.

Los cambios corrigen el QR de MFA, permiten configurar su exigencia fuera de producción, conducen instalaciones locales vacías a `/instalacion` y preparan copias nuevas en modo plataforma por defecto. Aprobaron la compilación, TypeScript, PHPStan y 113 pruebas con 1215 aserciones en `sas_san_test`, además de cinco pruebas de concurrencia. La revisión automática rechazó ejecutar `iniciar.ps1` contra la instalación principal por la posibilidad de aplicar migraciones sobre la base real. La comprobación se realizó en la base aislada de pruebas.

## Preparación de publicación autorizada - 01/11/2026

El usuario pidió subir el proyecto actualizado a GitHub. Fetch confirmó main sin commits remotos pendientes respecto de 1187675 antes de sincronizar. Se prepara la publicación de navegación de administración general, acceso desde tienda pública, guía de modalidades, manual completo PDF/Markdown y evidencia sintética. El manifiesto de publicación excluye entornos privados, usuarios, claves, bases, respaldos y capturas reales. Las cuentas locales no se transfieren a GitHub ni a otras instalaciones.

Verificación comercial completa antes de publicar: 106 pruebas / 1179 aserciones aprobadas en sas_san_test con sas_runtime; cinco carreras independientes aprobadas (última unidad, cupón, pago, devolución y offline). Se conservan las validaciones previas de TypeScript, Pint, PHPStan y build del ajuste. El resultado de publicación y CI remoto se registra después de ejecutarlos; esta entrada no declara una subida aún no realizada.

## Administrador general y modo plataforma - 01/11/2026

El usuario aclaró que la cuenta administrativa solicitada debía crear empresas y concederles acceso. Se corrigió su permiso platform_owner en la base principal usando sas_runtime restringido, conservando contraseña, MFA pendiente y membresía owner de la tienda existente. Se revocaron las sesiones de esa cuenta al elevar su permiso y se registró local_platform_admin_authorized. Se habilitó BUSINESS_MODE=platform en la configuración privada principal y se reiniciaron únicamente web/scheduler/worker de 8000; PostgreSQL y la copia de aceptación se conservaron. Antes se generó el respaldo cifrado sas_san-20261101-123903-c0d7a832.ssbk, estado EXITOSO; no se afirmó copia externa.

LoginResponse y dashboard priorizan la consola general para platform_owner en modo plataforma. Sin MFA completo guían a Seguridad; con MFA confirmado llevan a /plataforma. platformAccess muestra una tarjeta de Administrador general y enlace en sidebar incluso sin membresía comercial. El rol de plataforma sigue sin conceder acceso automático a datos de empresas ajenas. En modo single se conserva la navegación de la copia independiente. No se activaron SMTP, pagos, facturación ni publicación en GitHub.

Validación: 64 pruebas PostgreSQL / 832 aserciones aprobadas en sas_san_test, cubriendo plataforma, acceso, empresas, catálogo e aislamiento. El primer intento tuvo dos fallos de expectativas: una prueba esperaba dashboard 200 del administrador, ahora redirigido a plataforma, y la nueva prueba omitía la confirmación de contraseña de Seguridad. Se corrigieron las expectativas sin retirar controles y la repetición aprobó. Formato/lint frontend, TypeScript, Pint, PHPStan sin errores y build aprobados. business:doctor real aprobó PostgreSQL, runtime sin superusuario/BYPASSRLS, claves, archivos y migraciones completas. Permanecen 2 usuarios, 1 empresa y 2 membresías; correo continúa en log. La comprobación del navegador integrado no se completó porque su herramienta devolvió «browser.user is unavailable»; no se afirma aceptación visual de este ajuste.

Al reiniciar, detener.ps1 terminó correctamente pero una comprobación del llamador interpretó un LASTEXITCODE heredado como fallo. Se continuó con la configuración y el inicio, usando el resultado de PowerShell; el arranque final aprobó y no requirió nuevas migraciones. Se reconocieron los PID antiguos web.pid/scheduler.pid solo tras validar ejecutable y comando, y se guardaron sus referencias por puerto para detener únicamente los servicios propios.

## Demostración guiada en navegador - 31/10/2026

A petición del usuario se recorrió la copia sintética localhost:8002 (sas_san_test, clúster 55442) desde una pestaña visible: acceso del propietario con contraseña y MFA, panel, barra de administración pública, diseñador y guardado del borrador privado versión 1 «Tienda de ejemplo» con tema Elegante. No se publicó esa versión. Se creó el producto 205 «Camiseta azul - demo guiada», precio 3500 céntimos, y se recibieron 10 unidades a costo unitario 2000 céntimos en Local de prueba, referencia DEMO-GUIADA-001. La página pública del producto confirmó 10 disponibles. Se mostró Mi equipo con Solo catálogo seleccionado, sin crear ni enviar invitaciones. No se tocaron cuentas o datos de sas_san.

Capturas en output/demostracion; se conservaron pestañas de producto y vista previa privada como entrega al usuario. La apariencia de la sesión de prueba se cambió a Claro para la captura del producto: en Sistema/Oscuro se observó bajo contraste de la ficha pública, pendiente de corregir. El borrador mostró todos los días como Cerrado tras guardar horarios iniciales que el editor mostraba abiertos; requiere reproducir y revisar la serialización antes de aceptar esos horarios. Estas observaciones no se presentan como verificaciones aprobadas ni afectaron a la tienda real.

## Administración visible desde la tienda pública - 31/10/2026

La captura del usuario mostraba el catálogo público sin accesos de personal. Se añadió StoreManagementAccess a Catálogo público y Mi cuenta, visible solo para una membresía activa en la tienda actual. Owner con MFA confirmado recibe Configurar diseño y Administrar tienda; personal de catálogo/caja/almacén recibe su entrada según rol y nunca un permiso de diseño por registrarse. Si falta MFA se muestra la guía y Configurar seguridad. El formulario de comprador explica que administrar requiere invitación. No se elevaron permisos ni se cambiaron contraseñas o MFA de cuentas reales.

HandleInertiaRequests limita businessAccess al slug solicitado; en modo plataforma, una membresía de otra tienda no produce navegación equivocada ni acceso administrativo en la tienda visitada. Se probaron propietario pendiente/confirmado, visitante/comprador, catalog sin permiso de diseño, usuario de otra tienda y varias membresías. PostgreSQL sas_san_test como sas_runtime: 27 pruebas / 439 aserciones aprobadas (StoreAccess, SingleBusiness, Customer y StoreOnboarding). Formato/lint de los cuatro archivos frontend, TypeScript, Pint, PHPStan (cero errores) y compilación aprobados. PHPStan necesitó ejecución fuera del entorno restringido porque este no podía leer phpstan.neon; no se cambió su configuración para ocultar el fallo.

Playwright sobre localhost:8002 y la copia sintética de aceptación: 1 prueba aprobada, visitante sin barra, propietario autenticado con MFA abre el diseñador desde la vista pública, Mi cuenta conserva el acceso, ancho móvil de 390 px sin desbordamiento. Imagen sintética en docs/evidencia/acceso-tienda-propietario-movil.png. La copia de aceptación recibió únicamente código y assets. La aplicación principal ya usa el build local nuevo; no se publicaron código ni ZIP nuevos en esta intervención.

## Acceso a tienda desde Perfil y activación guiada — 31/10/2026

El usuario mostró Perfil después de crear su cuenta. La comprobación de solo lectura confirmó membresía owner y correo verificado, con MFA aún pendiente. No se modificaron su contraseña, correo, membresía ni segundo factor. El perfil carecía de una guía visible hacia el negocio; un destino de sesión previo podía conservar Perfil como entrada, y Seguridad situaba MFA después del formulario de contraseña con varios textos en inglés.

Ahora businessAccess comparte únicamente la tienda activa autorizada para el usuario (y solo la instancia seleccionada en modo single), sus enlaces y un booleano de MFA. Compradores y visitantes reciben null. Perfil/Seguridad incluyen un panel con Ver mi tienda, Configurar seguridad o Entrar a mi negocio según estado. Sidebar añade accesos y muestra Mi espacio. La activación TOTP y recuperación se explican en español y el módulo aparece primero en Seguridad. La protección MFA de gestión no se relajó; ver el catálogo público no la requiere. Se corrigió también la entrada de catalog a su catálogo en lugar de resumen prohibido.

Login guía a personal sin MFA hacia Seguridad si el destino conservado era Perfil/Configuración/Dashboard. Se excluyen los GET JSON de la URL previa de sesión para que búsquedas, QR y claves de configuración no sustituyan una página HTML como destino de regreso. Hay pruebas de regresión de ese comportamiento.

Validación: 100 pruebas / 1.055 aserciones y cinco carreras aprobadas en sas_san_test como sas_runtime. PHPStan/Pint, TypeScript, formato/lint (89 archivos) y build de 3.499 módulos aprobados. Cinco recorridos Playwright conjuntos aprobados en 1,9 minutos en la instalación aislada del puerto 8002: el nuevo caso entra con una cuenta aleatoria sin MFA y destino Perfil, ve la tienda, configura TOTP por QR/clave, confirma código real y entra a administración. Los cuatro recorridos comerciales anteriores también aprobaron. La prueba inicial de catalog necesitó corregir su fixture de sesión para pasar el Store concreto en lugar del SessionManager; no se alteró la aplicación para ocultar un fallo de autorización. No se probaron códigos del propietario real ni se le configuró MFA automáticamente.

La copia instalada original recibe los cambios locales sin migraciones ni borrado de datos. El usuario debe recargar su página y completar personalmente MFA para gestionar productos. La cuenta ya existente se conserva. La actualización de código/paquete se publica como continuación de la autorización explícita de GitHub, manteniendo las entregas anteriores.

## Cierre de entrega local por pago único — 31/10/2026

Alcance vigente: una empresa por instalación local Windows x64, preparada para desplegar después en infraestructura compatible. Dominio, hosting, SMTP, emisión fiscal, hardware y desarrollos especializados no incluidos. El precio propuesto de S/3.000 corresponde al paquete/servicio descrito en OFERTA_COMERCIAL.md; no se garantiza una venta ni se certifica la aceptación de un cliente que todavía no ha recibido el sistema.

Se corrigieron los scripts incorporados desde GitHub: los generadores antiguos no inician Laravel ni borran datos y no contienen credenciales universales; recuperación por consola local e interactiva con contraseña oculta, confirmación, rotación de remember_token y revocación de sesiones, conservando MFA por defecto. El respaldo nuevo distingue .env.native/.env, usa sas_owner para volcar completo, incluye manifiesto de archivos, informa errores de segunda copia y no elimina respaldos antiguos. La restauración autentica y comprueba rutas/hashes antes de crear una base nueva; no usa --clean, no sobrescribe archivos/configuración activos y no ignora pg_restore fallido. Tareas Windows con identidad propia de cada instalación y permisos del usuario, sin reemplazar tareas ajenas.

Se preparó un empaquetador local con PHP, PostgreSQL, vendor y assets compilados, sin datos ni claves del desarrollador. El instalador genera clúster y contraseñas separadas para sas_owner/sas_runtime y conserva configuración existente. Se corrigió la portabilidad de php.ini (extensiones/certificados) y OPcache bajo ASLR de Windows; no se descargan dependencias al instalar el paquete completo. Inicio por puertos configurados, servidor local con --no-reload para conservar el entorno privado correcto en sus procesos hijos, worker/scheduler y detención de procesos propios sin borrar datos. Licencias de dependencias conservadas; aviso PostgreSQL desde su repositorio oficial en licenses/POSTGRESQL.txt.

La aceptación con catálogo de 200 productos detectó y corrigió desbordamiento móvil por paginación y producto recién creado oculto fuera de primera página: gestión muestra los recientes y retorna a página inicial al crear. La subida/edición real de fotos detectó que una imagen podía sustituir la URL previa de la sesión y provocar redirección al archivo: StartPageSession excluye subrecursos y las acciones de fotos vuelven explícitamente a su pantalla. Se corrigieron las búsquedas con resultados previos al cambiar el término. El alcance comercial usa solo notas internas por defecto, rechazando boletas/facturas en backend y ocultando su selector; el cálculo heredado de impuestos usa aritmética entera de céntimos.

Evidencia final: 94 pruebas / 990 aserciones aprobadas como sas_runtime en sas_san_test, incluidas recuperación local, exclusión de documentos fiscales y regresión de sesión/fotos/catálogo paginado; cinco carreras independientes aprobadas. Se corrigió la prueba de jornada recibida de GitHub: utilizaba una acción de abono inexistente y no comprobaba la redirección. Ahora cobra sobre el pedido real, verifica caja propia, reintento de venta, devolución física, reembolso separado, cierre y reapertura. PHPStan sin errores; Pint aprobado; TypeScript, formato/lint y compilación aprobados. Un intento de suite coincidió con la limpieza de assets durante build y falló por un CSS de fuentes ausente; se repitió después de terminar la compilación y aprobó. No se ocultó el fallo con exclusiones.

Instalación nueva de aceptación: copias/aceptacion-local-20261031, clúster propio 127.0.0.1:55442, sas_san_test, una cuenta sintética aleatoria y 200 productos iniciales. Business doctor aprobó con runtime sin superusuario/BYPASSRLS. Playwright: cuatro recorridos conjuntos aprobados en 1,8 min: catálogo móvil/carrito/cotización sin desbordamiento; contraseña/MFA, alta rápida y subida/edición de una foto PNG reconvertida a WEBP; pantallas/búsqueda; venta desconectada, recarga/desbloqueo y sincronización/reintento sin doble efecto. No equivale a prueba de todos los equipos, almacenamiento lleno o aceptación de periféricos físicos.

Respaldo cliente validado con segunda copia y SHA-256; clave incorrecta y archivo alterado rechazados antes de crear bases. Fallo intencional del destino secundario produjo ERROR sin perder el archivo principal. Una tarea Windows temporal se registró, ejecutó con LastTaskResult=0 y ambas copias verificadas; se retiró al terminar. La segunda carpeta usada en aceptación está en el mismo equipo y no se presenta como almacenamiento externo contratado.

Recuperación entre clústeres/instalaciones: desde el respaldo sintético del puerto 55442 al clúster destino 55432, en la nueva sas_san_restore_c80a38b71770. Coincidieron 1 usuario, 203 productos, 2 imágenes, 3 pedidos, 212 movimientos, 1.997 unidades físicas, caja 6.000 céntimos y pagos verificados 6.000 céntimos. Ambos archivos privados coinciden por hash; contraseña y secreto MFA se comprobaron sin imprimirlos; lectura SQL sin contexto restringida. Doctor y catálogo recuperado en localhost:8010 HTTP 200 aprobaron. sas_san y su configuración no se sobrescribieron. Evidencia privada en .runtime/resultado-respaldos-cliente.json y .runtime/resultado-recuperacion-final.json.

La documentación comercial se corrigió: acta sin casillas preaceptadas, guía de recuperación a base nueva y manual sin promesas de seguridad absoluta ni medios de pago inexistentes. Para cada venta siguen siendo tareas del cliente/entrega: elegir nombre/cuenta/contraseña/MFA, cargar datos reales acordados, aportar destino físicamente separado, probar su impresora/lector y firmar aceptación/capacitación. No son servicios externos activados ni una aceptación ficticia. Las funciones especializadas de producción/taller, ASVS integral, alojamiento público y garantía de capacidad/RPO/RTO siguen fuera del alcance. Cambios guardados localmente; no se publicó código en esta petición.

Cierre adicional: reinicio de servidor, scheduler, worker y clúster de la copia aprobado con claves conservadas y catálogo HTTP 200. Los lanzadores conservan directorio y variables previas de la consola, también cuando originalmente estaban ausentes; no dejan la credencial de migraciones activa en la sesión del operador. Inicio original /instalacion HTTP 200. Composer audit sin advisories ni paquetes abandonados; npm audit sin vulnerabilidades conocidas el 31/10/2026. Estos resultados no certifican ausencia de vulnerabilidades futuras. Los servicios temporales de la recuperación en puerto 8010 se detuvieron sin borrar su base. La entrega comercial limpia se genera en copias/entrega-local-comercial-20261031, con ZIP y checksum separados; no confundirla con la copia de aceptación que sí contiene datos sintéticos.

## Entrega local

El sistema ya supera la fundación inicial. Implementa gestión comercial local con datos persistentes en PostgreSQL. No se declara la terminación íntegra de los 24 prompts ni despliegue productivo.

| Área | Implementado | Validación / límite |
|---|---|---|
| Acceso y aislamiento | Instalación inicial, MFA, roles, invitaciones de uso único, bloqueo último propietario, FORCE RLS y contexto por transacción | Pruebas negativas con sas_runtime, lectura/escritura ajena y limpieza del contexto |
| Catálogo | Variantes por SKU, grupo, categoría, fotos WEBP, búsqueda/paginación, CSV preview/confirmación/exportación | Pruebas de importación repetida, céntimos, fórmula CSV, foto y empresa ajena |
| Tienda | Configuración versionada, borrador/vista previa/publicación/restauración, carrito por empresa, ficha y galería | Compilación y compra ficticia real en navegador |
| Inventario | Almacenes, recepciones, pool de costo, reservas, transferencias parciales/dañadas, bloqueo, conteo con corte | Pruebas de conservación; competencia real de dos procesos por última unidad |
| Compras | Proveedores, borrador por variante, confirmación, recepción parcial, cierre y reverso compensatorio | Prueba de reintento, recepción única y restauración de costo/unidades |
| Precios | Motor compartido, porcentaje o fijo, categoría/variante/canal, vigencia, mínimo, usos y límite por cliente | Reparto exacto de céntimos, límite individual y precio manipulado probados; sin promociones automáticas ni precio programado por variante |
| POS y caja | Venta, caja personal por almacén, ingresos/retiros, arqueo, gastos, crédito con límite y vencimiento | Caso S/150, abono S/50, deuda S/100 y cobro posterior; sin pago mixto atómico ni reapertura |
| Pedidos | Reserva 30 minutos, expiración programada, estados de pago/entrega separados, seguimiento secreto y cuenta de comprador | Navegador: pedido de S/35 persistido, una unidad reservada y seguimiento sin secreto en URL |
| Pagos y reversos | Efectivo, Yape/BCP manual pendientes, constancias privadas, revisión, cancelación, devolución parcial y reembolso manual | Referencias, inmutabilidad, sobredevolución y rollback probados; no transferencias bancarias automáticas |
| Clientes e informes | Perfil independiente por tienda, consentimiento, crédito, reportes por fecha Lima, costos snapshot, gastos y cobertura incompleta | Sin CRM avanzado/retención legal automatizada ni filtros analíticos completos |
| WhatsApp | Enlace individual por tienda con pedido, variantes, importes y fichas públicas | No envío automático ni adjunto de imagen; abrirlo no prueba envío/pago |
| Fiscal | Ticket claramente interno, documento unconfigured y contrato FiscalProvider con proveedor desactivado | Pruebas impiden aceptación sin evidencia. Proveedor y credenciales aún inexistentes; no sandbox fiscal real |
| Plataforma | Dueño con MFA, empresas, activación/suspensión manual y planes con cuotas de productos/almacenes/usuarios | Sin cobro recurrente, estados trial/gracia automáticos, cuotas de almacenamiento/módulos ni soporte delegado |
| Offline | PWA, asignación exclusiva, precios autorizados, plazo, cola cifrada, secuencia, idempotencia, revisión exacta, conciliación y recuperación | Pruebas del dominio aprobadas; aceptación completa de desconexión, reinicio, múltiples pestañas y fallas de cuota en equipos reales pendiente |
| Recuperación | Copia cifrada autenticada de DB/configuración/archivos, restauración a base nueva | Restauración final en 4,21 s de base pequeña: 13 empresas, 23 productos, 11 pedidos, 39 movimientos y 2 ventas; saldos y un archivo privado idénticos, RLS conservado. Sin PITR/WAL ni copia remota |
| Calidad y seguridad | Análisis PHP, TypeScript, lint, build, CSP/Host, auditoría, CI preparado | Revisar los resultados finales después de cambios; CI remoto no ejecutado, no certificación ASVS ni prueba de carga |

## Evidencia ejecutada

- Suite específica: 36 pruebas aprobadas, 157 aserciones, PostgreSQL sas_san_test como sas_runtime. Incluye compras, promociones y contrato fiscal desactivado.
- Cinco carreras con procesos independientes aprobadas: última unidad, último uso de cupón, cobro repetido, devolución simultánea y replay offline. Cada una produjo un solo efecto comercial.
- PHPStan final sin errores; Pint aplicado y PHPStan final sin errores. Sin exclusiones ni baseline para ocultar errores.
- Frontend: TypeScript y lint aprobados, compilación con 3454 módulos. Recompilación final tras ampliar métricas de clientes aprobada.
- Verificación previa del starter: 38 aprobadas, 2 omitidas por registro público cerrado, 134 aserciones con propietario SQL solo en testing; no sustituye pruebas RLS.
- Backup cifrado/restauración ejecutados sobre sas_san_test, base nueva sas_san_restore_cb2afc6c00f4; no sobrescribió trabajo.
- Navegador: directorio de dos empresas sintéticas, tienda, carrito, cotización, pedido, seguimiento y acceso con contraseña + MFA verificados.
- Auditorías Composer/npm previas sin avisos conocidos; no auditoría integral.

## Entorno y dependencias externas

Docker Desktop no se recuperó tras reinicio autorizado: errores reales de I/O/EXT4 en su disco virtual. No se reseteó ni borró. Se preparó un entorno portátil independiente PHP 8.4.26/PostgreSQL 18.6 y una base nueva local. Iniciar con iniciar.ps1. El primer propietario real aún debe crear su cuenta y MFA en /instalacion.

El usuario no tiene proveedor fiscal. La emisión real está deshabilitada. Correo es log local; pagos manuales; WhatsApp click-to-chat. No hay publicación ni conexiones reales activadas.

## Cobertura restante de los 24 prompts

Las etapas 01–19 tienen implementación local de sus recorridos principales, con límites específicos arriba. No están completas todas sus variantes: permisos por sucursal, editor de bloques avanzado, transferencias con preparación/solicitud, compras multilínea/costos adicionales automatizados, promociones programadas, pago mixto, zonas/horarios de entrega, CRM avanzado, suscripciones con gracia y cuotas de almacenamiento.

Las etapas 20–24 quedan parciales: infraestructura productiva reproducible/verificada, secretos separados, certificados fiscales reales, correo real, observabilidad externa, PITR/copias fuera del host, CI remoto/E2E completo, matriz ASVS completa, escaneo de imagen/secretos y carga con p50/p95. No declarar producción lista ni cumplimiento de todas las etapas.

## Repetición segura

verificar.ps1 usa únicamente sas_san_test. Migraciones nuevas se ejecutan con sas_owner; plataforma:runtime repone grants. No usar migrate:fresh en sas_san. Iniciar.ps1 conserva APP_KEY y datos. Leer OPERACION.md y SECURITY.md antes de exponer o conectar servicios.

- Corrección de arranque: APP_ENV=native explícito y carga completa de .env.native evitan usar el host Docker o heredar la base de testing. Las migraciones continúan con sas_owner y el servidor con sas_runtime.

- Cierre de controles: 36 pruebas / 157 aserciones, cinco carreras independientes, PHPStan, lint/formato, TypeScript y build aprobados. /instalacion devolvió HTTP 200 con Cache-Control no-store, private en el servidor nativo de trabajo.

## Mejora visual del frontend — 17 de octubre de 2026

Se rediseñaron instalación inicial, directorio, catálogo y estructura de gestión. Identidad común verde, tipografía y espacios más claros, tarjetas, iconos del paquete existente y estados de foco. El menú de gestión se despliega en móvil; la navegación conserva los permisos por rol. El catálogo mantiene fotos reales cuando existen y usa un marcador gráfico cuando no hay foto; no inventa imágenes del producto. Los formularios mantienen sus acciones y validaciones de servidor.

Verificación: lint/formato, TypeScript y compilación aprobados. Inspección visual de instalación en escritorio y catálogo en móvil (375 px de contenido sin desbordamiento horizontal). Las credenciales y los datos reales no se introdujeron durante la revisión. No se cambiaron migraciones, pagos, inventario ni integraciones.

## Catálogo general y compra con cuenta — 19 de octubre de 2026

La ruta pública `/` reúne productos publicados de todas las tiendas activas, con búsqueda, filtro por categoría, paginación, precio, imagen y enlace a la ficha de la tienda. La lectura recorre cada empresa dentro de una transacción con contexto RLS; no amplía la política SQL ni expone columnas privadas del producto. La portada de gestión `/dashboard` continúa mostrando únicamente los negocios del usuario.

La portada no redirige a la configuración aunque la instalación todavía no tenga propietario: muestra el catálogo público y su estado vacío. La configuración administrativa inicial permanece separada en `/instalacion`.

El visitante puede explorar productos, abrir fichas y preparar el carrito sin autenticarse. La confirmación del pedido exige autenticación y un perfil de comprador vinculado a esa tienda; la interfaz conduce a registro o inicio de sesión y el controlador aplica la misma restricción en servidor. Los pedidos web quedan asociados al cliente identificado.

Verificación en la copia local: formato, lint frontend, TypeScript y compilación aprobados. PostgreSQL aislado aprobó 24 pruebas relacionadas con catálogo, plataforma y compra (131 aserciones), incluida la portada pública antes de la configuración inicial. La inspección en navegador confirmó HTTP 200 en `/`, sin redirección a `/instalacion`.

## Portada comercial animada — 19 de octubre de 2026

La portada pública incorpora un buscador principal, una franja comercial en movimiento y objetos vectoriales relacionados con moda (prenda, bolsa, etiqueta y destellos) que flotan dentro del hero. Órbitas, tarjetas y estados del catálogo usan entradas y movimientos suaves sin depender de imágenes externas. Con `prefers-reduced-motion` se eliminan las transiciones generales y las partículas conservan únicamente un desplazamiento lento solicitado para la experiencia comercial.

Verificación: formato, lint, TypeScript y compilación aprobados. Portada inspeccionada en el navegador local con el buscador, la franja y los objetos animados visibles, sin alterar el flujo de catálogo o autenticación.

## Secciones comerciales y estilo urbano — 19 de octubre de 2026

La navegación pública ahora es interactiva y filtra Todo, Mujer, Hombre, Niños, Tendencias, Promociones y Tiendas. Cada producto conserva su categoría libre y suma una sección principal (`women`, `men`, `kids` o `unisex`), una marca de tendencia y un precio anterior opcional. Un producto entra automáticamente a Promociones cuando el precio anterior es mayor que el precio vigente; ambos precios y la insignia se muestran en catálogo y ficha.

El formulario del catálogo permite gestionar esos campos a propietarios de la tienda. Un dueño de plataforma puede usarlos cuando además tiene membresía de propietario en esa empresa; el rol global por sí solo no rompe el aislamiento multiempresa. La portada añade fondo con retícula, gradientes y partículas geométricas urbanas, conservando `prefers-reduced-motion`.

Verificación: 29 pruebas relacionadas aprobadas con 175 aserciones, incluidos los cinco filtros, publicación por propietario y protección de plataforma. PHPStan, Pint, formato, lint, TypeScript y compilación aprobados. El filtro Mujer se verificó también en el navegador local y cambió el encabezado y la URL del catálogo.

## Cuenta, pedidos y acceso premium — 19 de octubre de 2026

El encabezado público reemplaza el acceso genérico por Mis pedidos, Mi cuenta y un carrito desplegable. El carrito lee únicamente los carritos de las tiendas activas guardados en la sesión del navegador y conduce al checkout de cada tienda por separado; no mezcla pedidos de empresas diferentes. Los visitantes pueden abrir estos accesos y son enviados al login cuando la acción requiere cuenta.

Las rutas `/mi-cuenta` y `/mis-pedidos` reúnen los perfiles y pedidos del usuario autenticado en todas las tiendas activas. Cada lectura se ejecuta dentro del contexto RLS de la empresa correspondiente y filtra por el `user_id` asociado al cliente; el rol global de plataforma no sustituye esa relación. El acceso conserva los flujos existentes de verificación de correo y detalle del pedido.

El login usa una superficie oscura con retícula, gradientes, partículas geométricas, animaciones suaves y adaptación móvil. Conserva clave de acceso, recuperación, contraseña y recordatorio. Se corrigieron el contraste del acceso con passkey y el separador, así como el encaje vertical en ventanas bajas; con `prefers-reduced-motion` las partículas se desplazan más lentamente.

Verificación: 34 pruebas relacionadas aprobadas con 218 aserciones, incluidas las rutas protegidas y la exclusión de pedidos de otro cliente. PHPStan, Pint, formato, lint, TypeScript y compilación aprobados. En navegador se verificaron los tres accesos, la apertura del carrito, la redirección de Mis pedidos y el login premium sin introducir credenciales.

## Alta guiada y diseños por tienda — 19 de octubre de 2026

El alta de plataforma crea la empresa y su invitación de propietario en una misma operación. La invitación conserva token hash, vigencia de 48 horas y rol de propietario controlado por servidor; el superadministrador no crea ni recibe la contraseña del vendedor y continúa sin membresía comercial automática.

Cada propietario dispone de `/gestion/{slug}/configurar`, un asistente de tres pasos para nombre, logo procesado a WEBP sin metadatos, tipo de negocio, presentación, contacto, ubicación y tema. Los diez temas Clásico, Urban Freestyle, Elegante, Femenino Chic, Boutique Pastel, Glamour, Deportivo, Calzado Premium, Minimalista y Vintage comparten catálogo, inventario y checkout: son configuración versionada, no aplicaciones duplicadas. Cada tema tiene identidad cromática, tipográfica, animación de entrada y partículas propias. Un borrador crea una vista previa privada; publicar actualiza la identidad pública. La configuración previa de entrega y cobro se fusiona para no perderse al rediseñar. La paginación usa ahora estados activo e inactivo con contraste explícito para impedir números blancos invisibles.

Verificación local: 41 pruebas relacionadas aprobaron con 282 aserciones bajo PostgreSQL `sas_san_test` y `sas_runtime`; incluye los diez temas permitidos, rechazo de identificadores desconocidos, borrador privado, denegación a un miembro que no es propietario, preservación de ajustes existentes al publicar y cinco carreras independientes sin doble efecto comercial. PHPStan, Pint, formato/lint, TypeScript y compilación aprobaron. En navegador se comprobaron diseños representativos con datos sintéticos y se verificaron sus partículas activas. No implica envío real de correo ni despliegue público.

## Variantes explícitas y escaparate multiempresa — 19 de octubre de 2026

Cada SKU vendible conserva ahora talla y color explícitos, además del grupo de variantes existente. El inventario sigue contabilizado por `product_id`, por lo que dos tallas o colores mantienen existencias, reservas y movimientos independientes. Catálogo, ficha, portada general, exportación y CSV muestran o transportan los nuevos atributos; el importador continúa aceptando el formato anterior de seis columnas.

La portada `/` expone productos publicados y tarjetas de todas las tiendas activas, con filtros comerciales y enlace a cada catálogo. La aplicación no impone hoy un máximo global de tiendas; los límites se aplican por plan a productos, almacenes y usuarios. La capacidad productiva global no se afirma porque falta una prueba de carga y la agregación actual del escaparate recorre las tiendas activas una por una.

Verificación local: 42 pruebas relacionadas aprobaron con 301 aserciones en PostgreSQL `sas_san_test`, incluidas talla/color, stock independiente de dos variantes y cinco carreras de concurrencia. PHPStan, Pint, formato/lint, TypeScript y compilación aprobaron. Las migraciones incrementales se aplicaron tanto a `sas_san_test` como a la base nativa, sin reinicializar datos.

## Personalización comercial ampliada — 19 de octubre de 2026

El propietario puede cargar logo y portada procesados a WEBP, escoger colores principal/acento, ordenar las seis secciones comerciales y publicar redes sociales, horario semanal y datos de contacto. Puede activar de forma independiente recojo, delivery local, courier y envío nacional con tarifas en céntimos; la tarifa y el método elegidos quedan registrados en cada pedido. Un cupón creado en Promociones puede destacarse en la portada mientras esté vigente.

Cada tienda puede reservar un hostname único. La lista de hosts permitidos se limita al host de plataforma, entorno local o dominio de una tienda activa; la raíz de un dominio configurado resuelve su catálogo bajo el mismo aislamiento RLS. La aplicación no configura DNS ni emite certificados: propiedad del dominio, TLS, cookies y proxy continúan siendo trabajo obligatorio de despliegue.

Verificación local: 44 pruebas relacionadas aprobaron con 329 aserciones, incluida la resolución por dominio, archivos de marca, configuración completa y tarifa independiente de courier. Las cinco carreras de concurrencia, PHPStan, Pint, formato/lint, TypeScript y compilación aprobaron. La migración incremental se aplicó a `sas_san_test` y `sas_san` sin borrar datos.

## Checkout guiado, seguimiento y notificaciones — 19 de octubre de 2026

El carrito público muestra ahora el recorrido Carrito, Datos y entrega, y Pago. El comprador puede validar el cupón y revisar el total antes de crear su cuenta; la confirmación sigue exigiendo cliente autenticado y vuelve a calcular precios, descuento y entrega en servidor.

Cada creación de pedido, constancia, verificación o rechazo de pago, confirmación, cancelación, vencimiento y avance de entrega genera un evento inmutable aislado por empresa. El detalle del pedido presenta esos eventos como línea de tiempo y explica el siguiente paso al comprador. Las cuentas verificadas reciben avisos internos en `/mis-pedidos`, pueden abrir el pedido correspondiente y marcar todos sus avisos como leídos. Esta entrega no activa correo, SMS ni WhatsApp automáticos.

Verificación local: 48 pruebas aprobaron con 301 aserciones, incluidas la línea de tiempo completa, notificaciones restringidas al usuario, lectura de avisos y cinco carreras de concurrencia. PHPStan, Pint, formato/lint, TypeScript, compilación y revisión visual del checkout aprobaron. La migración incremental se aplicó a `sas_san_test` y `sas_san` sin reinicializar datos.

## Actualización local desde GitHub — 24 de octubre de 2026

Se descargó main del repositorio josenunja/sistema-san-2.0 y se avanzó la copia Git privada de 8d5fb9e a 8fbb476. Los archivos existentes coincidían con la versión anterior; se copiaron únicamente los 44 archivos modificados. Se conservaron configuración privada, APP_KEY y datos. Copias previas de archivos: .runtime/actualizacion-20261024-134534. Respaldo cifrado previo de sas_san: .runtime/backups/sas_san-20261024-134509-3fda74.ssbk.

Se aplicaron las cuatro migraciones incrementales 000011–000014 tanto en sas_san como en sas_san_test usando sas_owner y se repusieron grants con platform:runtime. La web y las pruebas usan sas_runtime. Compilación aprobada; HTTP 200 en /, /login y /instalacion. Pasaron 55 pruebas con 387 aserciones y cinco carreras independientes. No se activaron integraciones ni se publicó ningún cambio.

npm audit detectó cinco alertas actuales en herramientas de desarrollo: cuatro moderadas y una alta, relacionadas con vite-plus/Vitest. No se ejecutó audit fix --force ni se incorporaron ramas de Dependabot; la actualización mayor de estas herramientas queda pendiente. No afirmar que la auditoría actual está limpia.

## Corrección de cinco alertas npm — 24 de octubre de 2026

Se actualizaron vite-plus y el alias @voidzero-dev/vite-plus-core de 0.3.3 a 1.4.0, el override de Vitest de 4.1.11 a 5.0.5 y vue-tsc de 2.2.12 a 3.3.13 por compatibilidad del nuevo core. Se conservan npm, la configuración Vite y las versiones instaladas de las demás dependencias directas. El lock se resolvió en una carpeta aislada y se instaló con npm ci --ignore-scripts, sin --force ni --legacy-peer-deps; incluye bindings opcionales de Windows y Linux. Respaldo anterior en .runtime/seguridad-dependencias-20261024. Guía consultada: https://viteplus.dev/guide/migrate.

Evidencia: npm audit actual informa cero vulnerabilidades en todas las severidades; antes había cuatro moderadas y una alta. npm run check aprobó formato (89 archivos) y lint (76 archivos); npm run types:check y npm run build aprobaron. Las pruebas PostgreSQL aisladas aprobaron 55 pruebas / 387 aserciones y cinco carreras de concurrencia. No se modificaron migraciones, configuración privada ni datos de trabajo.

La web permanece en http://localhost:8000. Portada, filtro women, login e instalación devolvieron HTTP 200 tras finalizar el build. Una petición concurrente con la regeneración del manifest recibió un error temporal; la repetición después de compilar respondió correctamente. La compilación conserva un aviso opcional de fuentes optimizadas (fontaine); no es una vulnerabilidad npm. No se afirma validación visual ni auditoría de seguridad integral o aptitud productiva. Cambios locales, sin publicación en GitHub.

## Aceptación del administrador y propietario — 24 de octubre de 2026

Se revisaron ambos perfiles con cuentas sintéticas en sas_san_test / localhost:8002, además de la batería de PostgreSQL como sas_runtime. Se añadió PlatformJourneyTest con recorrido por rutas reales: alta de empresa e invitación de propietario, aceptación de cuenta nueva/existente sin cambiar su contraseña, caducidad y uso único, exigencia de MFA, diseñador con logo, publicación de producto/variante con foto WEBP, almacén y recepción de ocho unidades, aparición en catálogo y marketplace, las diez secciones comerciales, invitación de cajero, prohibición de administrar catálogo/plataforma, revocación y protección del último propietario, suspensión/reactivación y cambios de perfil/contraseña. Los cambios y credenciales de estos tests se revierten; la demostración sintética persiste exclusivamente en sas_san_test.

Correcciones halladas en el navegador:
- Confirmar contraseña después de enviar el alta devolvía al dashboard y descartaba el formulario. Se exige la confirmación antes de abrir Plataforma y la configuración de equipo; se mantiene la comprobación en los POST.
- Faltaba navegación para las empresas posteriores a las primeras 30. Se añadieron Anterior/Siguiente y el indicador de página; la segunda página y la empresa recién creada se verificaron en el navegador.
- El mensaje de creación aseguraba envío de correo aun usando mailer log. Ahora informa el registro local y distingue la entrega al servicio de correo; la pantalla advierte que no se envían correos reales en el entorno actual.
- Guardar un producto tras navegar por Inertia regresaba al último GET completo, por la combinación de AJAX, back() y Referrer-Policy no-referrer. HandleInertiaRequests recuerda únicamente navegaciones GET exitosas de Inertia, excluye precargas y mantiene no-referrer. Se añadió una regresión con cabeceras reales de Inertia y versión de assets.

La prueba manual de alta superó inicialmente el límite de 30 s del PHP portátil. Se respaldó su php.ini y se activó OPcache con validación de cambios en cada petición y límite local de 120 s. Se reiniciaron únicamente los servidores de este proyecto; el alta se repitió con éxito. Este ajuste es privado/local, no equivale a una prueba de capacidad ni se aplica a despliegues productivos. No hubo migraciones nuevas ni cambios de datos de sas_san.

Evidencia automática: 60 pruebas / 502 aserciones aprobadas; cinco carreras independientes. Formato/lint frontend, TypeScript y build aprobados. PHPStan aprobado antes de la última regresión; registrar resultado final de su repetición. Evidencia visual del alta sintética: docs/evidencia/administrador-alta-prueba.png.

Pendientes para operar con clientes reales: envío de correo (invitación, verificación y recuperación), gestión específica de invitaciones pendientes con revocación/reenvío, pulir textos/enlaces heredados en configuración personal, pruebas de carga/dispositivos offline y preparación productiva documentada. Los cobros recurrentes SaaS, pasarela de pagos y emisión fiscal real no están activados. El superadministrador no recibe membresía comercial por crear una empresa; para cargar productos de esa tienda necesita rol owner concedido explícitamente. No se publicó el cambio en GitHub.

Verificación final adicional: PHPStan repetido tras el ajuste de navegación, aprobado con cero errores. Servidor real reiniciado con configuración nativa, sin migraciones pendientes; /login comprobado tras el reinicio.

## Invitaciones y carga compartida de catálogo — 24 de octubre de 2026

Se implementó la gestión de invitaciones en Plataforma y en Mi tienda / Mi equipo: lista de las últimas 100 por tienda con correo, rol, vencimiento y estado pendiente/vencida/aceptada/revocada, reenvío y revocación confirmada. Reenviar rota el token hash e invalida el enlace anterior, renueva 48 horas y respeta un minuto entre envíos, cuotas y rate limits. Revocar conserva el historial y libera el cupo pendiente; no elimina membresías aceptadas. Las acciones exigen MFA, contraseña reciente y autorización del propietario de esa empresa o del superadministrador. Las mutaciones comparten bloqueo por empresa con la aceptación para evitar aceptar enlaces ya reemplazados o revocados. Los tokens no se incluyen en las listas.

Se añadió el rol comercial catalog: permite catálogo, fotos e importación/exportación de productos de una tienda concreta. No permite caja, ventas, clientes, inventario administrativo, diseñador, equipo ni offline. El superadministrador puede habilitar y retirar explícitamente su permiso de catálogo por tienda; al crear una empresa puede marcar También cargaré productos para este cliente. El propietario invitado mantiene su rol owner y puede subir sus propios productos. Cada permiso cuenta en el límite de usuarios y se audita; el propietario también puede retirarlo desde Mi equipo. No se añadió ningún bypass global de RLS.

La carga de productos ahora requiere solo nombre y precio. Código automático si se omite, foto opcional en el mismo guardado, publicación explícita y opciones de variantes/promociones plegadas. La edición también admite foto. Se reutiliza el procesamiento WEBP sin metadatos, límites de tamaño y ocho fotos. Producto y foto se guardan dentro de una transacción explícita; si la foto no pasa la validación, no queda un producto parcial. Las existencias se registran aparte por el propietario o almacén, sin inventarlas al publicar.

Migración incremental 000015 probada primero en sas_san_test y aplicada después a sas_san como sas_owner; runtime sigue sas_runtime sin BYPASSRLS. Respaldo previo: .runtime/backups/sas_san-20261024-143347-dd3c3d.ssbk. No se cambiaron cuentas, permisos ni datos comerciales reales como parte de la aceptación; únicamente se actualizó el esquema y la aplicación. La revisión de navegador usa cuentas y datos sintéticos en localhost:8002.

Pruebas PostgreSQL: 67 aprobadas / 624 aserciones y cinco carreras comerciales. Incluyen rotación, revocación repetida, enlace anterior inválido, aceptación, invitaciones vencidas, cuota, denegaciones por empresa/rol/MFA/confirmación, dos usuarios publicando en el mismo catálogo y rollback de imagen inválida. Formato/lint frontend, TypeScript y compilación aprobados. Registrar al cierre el resultado del análisis PHPStan repetido y la aceptación visual. La carga mínima se verificó en navegador sin escribir SKU. No se activó correo real ni se publicó en GitHub.

Cierre de controles: PHPStan repetido, aprobado con cero errores. TypeScript/build y Pint completos aprobados. La prueba visual del propietario creó un producto con nombre y precio y obtuvo un código PRD automático; también se crearon y reenviaron invitaciones sintéticas desde Mi equipo. Evidencia del formulario: docs/evidencia/carga-producto-sencilla.png.

Aceptación visual adicional: el propietario creó, reenvió y revocó una invitación sintética desde Mi equipo. El estado final Revocada se verificó en pantalla y se guardó en docs/evidencia/invitaciones-revocacion.png. No se enviaron correos reales.

El historial completo de invitaciones también está disponible por tienda con paginación de 25 registros, desde Ver todo el historial de invitaciones. Permite gestionar invitaciones antiguas fuera de las 100 más recientes mostradas en cada tarjeta; conserva los mismos controles de acceso y oculta tokens. Se añadió una prueba que abre la segunda página, comprueba el estado y rechaza a otra cuenta.

Resultado final con historial completo: 68 pruebas / 643 aserciones aprobadas y cinco carreras independientes. La aceptación visual del superadministrador habilitó su permiso de catálogo en una tienda sintética y comprobó que su menú comercial solo contiene Catálogo; el cliente conserva su membresía owner. No se otorgaron permisos a cuentas reales.

Aceptación del administrador: también se publicó un producto sintético desde su permiso catalog en la tienda de su cliente. El menú mostró únicamente Catálogo. Evidencia: docs/evidencia/catalogo-administrador-permitido.png. El historial completo se abrió en navegador con estado Revocada. Se ajustó la pantalla nueva para usar su diseño propio.

Cierre: historial completo inspeccionado sin el layout heredado del starter; evidencia docs/evidencia/historial-invitaciones-completo.png. Formulario final y permiso limitado del administrador en docs/evidencia/catalogo-administrador-permitido.png. Compilación final aprobada y servidor de trabajo HTTP 200 tras completarla. Las pruebas utilizaron datos sintéticos; el correo real sigue sin activar y los cambios no se publicaron en GitHub.

## Una empresa por copia a partir de los audios — 25 de octubre de 2026

Se transcribieron localmente los dos audios proporcionados (28,9 s y 11,4 s). Se interpretó el pedido como reutilizar el mismo programa para ropa, panadería o mecánica, con una instalación independiente para cada empresa. Las transcripciones y herramientas de voz permanecen privadas en .runtime/audio-review; los audios no se enviaron a servicios de transcripción ni se incluyeron en el repositorio o copias.

Se añadió BUSINESS_MODE=single, BUSINESS_SLUG y valores iniciales de nombre/rubro. En ese modo la portada resuelve únicamente el catálogo seleccionado, dashboard lleva a su gestión, se bloquea Plataforma y la creación de otras empresas, se rechazan rutas/hosts e invitaciones de otra empresa y las cuentas/pedidos de comprador se limitan a la empresa de la instalación. Una configuración ambigua o incorrecta falla cerrada con 503. Se conserva RLS y sas_runtime sin BYPASSRLS. El modo anterior se mantiene como platform para compatibilidad y para la batería histórica; los tests fuerzan explícitamente ese modo salvo los del nuevo flujo.

Se incorporaron rubros de panadería, mecánica/repuestos, abarrotes, ferretería, restaurante, servicios y comercio general a la instalación y diseñador. Los rubros no relacionados con moda muestran categorías propias, destacados y promociones; ocultan mujer/hombre/niños y etiquetas de audiencia. Nombre/precio/foto y código automático se mantienen. No se añadieron recetas, órdenes de taller ni inventario fraccionario.

preparar-copia.ps1 genera código limpio con nombre, identificador, rubro y puerto. Excluye datos, .env, .runtime, dependencias, .git y almacenamiento privado. Cada copia recibe nombre de proyecto Docker y cookie aleatorios propios, APP_KEY/DB_PASSWORD vacíos para generarlos al instalar y un EMPEZAR_AQUI.md. Compose acepta puerto y nombre de proyecto configurados; los volúmenes y PostgreSQL se separan por copia. No se distribuye el entorno nativo privado ni se afirma haber arrancado los contenedores: Docker del equipo conserva el incidente de disco anterior.

La base real se verificó vacía (0 usuarios / 0 empresas) antes de activar el modo single en .env.native. Se conservó APP_KEY y se guardó la configuración anterior en .runtime/antes-modo-independiente.env.native. No hubo migraciones de esquema nuevas, borrado de datos ni despliegue público. La demostración de panadería usa solamente sas_san_test y puerto 8003 con cookie propia.

Evidencia: 73 pruebas / 766 aserciones y cinco carreras aprobadas; formato/lint, TypeScript, build y PHPStan aprobados. La validación de host se normalizó y se volvió a analizar sin errores; repetir la prueba específica tras ese ajuste. En el navegador, la panadería mostró solo Panes/Pasteles, Todo/Destacados/Promociones y sus productos sintéticos. Captura: docs/evidencia/empresa-independiente-panaderia.png. Documentación: docs/COPIAS_INDEPENDIENTES.md. No se activó correo real ni se publicó en GitHub.

Cierre del 25/10: prueba específica de separación repetida tras el ajuste de host, cinco pruebas / 123 aserciones y cinco carreras aprobadas. PHPStan final sin errores. La aplicación local respondió HTTP 200 y redirigió a /instalacion; el navegador confirmó el formulario con los nuevos rubros. Se generaron copias ropa, panaderia y mecanica, con ZIP y carpeta, puertos 8011/8012/8013. Sus 583 entradas por paquete fueron verificadas: .env.example sin APP_KEY/DB_PASSWORD, BUSINESS_MODE=single, proyectos Docker distintos y ausencia de .env/.env.native, .runtime, vendor, node_modules y datos privados. No se arrancaron esas tres instalaciones ni se verificó Docker en este equipo. Copias y ZIP permanecen en copias/ (ignorado por Git). La transcripción local requirió descargar herramientas/modelo públicos; no se subieron audios a servicios externos.

## Preparación de la actualización completa para GitHub — 25 de octubre de 2026

El usuario autorizó subir todos los cambios al repositorio josenunja/sistema-san-2.0. Se verificó main remoto sin avances adicionales de su compañero y se sincronizó el código vivo con la copia de publicación, conservando los archivos existentes. Se actualizó el workflow raíz para incluir StoreOnboarding y SingleBusiness. La entrega reúne modo independiente, rubros, invitaciones, permisos de catálogo, carga sencilla y actualización de dependencias. Auditorías Composer/npm sin vulnerabilidades al revisar la publicación; escaneo de 421 archivos (2,44 MB) sin coincidencias con secretos locales ni archivos privados. Las copias generadas, bases, .env, audios, herramientas locales y dependencias instaladas permanecen fuera del código versionado. La comprobación final de GitHub Actions se realiza sobre el commit publicado.

## Revisión de pendientes — 29 de octubre de 2026

Se contrastaron los requisitos con rutas, servicios, controladores, migraciones, pantallas, scripts y configuración de infraestructura. El informe docs/REVISION_PENDIENTES_2026-10-29.md separa funciones implementadas, pendientes de código, configuración externa y aceptación no ejecutada. La prioridad es una empresa por copia; suscripciones SaaS y funciones especializadas de taller/producción no se convierten automáticamente en requisitos de esa entrega. Hallazgos de entrega: Docker no inicia scheduler persistente y el modo single conserva cuotas iniciales sin pantalla de Plataforma para cambiarlas. La gestión de fotos, pago mixto, compras multilínea y permisos por almacén siguen parciales.

PostgreSQL estaba detenido tras la interrupción del equipo. El arranque dentro del entorno restringido no persistió; se inició fuera de ese aislamiento, sin borrar datos ni migrar. Un intento de pruebas durante la recuperación falló por conexión rechazada/base iniciándose (38 aprobadas, 35 errores de disponibilidad); no se cuenta como validación funcional. Con PostgreSQL disponible se repitió verificar.ps1: 73 pruebas / 766 aserciones y cinco carreras independientes aprobadas como sas_runtime sobre sas_san_test. TypeScript y formato/lint aprobados (93 archivos de formato, 79 de lint). No se ejecutó toda la batería heredada del starter, build, PHPStan, restauración, navegador ni instalación Docker en esta revisión.

Consulta de solo conteos sobre sas_san: 0 usuarios y 0 empresas; runtime sin superusuario ni BYPASSRLS. La instalación real sigue pendiente de que el propietario cree su cuenta y MFA. No se crearon cuentas reales, no se activaron integraciones ni se publicaron los documentos de esta revisión. El código publicado de referencia es d0eb2ec; la comparación previa del día confirmó sus 421 archivos iguales y seis propuestas Dependabot abiertas, todavía sin integrar.

## Ampliación comercial y aceptación de instalaciones — 30 de octubre de 2026

Se implementaron migraciones incrementales 000016 y 000017, primero en sas_san_test y después en la instalación nativa mediante iniciar.ps1. Respaldo previo a la ampliación: .runtime/backups/sas_san-20261029-194854-2b18da.ssbk. No se ejecutó migrate:fresh, no se borraron negocios ni se regeneró APP_KEY. La instalación real continúa pendiente de que el propietario cree su propia cuenta y MFA; no se le inventaron credenciales.

Ampliaciones: pago mixto atómico de efectivo y Yape/BCP verificado expresamente por el propietario, vuelto y ticket con efectivo recibido; reapertura de caja con motivo y registro inmutable del cierre anterior; compras multilínea con reparto proporcional de descuentos/costos y lotes de céntimos exactos; alcance por almacén para caja/almacén, aplicado a operaciones y listas; gestión de portada/orden/texto alternativo/borrado de fotos, archivo de productos, código de barras y alertas de stock mínimo; búsqueda de productos/clientes fuera de los primeros 500 y paginación de compras, recepciones, kardex y clientes. Ofertas automáticas por fecha/categoría/variante/canal con mejor precio y sin acumulación con cupón. Zonas/puntos de recojo y franjas con capacidad, recalculados al confirmar. POS presencial y offline no requieren una franja web. Panel de sesiones con claves HMAC revocables de la cuenta propia. Límites single por configuración, separados de los planes SaaS.

Se añadieron scheduler/worker al inicio Docker, imagen multietapa con PHP-FPM/www-data, proxy Caddy, secretos separados por archivo, provisionamiento SQL de runtime, instalación inicial interactiva por consola y business:doctor. Se detectó/corrigió durante aceptación que docker exec no heredaba los secretos exportados por el entrypoint: la configuración ahora los lee directamente del archivo, también desde CLI. Se construyen aplicación/proxy juntos con docker-bake.json y se verifican manifests idénticos para evitar una interfaz vacía por assets de compilaciones diferentes. No se publicó un dominio ni se emitieron certificados reales. Docker arrancó en esta sesión desde su instalación en el perfil de usuario sin resetear ni borrar volúmenes; esto no demuestra recuperación de datos antiguos.

Symfony Mime 8.1.7 presentaba el nuevo CVE-2026-45070 del 28/10. Se actualizó exclusivamente a 8.1.10; Composer audit posterior sin avisos. npm audit/instalación de Playwright 1.64.1 sin vulnerabilidades conocidas. La actualización Composer ejecutó un asistente heredado del starter: se restauraron archivos cuyo único cambio eran anotaciones y se deshabilitó esa reescritura automática; composer setup ya no regenera APP_KEY ni migra con el runtime. No se ocultaron avisos con exclusiones.

Evidencia final local: 83 pruebas / 853 aserciones aprobadas como sas_runtime en sas_san_test y cinco carreras de procesos independientes aprobadas. PHPStan sin errores; Pint aprobado. TypeScript y compilación frontend aprobados durante el trabajo; al cierre se repiten formato/build tras añadir los tests/scripts finales. Playwright verificó catálogo móvil sin desbordamiento, carrito/cotización, contraseña+MFA reales, producto mínimo y gestor de fotos, pantallas operativas y búsqueda. El caso offline pasó después de activar el service worker con una navegación: importación de asignación, desconexión, venta, recarga, desbloqueo de pendientes y sincronización posterior/reintento con un único pendiente. No se desactivó MFA para evitar sus protecciones contra replay; los tests esperan un período TOTP nuevo. No equivale a aceptación de cuota llena, pérdida del dispositivo o todos los navegadores.

Tres instalaciones sintéticas Docker arrancadas con PostgreSQL, volúmenes, APP_KEY y contraseñas diferentes: ropa localhost:8101, panadería localhost:8102 y mecánica localhost:8103. business:doctor aprobó las tres, incluido runtime sin superusuario/BYPASSRLS y esquema completo. Una ruta de ropa consultada desde panadería devolvió 404. Las pruebas de navegador de ropa aprobaron sus recorridos, con el caso offline repetido por separado; la repetición conjunta en panadería se registra al terminar. Imágenes PHP 8.4.27 / PostgreSQL 18.6; el entorno portátil nativo conserva su versión propia. Ninguna cuenta sintética es una cuenta real del propietario.

Respaldo/restauración actualizados aprobados sobre una base nueva sas_san_restore_cd7e8d3ab24b, desde sas_san_test: 104 empresas sintéticas, 139 productos, 96 pedidos, 320 movimientos y 36 ventas; saldos y un archivo privado verificados, lectura SQL sin contexto denegada. Duración 20,26 s en esta muestra pequeña, no garantía de RTO productivo. No se sobrescribió sas_san.

Oferta e instrucciones en docs/OFERTA_COMERCIAL.md y docs/DESPLIEGUE_Y_ENTREGA.md. El usuario acepta instalación o mensualidad y confirmó no disponer de dominio/alojamiento/correo. Es posible preparar una instalación local y un piloto con el alcance implementado; no se declara el alojamiento público listo ni activación SMTP/SUNAT/pasarela/WhatsApp API, backup externo, PITR, pruebas de carga o cumplimiento completo de 24 etapas/ASVS. También permanecen fuera de esta entrega módulos especializados de recetas/taller y funciones avanzadas de SaaS/CRM. La propuesta de precios es orientativa, no una garantía comercial.

Cierre de aceptación: los cuatro recorridos Playwright se ejecutaron conjuntamente sobre la copia de panadería y aprobaron en 1,5 minutos, incluyendo MFA y venta offline. Formato/lint final aprobado (87 archivos de lint); se conservan los reportes privados de prueba fuera del repositorio.

Comprobaciones finales de frontend: formato/lint aprobados, TypeScript aprobado y build local final aprobado tras la paginación y los tests. Composer validate aprobado; el lockfile se actualizó únicamente en metadatos, sin más cambios de versiones. Paquetes limpios y publicación de código se preparan después de estas comprobaciones; no confundir esa publicación con un despliegue público.
# Manual completo de la entrega local - 31/10/2026

Se añadió `docs/MANUAL_COMPLETO_SAS_SAN.md` y su PDF en `output/pdf/Manual_completo_SAS_SAN.pdf`, generado mediante `scripts/generar-manual-pdf.py`. Cubre 28 capítulos con instalación, navegación Perfil/Seguridad, roles e invitaciones, catálogo, stock, compras, caja/POS, crédito, pedidos, devoluciones, promociones, entregas, offline y recuperación. Documenta correo local por log, pagos manuales, notas internas y requisitos separados de alojamiento público.

Validación documental: 32 páginas, 28 entradas de índice y marcadores, extracción de texto comprobada y revisión visual de las 32 páginas renderizadas. Límites de fotos/CSV y procedimientos de respaldo contrastados con los controladores y scripts actuales. No se cambiaron cuentas ni datos comerciales, no se activaron servicios y no se ejecutaron pruebas de aplicación por este cambio documental.

## Revisión funcional — 13 de diciembre de 2026

Se revisó la copia local a petición del usuario. Informe completo en [REVISION_FUNCIONAL_2026-12-13.md](REVISION_FUNCIONAL_2026-12-13.md). PostgreSQL se inició sin reinicializarlo. La base principal se consultó únicamente en lectura y conservó 2 usuarios, 1 empresa y 23 migraciones; runtime sin superusuario/BYPASSRLS y 38 tablas con FORCE RLS. No se cambiaron credenciales/MFA ni se publicaron cambios o activaron integraciones.

Evidencia nueva: `verificar.ps1` aprobó 116 pruebas / 1.312 aserciones y cinco escenarios de concurrencia. La batería completa, con ejecutor temporal protegido que reutiliza el esquema ya migrado de `sas_san_test`, ejecutó 156 pruebas: 153 aprobadas, 1 fallida y 2 omitidas, con 1.446 aserciones. El fallo es reproducible en eliminación de cuenta: `ProfileController` elimina el modelo antes de `Auth::logout()` y la rotación de remember_token puede volver a guardarlo. El filtro habitual y el workflow no cubren esa prueba. No se corrigió el defecto en esta revisión.

Seis recorridos de Playwright aprobados, incluidos MFA, fotos y venta offline con recarga/sincronización; visitas adicionales a 390/1440 px sin desbordamiento ni excepciones JavaScript observadas. Pint, PHPStan, Composer validate, formato/lint, TypeScript y build aprobados. El verificador local de archivos falla por un falso positivo con `.env.example` en la raíz del Git heredado de `app/`.

Las auditorías actuales no están aprobadas: Composer devolvió 77 avisos en 14 paquetes (14 altos, 52 medios, 11 bajos); npm señaló 2 paquetes con severidad alta, Vite+ y ws. Son avisos de dependencias, sin demostración de explotación en el sistema. No se actualizaron paquetes. La evidencia de octubre sin avisos no sustituye esta revisión.

Respaldo/restauración de `sas_san_test` aprobados en la base nueva `sas_san_restore_9e499e471098`: conteos/sumas del script coincidentes, 2 archivos privados verificados y lectura sin contexto RLS denegada. No se sobrescribieron bases. Registros privados en `.runtime/revision-2026-12-13/`. No se certifica producción pública, carga, integraciones reales ni aceptación completa de periféricos/dispositivos.

## Correcciones y regresión completa — 13 de diciembre de 2026

A petición expresa del usuario se corrigieron los hallazgos de esa revisión. Cierre detallado en [CORRECCIONES_Y_PRUEBAS_2026-12-13.md](CORRECCIONES_Y_PRUEBAS_2026-12-13.md). Respaldo previo cifrado de `sas_san`: `sas_san-20261213-125442-7d6491.ssbk`. Las 52 tablas públicas de la empresa se compararon antes y después mediante conteos y huellas de filas: resultado idéntico. No se borraron datos comerciales, no se ejecutaron migraciones ni `migrate:fresh`, no se cambiaron claves/MFA ni se publicó o activó un servicio real.

Se sustituyó el cierre de sesión posterior a la eliminación por `logoutCurrentDevice()`, evitando el guardado del modelo eliminado. Se añadieron regresiones con/sin remember_token y bloqueo por membresía, último propietario e historial. Las pruebas heredadas usan transacciones y el TestCase valida base efectiva `sas_san_test`, entorno y runtime restringido antes de iniciar traits. `verificar.ps1` y ambos workflows ejecutan todos los casos por defecto; el script restaura el entorno de la consola. El verificador de archivos acepta plantillas en raíz/app, conserva el rechazo de directorios privados y revisa fuentes nuevas no ignoradas; cuatro regresiones Node aprobadas.

Actualizaciones controladas: Laravel 13.46.0, componentes Symfony corregidos, Guzzle/CommonMark/Carbon/WebAuthn y dependencias relacionadas; Vite+ 1.10.0 con core 8.4.2000, Vitest 5.1.2 y ws 8.23.2. Composer/npm audit finales sin avisos y sin exclusiones. Lockfiles actualizados; no se ejecutaron scripts de actualización Composer.

Verificación final: 160 casos PHP (158 aprobados, 2 omitidos por registro público de personal deshabilitado), 1.477 aserciones y cinco carreras aprobadas, sin bootstrap temporal. Tres rechazos esperados de destinos inseguros de pruebas aprobados. Seis recorridos Playwright aprobados, incluido MFA y venta offline con recarga/sincronización. Formato/lint, TypeScript, build, Pint, PHPStan, Composer validate, cuatro pruebas Node y escaneo acotado de 433 archivos aprobados. Restauración final aislada `sas_san_restore_e6100f9a81f4` aprobada, con conteos/sumas y 3 archivos privados verificados; sin sobrescribir bases. Registros privados en `.runtime/correcciones-2026-12-13/`. Los workflows no se ejecutaron remotamente ni se construyeron imágenes Docker nuevas; se mantienen los límites de producción e integraciones documentados.
