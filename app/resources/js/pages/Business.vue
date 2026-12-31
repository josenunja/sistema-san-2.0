<script setup lang="ts">
import { computed, reactive, ref, watch, nextTick } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import BusinessShell from '@/components/BusinessShell.vue';
import BusinessOrders from '@/components/BusinessOrders.vue';
import BusinessPagination from '@/components/BusinessPagination.vue';
import ProductSearch from '@/components/ProductSearch.vue';
import InventoryWorkspace from '@/components/InventoryWorkspace.vue';
import RetailConfiguration from '@/components/RetailConfiguration.vue';
import RetailReports from '@/components/RetailReports.vue';
import RetailCashSummary from '@/components/RetailCashSummary.vue';
import RetailPayments, {
    type RetailPayment,
} from '@/components/RetailPayments.vue';
import OperationalOptions from '@/components/OperationalOptions.vue';
import BusinessAdministration from '@/components/BusinessAdministration.vue';
import PurchaseDocumentForm from '@/components/PurchaseDocumentForm.vue';
import SalesDashboard from '@/components/SalesDashboard.vue';
import InvitationList, {
    type Invitation,
} from '@/components/InvitationList.vue';
import { money, minor, state, localDate } from '@/lib/commerce';
import { useRetailSync } from '@/composables/useRetailSync';
import {
    baseQuantity,
    quantity,
    lineAmount,
    measureScale,
    paymentMethods,
} from '@/lib/units';
import type {
    OrderFilters,
    OrderListItem,
    PageLink,
    SalesReport,
} from '@/types/business';

type Row = Record<string, string | number | boolean | null>;
type Warehouse = { id: number; name: string; branch: string };
type Product = {
    id: number;
    name: string;
    sku: string;
    barcode?: string;
    price_minor: number;
    measure_unit?: string;
    measure_scale?: number;
    presentation?: string;
};
type Field = {
    name: string;
    label: string;
    type?: string;
    options?: [string | number, string][];
    optional?: boolean;
};
type Action = { action: string; label: string; fields: Field[] };
const props = defineProps<{
    tenant: { id: number; name: string; slug: string };
    section: string;
    role: string;
    warehouses: Warehouse[];
    data: Record<string, unknown>;
}>();
const page = usePage();
const retailOnly = computed(() => page.props.retailOnly === true);
const retailPayments = ref<RetailPayment[]>([]);
const enabledPayments = computed(
    () =>
        ((props.data.retailSettings as Record<string, unknown> | undefined)
            ?.retail_payment_methods ||
            paymentMethods.map(([key]) => key)) as string[],
);
const invitation = reactive({ email: '', role: 'cashier' });
const invitations = computed(
    () => (props.data.invitations || []) as Invitation[],
);
function inviteMember() {
    router.post(
        '/invitaciones',
        { tenant_id: props.tenant.id, ...invitation },
        { onError: (e) => (errors.value = e) },
    );
}
const resultHref = computed(
    () =>
        '/gestion/' +
        props.tenant.slug +
        '/pedido/' +
        (page.props.operationResult as { id: string } | undefined)?.id,
);
const auditRows = computed(
    () => (props.data.audit as { data: Row[] } | undefined)?.data || [],
);
const busy = ref(false);
const desktopInstalled = computed(() => page.props.desktopInstalled === true);
const backupStatus = computed(
    () =>
        props.data.backupStatus as {
            result: string;
            message: string;
            time: string;
        } | null,
);
const { connected, lastUpdated } = useRetailSync(
    () => desktopInstalled.value,
    () => busy.value,
);
const errors = ref<Record<string, string>>({});
const active = ref('');
const inventoryTab = ref(String(props.data.inventoryView || 'existencias'));
const draft = reactive<Record<string, string>>({});
const key = ref(crypto.randomUUID());
const extraProducts = ref<Product[]>([]);
const products = computed(() => [
    ...extraProducts.value,
    ...((props.data.products || []) as Product[]).filter(
        (p) => !extraProducts.value.some((e) => e.id === p.id),
    ),
]);
function rowMeasure(row: Row) {
    const product = products.value.find((p) => p.id === Number(row.product_id));
    return {
        measure_unit: String(row.measure_unit || product?.measure_unit || 'un'),
        measure_scale: Number(row.measure_scale || product?.measure_scale || 1),
    };
}
function foundProduct(product: Product) {
    extraProducts.value = [
        product,
        ...extraProducts.value.filter((p) => p.id !== product.id),
    ];
    picker.value = String(product.id);
}
const pendingScans = ref(0);
const weighingProduct = ref<Product | null>(null);
const weighingQuantity = ref('');
function pushCartUnits(product: Product, amount: number): boolean {
    try {
        const line = cart.value.find((item) => item.product_id === product.id);
        const newQuantity = (line?.quantity || 0) + amount;
        if (newQuantity > 1000000000)
            throw new Error('La cantidad supera el límite por producto.');
        const total =
            subtotal.value -
            lineAmount(product.price_minor, line?.quantity || 0, product) +
            lineAmount(product.price_minor, newQuantity, product);
        if (total > 999999999)
            throw new Error('El importe supera el límite por venta.');
        if (line) line.quantity = newQuantity;
        else cart.value.push({ product_id: product.id, quantity: amount });
        return true;
    } catch (error) {
        errors.value = { operation: (error as Error).message };
        return false;
    }
}
function scannedProduct(product: Product) {
    foundProduct(product);
    if (measureScale(product) > 1) {
        if (weighingProduct.value) {
            errors.value = {
                operation:
                    'Termina de ingresar el peso del producto anterior antes de escanear otro.',
            };
            return;
        }
        weighingProduct.value = product;
        weighingQuantity.value = '';
        void nextTick(() =>
            document.getElementById('weighted-amount')?.focus(),
        );
        return;
    }
    pushCartUnits(product, 1);
}
function addWeight() {
    if (!weighingProduct.value) return;
    try {
        const amount = baseQuantity(
            weighingQuantity.value,
            weighingProduct.value,
        );
        if (amount <= 0)
            throw new Error('La cantidad debe ser mayor que cero.');
        if (!pushCartUnits(weighingProduct.value, amount)) return;
        weighingProduct.value = null;
        weighingQuantity.value = '';
    } catch (error) {
        errors.value = { operation: (error as Error).message };
    }
}
const customerTerm = ref('');
const extraCustomers = ref<Row[]>([]);
const customers = computed(() => [
    ...extraCustomers.value,
    ...((props.data.customers || []) as Row[]).filter(
        (c) => !extraCustomers.value.some((e) => e.id === c.id),
    ),
]);
const historyPages = computed(
    () =>
        (props.data.pages || []) as {
            label: string;
            links: PageLink[];
        }[],
);
async function findCustomer() {
    try {
        const response = await fetch(
            `/gestion/${props.tenant.slug}/buscar-clientes?q=${encodeURIComponent(customerTerm.value)}`,
            { headers: { Accept: 'application/json' } },
        );
        if (!response.ok) throw new Error('No se pudo buscar clientes.');
        extraCustomers.value = (await response.json()) as Row[];
        if (extraCustomers.value[0]) {
            sale.customer_id = String(extraCustomers.value[0].id);
            sale.customer_name = String(extraCustomers.value[0].name);
            sale.phone = String(extraCustomers.value[0].phone || '');
        }
    } catch (error) {
        errors.value = { operation: (error as Error).message };
    }
}

const sessions = computed(() =>
    ((props.data.cashSessions || []) as Row[]).filter((c) => !c.closed_at),
);
const wh = computed<[number, string][]>(() =>
    props.warehouses.map((w) => [w.id, `${w.name} · ${w.branch}`]),
);
const productOptions = computed<[number, string][]>(() =>
    products.value.map((p) => [p.id, `${p.sku} · ${p.name}`]),
);
const cashOptions = computed<[string | number, string][]>(() =>
    sessions.value.map((s) => [s.id as number, `Caja ${s.id}`]),
);
const field = (
    name: string,
    label: string,
    type = 'text',
    options?: [string | number, string][],
    optional = false,
): Field => ({ name, label, type, options, optional });
const warehouse = () => field('warehouse_id', 'Almacén', 'select', wh.value);
const product = () =>
    field('product_id', 'Producto / variante', 'select', productOptions.value);
const quantityField = () => field('quantity', 'Unidades', 'number');
const reason = () => field('reason', 'Motivo', 'textarea');
const actions = computed<Action[]>(() => {
    const list: Record<string, Action[]> = {
        compras: [
            {
                action: 'supplier',
                label: 'Crear proveedor',
                fields: [
                    field('name', 'Nombre'),
                    field(
                        'reference',
                        'Documento / referencia',
                        'text',
                        undefined,
                        true,
                    ),
                    field('contact', 'Contacto', 'text', undefined, true),
                ],
            },
            {
                action: 'purchase',
                label: 'Borrador de compra',
                fields: [
                    field(
                        'supplier_id',
                        'Proveedor',
                        'select',
                        ((props.data.suppliers || []) as Row[]).map((s) => [
                            s.id as number,
                            String(s.name),
                        ]),
                    ),
                    warehouse(),
                    product(),
                    field('reference', 'Referencia documental'),
                    quantityField(),
                    field(
                        'unit_cost_minor',
                        'Costo unitario gerencial S/',
                        'amount',
                    ),
                ],
            },
            {
                action: 'purchase_confirm',
                label: 'Confirmar compra',
                fields: [field('purchase_id', 'Número de compra', 'number')],
            },
            {
                action: 'purchase_receive',
                label: 'Recepción parcial',
                fields: [
                    field('purchase_id', 'Número de compra', 'number'),
                    quantityField(),
                ],
            },
            {
                action: 'purchase_close',
                label: 'Cerrar saldo pendiente',
                fields: [field('purchase_id', 'Número de compra', 'number')],
            },
            {
                action: 'purchase_reverse',
                label: 'Revertir recepción',
                fields: [
                    field('purchase_id', 'Número de compra', 'number'),
                    field(
                        'receipt_id',
                        'Número de recepción de compra',
                        'number',
                    ),
                    reason(),
                ],
            },
        ],
        inventario: [
            {
                action: 'stock_count',
                label: 'Aprobar conteo físico',
                fields: [
                    warehouse(),
                    product(),
                    field('expected_physical', 'Existencia al corte', 'number'),
                    field('counted_physical', 'Unidades contadas', 'number'),
                    reason(),
                ],
            },
            {
                action: 'warehouse',
                label: 'Crear almacén',
                fields: [field('name', 'Nombre'), field('branch', 'Sucursal')],
            },
            {
                action: 'receipt',
                label: 'Recibir mercadería',
                fields: [
                    warehouse(),
                    product(),
                    quantityField(),
                    field('unit_cost_minor', 'Costo unitario S/', 'amount'),
                    field('supplier', 'Proveedor'),
                    field('reference', 'Documento o referencia'),
                ],
            },
            {
                action: 'transfer',
                label: 'Enviar traslado',
                fields: [
                    field('source_id', 'Origen', 'select', wh.value),
                    field('destination_id', 'Destino', 'select', wh.value),
                    product(),
                    quantityField(),
                ],
            },
            {
                action: 'receive_transfer',
                label: 'Recibir traslado',
                fields: [
                    field(
                        'transfer_id',
                        'Traslado',
                        'select',
                        ((props.data.transfers || []) as Row[]).map((t) => [
                            t.id as number,
                            `#${t.id} · ${Number(t.quantity) - Number(t.received) - Number(t.damaged)} por recibir`,
                        ]),
                    ),
                    quantityField(),
                    field(
                        'damaged',
                        'De las recibidas, unidades dañadas (bloqueadas)',
                        'number',
                        undefined,
                        true,
                    ),
                ],
            },
            {
                action: 'stock_adjust',
                label: 'Bloquear / desbloquear',
                fields: [
                    warehouse(),
                    product(),
                    quantityField(),
                    field('mode', 'Operación', 'select', [
                        ['block', 'Bloquear'],
                        ['unblock', 'Desbloquear'],
                        ['damage', 'Marcar dañado'],
                    ]),
                    reason(),
                ],
            },
        ],
        caja: [
            {
                action: 'reopen_cash',
                label: 'Reabrir caja cerrada',
                fields: [
                    field(
                        'cash_session_id',
                        'Caja cerrada',
                        'select',
                        ((props.data.cashSessions || []) as Row[])
                            .filter((c) => c.closed_at)
                            .map((c) => [
                                Number(c.id),
                                `Caja ${c.id} · ${localDate(String(c.closed_at))}`,
                            ]),
                    ),
                    reason(),
                ],
            },
            {
                action: 'expense',
                label: 'Registrar gasto',
                fields: [
                    field('amount_minor', 'Importe S/', 'amount'),
                    field('category', 'Categoría'),
                    reason(),
                    field(
                        'cash_session_id',
                        'Caja si se pagó en efectivo',
                        'select',
                        [
                            ['', 'Sin movimiento de efectivo'],
                            ...cashOptions.value,
                        ],
                        true,
                    ),
                ],
            },
            {
                action: 'open_cash',
                label: 'Abrir mi caja',
                fields: [
                    warehouse(),
                    field('opening_minor', 'Fondo inicial S/', 'amount'),
                ],
            },
            {
                action: 'cash_movement',
                label: 'Ingreso / retiro de caja',
                fields: [
                    field(
                        'cash_session_id',
                        'Caja',
                        'select',
                        cashOptions.value,
                    ),
                    field(
                        'amount_minor',
                        'Importe S/ (negativo para retiro)',
                        'signedamount',
                    ),
                    reason(),
                ],
            },
            {
                action: 'close_cash',
                label: 'Cerrar y arquear',
                fields: [
                    field(
                        'cash_session_id',
                        'Caja',
                        'select',
                        cashOptions.value,
                    ),
                    field('counted_minor', 'Efectivo contado S/', 'amount'),
                ],
            },
        ],
        clientes: [
            {
                action: 'customer_credit',
                label: 'Autorizar límite de crédito',
                fields: [
                    field(
                        'customer_id',
                        'Cliente',
                        'select',
                        customers.value.map((c) => [
                            c.id as number,
                            String(c.name),
                        ]),
                    ),
                    field('credit_limit_minor', 'Límite S/', 'amount'),
                    field('credit_days', 'Plazo en días', 'number'),
                ],
            },
            {
                action: 'customer',
                label: 'Nuevo cliente',
                fields: [
                    field('name', 'Nombre'),
                    field('phone', 'Teléfono', 'text', undefined, true),
                    field('email', 'Correo', 'email', undefined, true),
                    field('address', 'Dirección', 'textarea', undefined, true),
                    field(
                        'marketing_consent',
                        'Acepta comunicaciones comerciales',
                        'select',
                        [
                            ['0', 'No'],
                            ['1', 'Sí'],
                        ],
                    ),
                ],
            },
        ],
        promociones: [
            {
                action: 'price_rule',
                label: 'Programar oferta automática',
                fields: [
                    field('name', 'Nombre de la oferta'),
                    field('percent', 'Descuento %', 'number'),
                    field(
                        'product_id',
                        'Variante (opcional)',
                        'number',
                        undefined,
                        true,
                    ),
                    field(
                        'category',
                        'Categoría exacta (opcional)',
                        'text',
                        undefined,
                        true,
                    ),
                    field(
                        'channel',
                        'Canal',
                        'select',
                        [
                            ['', 'Ambos'],
                            ['web', 'Tienda'],
                            ['pos', 'POS'],
                        ],
                        true,
                    ),
                    field(
                        'starts_at',
                        'Desde (hora de Lima)',
                        'datetime-local',
                    ),
                    field('ends_at', 'Hasta (hora de Lima)', 'datetime-local'),
                ],
            },
            {
                action: 'coupon',
                label: 'Crear cupón',
                fields: [
                    field('code', 'Código'),
                    field('percent', 'Descuento %', 'number'),
                    field(
                        'amount_minor',
                        'O importe fijo S/ (reemplaza el porcentaje)',
                        'amount',
                        undefined,
                        true,
                    ),
                    field(
                        'category',
                        'Solo categoría exacta (opcional)',
                        'text',
                        undefined,
                        true,
                    ),
                    field(
                        'product_id',
                        'Solo número de variante (opcional)',
                        'number',
                        undefined,
                        true,
                    ),
                    field(
                        'channel',
                        'Solo canal (opcional)',
                        'select',
                        [
                            ['web', 'Tienda'],
                            ['pos', 'POS'],
                        ],
                        true,
                    ),
                    field(
                        'per_customer',
                        'Usos por cliente identificado (opcional)',
                        'number',
                        undefined,
                        true,
                    ),
                    field('minimum_minor', 'Compra mínima S/', 'amount'),
                    field('usage_limit', 'Usos máximos', 'number'),
                    field(
                        'starts_at',
                        'Inicio (hora de Lima)',
                        'datetime-local',
                    ),
                    field('ends_at', 'Fin (hora de Lima)', 'datetime-local'),
                ],
            },
        ],
        configuracion: [
            {
                action: 'delivery_zone',
                label: 'Crear zona o punto de recojo',
                fields: [
                    field('name', 'Distrito / nombre del punto'),
                    field('method', 'Método', 'select', [
                        ['pickup', 'Recojo'],
                        ['delivery', 'Delivery'],
                        ['courier', 'Courier'],
                        ['shipping', 'Envío nacional'],
                    ]),
                    field(
                        'address',
                        'Dirección del punto o zona',
                        'text',
                        undefined,
                        true,
                    ),
                    field('fee_minor', 'Tarifa S/', 'amount'),
                ],
            },
            {
                action: 'delivery_slot',
                label: 'Crear franja de atención',
                fields: [
                    field('method', 'Método', 'select', [
                        ['pickup', 'Recojo'],
                        ['delivery', 'Delivery'],
                        ['courier', 'Courier'],
                        ['shipping', 'Envío nacional'],
                    ]),
                    field(
                        'starts_at',
                        'Desde (hora de Lima)',
                        'datetime-local',
                    ),
                    field('ends_at', 'Hasta (hora de Lima)', 'datetime-local'),
                    field('capacity', 'Cupos máximos', 'number'),
                ],
            },
            {
                action: 'settings',
                label: 'Editar mi tienda',
                fields: [
                    field('publication', 'Guardar como', 'select', [
                        ['publish', 'Publicar en tienda'],
                        ['draft', 'Borrador privado'],
                    ]),
                    field(
                        'tagline',
                        'Descripción de bienvenida',
                        'textarea',
                        undefined,
                        true,
                    ),
                    field('theme', 'Color', 'select', [
                        ['verde', 'Verde'],
                        ['azul', 'Azul'],
                        ['violeta', 'Violeta'],
                    ]),
                    field(
                        'whatsapp',
                        'WhatsApp con código de país, sin +',
                        'text',
                        undefined,
                        true,
                    ),
                    field(
                        'yape_instructions',
                        'Instrucciones de Yape (titular y número)',
                        'textarea',
                        undefined,
                        true,
                    ),
                    field(
                        'bcp_instructions',
                        'Instrucciones BCP (titular y cuenta)',
                        'textarea',
                        undefined,
                        true,
                    ),
                    field(
                        'delivery_minor',
                        'Tarifa de entrega S/ (vacío: solo recojo)',
                        'amount',
                        undefined,
                        true,
                    ),
                ],
            },
        ],
    };
    return (list[props.section] || []).filter(
        (a) =>
            props.role === 'owner' ||
            ![
                'warehouse',
                'stock_adjust',
                'cash_movement',
                'customer_credit',
                'stock_count',
                'expense',
                'reopen_cash',
            ].includes(a.action),
    );
});
const selected = computed(() => {
    const action = actions.value.find((a) => a.action === active.value);
    if (
        action &&
        retailOnly.value &&
        ['receipt', 'purchase_receive'].includes(action.action)
    )
        return {
            ...action,
            fields: [
                ...action.fields,
                field(
                    'batch_code',
                    'Lote del proveedor',
                    'text',
                    undefined,
                    true,
                ),
                field(
                    'expires_on',
                    'Fecha de vencimiento',
                    'date',
                    undefined,
                    true,
                ),
            ],
        };
    return action;
});
const visibleActions = computed(() => {
    if (retailOnly.value && props.section === 'configuracion') return [];
    if (props.section !== 'inventario') return actions.value;
    const byTab: Record<string, string[]> = {
        existencias: ['stock_count', 'stock_adjust'],
        almacenes: ['warehouse'],
        recepciones: ['receipt'],
        traslados: ['transfer', 'receive_transfer'],
        kardex: [],
    };
    return actions.value.filter((action) =>
        byTab[inventoryTab.value]?.includes(action.action),
    );
});
watch(inventoryTab, () => {
    active.value = '';
});
const draftMeasure = computed(() => {
    const related =
        active.value === 'receive_transfer'
            ? rows('transfers').find(
                  (row) => String(row.id) === draft.transfer_id,
              )
            : active.value.startsWith('purchase_')
              ? rows('purchases').find(
                    (row) => String(row.id) === draft.purchase_id,
                )
              : undefined;
    return (
        products.value.find(
            (product) =>
                String(product.id) ===
                (draft.product_id || String(related?.product_id || '')),
        ) || {
            measure_unit: String(related?.measure_unit || 'un'),
            measure_scale: Number(related?.measure_scale || 1),
        }
    );
});
const quantityFields = [
    'quantity',
    'damaged',
    'expected_physical',
    'counted_physical',
];
function open(action: Action) {
    active.value = action.action;
    errors.value = {};
    key.value = crypto.randomUUID();
    for (const name of Object.keys(draft)) delete draft[name];
    for (const f of action.fields)
        draft[f.name] = f.options?.[0] ? String(f.options[0][0]) : '';
    if (action.action === 'settings') {
        const settings = (props.data.settings || {}) as Row;
        for (const f of action.fields)
            draft[f.name] =
                settings[f.name] == null
                    ? ''
                    : f.type === 'amount'
                      ? (Number(settings[f.name]) / 100).toFixed(2)
                      : String(settings[f.name]);
        draft.theme ||= 'verde';
    }
}
function send(action: string, data: Record<string, unknown>) {
    if (desktopInstalled.value && !connected.value) {
        errors.value = {
            operation:
                'Sin conexión al servidor central. Se conserva la operación; espera la reconexión antes de cobrar o registrar movimientos.',
        };
        return;
    }
    busy.value = true;
    errors.value = {};
    router.post(
        `/gestion/${props.tenant.slug}/operacion`,
        { action, key: key.value, ...data } as Parameters<
            typeof router.post
        >[1],
        {
            preserveScroll: true,
            onError: (e) => (errors.value = e),
            onSuccess: () => {
                key.value = crypto.randomUUID();
                active.value = '';
                if (action === 'pos_sale') {
                    cart.value = [];
                    sale.cash = retailOnly.value ? '0' : '';
                    sale.delivered_now = true;
                    sale.received = '';
                    sale.digital = '';
                    sale.reference = '';
                    sale.digital_confirmed = false;
                    sale.customer_id = '';
                    sale.customer_name = retailOnly.value
                        ? 'Cliente general'
                        : '';
                    sale.phone = retailOnly.value ? '-' : '';
                    retailPayments.value = [];
                    sale.coupon = '';
                    sale.document_type =
                        retailOnly.value && page.props.demoReceipts
                            ? 'boleta'
                            : 'ticket';
                    sale.customer_document_type = 'dni';
                    sale.customer_document_number = '';
                    sale.customer_legal_name = '';
                }
            },
            onFinish: () => (busy.value = false),
        },
    );
}
function submit() {
    if (!selected.value) return;
    const data: Record<string, unknown> = {};
    try {
        for (const f of selected.value.fields) {
            const value = draft[f.name];
            if (quantityFields.includes(f.name) && !(f.optional && !value)) {
                data[f.name] = baseQuantity(value, draftMeasure.value);
                continue;
            }
            data[f.name] =
                f.optional && !value
                    ? null
                    : f.type === 'amount'
                      ? minor(value)
                      : f.type === 'signedamount'
                        ? value.startsWith('-')
                            ? -minor(value.slice(1))
                            : minor(value)
                        : f.name === 'marketing_consent'
                          ? value === '1'
                          : value;
        }
        send(selected.value.action, data);
    } catch (e) {
        errors.value = { operation: (e as Error).message };
    }
}
const cart = ref<{ product_id: number; quantity: number }[]>([]);
const picker = ref('');
const units = ref(1);
const sale = reactive({
    delivered_now: true,
    warehouse_id: '',
    cash_session_id: '',
    customer_id: '',
    customer_name: retailOnly.value ? 'Cliente general' : '',
    phone: retailOnly.value ? '-' : '',
    cash: retailOnly.value ? '0' : '',
    received: '',
    digital_method: 'yape',
    digital: '',
    reference: '',
    digital_confirmed: false,
    coupon: '',
    document_type:
        retailOnly.value && page.props.demoReceipts ? 'boleta' : 'ticket',
    customer_document_type: 'dni',
    customer_document_number: '',
    customer_legal_name: '',
});
watch(
    () => sale.cash_session_id,
    (id) => {
        const cash = sessions.value.find(
            (session) => String(session.id) === String(id),
        );
        if (cash) sale.warehouse_id = String(cash.warehouse_id);
    },
);
function availableStock(productId: number) {
    const positions = (props.data.stock || []) as Row[];
    const position = positions.find(
        (row) =>
            Number(row.product_id) === productId &&
            String(row.warehouse_id) === String(sale.warehouse_id),
    );
    if (!sale.warehouse_id) return '—';
    const expired = ((props.data.expiredStock || []) as Row[]).find(
        (row) =>
            Number(row.product_id) === productId &&
            String(row.warehouse_id) === String(sale.warehouse_id),
    );
    const available = position
        ? Number(position.physical) -
          Number(position.reserved) -
          Number(position.blocked) -
          Number(position.offline) -
          Number(expired?.quantity || 0)
        : 0;
    return quantity(
        available,
        products.value.find((product) => product.id === productId),
    );
}
function add() {
    const p = products.value.find((p) => p.id === Number(picker.value));
    if (!p) return;
    let amount;
    try {
        amount = baseQuantity(units.value, p);
    } catch (error) {
        errors.value = { operation: (error as Error).message };
        return;
    }
    if (amount <= 0) return;
    pushCartUnits(p, amount);
}
const subtotal = computed(() =>
    cart.value.reduce(
        (a, l) =>
            a +
            lineAmount(
                products.value.find((p) => p.id === l.product_id)
                    ?.price_minor || 0,
                l.quantity,
                products.value.find((p) => p.id === l.product_id),
            ),
        0,
    ),
);
const changePreview = computed(() => {
    try {
        return (
            minor(sale.received || sale.cash || '0') - minor(sale.cash || '0')
        );
    } catch {
        return null;
    }
});
function sell() {
    if (busy.value || pendingScans.value > 0 || weighingProduct.value) return;
    if (
        (sale.digital || retailPayments.value.length) &&
        !sale.digital_confirmed
    ) {
        errors.value = {
            operation: 'Confirma que verificaste el pago digital en tu cuenta.',
        };
        return;
    }
    if (sale.document_type === 'factura') {
        const ruc = sale.customer_document_number.trim();
        if (!/^(10|15|17|20)\d{9}$/.test(ruc)) {
            errors.value = {
                operation:
                    'Para emitir Factura ingresa un RUC válido de 11 dígitos que inicie con 10, 15, 17 o 20.',
            };
            return;
        }
        if (!sale.customer_legal_name.trim()) {
            errors.value = {
                operation:
                    'Para emitir Factura es obligatoria la Razón Social de la empresa compradora.',
            };
            return;
        }
    }
    if (
        sale.document_type === 'boleta' &&
        subtotal.value >= 70000 &&
        !sale.customer_document_number.trim()
    ) {
        errors.value = {
            operation:
                'SUNAT: Para boletas de venta iguales o mayores a S/ 700.00 es obligatorio el DNI/documento del cliente.',
        };
        return;
    }
    try {
        send('pos_sale', {
            warehouse_id: sale.warehouse_id,
            cash_session_id: sale.cash_session_id,
            customer_id: sale.customer_id || null,
            customer_name:
                sale.document_type === 'factura' && sale.customer_legal_name
                    ? sale.customer_legal_name
                    : sale.customer_name,
            phone: sale.phone,
            delivery_method: 'pickup',
            delivered_now: sale.delivered_now,
            items: cart.value,
            cash_minor: minor(sale.cash || '0'),
            cash_received_minor: minor(sale.received || sale.cash || '0'),
            digital_verified: sale.digital_confirmed,
            payments: retailOnly.value
                ? retailPayments.value.map((payment) => ({
                      method: payment.method,
                      amount_minor: minor(payment.amount),
                      reference: payment.reference,
                  }))
                : sale.digital
                  ? [
                        {
                            method: sale.digital_method,
                            amount_minor: minor(sale.digital),
                            reference: sale.reference,
                        },
                    ]
                  : [],
            coupon: sale.coupon || null,
            document_type: sale.document_type,
            customer_document_type:
                sale.document_type === 'factura'
                    ? 'ruc'
                    : sale.customer_document_type,
            customer_document_number: sale.customer_document_number.trim(),
            customer_legal_name: sale.customer_legal_name.trim(),
        });
    } catch (e) {
        errors.value = { operation: (e as Error).message };
    }
}
const rows = (name: string) => (props.data[name] || []) as Row[];
const report = computed(() => props.data.report as SalesReport | undefined);
const orders = computed(
    () =>
        (props.data.orders || { data: [], links: [] }) as {
            data: OrderListItem[];
            links: PageLink[];
        },
);
const orderFilters = computed(
    () => (props.data.orderFilters || {}) as OrderFilters,
);
const stockFilters = computed(
    () =>
        (props.data.stockFilters || {}) as {
            warehouse?: string;
            stock?: 'restock';
        },
);
const stockLinks = computed(() => (props.data.stockLinks || []) as PageLink[]);
const titles: Record<string, string> = {
    resumen: 'Tu negocio, en números',
    inventario: 'Inventario y almacenes',
    compras: 'Compras y proveedores',
    pedidos: 'Pedidos y ventas',
    pos: 'Punto de venta',
    caja: 'Control de caja',
    clientes: 'Tus clientes',
    promociones: 'Promociones',
    configuracion: 'La identidad de tu tienda',
    auditoria: 'Historial de actividad',
    reportes: 'Reportes y Excel',
};
</script>

<template>
    <Head :title="titles[section]" /><BusinessShell
        :tenant="tenant"
        :role="role"
        :section="section"
    >
        <p
            v-if="desktopInstalled"
            role="status"
            class="mb-4 rounded-lg border p-3"
            :class="
                connected
                    ? 'border-teal-200 bg-teal-50'
                    : 'border-red-300 bg-red-50'
            "
            data-test="central-sync"
        >
            {{
                connected
                    ? 'Conectado al servidor central · Ventas, inventario y almacén compartidos'
                    : 'Sin conexión al servidor central · Cobros y movimientos pausados'
            }}
            <span v-if="lastUpdated"> · Actualizado {{ lastUpdated }}</span>
        </p>
        <p
            v-if="desktopInstalled && role === 'owner' && backupStatus"
            role="status"
            class="mb-4 rounded-lg border p-3"
            :class="
                backupStatus.result === 'success'
                    ? 'border-teal-200 bg-teal-50'
                    : 'border-amber-300 bg-amber-50'
            "
            data-test="backup-status"
        >
            Respaldo: {{ backupStatus.message }}
            <span v-if="backupStatus.time">
                ·
                {{ new Date(backupStatus.time).toLocaleString('es-PE') }}</span
            >
        </p>
        <BusinessAdministration
            v-if="section === 'configuracion' && !retailOnly"
            :tenant="tenant"
            :warehouses="warehouses"
            :data="data"
        />
        <RetailConfiguration
            v-if="section === 'configuracion' && retailOnly"
            :tenant="tenant"
            :settings="(data.settings || {}) as Record<string, unknown>"
        />
        <RetailReports
            v-if="section === 'reportes' && retailOnly"
            :slug="tenant.slug"
            :role="role"
            :warehouses="warehouses"
        />
        <ProductSearch
            v-if="['inventario', 'compras'].includes(section)"
            :key="section"
            :slug="tenant.slug"
            :scan-to-cart="section === 'pos'"
            :disabled="busy"
            @selected="foundProduct"
            @scanned="scannedProduct"
            @pending="pendingScans = $event"
        />
        <OperationalOptions :tenant="tenant" :data="data" :section="section" />
        <template v-if="section !== 'resumen'">
            <p
                class="mb-2 text-xs font-semibold tracking-widest text-emerald-700"
            >
                GESTIÓN EMPRESARIAL
            </p>
            <h1 class="text-3xl font-semibold tracking-tight">
                {{ titles[section] }}
            </h1>
            <p class="mt-3 text-sm text-slate-500">
                Importes en soles · Hora de Lima · {{ tenant.name }}
            </p>
        </template>
        <p
            v-if="page.props.success"
            role="status"
            class="mt-6 rounded-xl bg-emerald-100 p-4 text-emerald-900"
        >
            {{ page.props.success }}
        </p>
        <div
            v-if="Object.keys(errors).length"
            role="alert"
            class="my-5 rounded-xl bg-red-50 p-4 text-red-800"
        >
            <p v-for="(error, name) in errors" :key="name">{{ error }}</p>
        </div>
        <InventoryWorkspace
            v-if="section === 'inventario'"
            v-model="inventoryTab"
            :warehouses="warehouses"
            :transfers="rows('transferHistory')"
            :products="products"
            :batches="rows('batches')"
            :batch-links="(data.batchLinks || []) as PageLink[]"
            :links="(data.transferLinks || []) as PageLink[]"
        />
        <div v-if="visibleActions.length" class="my-7 flex flex-wrap gap-3">
            <button
                v-for="a in visibleActions"
                :key="a.action"
                class="rounded-xl border bg-white px-4 py-2.5 text-sm font-medium hover:border-emerald-600"
                @click="open(a)"
            >
                {{ a.label }}
            </button>
        </div>
        <form
            v-if="selected"
            class="mb-8 grid gap-5 rounded-2xl border bg-white p-6 md:grid-cols-2"
            @submit.prevent="submit"
        >
            <h2 class="text-xl font-semibold md:col-span-2">
                {{ selected.label }}
            </h2>
            <div
                v-if="selected.fields.some((f) => f.name === 'product_id')"
                class="md:col-span-2"
            >
                <ProductSearch
                    :slug="tenant.slug"
                    @selected="
                        (product) => {
                            foundProduct(product);
                            draft.product_id = String(product.id);
                        }
                    "
                />
            </div>
            <label
                v-for="f in selected.fields"
                :key="f.name"
                class="grid gap-2 text-sm font-medium"
                >{{
                    quantityFields.includes(f.name) &&
                    measureScale(draftMeasure) > 1
                        ? f.label + ' (' + draftMeasure.measure_unit + ')'
                        : f.label
                }}<select
                    v-if="f.options"
                    v-model="draft[f.name]"
                    class="rounded-lg border bg-white p-3"
                    :required="!f.optional"
                >
                    <option
                        v-for="[value, label] in f.options"
                        :key="value"
                        :value="String(value)"
                    >
                        {{ label }}
                    </option></select
                ><textarea
                    v-else-if="f.type === 'textarea'"
                    v-model="draft[f.name]"
                    :required="!f.optional"
                    rows="3"
                    class="rounded-lg border p-3" /><input
                    v-else
                    v-model="draft[f.name]"
                    :type="
                        ['amount', 'signedamount'].includes(f.type || '') ||
                        quantityFields.includes(f.name)
                            ? 'text'
                            : f.type
                    "
                    :inputmode="
                        ['amount', 'signedamount'].includes(f.type || '') ||
                        quantityFields.includes(f.name)
                            ? 'decimal'
                            : undefined
                    "
                    :required="!f.optional"
                    :min="
                        [
                            'expected_physical',
                            'counted_physical',
                            'credit_days',
                        ].includes(f.name)
                            ? 0
                            : f.type === 'number'
                              ? 1
                              : undefined
                    "
                    class="rounded-lg border p-3"
            /></label>
            <p
                v-if="selected.action === 'settings'"
                class="text-sm text-slate-500 md:col-span-2"
            >
                Los medios sin instrucciones permanecen deshabilitados. Confirma
                tu contraseña en Seguridad antes de cambiar cuentas de cobro.
            </p>
            <div class="flex gap-3 md:col-span-2">
                <button
                    :disabled="busy"
                    class="rounded-xl bg-emerald-800 px-6 py-3 text-white disabled:opacity-50"
                >
                    {{ busy ? 'Guardando…' : 'Guardar' }}</button
                ><button type="button" class="px-4" @click="active = ''">
                    Cancelar
                </button>
            </div>
        </form>

        <SalesDashboard
            v-if="section === 'resumen' && report"
            :tenant="tenant"
            :report="report"
        />

        <template v-if="section === 'pos'"
            ><div class="pos-workspace grid min-w-0 gap-6 xl:grid-cols-2">
                <section class="min-w-0 rounded-2xl border bg-white p-6">
                    <h2 class="mb-5 text-lg font-semibold">
                        Productos y escaneo
                    </h2>
                    <ProductSearch
                        :slug="tenant.slug"
                        :scan-to-cart="true"
                        :disabled="busy || !!weighingProduct"
                        @selected="foundProduct"
                        @scanned="scannedProduct"
                        @pending="pendingScans = $event"
                    />
                    <div
                        v-if="weighingProduct"
                        class="retail-weight"
                        role="group"
                        aria-label="Ingresar peso o cantidad fraccionada"
                    >
                        <h3>
                            {{ weighingProduct.name }} ·
                            {{ money(weighingProduct.price_minor) }} /
                            {{ weighingProduct.measure_unit }}
                        </h3>
                        <label for="weighted-amount"
                            >Cantidad en
                            {{ weighingProduct.measure_unit }}</label
                        >
                        <input
                            id="weighted-amount"
                            v-model="weighingQuantity"
                            inputmode="decimal"
                            placeholder="Ej. 2.350"
                            @keydown.enter.prevent="addWeight"
                        />
                        <button type="button" @click="addWeight">
                            Agregar cantidad a la venta</button
                        ><button type="button" @click="weighingProduct = null">
                            Cancelar peso
                        </button>
                    </div>
                    <div class="flex gap-3">
                        <select
                            v-model="picker"
                            aria-label="Producto"
                            class="min-w-0 flex-1 rounded-xl border p-3"
                        >
                            <option value="">Selecciona producto</option>
                            <option
                                v-for="p in products"
                                :key="p.id"
                                :value="p.id"
                            >
                                {{ p.sku }} · {{ p.name }} ·
                                {{ money(p.price_minor) }}
                            </option></select
                        ><input
                            v-model.number="units"
                            aria-label="Cantidad"
                            type="number"
                            :min="
                                measureScale(
                                    products.find(
                                        (p) => p.id === Number(picker),
                                    ),
                                ) > 1
                                    ? 0.001
                                    : 1
                            "
                            :step="
                                measureScale(
                                    products.find(
                                        (p) => p.id === Number(picker),
                                    ),
                                ) > 1
                                    ? 0.001
                                    : 1
                            "
                            max="1000000"
                            class="w-20 rounded-xl border p-3"
                        /><button
                            class="rounded-xl bg-emerald-800 px-4 text-white"
                            @click="add"
                        >
                            Añadir
                        </button>
                    </div>
                    <p class="mt-5 text-sm text-slate-600">
                        Selecciona tu caja para ver el stock disponible en su
                        tienda.
                    </p>
                    <div class="overflow-auto">
                        <table
                            class="pos-products"
                            aria-label="Productos disponibles"
                        >
                            <thead>
                                <tr>
                                    <th>Producto / código</th>
                                    <th>Precio</th>
                                    <th>Disponible</th>
                                    <th>Añadir</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="product in products.slice(0, 50)"
                                    :key="product.id"
                                >
                                    <td>
                                        <strong>{{ product.name }}</strong
                                        ><small
                                            >{{ product.sku }} ·
                                            {{
                                                product.barcode || 'Sin código'
                                            }}</small
                                        >
                                    </td>
                                    <td>{{ money(product.price_minor) }}</td>
                                    <td>{{ availableStock(product.id) }}</td>
                                    <td>
                                        <button
                                            type="button"
                                            :disabled="busy"
                                            :aria-label="`Añadir una unidad de ${product.name}`"
                                            @click="scannedProduct(product)"
                                        >
                                            + 1
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
                <form
                    class="grid min-w-0 gap-4 rounded-2xl border bg-white p-6"
                    @submit.prevent="sell"
                >
                    <h2 class="text-lg font-semibold">
                        Cobrar o registrar crédito
                    </h2>
                    <ul
                        aria-label="Productos de la venta"
                        class="mt-6 divide-y"
                    >
                        <li
                            v-for="(line, index) in cart"
                            :key="line.product_id"
                            class="flex justify-between gap-3 py-4"
                        >
                            <span
                                >{{
                                    quantity(
                                        line.quantity,
                                        products.find(
                                            (p) => p.id === line.product_id,
                                        ),
                                    )
                                }}{{
                                    measureScale(
                                        products.find(
                                            (p) => p.id === line.product_id,
                                        ),
                                    ) > 1
                                        ? ' ' +
                                          products.find(
                                              (p) => p.id === line.product_id,
                                          )?.measure_unit
                                        : ''
                                }}
                                ×
                                {{
                                    products.find(
                                        (p) => p.id === line.product_id,
                                    )?.name
                                }}
                                <small class="block text-slate-600"
                                    >{{
                                        money(
                                            products.find(
                                                (p) => p.id === line.product_id,
                                            )?.price_minor || 0,
                                        )
                                    }}
                                    por
                                    {{
                                        products.find(
                                            (p) => p.id === line.product_id,
                                        )?.measure_unit || 'unidad'
                                    }}</small
                                >
                            </span>
                            <span class="font-semibold">{{
                                money(
                                    lineAmount(
                                        products.find(
                                            (p) => p.id === line.product_id,
                                        )?.price_minor || 0,
                                        line.quantity,
                                        products.find(
                                            (p) => p.id === line.product_id,
                                        ),
                                    ),
                                )
                            }}</span>
                            <button
                                type="button"
                                class="text-sm text-red-700"
                                @click="cart.splice(index, 1)"
                            >
                                Quitar
                            </button>
                        </li>
                    </ul>
                    <p class="pos-sale-total mt-5 text-2xl font-semibold">
                        Subtotal {{ money(subtotal) }}
                    </p>
                    <p class="mt-2 text-sm text-slate-500">
                        Los cupones se recalculan al confirmar.
                    </p>
                    <p v-if="page.props.demoReceipts" class="retail-notice">
                        COMPROBANTE DE DEMOSTRACIÓN · SIN VALIDEZ FISCAL
                    </p>
                    <!-- Comprobante Fiscal (Boleta / Factura / Nota de venta) -->
                    <div
                        v-if="!data.internalDocumentsOnly"
                        class="rounded-xl border border-slate-200 bg-slate-50 p-4"
                    >
                        <label
                            class="mb-2 block text-xs font-semibold tracking-wider text-slate-700 uppercase"
                        >
                            Comprobante a emitir
                        </label>
                        <div class="grid grid-cols-3 gap-2">
                            <button
                                type="button"
                                :class="[
                                    'rounded-xl border p-2 text-center text-xs font-medium transition',
                                    sale.document_type === 'ticket'
                                        ? 'border-emerald-700 bg-emerald-700 text-white shadow-sm'
                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-100',
                                ]"
                                @click="
                                    sale.document_type = 'ticket';
                                    sale.customer_document_type = 'dni';
                                "
                            >
                                Nota de Venta
                                <span
                                    class="block font-mono text-[10px] opacity-80"
                                    >T001</span
                                >
                            </button>
                            <button
                                type="button"
                                :class="[
                                    'rounded-xl border p-2 text-center text-xs font-medium transition',
                                    sale.document_type === 'boleta'
                                        ? 'border-emerald-700 bg-emerald-700 text-white shadow-sm'
                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-100',
                                ]"
                                @click="
                                    sale.document_type = 'boleta';
                                    sale.customer_document_type = 'dni';
                                "
                            >
                                Boleta de Venta
                                <span
                                    class="block font-mono text-[10px] opacity-80"
                                    >B001</span
                                >
                            </button>
                            <button
                                type="button"
                                :class="[
                                    'rounded-xl border p-2 text-center text-xs font-medium transition',
                                    sale.document_type === 'factura'
                                        ? 'border-emerald-700 bg-emerald-700 text-white shadow-sm'
                                        : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-100',
                                ]"
                                @click="
                                    sale.document_type = 'factura';
                                    sale.customer_document_type = 'ruc';
                                "
                            >
                                Factura Comercial
                                <span
                                    class="block font-mono text-[10px] opacity-80"
                                    >F001</span
                                >
                            </button>
                        </div>

                        <!-- Detalle cuando es Factura -->
                        <div
                            v-if="sale.document_type === 'factura'"
                            class="mt-3 grid gap-3 border-t border-slate-200 pt-3"
                        >
                            <div>
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                    >RUC de la empresa (11 dígitos) *</label
                                >
                                <input
                                    v-model="sale.customer_document_number"
                                    type="text"
                                    maxlength="11"
                                    placeholder="Ej. 20601234567"
                                    required
                                    class="mt-1 w-full rounded-xl border bg-white p-2.5 text-sm"
                                />
                                <span class="text-[11px] text-slate-500"
                                    >Debe comenzar con 10, 15, 17 o 20.</span
                                >
                            </div>
                            <div>
                                <label
                                    class="block text-xs font-medium text-slate-700"
                                    >Razón Social *</label
                                >
                                <input
                                    v-model="sale.customer_legal_name"
                                    type="text"
                                    placeholder="Ej. DISTRIBUIDORA COMERCIAL S.A.C."
                                    required
                                    class="mt-1 w-full rounded-xl border bg-white p-2.5 text-sm"
                                />
                            </div>
                        </div>

                        <!-- Detalle cuando es Boleta -->
                        <div
                            v-else-if="sale.document_type === 'boleta'"
                            class="mt-3 grid gap-3 border-t border-slate-200 pt-3"
                        >
                            <div class="grid grid-cols-3 gap-2">
                                <div class="col-span-1">
                                    <label
                                        class="block text-xs font-medium text-slate-700"
                                        >Doc.</label
                                    >
                                    <select
                                        v-model="sale.customer_document_type"
                                        class="mt-1 w-full rounded-xl border bg-white p-2.5 text-sm"
                                    >
                                        <option value="dni">DNI</option>
                                        <option value="ce">C.E.</option>
                                        <option value="pasaporte">
                                            Pasap.
                                        </option>
                                        <option value="otro">Otro</option>
                                    </select>
                                </div>
                                <div class="col-span-2">
                                    <label
                                        class="block text-xs font-medium text-slate-700"
                                    >
                                        Número
                                        {{
                                            subtotal >= 70000
                                                ? '*'
                                                : '(opcional)'
                                        }}
                                    </label>
                                    <input
                                        v-model="sale.customer_document_number"
                                        type="text"
                                        maxlength="15"
                                        :placeholder="
                                            sale.customer_document_type ===
                                            'dni'
                                                ? '8 dígitos'
                                                : 'Número'
                                        "
                                        :required="subtotal >= 70000"
                                        class="mt-1 w-full rounded-xl border bg-white p-2.5 text-sm"
                                    />
                                </div>
                            </div>
                            <p
                                v-if="subtotal >= 70000"
                                class="text-[11px] font-medium text-amber-800"
                            >
                                SUNAT: Boletas iguales o mayores a S/ 700.00
                                requieren identificar al cliente con su
                                documento.
                            </p>
                        </div>
                    </div>
                    <div class="grid gap-2">
                        <label
                            >Buscar cliente por nombre, teléfono o correo<input
                                v-model="customerTerm"
                                class="mt-2 w-full rounded-xl border p-3" /></label
                        ><button
                            type="button"
                            class="text-left text-emerald-800"
                            @click="findCustomer"
                        >
                            Buscar cliente en todo el negocio
                        </button>
                    </div>
                    <label class="grid gap-2 text-sm"
                        >Almacén<select
                            v-model="sale.warehouse_id"
                            :disabled="!!sale.cash_session_id"
                            required
                            class="rounded-xl border p-3"
                        >
                            <option value="">Seleccionar</option>
                            <option
                                v-for="w in warehouses"
                                :key="w.id"
                                :value="w.id"
                            >
                                {{ w.name }}
                            </option>
                        </select></label
                    ><label class="grid gap-2 text-sm"
                        >Mi caja abierta<select
                            v-model="sale.cash_session_id"
                            required
                            class="rounded-xl border p-3"
                        >
                            <option value="">Seleccionar</option>
                            <option
                                v-for="c in sessions"
                                :key="String(c.id)"
                                :value="c.id"
                            >
                                Caja {{ c.id }}
                            </option>
                        </select></label
                    ><label class="grid gap-2 text-sm"
                        >Cliente para crédito<select
                            v-model="sale.customer_id"
                            class="rounded-xl border p-3"
                            @change="
                                sale.customer_name = String(
                                    customers.find(
                                        (c) =>
                                            String(c.id) ===
                                            String(sale.customer_id),
                                    )?.name || sale.customer_name,
                                );
                                sale.phone = String(
                                    customers.find(
                                        (c) =>
                                            String(c.id) ===
                                            String(sale.customer_id),
                                    )?.phone || sale.phone,
                                );
                            "
                        >
                            <option value="">
                                Sin crédito / cliente ocasional
                            </option>
                            <option
                                v-for="c in customers"
                                :key="String(c.id)"
                                :value="c.id"
                            >
                                {{ c.name }}
                            </option>
                        </select></label
                    ><label class="grid gap-2 text-sm"
                        >Nombre<input
                            v-model="sale.customer_name"
                            required
                            class="rounded-xl border p-3" /></label
                    ><label class="grid gap-2 text-sm"
                        >Teléfono<input
                            v-model="sale.phone"
                            required
                            class="rounded-xl border p-3" /></label
                    ><label class="grid gap-2 text-sm"
                        >Efectivo aplicado S/<input
                            v-model="sale.cash"
                            inputmode="decimal"
                            required
                            class="rounded-xl border p-3" /></label
                    ><label class="grid gap-2 text-sm"
                        >Cupón (opcional)<input
                            v-model="sale.coupon"
                            class="rounded-xl border p-3"
                    /></label>
                    <label class="grid gap-2 text-sm"
                        >Efectivo recibido S/<input
                            v-model="sale.received"
                            inputmode="decimal"
                            placeholder="Igual al aplicado si se deja vacío"
                            class="rounded-xl border p-3"
                    /></label>
                    <p
                        v-if="changePreview !== null"
                        class="rounded-xl bg-emerald-50 p-3 text-sm font-semibold text-emerald-900"
                        aria-live="polite"
                    >
                        {{
                            changePreview >= 0
                                ? 'Vuelto estimado'
                                : 'Falta efectivo'
                        }}
                        {{ money(Math.abs(changePreview)) }}
                    </p>
                    <RetailPayments
                        v-if="retailOnly"
                        v-model="retailPayments"
                        v-model:verified="sale.digital_confirmed"
                        :subtotal="subtotal"
                        :cash="sale.cash"
                        :enabled="enabledPayments"
                    />
                    <fieldset
                        v-if="role === 'owner' && !retailOnly"
                        class="grid gap-3 rounded-xl border p-4"
                    >
                        <legend class="px-2 font-medium">
                            Pago mixto verificado (opcional)
                        </legend>
                        <select
                            v-model="sale.digital_method"
                            aria-label="Medio digital"
                            class="rounded-lg border p-3"
                        >
                            <option value="yape">Yape</option>
                            <option value="bcp">BCP / transferencia</option>
                        </select>
                        <label
                            >Importe digital S/<input
                                v-model="sale.digital"
                                inputmode="decimal"
                                class="mt-2 w-full rounded-lg border p-3"
                        /></label>
                        <label
                            >Referencia<input
                                v-model="sale.reference"
                                :required="!!sale.digital"
                                maxlength="120"
                                class="mt-2 w-full rounded-lg border p-3"
                        /></label>
                        <label
                            ><input
                                v-model="sale.digital_confirmed"
                                type="checkbox"
                            />
                            Verifiqué este ingreso en la cuenta del
                            negocio.</label
                        >
                    </fieldset>
                    <label class="grid gap-2">
                        Entrega de productos
                        <select
                            v-model="sale.delivered_now"
                            class="rounded-lg border p-3"
                        >
                            <option :value="true">
                                El cliente se los lleva ahora
                            </option>
                            <option :value="false">
                                Quedan pendientes de recojo
                            </option>
                        </select>
                    </label>
                    <button
                        :disabled="
                            busy ||
                            pendingScans > 0 ||
                            !!weighingProduct ||
                            !cart.length
                        "
                        class="rounded-xl bg-emerald-800 p-4 font-semibold text-white disabled:opacity-50"
                    >
                        Confirmar venta</button
                    ><Link
                        v-if="page.props.operationResult"
                        :href="resultHref"
                        class="text-emerald-700"
                        >Ver última operación →</Link
                    >
                </form>
            </div>
            <p class="mt-5 text-sm text-slate-500">
                El cajero registra efectivo y crédito. El propietario también
                puede registrar un pago mixto después de verificar el ingreso
                digital. Una captura no confirma el pago.
            </p></template
        >

        <BusinessOrders
            v-if="section === 'pedidos'"
            :slug="tenant.slug"
            :orders="orders"
            :filters="orderFilters"
        />

        <template
            v-if="section === 'inventario' && inventoryTab === 'existencias'"
        >
            <h2 class="mb-2 text-lg font-semibold">Existencias por almacén</h2>
            <p class="mb-4 text-sm text-slate-600">
                Por reponer reúne los productos activos registrados en cada
                almacén cuyo saldo disponible llegó al mínimo o a cero.
            </p>
            <form
                :action="`/gestion/${tenant.slug}/operacion/inventario`"
                method="get"
                aria-label="Filtrar existencias"
                class="mb-4 flex flex-wrap items-end gap-3 rounded-2xl border bg-white p-4"
            >
                <div class="grid gap-1 text-sm">
                    <label for="inventory-filter-warehouse">Almacén</label>
                    <select
                        id="inventory-filter-warehouse"
                        name="warehouse"
                        :value="stockFilters.warehouse || ''"
                        class="max-w-full rounded-lg border p-2"
                    >
                        <option value="">Todos los almacenes</option>
                        <option
                            v-for="warehouse in warehouses"
                            :key="warehouse.id"
                            :value="warehouse.id"
                        >
                            {{ warehouse.name }}
                        </option>
                    </select>
                </div>
                <div class="grid gap-1 text-sm">
                    <label for="inventory-filter-stock">Vista</label>
                    <select
                        id="inventory-filter-stock"
                        name="stock"
                        :value="stockFilters.stock || ''"
                        class="rounded-lg border p-2"
                    >
                        <option value="">Todas las existencias</option>
                        <option value="restock">Por reponer</option>
                    </select>
                </div>
                <button
                    type="submit"
                    class="rounded-lg bg-emerald-800 px-4 py-2 text-sm font-semibold text-white"
                >
                    Filtrar existencias
                </button>
            </form>
            <div class="overflow-auto rounded-2xl border bg-white">
                <table
                    v-if="rows('stock').length"
                    class="w-full text-left text-sm"
                >
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="p-4">Producto</th>
                            <th class="p-4">Almacén</th>
                            <th class="p-4">Físico</th>
                            <th class="p-4">Reservado</th>
                            <th class="p-4">Bloqueado</th>
                            <th class="p-4">Disponible</th>
                            <th class="p-4">Reposición</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr
                            v-for="s in rows('stock')"
                            :key="`${s.warehouse_id}-${s.product_id}`"
                        >
                            <td class="p-4">
                                <strong>{{ s.product_name }}</strong>
                                <span
                                    class="mt-1 block text-xs text-slate-600"
                                    >{{ s.sku }}</span
                                >
                            </td>
                            <td class="p-4">{{ s.warehouse_name }}</td>
                            <td class="p-4">
                                {{
                                    quantity(Number(s.physical), rowMeasure(s))
                                }}
                            </td>
                            <td class="p-4">
                                {{
                                    quantity(Number(s.reserved), rowMeasure(s))
                                }}
                            </td>
                            <td class="p-4">
                                {{ quantity(Number(s.blocked), rowMeasure(s)) }}
                            </td>
                            <td class="p-4 font-semibold">
                                {{
                                    quantity(Number(s.available), rowMeasure(s))
                                }}
                                {{ rowMeasure(s)?.measure_unit }}
                            </td>
                            <td class="p-4">
                                <span
                                    v-if="Number(s.available) === 0"
                                    class="font-semibold text-red-800"
                                    >Agotado</span
                                >
                                <span
                                    v-else-if="
                                        Number(s.available) <=
                                        Number(s.minimum_stock)
                                    "
                                    class="font-semibold text-amber-800"
                                    >Bajo mínimo</span
                                >
                                <span v-else class="text-slate-600"
                                    >Al día</span
                                >
                                <small
                                    v-if="Number(s.minimum_stock) > 0"
                                    class="mt-1 block text-slate-600"
                                    >Mínimo
                                    {{
                                        quantity(
                                            Number(s.minimum_stock),
                                            rowMeasure(s),
                                        )
                                    }}</small
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p v-else class="p-8 text-center text-slate-600">
                    {{
                        stockFilters.stock === 'restock'
                            ? 'No hay productos por reponer en los almacenes seleccionados.'
                            : 'Todavía no hay existencias registradas en los almacenes seleccionados.'
                    }}
                </p>
            </div>
            <BusinessPagination label="existencias" :links="stockLinks" />
        </template>
        <template v-if="section === 'inventario' && inventoryTab === 'kardex'">
            <h2 class="mt-9 mb-4 text-lg font-semibold">Últimos movimientos</h2>
            <div class="divide-y rounded-2xl border bg-white">
                <div
                    v-for="m in rows('movements')"
                    :key="String(m.id)"
                    class="grid gap-2 p-4 text-sm md:grid-cols-4"
                >
                    <span>{{ localDate(String(m.created_at)) }}</span
                    ><strong>{{ state(m.kind) }}</strong
                    ><span
                        >{{ m.product_name }} ·
                        {{ quantity(Number(m.quantity), rowMeasure(m)) }}
                        {{
                            products.find((p) => p.id === Number(m.product_id))
                                ?.measure_unit || 'un'
                        }}</span
                    ><span class="text-slate-500">{{ m.reason }}</span>
                </div>
            </div></template
        >

        <template v-if="section === 'compras'">
            <PurchaseDocumentForm
                :tenant="tenant"
                :products="products"
                :warehouses="warehouses"
                :suppliers="rows('suppliers')"
                @selected="foundProduct"
            />
            <p class="mb-5 text-sm text-slate-600">
                Cada borrador corresponde a una variante. El costo unitario
                incluye costos gerenciales asignados por el responsable; no
                calcula impuestos recuperables. Confirmar no aumenta
                existencias: recibir sí. Un reverso necesita unidades
                disponibles y costo suficiente.
            </p>
            <h2 class="mb-3 text-lg font-semibold">Documentos de compra</h2>
            <div class="overflow-auto rounded-2xl border bg-white">
                <table class="w-full text-left text-sm">
                    <thead>
                        <tr>
                            <th class="p-4">Compra</th>
                            <th>Referencia</th>
                            <th>Producto</th>
                            <th>Solicitadas / recibidas</th>
                            <th>Costo unitario</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="p in rows('purchases')"
                            :key="String(p.id)"
                            class="border-t"
                        >
                            <td class="p-4">#{{ p.id }}</td>
                            <td>{{ p.reference }}</td>
                            <td>
                                {{
                                    products.find(
                                        (x) => x.id === Number(p.product_id),
                                    )?.name
                                }}
                            </td>
                            <td>{{ p.quantity }} / {{ p.received }}</td>
                            <td>{{ money(Number(p.unit_cost_minor)) }}</td>
                            <td>{{ state(p.status) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <h2 class="mt-7 mb-3 text-lg font-semibold">Recepciones</h2>
            <div
                v-for="r in rows('purchaseReceipts')"
                :key="String(r.id)"
                class="border-b bg-white p-4 text-sm"
            >
                Recepción #{{ r.id }} · Compra #{{ r.purchase_id }} ·
                {{ r.quantity }} unidades ·
                {{
                    r.reversed
                        ? 'Revertida con registro compensatorio'
                        : 'Aplicada'
                }}
            </div>
        </template>
        <RetailCashSummary
            v-if="section === 'caja' && retailOnly"
            :rows="rows('cashByMethod')"
        />
        <template v-if="section === 'caja'"
            ><div class="grid gap-4 md:grid-cols-2">
                <article
                    v-for="c in rows('cashSessions')"
                    :key="String(c.id)"
                    class="rounded-2xl border bg-white p-6"
                >
                    <h2 class="font-semibold">
                        Caja {{ c.id }} ·
                        {{ c.closed_at ? 'Cerrada' : 'Abierta' }}
                    </h2>
                    <p class="mt-4 text-sm text-slate-500">Efectivo esperado</p>
                    <p class="text-2xl font-semibold">
                        {{ money(Number(c.expected_minor)) }}
                    </p>
                    <p v-if="c.closed_at" class="mt-2 text-sm">
                        Contado {{ money(Number(c.counted_minor)) }} ·
                        Diferencia
                        {{
                            money(
                                Number(c.counted_minor) -
                                    Number(c.expected_minor),
                            )
                        }}
                    </p>
                </article>
            </div>
            <div class="mt-8 divide-y rounded-2xl border bg-white">
                <div
                    v-for="e in rows('cashEntries')"
                    :key="String(e.id)"
                    class="flex justify-between gap-4 p-4 text-sm"
                >
                    <span>{{ e.reason }}</span
                    ><strong>{{ money(Number(e.amount_minor)) }}</strong>
                </div>
            </div></template
        >
        <template v-if="section === 'clientes'"
            ><div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="c in customers"
                    :key="String(c.id)"
                    class="rounded-2xl border bg-white p-6"
                >
                    <h2 class="font-semibold">{{ c.name }}</h2>
                    <p class="mt-2 text-sm text-slate-500">
                        {{ c.phone }}<br />{{ c.email }}
                    </p>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div>
                            Compras: {{ c.purchases_count || 0 }} · Gasto
                            acumulado: {{ money(Number(c.spent_minor || 0)) }}
                        </div>
                        <div>
                            Deuda actual: {{ money(Number(c.debt_minor || 0)) }}
                        </div>
                        <div>
                            Última compra:
                            {{
                                c.last_purchase_at
                                    ? localDate(String(c.last_purchase_at))
                                    : 'Sin compras confirmadas'
                            }}
                        </div>
                    </dl>
                    <p class="mt-2 text-xs font-medium text-emerald-700">
                        {{
                            Number(c.debt_minor) > 0
                                ? 'Con deuda pendiente'
                                : Number(c.purchases_count) >= 3
                                  ? 'Cliente recurrente'
                                  : c.last_purchase_at &&
                                      Date.now() -
                                          new Date(
                                              String(c.last_purchase_at),
                                          ).getTime() >
                                          90 * 86400000
                                    ? 'Sin compras en 90 días'
                                    : 'Seguimiento habitual'
                        }}
                    </p>
                    <p class="mt-3 text-xs text-slate-400">
                        {{
                            c.marketing_consent
                                ? 'Comunicaciones autorizadas'
                                : 'Sin autorización de marketing'
                        }}
                    </p>
                </article>
            </div></template
        >
        <template v-if="section === 'promociones'"
            ><div class="grid gap-4 md:grid-cols-2">
                <article
                    v-for="c in rows('coupons')"
                    :key="String(c.id)"
                    class="rounded-2xl border bg-white p-6"
                >
                    <h2 class="text-2xl font-semibold">
                        {{ c.code }} ·
                        {{
                            c.amount_minor
                                ? money(Number(c.amount_minor))
                                : `${c.percent}%`
                        }}
                    </h2>
                    <p class="mt-3 text-sm text-slate-500">
                        {{ c.used }} de {{ c.usage_limit }} usos · Compra mínima
                        {{ money(Number(c.minimum_minor)) }}
                    </p>
                    <p class="mt-2 text-sm">
                        {{ localDate(String(c.starts_at)) }} —
                        {{ localDate(String(c.ends_at)) }}
                    </p>
                </article>
            </div></template
        >
        <template v-if="section === 'configuracion'"
            ><div v-if="!retailOnly" class="rounded-2xl border bg-white p-7">
                <h2 class="text-xl font-semibold">Tu tienda pública</h2>
                <p class="mt-3 text-slate-500">
                    Abre el diseñador para cambiar tu logo, datos y estilo
                    visual. La configuración de entrega y medios de pago se
                    mantiene en esta sección.
                </p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <Link
                        :href="`/gestion/${tenant.slug}/configurar`"
                        class="inline-block rounded-xl bg-emerald-800 px-5 py-3 text-white"
                        >Diseñar mi tienda</Link
                    ><Link
                        :href="`/tienda/${tenant.slug}`"
                        class="inline-block rounded-xl border px-5 py-3"
                        >Ver tienda ↗</Link
                    >
                </div>
            </div>
            <div
                class="mt-6 rounded-2xl border bg-amber-50 p-6 text-sm text-amber-900"
            >
                SUNAT: sin proveedor contratado. Los tickets son documentos
                internos. No se emitirán comprobantes electrónicos reales.
            </div>
            <section
                v-if="!retailOnly"
                class="mt-7 rounded-2xl border bg-white p-6"
            >
                <h2 class="text-xl font-semibold">Versiones de mi tienda</h2>
                <article
                    v-for="v in rows('versions')"
                    :key="String(v.id)"
                    class="mt-4 flex flex-wrap justify-between gap-3 border-t pt-4 text-sm"
                >
                    <span
                        >Versión {{ v.id }} ·
                        {{ v.published_at ? 'Publicada' : 'Borrador' }} ·
                        {{ localDate(String(v.created_at)) }}</span
                    >
                    <div class="flex gap-4">
                        <Link
                            :href="`/gestion/${tenant.slug}/vista-previa/${v.id}`"
                            class="text-emerald-700"
                            >Vista previa</Link
                        ><button
                            :disabled="busy"
                            @click="
                                send('restore_settings', { version_id: v.id })
                            "
                        >
                            Publicar esta versión
                        </button>
                    </div>
                </article>
            </section>
            <section class="mt-7 rounded-2xl border bg-white p-6">
                <h2 class="text-xl font-semibold">Mi equipo</h2>
                <div
                    v-for="m in rows('members')"
                    :key="String(m.id)"
                    class="mt-4 flex flex-wrap justify-between gap-3 border-t pt-4 text-sm"
                >
                    <div>
                        <strong>{{ m.name }}</strong>
                        <p class="text-slate-500">
                            {{ m.email }} ·
                            {{
                                m.role === 'owner'
                                    ? 'Propietario'
                                    : m.role === 'cashier'
                                      ? 'Caja'
                                      : m.role === 'catalog'
                                        ? 'Catálogo'
                                        : 'Almacén'
                            }}
                        </p>
                    </div>
                    <Link
                        :href="`/gestion/${tenant.slug}/equipo/${m.id}`"
                        method="delete"
                        as="button"
                        class="text-red-700"
                        >Revocar acceso</Link
                    >
                </div>
                <form
                    class="mt-6 grid gap-4 md:grid-cols-3"
                    @submit.prevent="inviteMember"
                >
                    <label class="grid gap-2 text-sm"
                        >Correo a invitar<input
                            v-model="invitation.email"
                            type="email"
                            required
                            class="rounded-xl border p-3" /></label
                    ><label class="grid gap-2 text-sm"
                        >Rol<select
                            v-model="invitation.role"
                            class="rounded-xl border p-3"
                        >
                            <option value="cashier">Caja</option>
                            <option value="warehouse">Almacén</option>
                            <option value="owner">Propietario</option>
                            <option value="catalog">Solo catálogo</option>
                        </select></label
                    ><button
                        class="self-end rounded-xl bg-emerald-800 p-3 text-white"
                    >
                        Crear invitación
                    </button>
                </form>
                <p class="mt-4 text-xs text-slate-500">
                    Requiere contraseña confirmada recientemente. En local el
                    correo se guarda en el registro de desarrollo.
                </p>
                <InvitationList
                    :invitations="invitations"
                    :tenant-id="tenant.id"
                />
            </section>
        </template>
        <template v-if="section === 'auditoria'"
            ><div class="divide-y rounded-2xl border bg-white">
                <div
                    v-for="a in auditRows"
                    :key="String(a.id)"
                    class="grid gap-2 p-4 text-sm md:grid-cols-3"
                >
                    <span>{{ localDate(String(a.created_at)) }}</span
                    ><strong>{{ a.action }}</strong
                    ><span class="truncate text-slate-500"
                        >Actor {{ a.actor_id || 'Invitado' }} ·
                        {{ a.reference }}</span
                    >
                </div>
            </div></template
        >
        <nav
            v-for="history in historyPages.filter(
                (history) =>
                    section !== 'inventario' ||
                    (inventoryTab === 'kardex' &&
                        history.label === 'Movimientos'),
            )"
            :key="history.label"
            :aria-label="`Paginación de ${history.label}`"
            class="mt-8 flex flex-wrap items-center gap-3"
        >
            <strong class="mr-3 text-sm">{{ history.label }}</strong>
            <template v-for="(link, index) in history.links" :key="index"
                ><Link
                    v-if="link.url"
                    :href="link.url"
                    :class="[
                        'rounded-lg border px-3 py-2 text-sm',
                        link.active
                            ? 'bg-emerald-800 text-white'
                            : 'bg-white text-emerald-900',
                    ]"
                    >{{
                        index === 0
                            ? 'Anterior'
                            : index === history.links.length - 1
                              ? 'Siguiente'
                              : link.label
                    }}</Link
                ></template
            >
        </nav>
    </BusinessShell>
</template>
