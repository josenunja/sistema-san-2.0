<script setup lang="ts">
import { money, state } from '@/lib/commerce';
defineProps<{ rows: Record<string, string | number | boolean | null>[] }>();
</script>
<template>
    <section class="inventory-panel my-6">
        <h2>Cobros verificados por medio y caja</h2>
        <p>
            El efectivo forma parte del arqueo. Yape, Plin, tarjetas y
            transferencias se muestran por separado. Estos cobros son brutos;
            los reembolsos se consultan en la venta.
        </p>
        <table class="w-full text-left text-sm" aria-label="Cobros por medio">
            <thead>
                <tr>
                    <th>Caja</th>
                    <th>Medio</th>
                    <th>Cobrado S/</th>
                </tr>
            </thead>
            <tbody>
                <tr
                    v-for="row in rows"
                    :key="`${row.cash_session_id}-${row.method}`"
                >
                    <td>{{ row.cash_session_id }}</td>
                    <td>{{ state(row.method) }}</td>
                    <td>{{ money(Number(row.total_minor)) }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="!rows.length">Aún no hay cobros verificados en tus cajas.</p>
    </section>
</template>
