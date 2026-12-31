<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { paymentMethods } from '@/lib/units';
const props = defineProps<{
    tenant: { name: string; slug: string };
    settings: Record<string, unknown>;
}>();
const form = useForm({
    action: 'retail_settings',
    key: crypto.randomUUID(),
    legal_name: String(props.settings.legal_name || props.tenant.name),
    ruc: String(props.settings.ruc || ''),
    address: String(props.settings.address || ''),
    phone: String(props.settings.phone || ''),
    receipt_footer: String(
        props.settings.receipt_footer || 'Gracias por su compra',
    ),
    retail_payment_methods: (props.settings.retail_payment_methods ||
        paymentMethods.map(([key]) => key)) as string[],
});
function save() {
    form.post(`/gestion/${props.tenant.slug}/operacion`, {
        preserveScroll: true,
        onSuccess: () => {
            form.key = crypto.randomUUID();
        },
    });
}
</script>
<template>
    <section class="inventory-panel my-6">
        <h2>Datos de la empresa y comprobantes</h2>
        <p>
            Estos datos aparecen en el comprobante interno y en los formatos de
            demostración. La emisión SUNAT requiere configurar y validar un
            proveedor.
        </p>
        <form class="retail-form" @submit.prevent="save">
            <label
                >Razón social o nombre comercial<input
                    v-model="form.legal_name"
                    required
                    maxlength="160" /></label
            ><label
                >RUC de la empresa<input
                    v-model="form.ruc"
                    maxlength="11"
                    inputmode="numeric"
            /></label>
            <label
                >Dirección<input
                    v-model="form.address"
                    maxlength="300" /></label
            ><label>Teléfono<input v-model="form.phone" maxlength="30" /></label
            ><label
                >Mensaje al pie del comprobante<input
                    v-model="form.receipt_footer"
                    maxlength="300"
            /></label>
            <fieldset class="retail-methods">
                <legend>Medios de pago habilitados en caja</legend>
                <label
                    v-for="[key, label] in paymentMethods"
                    :key="key"
                    class="retail-inline"
                    ><input
                        v-model="form.retail_payment_methods"
                        type="checkbox"
                        :value="key"
                    />{{ label }}</label
                >
            </fieldset>
            <p class="retail-notice">
                Los pagos digitales se registran después de comprobar el ingreso
                en la cuenta o terminal. El sistema no procesa cargos bancarios
                automáticamente.
            </p>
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
                <button :disabled="form.processing">
                    Guardar configuración</button
                ><a href="/settings/security"
                    >Confirmar contraseña en Seguridad</a
                >
            </div>
        </form>
    </section>
</template>
