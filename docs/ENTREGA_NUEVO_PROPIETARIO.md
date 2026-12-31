# Entregar SAS SAN a otro propietario

## Qué se entrega

Una carpeta nueva preparada con `preparar-entrega-local.ps1`, con programa, dependencias, PHP/PostgreSQL portátiles y documentación. La entrega de esta revisión está en `copias/entrega-local-seguridad-20261219` de la carpeta de trabajo. Su manifiesto registra los hashes de los archivos; no se afirma disponer de un ZIP terminado.

No entregar la carpeta de trabajo ya instalada. No copiar `.env`, `.env.native`, datos PostgreSQL, cuentas, contraseñas, APP_KEY, claves de respaldo, fotos privadas ni `.runtime/ACCESOS_DEMO_ROLES.md`. La carpeta `.runtime/` de un paquete limpio contiene únicamente los componentes portátiles permitidos, no el runtime privado del desarrollador.

## Primer inicio del cliente

1. Copiar la carpeta limpia completa a un disco local del equipo cliente.
2. Ejecutar `armar-entorno-portatil.ps1`. Genera clúster, APP_KEY, cookie y credenciales SQL propios; conserva una configuración existente. Si hay otra instalación, elegir puertos libres mediante `-PuertoWeb` y `-PuertoPostgres`.
3. Ejecutar `iniciar.ps1` y abrir la dirección indicada. Una instalación vacía conduce a `/instalacion`.
4. El nuevo titular escribe su nombre, correo, contraseña, empresa y dirección corta de tienda. En plataforma no se precargan los datos de negocio del desarrollador. En modo single se conserva la identidad preparada explícitamente para esa entrega.
5. Iniciar sesión y activar MFA con el dispositivo del titular. Guardar los códigos de recuperación en un lugar privado.
6. Configurar identidad, horarios, almacenes, productos, stock/costos, entrega y cobros manuales del negocio. Invitar a empleados con su rol: caja, almacén o catálogo; cada persona elige su contraseña y MFA.
7. Elegir un respaldo fuera del equipo, programarlo y comprobar recuperación. Aceptar impresora, lector y operación offline en los equipos reales y completar el acta de entrega.

No existe un usuario universal de administrador o caja. Los compradores se registran por tienda; una persona que compra en el local puede existir como cliente sin una cuenta online. No se crean clientes ficticios como datos iniciales del negocio.

## Qué quedó probado

Una instalación vacía separada comenzó con cero usuarios y completó el alta desde navegador: un propietario, una empresa, una membresía y su MFA. Se aplicaron migraciones incrementales en ese clúster nuevo, usando owner; la web usó runtime restringido. El instalador dejó de estar disponible después del alta. No se heredó ningún administrador, empleado, comprador, producto o clave de otra instalación.

Los perfiles de administrador, propietario, caja, almacén, catálogo y comprador tienen pruebas de permisos y recorridos comerciales. El detalle y sus límites están en [Aceptación por perfiles](ACEPTACION_PERFILES_2026-12-19.md).

El correo permanece por log y los documentos son internos por defecto. Dominio, alojamiento, SMTP, fiscalidad electrónica, pasarelas y WhatsApp automático requieren su configuración y aceptación separadas; no se activan por preparar o copiar el paquete.
