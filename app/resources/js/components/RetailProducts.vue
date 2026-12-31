<script setup lang="ts">
import { ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import BusinessShell from '@/components/BusinessShell.vue';
import BusinessPagination from '@/components/BusinessPagination.vue';
import type { PageLink } from '@/types/business';
import { minor, money } from '@/lib/commerce';
import { measureUnits, baseQuantity, quantity } from '@/lib/units';
type Product = {
    id: number;
    name: string;
    sku: string;
    barcode: string | null;
    category: string;
    presentation?: string;
    measure_unit?: string;
    measure_scale?: number;
    price_minor: number;
    minimum_stock: number;
    archived: boolean;
};
const props = defineProps<{
    tenant: { name: string; slug: string };
    role?: string | null;
    products: { data: Product[]; total: number; links: PageLink[] };
    search: string;
}>();
const page = usePage();
const editing = ref<number | null>(null);
const showForm = ref(false);
const form = useForm({
    name: '',
    sku: '',
    barcode: '',
    category: '',
    presentation: '',
    measure_unit: 'un',
    price: '',
    minimum: '0',
    published: true,
    archived: false,
});
function open(product?: Product) {
    form.clearErrors();
    editing.value = product?.id || null;
    showForm.value = true;
    Object.assign(form, {
        name: product?.name || '',
        sku: product?.sku || '',
        barcode: product?.barcode || '',
        category: product?.category || '',
        presentation: product?.presentation || '',
        measure_unit: product?.measure_unit || 'un',
        price: product ? (product.price_minor / 100).toFixed(2) : '',
        minimum: product ? quantity(product.minimum_stock, product) : '0',
        archived: product?.archived || false,
    });
}
function save() {
    try {
        const unit = {
            measure_scale: ['kg', 'l', 'm'].includes(form.measure_unit)
                ? 1000
                : 1,
        };
        form.transform((data) => ({
            name: data.name,
            sku: data.sku || null,
            barcode: data.barcode || null,
            category: data.category,
            presentation: data.presentation,
            measure_unit: data.measure_unit,
            price_minor: minor(data.price),
            minimum_stock: baseQuantity(data.minimum, unit),
            published: true,
            archived: data.archived,
        }));
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                showForm.value = false;
                editing.value = null;
                form.reset();
            },
        };
        if (editing.value)
            form.patch(
                `/gestion/${props.tenant.slug}/productos/${editing.value}`,
                options,
            );
        else form.post(`/gestion/${props.tenant.slug}/productos`, options);
    } catch (error) {
        form.setError('price', (error as Error).message);
    }
}
function find(event: Event) {
    const data = new FormData(event.target as HTMLFormElement);
    router.get(`/gestion/${props.tenant.slug}`, {
        q: String(data.get('q') || ''),
    });
}
</script>
<template>
    <Head title="Productos del minimarket" />
    <BusinessShell :tenant="tenant" :role="role || 'owner'" section="catalogo">
        <div class="retail-heading">
            <div>
                <p class="retail-eyebrow">VENTA PRESENCIAL</p>
                <h1>Productos y presentaciones</h1>
                <p>
                    Unidades, kilos, litros y otras presentaciones. Cada código
                    identifica un producto.
                </p>
            </div>
            <div class="retail-actions">
                <a :href="`/gestion/${tenant.slug}/excel/productos`"
                    >Descargar Excel</a
                ><button type="button" @click="open()">Nuevo producto</button>
            </div>
        </div>
        <p v-if="page.props.success" role="status" class="retail-notice">
            {{ page.props.success }}
        </p>
        <form v-if="showForm" class="retail-form" @submit.prevent="save">
            <h2>{{ editing ? 'Editar producto' : 'Registrar producto' }}</h2>
            <label
                >Nombre del producto<input
                    v-model="form.name"
                    required
                    maxlength="160"
                    placeholder="Ej. Pollo fresco entero"
            /></label>
            <label
                >Código de barras<input
                    v-model="form.barcode"
                    maxlength="64"
                    placeholder="Escanea o escribe el código"
            /></label>
            <label
                >SKU interno<input
                    v-model="form.sku"
                    maxlength="64"
                    placeholder="Automático al registrar"
            /></label>
            <label
                >Categoría<input
                    v-model="form.category"
                    maxlength="100"
                    placeholder="Carnes, abarrotes, bebidas, limpieza…"
            /></label>
            <label
                >Unidad de venta<select v-model="form.measure_unit">
                    <option
                        v-for="[value, label] in measureUnits"
                        :key="value"
                        :value="value"
                    >
                        {{ label }}
                    </option>
                </select></label
            >
            <label
                >Presentación<input
                    v-model="form.presentation"
                    maxlength="120"
                    placeholder="Granel, botella 500 ml, paquete de 6…"
            /></label>
            <label
                >Precio por {{ form.measure_unit }} S/<input
                    v-model="form.price"
                    required
                    inputmode="decimal"
            /></label>
            <label
                >Stock mínimo ({{ form.measure_unit }})<input
                    v-model="form.minimum"
                    required
                    inputmode="decimal"
            /></label>
            <label v-if="editing" class="retail-inline"
                ><input v-model="form.archived" type="checkbox" />Archivar
                producto para dejar de venderlo</label
            >
            <div
                v-if="Object.keys(form.errors).length"
                role="alert"
                class="retail-error"
            >
                <p v-for="(error, key) in form.errors" :key="key">
                    {{ error }}
                </p>
            </div>
            <div class="retail-actions">
                <button :disabled="form.processing">Guardar producto</button
                ><button
                    type="button"
                    class="secondary"
                    @click="showForm = false"
                >
                    Cancelar
                </button>
            </div>
        </form>
        <form class="retail-search" @submit.prevent="find">
            <label
                >Buscar productos<input
                    name="q"
                    :value="search"
                    placeholder="Nombre del producto" /></label
            ><button>Buscar</button>
        </form>
        <div class="inventory-panel overflow-auto">
            <table
                class="w-full text-left text-sm"
                aria-label="Productos del minimarket"
            >
                <thead>
                    <tr>
                        <th>Producto</th>
                        <th>Código / SKU</th>
                        <th>Categoría</th>
                        <th>Unidad</th>
                        <th>Precio</th>
                        <th>Mínimo</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="product in products.data" :key="product.id">
                        <td>
                            <strong>{{ product.name }}</strong
                            ><small class="block">{{
                                product.presentation
                            }}</small>
                        </td>
                        <td>
                            {{ product.barcode || 'Sin código'
                            }}<small class="block">{{ product.sku }}</small>
                        </td>
                        <td>{{ product.category }}</td>
                        <td>{{ product.measure_unit || 'un' }}</td>
                        <td>{{ money(product.price_minor) }}</td>
                        <td>{{ quantity(product.minimum_stock, product) }}</td>
                        <td>{{ product.archived ? 'Archivado' : 'Activo' }}</td>
                        <td>
                            <button type="button" @click="open(product)">
                                Editar
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p v-if="!products.data.length">
                Registra el primer producto. Su stock se ingresa desde recepción
                de mercadería.
            </p>
        </div>
        <BusinessPagination label="productos" :links="products.links" />
    </BusinessShell>
</template>
