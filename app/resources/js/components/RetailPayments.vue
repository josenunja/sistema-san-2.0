<script setup lang="ts">
import { paymentMethods } from '@/lib/units';
import { minor, money } from '@/lib/commerce';
export type RetailPayment = {
    method: string;
    amount: string;
    reference: string;
};
const props = defineProps<{
    modelValue: RetailPayment[];
    verified: boolean;
    subtotal: number;
    cash: string;
    enabled: string[];
}>();
const emit = defineEmits<{
    'update:modelValue': [value: RetailPayment[]];
    'update:verified': [value: boolean];
}>();
function add() {
    emit('update:modelValue', [
        ...props.modelValue,
        {
            method: props.enabled.find((key) => key !== 'cash') || 'card',
            amount: '',
            reference: '',
        },
    ]);
}
function remove(index: number) {
    emit(
        'update:modelValue',
        props.modelValue.filter((_, i) => i !== index),
    );
}
function fillBalance(index: number) {
    try {
        const used =
            minor(props.cash || '0') +
            props.modelValue.reduce(
                (sum, row, i) =>
                    sum + (i === index ? 0 : minor(row.amount || '0')),
                0,
            );
        props.modelValue[index].amount = (
            Math.max(0, props.subtotal - used) / 100
        ).toFixed(2);
    } catch {
        /* Allow the operator to finish typing other amounts first. */
    }
}
</script>
<template>
    <fieldset class="retail-payment-box">
        <legend>Otros medios de pago / pago mixto</legend>
        <p>
            Combina efectivo con uno o más medios. Total de la venta:
            <strong>{{ money(subtotal) }}</strong>.
        </p>
        <div
            v-for="(payment, index) in modelValue"
            :key="index"
            class="retail-payment-row"
        >
            <label
                >Medio de pago<select v-model="payment.method">
                    <template v-for="[key, label] in paymentMethods" :key="key"
                        ><option
                            v-if="key !== 'cash' && enabled.includes(key)"
                            :value="key"
                        >
                            {{ label }}
                        </option></template
                    >
                </select></label
            >
            <label
                >Importe digital S/<input
                    v-model="payment.amount"
                    inputmode="decimal"
                    required
            /></label>
            <label
                >Referencia / operación<input
                    v-model="payment.reference"
                    maxlength="120"
                    required
            /></label>
            <div class="retail-actions">
                <button type="button" @click="fillBalance(index)">
                    Aplicar saldo</button
                ><button type="button" class="secondary" @click="remove(index)">
                    Quitar medio
                </button>
            </div>
        </div>
        <button
            type="button"
            class="retail-add-payment"
            :disabled="
                modelValue.length >= 10 ||
                enabled.filter((key) => key !== 'cash').length === 0
            "
            @click="add"
        >
            Agregar medio de pago
        </button>
        <label v-if="modelValue.length" class="retail-inline"
            ><input
                type="checkbox"
                :checked="verified"
                @change="
                    emit(
                        'update:verified',
                        ($event.target as HTMLInputElement).checked,
                    )
                "
            />Verifiqué todos los pagos en la cuenta o terminal</label
        >
    </fieldset>
</template>
