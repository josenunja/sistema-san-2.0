<script setup lang="ts">
import type { PageLink } from '@/types/business';
import BusinessPagination from '@/components/BusinessPagination.vue';
import { usePage } from '@inertiajs/vue3';
import { quantity } from '@/lib/units';
type Row = Record<string, string | number | boolean | null>;
defineProps<{
    modelValue: string;
    warehouses: { id: number; name: string; branch: string }[];
    transfers: Row[];
    links: PageLink[];
    products?: { id: number; measure_unit?: string; measure_scale?: number }[];
    batches?: Row[];
    batchLinks?: PageLink[];
}>();
defineEmits<{ 'update:modelValue': [value: string] }>();
const tabs = [
    ['existencias', 'Existencias'],
    ['almacenes', 'Almacenes'],
    ['recepciones', 'Recepción de mercadería'],
    ['traslados', 'Traslados a tienda'],
    ['kardex', 'Kardex'],
    ['lotes', 'Lotes y vencimientos'],
];
</script>
<template>
    <nav class="inventory-tabs" aria-label="Secciones de inventario">
        <button
            v-for="[key, label] in tabs.filter(
                ([key]) => key !== 'lotes' || usePage().props.retailOnly,
            )"
            :key="key"
            type="button"
            :aria-current="modelValue === key ? 'page' : undefined"
            :class="{ 'is-active': modelValue === key }"
            @click="$emit('update:modelValue', key)"
        >
            {{ label }}
        </button>
    </nav>
    <section v-if="modelValue === 'almacenes'" class="inventory-panel">
        <h2>Almacenes y tiendas</h2>
        <p>
            Cada ubicación mantiene su propio stock. Registra el producto una
            sola vez y traslada mercadería para reponer la tienda.
        </p>
        <div class="warehouse-cards">
            <article v-for="warehouse in warehouses" :key="warehouse.id">
                <span class="warehouse-symbol" aria-hidden="true">▦</span>
                <h3>{{ warehouse.name }}</h3>
                <p>{{ warehouse.branch }}</p>
                <small>Ubicación de existencias · #{{ warehouse.id }}</small>
            </article>
        </div>
        <p v-if="!warehouses.length">
            Crea el primer almacén para recibir mercadería.
        </p>
    </section>
    <section v-if="modelValue === 'recepciones'" class="inventory-panel">
        <h2>Recibir mercadería</h2>
        <p>
            Selecciona el almacén, el producto, la cantidad, el costo y la
            referencia del proveedor. Al confirmar, se registra el ingreso en el
            kardex.
        </p>
        <p>
            Si la mercadería corresponde a una compra ya registrada, realiza la
            recepción desde Compras y proveedores para conservar su seguimiento
            y evitar un ingreso duplicado.
        </p>
    </section>
    <section v-if="modelValue === 'traslados'" class="inventory-panel">
        <h2>Reposición del almacén a la tienda</h2>
        <p>
            1. Envía desde el origen. 2. Las unidades quedan en tránsito. 3.
            Confirma la recepción en destino para poder venderlas.
        </p>
        <div class="overflow-auto">
            <table
                v-if="transfers.length"
                class="w-full text-left text-sm"
                aria-label="Traslados de mercadería"
            >
                <thead>
                    <tr>
                        <th>Traslado / producto</th>
                        <th>Origen → destino</th>
                        <th>Enviadas</th>
                        <th>Recibidas aptas</th>
                        <th>Dañadas</th>
                        <th>En tránsito</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="transfer in transfers"
                        :key="String(transfer.id)"
                    >
                        <td>
                            <strong>#{{ transfer.id }}</strong><br />{{
                                transfer.product_name
                            }}
                        </td>
                        <td>
                            {{ transfer.source_name }} →
                            {{ transfer.destination_name }}
                        </td>
                        <td>
                            {{
                                quantity(Number(transfer.quantity), {
                                    measure_unit: String(
                                        transfer.measure_unit ||
                                            products?.find(
                                                (p) =>
                                                    p.id ===
                                                    Number(transfer.product_id),
                                            )?.measure_unit ||
                                            'un',
                                    ),
                                    measure_scale: Number(
                                        transfer.measure_scale ||
                                            products?.find(
                                                (p) =>
                                                    p.id ===
                                                    Number(transfer.product_id),
                                            )?.measure_scale ||
                                            1,
                                    ),
                                })
                            }}
                        </td>
                        <td>
                            {{
                                quantity(Number(transfer.received), {
                                    measure_unit: String(
                                        transfer.measure_unit ||
                                            products?.find(
                                                (p) =>
                                                    p.id ===
                                                    Number(transfer.product_id),
                                            )?.measure_unit ||
                                            'un',
                                    ),
                                    measure_scale: Number(
                                        transfer.measure_scale ||
                                            products?.find(
                                                (p) =>
                                                    p.id ===
                                                    Number(transfer.product_id),
                                            )?.measure_scale ||
                                            1,
                                    ),
                                })
                            }}
                        </td>
                        <td>
                            {{
                                quantity(Number(transfer.damaged), {
                                    measure_unit: String(
                                        transfer.measure_unit ||
                                            products?.find(
                                                (p) =>
                                                    p.id ===
                                                    Number(transfer.product_id),
                                            )?.measure_unit ||
                                            'un',
                                    ),
                                    measure_scale: Number(
                                        transfer.measure_scale ||
                                            products?.find(
                                                (p) =>
                                                    p.id ===
                                                    Number(transfer.product_id),
                                            )?.measure_scale ||
                                            1,
                                    ),
                                })
                            }}
                        </td>
                        <td>
                            {{
                                quantity(
                                    Number(transfer.quantity) -
                                        Number(transfer.received) -
                                        Number(transfer.damaged),
                                    {
                                        measure_unit: String(
                                            transfer.measure_unit ||
                                                products?.find(
                                                    (p) =>
                                                        p.id ===
                                                        Number(
                                                            transfer.product_id,
                                                        ),
                                                )?.measure_unit ||
                                                'un',
                                        ),
                                        measure_scale: Number(
                                            transfer.measure_scale ||
                                                products?.find(
                                                    (p) =>
                                                        p.id ===
                                                        Number(
                                                            transfer.product_id,
                                                        ),
                                                )?.measure_scale ||
                                                1,
                                        ),
                                    },
                                )
                            }}
                        </td>
                        <td>
                            <span class="transfer-state">{{
                                Number(transfer.quantity) >
                                Number(transfer.received) +
                                    Number(transfer.damaged)
                                    ? 'En tránsito'
                                    : 'Recibido'
                            }}</span>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p v-else>
                Todavía no hay traslados. Enviar no es vender: el total de
                mercadería se conserva entre origen, tránsito y destino.
            </p>
        </div>
        <BusinessPagination label="traslados" :links="links" />
    </section>
    <section v-if="modelValue === 'lotes'" class="inventory-panel">
        <h2>Lotes y vencimientos</h2>
        <p>
            Se utiliza primero la mercadería que vence antes. Los lotes vencidos
            y las cantidades bloqueadas no se pueden vender ni trasladar como
            mercadería apta.
        </p>
        <div class="overflow-auto">
            <table
                class="w-full text-left text-sm"
                aria-label="Lotes de mercadería"
            >
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Almacén</th>
                        <th>Lote</th>
                        <th>Vencimiento</th>
                        <th>Saldo físico</th>
                        <th>Bloqueado</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="batch in batches || []" :key="String(batch.id)">
                        <td>{{ batch.product_name }}</td>
                        <td>{{ batch.warehouse_name }}</td>
                        <td>{{ batch.batch_code || 'Sin lote informado' }}</td>
                        <td>{{ batch.expires_on || 'No aplica' }}</td>
                        <td>
                            {{
                                quantity(Number(batch.quantity), {
                                    measure_scale: Number(batch.measure_scale),
                                })
                            }}
                            {{ batch.measure_unit }}
                        </td>
                        <td>
                            {{
                                quantity(Number(batch.blocked), {
                                    measure_scale: Number(batch.measure_scale),
                                })
                            }}
                        </td>
                        <td>
                            {{
                                batch.expires_on &&
                                String(batch.expires_on) <
                                    new Intl.DateTimeFormat('en-CA', {
                                        timeZone: 'America/Lima',
                                        year: 'numeric',
                                        month: '2-digit',
                                        day: '2-digit',
                                    }).format(new Date())
                                    ? 'Vencido · no vender'
                                    : 'Vigente'
                            }}
                        </td>
                    </tr>
                </tbody>
            </table>
            <p v-if="!batches?.length">
                No hay lotes con saldo en esta ubicación.
            </p>
        </div>
        <BusinessPagination label="lotes" :links="batchLinks || []" />
    </section>
</template>
