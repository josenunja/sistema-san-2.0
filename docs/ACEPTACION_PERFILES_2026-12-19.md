# Aceptación de administrador, personal y clientes — 19/12/2026

## Alcance y resultado

Se amplió la revisión para comprobar administración general, propietario, caja, almacén, catálogo, comprador online y cliente presencial. Se corrigieron navegación de compradores, acceso a páginas antiguas de su historial, contraste de la cuenta y desbordamiento móvil del POS. La autorización del servidor conservó sus restricciones; no se concedieron permisos de personal a compradores.

La batería incluye una matriz de 84 accesos de gestión y 210 comprobaciones de autorización de operaciones, recorridos con efecto comercial, navegador y una instalación vacía para otro propietario. Los datos comerciales de prueba están en PostgreSQL `sas_san_test`, con `sas_runtime` sin superusuario ni BYPASSRLS. No se usó SQLite ni se migró o recreó la base real.

## Qué puede hacer cada perfil

| Área | Administrador general sin membresía | Propietario | Caja | Almacén | Catálogo | Comprador |
|---|---|---|---|---|---|---|
| Empresas y planes | Sí, con MFA y contraseña reciente donde corresponde | No por ser propietario de tienda | No | No | No | No |
| Resumen, promociones y configuración | Requiere membresía comercial explícita | Sí | No | No | No | No |
| Productos, fotos y CSV | Requiere ayuda de catálogo explícita | Sí | No | No | Sí | Solo catálogo público |
| Inventario y recepción | Requiere membresía comercial | Sí | No | Solo almacenes permitidos | No | No |
| Compras y proveedores | Requiere membresía comercial | Sí | No | No | No | No |
| POS y caja | Requiere membresía comercial | Su propia caja | Su propia caja y almacenes permitidos | No | No | No |
| Clientes | Requiere membresía comercial | Sí | Registro y consulta; no amplía crédito | No | No | Solo su perfil |
| Cobro de pedidos | Requiere membresía comercial | Sí | Efectivo en su caja; digital queda pendiente | No | No | Envía constancia, no confirma pago |
| Aprobar pago digital, confirmar, cancelar y devolver | Requiere membresía de propietario | Sí | No | No | No | No |
| Entrega y reembolso | Requiere membresía de propietario | Sí; reembolso exige contraseña reciente | No | No | No | Consulta su pedido |
| Offline | Requiere membresía comercial | Asigna/conciliación según controles | Opera dispositivos propios autorizados | No | No | No |
| Historial de compras | Solo como comprador asociado | Solo como comprador asociado | Solo como comprador asociado | Solo como comprador asociado | Solo como comprador asociado | Sus pedidos de cada tienda |

Las 35 operaciones administrativas se comprobaron con seis perfiles: propietario, caja, almacén, catálogo, comprador y administrador general sin membresía. Las solicitudes incompletas autorizadas llegaron a validación; las de perfiles sin permiso fueron rechazadas antes de escribir. La matriz no sustituye las pruebas positivas de cada dominio, incluidas en la batería existente y los nuevos recorridos.

## Clientes online y presenciales

- El comprador sin membresía de personal entra ahora en `/mi-cuenta` al iniciar sesión directamente. Visitar `/dashboard` también lo lleva a su espacio de cliente.
- El registro de comprador crea un usuario y un perfil comercial, sin membresía ni privilegio de plataforma. El correo debe verificarse para consultar el historial asociado; el seguimiento del pedido conserva su acceso autorizado por sesión.
- La caja puede registrar un cliente presencial sin crearle una cuenta online. La venta confirma pago, stock, vuelto y entrega según lo elegido.
- Si en POS se selecciona el perfil ya vinculado de un comprador online, esa compra presencial aparece en su historial. Esto no le concede acceso a caja o gestión.
- Registrar una cuenta con el mismo correo de un cliente presencial no reclama automáticamente sus compras antiguas. No se vincula un historial solo por coincidencia de texto.
- El historial por tienda muestra sus páginas posteriores a los primeros 20 pedidos. Mis pedidos ofrece también un acceso al historial completo de cada tienda.
- Un comprador no puede abrir el pedido privado de otro, cambiar su identidad ni ampliar crédito mediante campos añadidos a una solicitud.

## Correcciones efectuadas

1. `LoginResponse` y `/dashboard` distinguen al comprador sin membresías del personal.
2. La cuenta por tienda muestra paginación, orden estable y un fondo legible también con apariencia oscura.
3. El POS permite que sus tarjetas y selectores se ajusten a 390 px, evitando el desbordamiento por opciones largas.
4. El generador de aceptación incluye perfiles separados y 26 pedidos de historial sintético. Usa un plan con capacidad suficiente y exige base efectiva `sas_san_test`, runtime restringido y correo log/array. Rechaza escribir sus credenciales en el directorio público.
5. `ver-accesos-demo.ps1` acepta `-Archivo`, maneja cuentas sin secreto MFA y no presenta como creada la identidad reservada para el registro futuro del test.
6. `demo-roles.ps1` prepara una demostración local separada, conserva las variables y directorio del operador, identifica sus procesos y permite detener o renovar únicamente su servidor.

No se cambiaron las contraseñas, MFA, membresías o privilegios de las cuentas reales.

## Evidencia de pruebas

| Comprobación | Resultado |
|---|---|
| Batería PHP completa | **173 casos: 171 aprobados y 2 omitidos**, 1.947 aserciones; incluye 13 casos nuevos de perfiles y cliente en ambos canales. |
| Matriz de gestión | 14 entradas por seis perfiles: 84 comprobaciones. |
| Matriz de operaciones | 35 acciones por seis perfiles: 210 comprobaciones de autorización. |
| Concurrencia | Última unidad, cupón, pago, devolución y offline aprobados. |
| Navegador / Edge | **14 recorridos aprobados conjuntamente**, aproximadamente 4,7 minutos. |
| Nuevo propietario | **1 recorrido adicional aprobado** en clúster nuevo, con cero usuarios iniciales. |
| Formato, tipos y lint | Aprobados: 113 archivos con formato correcto y 97 sin errores ni advertencias de lint; TypeScript aprobado. |
| Pint / PHPStan | Aprobados, sin errores PHPStan. |
| Scripts / enlaces | 18 scripts PowerShell sin errores de sintaxis y 68 enlaces locales revisados sin destinos inexistentes. |
| Auditorías de dependencias | Composer y npm sin avisos en la consulta de esta revisión. |
| Restauraciones | Procedimiento anterior y cliente v2 aprobados sobre bases nuevas; la v2 compara las 52 tablas y 7 archivos privados. |
| Entrega limpia | 502 archivos de aplicación coincidentes con los probados; 15.091 archivos originales incluidos en el manifiesto, sin cuentas, bases, configuración privada o claves heredadas. |

En caja se probó una venta presencial de S/70 con S/100 recibidos, S/30 de vuelto y cierre con S/170 esperados después de un fondo de S/100. Almacén recibió cinco unidades y permaneció bloqueado para caja. El catálogo creó un producto sin obtener diseño o POS. El cliente online se registró, reservó un pedido y envió una constancia pendiente; otro contexto de propietario revisó el pago, confirmó y completó la entrega. El comprador observó el estado final sin obtener permisos de personal.

Los primeros intentos detectaron los problemas de producto indicados. También se corrigieron incidencias del harness: cabecera de versión Inertia para lecturas de prueba, selección accesible de desplegables, interpretación de un desafío de contraseña y conversión de colores CSS modernos para medir contraste. No se rebajaron permisos ni el umbral de contraste para hacer aprobar las pruebas.

## Entrega a otro propietario

La prueba de instalación vacía usó un clúster propio en 55453 y la base `sas_san_test`, con claves SQL y APP_KEY nuevas. Partió de cero usuarios y terminó con **un usuario, una empresa, una membresía y un MFA confirmado**. Aplicó las 23 migraciones en esa base nueva; el runtime quedó restringido. El titular sintético eligió nombre, correo, contraseña y negocio desde la interfaz, configuró su MFA y entró a gestión. El instalador quedó cerrado después del alta.

No se heredaron los administradores reales, empleados de demostración, compradores, productos, stock o claves de esta instalación. Se cerraron el servidor y el clúster de esa aceptación, conservando sus archivos de evidencia.

La carpeta limpia de entrega se revisa aparte de la demostración instalada. Incluye programa, dependencias, binarios portátiles y documentación, con `.env.example` sin claves. El cliente prepara su entorno y crea su propia cuenta en `/instalacion`. La identidad, datos comerciales, empleados y MFA personales no se inventan ni se transfieren desde la instalación de desarrollo.

## Accesos actuales y tareas personales

La comprobación de solo lectura confirmó que el titular indicado por el usuario ya tiene administración general, propiedad y correo verificado. Conserva su contraseña y tiene MFA pendiente. La instalación real conserva dos cuentas administradoras/propietarias; no se revocó la otra cuenta sin una instrucción que la identificara. No tenía cajeros ni clientes registrados en la consulta inicial.

Los perfiles adicionales solicitados se preparan para pruebas en la demostración aislada. Sus accesos aleatorios se guardan en `.runtime/ACCESOS_DEMO_ROLES.md`, fuera del código y de la entrega. No son identidades de empleados o clientes reales. La demostración se abre con `demo-roles.ps1`; la opción `-Detener` cierra solo su servidor y `-Recrear` renueva datos sintéticos y claves. Los códigos MFA vigentes se consultan con `ver-accesos-demo.ps1 -Archivo <JSON privado>`.

El arranque de la demostración en 8102, su reutilización y el visor de credenciales/códigos MFA aprobaron. El servidor se deja disponible en loopback por petición del usuario, separado de los servidores temporales de pruebas ya cerrados. La plantilla de plataforma se comprobó sin nombre/slug de negocio, APP_KEY ni contraseña SQL heredados. La primera verificación de esa plantilla tenía un error de carga del helper; se repitió en modo estricto y el resultado válido quedó registrado.

El titular real debe activar su propio MFA. Para contratar o entregar una instalación siguen pendientes el destino externo y programación del respaldo, aceptación de equipos/periféricos y datos del negocio. El correo, SUNAT, pasarelas, WhatsApp automático, hosting y dominio no se activaron. Docker/CI remoto, carga y aceptación completa de todos los dispositivos offline no se acreditan con estas pruebas locales.

## Conservación y registros

Antes del trabajo se guardó el respaldo cifrado `sas_san-20261219-191851-1e0989.ssbk` y la referencia de las 52 tablas reales. La comparación final de las 52 tablas coincidió exactamente; los hashes de `.env.native` y `.env` también coincidieron con los anteriores. Los servidores temporales de pruebas y el clúster de primera instalación se cerraron; la demostración solicitada permanece en 8102, con arranque, reutilización, detención/reinicio y visor de códigos comprobados. No se ejecutó `migrate:fresh`, ni se borraron datos de la empresa, ni se publicaron cambios.

Evidencia privada: `.runtime/aceptacion-roles-2026-12-19/`, incluidos recorridos fallidos iniciales y repetición aprobada, batería PHP, auditorías, análisis, instalación nueva, restauraciones, diagnóstico agregado de roles, referencia y comparación final. No distribuir esos archivos, contraseñas o respaldos con el programa.
