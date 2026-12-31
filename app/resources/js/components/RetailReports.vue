<script setup lang="ts">
import { ref, computed } from 'vue';
const props = defineProps<{
    slug: string;
    role: string;
    warehouses: { id: number; name: string }[];
}>();
const from = ref('');
const to = ref('');
const warehouse = ref('');
const all = [
    ['todo', 'Libro completo del negocio'],
    ['analisis', 'Tablas dinámicas: día, producto y cajero'],
    ['productos', 'Productos y precios'],
    ['almacenes', 'Almacenes y tiendas'],
    ['inventario', 'Inventario por almacén'],
    ['valorizacion', 'Valorización y costo del inventario'],
    ['proveedores', 'Proveedores'],
    ['clientes', 'Clientes'],
    ['compras', 'Compras y proveedores'],
    ['recepciones', 'Ingresos de mercadería'],
    ['traslados', 'Traslados a tienda'],
    ['lotes', 'Lotes y vencimientos'],
    ['kardex', 'Kardex / movimientos'],
    ['ventas', 'Ventas y comprobantes'],
    ['detalle_ventas', 'Detalle de productos vendidos'],
    ['pagos', 'Pagos por medio'],
    ['creditos', 'Saldos por cobrar'],
    ['devoluciones', 'Devoluciones de productos'],
    ['reembolsos', 'Reembolsos'],
    ['caja', 'Caja y arqueos'],
    ['movimientos_caja', 'Ingresos y retiros de caja'],
];
const allowed = computed(() =>
    all.filter(
        ([key]) =>
            props.role === 'owner' ||
            (props.role === 'cashier'
                ? [
                      'ventas',
                      'detalle_ventas',
                      'pagos',
                      'caja',
                      'movimientos_caja',
                  ].includes(key)
                : [
                      'almacenes',
                      'inventario',
                      'recepciones',
                      'traslados',
                      'lotes',
                      'kardex',
                  ].includes(key)),
    ),
);
function href(scope: string) {
    const query = new URLSearchParams();
    if (from.value) query.set('from', from.value);
    if (to.value) query.set('to', to.value);
    if (warehouse.value) query.set('warehouse', warehouse.value);
    return `/gestion/${props.slug}/excel/${scope}?${query}`;
}
</script>
<template>
    <section class="inventory-panel mt-7">
        <h2>Descargar archivos Excel</h2>
        <p>
            Tablas de Excel con filtros por columna, encabezados fijos y totales
            que se recalculan al filtrar. Cantidades en su unidad e importes en
            soles. Las fechas filtran movimientos; las existencias muestran el
            saldo actual. El libro completo y el análisis de ventas incluyen
            tres tablas dinámicas con filtros de día, cajero y almacén. En
            Excel, usa Datos → Actualizar todo para recalcularlas desde las
            hojas del archivo.
        </p>
        <div class="retail-report-dates">
            <label
                >Almacén / tienda<select v-model="warehouse">
                    <option value="">Todos los autorizados</option>
                    <option
                        v-for="location in warehouses"
                        :key="location.id"
                        :value="location.id"
                    >
                        {{ location.name }}
                    </option>
                </select></label
            >
            <label>Desde (opcional)<input v-model="from" type="date" /></label
            ><label
                >Hasta (opcional)<input
                    v-model="to"
                    type="date"
                    :min="from || undefined"
            /></label>
        </div>
        <p>
            El almacén filtra existencias y operaciones. Productos, clientes,
            proveedores y costos promedio corresponden al catálogo general. Las
            tablas pueden ordenarse y filtrarse dentro de Excel; vuelve a
            descargar para incorporar operaciones nuevas.
        </p>
        <div class="warehouse-cards">
            <article v-for="[key, label] in allowed" :key="key">
                <h3>{{ label }}</h3>
                <p>
                    El reporte respeta tu empresa y los almacenes autorizados.
                </p>
                <a class="retail-download" :href="href(key)"
                    >Descargar Excel .xlsx</a
                >
            </article>
        </div>
    </section>
</template>
