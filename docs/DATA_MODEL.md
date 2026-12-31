# Modelo implementado

Estado revisado el 19/12/2026. La base local contiene 52 tablas públicas y 23 migraciones aplicadas; 38 tablas tienen RLS y FORCE RLS. El diagrama inicial de abajo muestra solo el núcleo de acceso, no el modelo comercial completo.

| Dominio | Entidades principales / responsabilidad |
|---|---|
| Acceso | Usuarios, sesiones, claves de acceso, empresas, membresías e invitaciones. Roles owner/catalog/cashier/warehouse; propietario de plataforma independiente de membresía comercial. |
| Catálogo | Productos/variantes por SKU, imágenes, importaciones y configuración versionada de tienda. |
| Inventario | Almacenes, posiciones, movimientos, recepciones, transferencias, conteos y costos. |
| Compras | Proveedores, documentos/líneas de compra y recepciones parciales. |
| Venta | Clientes, pedidos/líneas, pagos, ventas, devoluciones y reembolsos compensatorios. |
| Caja y crédito | Sesiones de caja, entradas, cierres, gastos y políticas de crédito del cliente. |
| Precio y entrega | Cupones, reglas programadas de precio, zonas y franjas de entrega. |
| Trazabilidad | Eventos de pedido, avisos al comprador, auditoría e idempotencia. |
| Offline | Dispositivos, asignaciones exclusivas y revisiones/conciliación de operaciones. |

Las migraciones en `app/database/migrations/` son la fuente exacta de tablas, claves, índices, restricciones, políticas y triggers. El dinero usa céntimos; los timestamps se guardan en UTC y los filtros diarios comerciales usan America/Lima. Los saldos no se deben reconstruir borrando movimientos históricos.
```mermaid
erDiagram
 users ||--o{ memberships : pertenece
 tenants ||--o{ memberships : autoriza
 tenants ||--o{ products : publica
```
Users/sessions/password_reset_tokens y MFA provienen del starter. Tenants: id, slug único, dominio personalizado único opcional, nombre, activo, plan, configuración JSON y created_at UTC. La identidad visual versionada incluye portada, logo, redes, colores, orden de secciones, horario, métodos/tarifas de entrega y cupón destacado. Memberships: PK(tenant_id,user_id), rol owner/cashier/warehouse. Products: id, tenant_id obligatorio, SKU único por empresa, nombre, grupo de variante, talla, color, categoría, audiencia, precio en céntimos bigint no negativo, promoción, publicación e imagen. Cada SKU es una variante vendible y se relaciona con posiciones de inventario independientes por almacén.

Productos, inventario, clientes, pedidos y libros operativos usan RLS de lectura/escritura con FORCE. Pedidos, pagos, entrega e inventario mantienen estados separados; las ventas confirmadas se compensan y no se borran. Cada pedido congela el método elegido (`pickup`, `delivery`, `courier` o `shipping`) y su tarifa en céntimos. `order_events` conserva de forma inmutable cada transición del pedido. `customer_notifications` replica los eventos visibles para el usuario asociado al cliente; la aplicación actualiza `read_at` dentro del contexto RLS de la tienda.


Migración 000015: memberships.role e invitations.role aceptan catalog además de owner/cashier/warehouse. invitations añade revoked_at y last_sent_at; no se borra su historial ni se almacena el token en claro. Cada asistencia de catálogo utiliza una membresía ordinaria vinculada a tenant_id y cuenta dentro del límite de usuarios del plan.
