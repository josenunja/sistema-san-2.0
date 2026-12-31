<script setup lang="ts">
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
const props = defineProps<{
    slug: string;
    scanToCart?: boolean;
    disabled?: boolean;
}>();
type Product = {
    id: number;
    name: string;
    sku: string;
    barcode?: string;
    price_minor: number;
    measure_unit?: string;
    measure_scale?: number;
};
const emit = defineEmits<{
    selected: [product: Product];
    scanned: [product: Product];
    pending: [count: number];
}>();
const input = ref<HTMLInputElement | null>(null);
const term = ref('');
const results = ref<Product[]>([]);
const error = ref('');
const loading = ref(false);
const pending = ref(0);
const notice = ref('');
const scans: string[] = [];
let processing = false;
let mounted = true;
let scanRequest: AbortController | undefined;
let generation = 0;
let timer: ReturnType<typeof setTimeout>;

async function performSearch(query: string): Promise<Product[]> {
    if (!query.trim()) {
        results.value = [];
        return [];
    }
    const current = ++generation;
    loading.value = true;
    try {
        const response = await fetch(
            `/gestion/${props.slug}/buscar-productos?q=${encodeURIComponent(query)}`,
            {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            },
        );
        if (!response.ok)
            throw new Error('No se pudo buscar. Revisa tu sesión.');
        const rows = (await response.json()) as Product[];
        if (current === generation) {
            results.value = rows;
            error.value = '';
            loading.value = false;
        }
        return rows;
    } catch (caught) {
        if (current === generation) {
            error.value = (caught as Error).message;
            loading.value = false;
        }
        return [];
    }
}

watch(term, (value) => {
    clearTimeout(timer);
    ++generation;
    results.value = [];
    loading.value = false;
    if (!value.trim()) {
        results.value = [];
        return;
    }
    timer = setTimeout(() => {
        performSearch(value);
    }, 250);
});

async function processScans(): Promise<void> {
    if (processing) return;
    processing = true;
    while (mounted && scans.length && !props.disabled) {
        const query = scans.shift()!;
        scanRequest = new AbortController();
        try {
            const response = await fetch(
                `/gestion/${props.slug}/buscar-productos?code=${encodeURIComponent(query)}`,
                {
                    headers: { Accept: 'application/json' },
                    credentials: 'same-origin',
                    signal: scanRequest.signal,
                },
            );
            if (!response.ok)
                throw new Error(
                    `No se pudo leer ${query}. Revisa tu sesión y vuelve a escanearlo.`,
                );
            const rows = (await response.json()) as Product[];
            if (!mounted) break;
            const product =
                rows.find((row) => row.barcode === query) ||
                rows.find((row) => row.sku === query);
            if (!product) {
                error.value = `Código no encontrado: ${query}. No se agregó ningún producto.`;
                notice.value = '';
            } else {
                error.value = '';
                emit('scanned', product);
                notice.value =
                    Number(product.measure_scale || 1) > 1
                        ? `Lectura recibida: ${product.name}. Ingresa la cantidad en ${product.measure_unit}.`
                        : `Lectura recibida: ${product.name}.`;
                // Let the parent's weight prompt pause this queue before consuming the next code.
                await nextTick();
            }
        } catch (caught) {
            if (mounted) error.value = (caught as Error).message;
        } finally {
            if (mounted) {
                pending.value--;
                emit('pending', pending.value);
            }
        }
    }
    processing = false;
}

watch(
    () => props.disabled,
    async (disabled) => {
        if (!disabled && mounted) {
            await nextTick();
            input.value?.focus();
            void processScans();
        }
    },
);

async function handleEnter(event: KeyboardEvent) {
    if (event.repeat || event.isComposing || props.disabled) return;
    clearTimeout(timer);
    const query = term.value.trim();
    if (!query) return;

    if (props.scanToCart) {
        // Capturar y limpiar antes de esperar la red: el lector puede enviar otra lectura.
        term.value = '';
        results.value = [];
        scans.push(query);
        pending.value++;
        emit('pending', pending.value);
        void processScans();
        return;
    }

    // Búsqueda inmediata (típica de lector de código de barras)
    const rows = await performSearch(query);
    if (rows.length === 1) {
        select(rows[0]);
    } else if (rows.length > 1) {
        // Si hay coincidencia exacta por código de barras o SKU
        const exact = rows.find(
            (r) =>
                r.barcode?.toLowerCase() === query.toLowerCase() ||
                r.sku.toLowerCase() === query.toLowerCase(),
        );
        if (exact) {
            select(exact);
        }
    }
}

function select(product: Product) {
    emit('selected', product);
    term.value = '';
    results.value = [];
}

onMounted(() => {
    if (props.scanToCart) input.value?.focus();
});
onBeforeUnmount(() => {
    mounted = false;
    clearTimeout(timer);
    scanRequest?.abort();
    emit('pending', 0);
});
</script>
<template>
    <section class="mb-5 rounded-xl border bg-white p-4">
        <label class="grid gap-2 text-sm font-medium"
            >Buscar en todo el catálogo o leer código de barras
            <div class="relative">
                <input
                    ref="input"
                    v-model="term"
                    :disabled="disabled"
                    autocomplete="off"
                    maxlength="100"
                    class="w-full rounded-lg border p-3 pr-10 focus:ring-2 focus:ring-emerald-500"
                    placeholder="Nombre, SKU o código de barras"
                    @keydown.enter.prevent="handleEnter"
                />
                <span
                    v-if="loading"
                    class="absolute top-3.5 right-3 text-xs text-gray-400"
                    >Buscando...</span
                >
            </div>
        </label>
        <p v-if="scanToCart" class="mt-2 text-sm text-slate-600">
            Cada código seguido de Enter agrega el producto. Las unidades se
            suman de una en una; para kilos, litros o metros se ingresa la
            cantidad. El stock se descuenta al confirmar el cobro.
        </p>
        <p v-if="pending" role="status" class="mt-2 text-sm text-slate-600">
            Procesando {{ pending }} lectura(s)…
        </p>
        <p
            v-if="notice"
            aria-live="polite"
            class="mt-2 text-sm text-emerald-800"
        >
            {{ notice }}
        </p>
        <p v-if="error" role="alert" class="mt-2 text-sm text-red-700">
            {{ error }}
        </p>
        <ul v-if="results.length" class="mt-3 max-h-64 divide-y overflow-auto">
            <li v-for="product in results" :key="product.id">
                <button
                    :disabled="disabled"
                    type="button"
                    class="w-full p-3 text-left hover:bg-emerald-50 focus:bg-emerald-50"
                    @click="select(product)"
                >
                    <span
                        class="font-mono text-xs font-semibold text-gray-500"
                        >{{ product.sku }}</span
                    >
                    <span
                        v-if="product.barcode"
                        class="ml-2 font-mono text-xs text-gray-400"
                    >
                        [{{ product.barcode }}]
                    </span>
                    <span class="ml-2">· {{ product.name }}</span>
                </button>
            </li>
        </ul>
    </section>
</template>
