export type Measured = { measure_unit?: string; measure_scale?: number };
export const measureUnits = [
    ['un', 'Unidad'],
    ['kg', 'Kilogramo (kg)'],
    ['l', 'Litro (L)'],
    ['m', 'Metro (m)'],
    ['caja', 'Caja'],
    ['paquete', 'Paquete'],
    ['docena', 'Docena'],
];
export const measureScale = (product?: Measured) =>
    Number(product?.measure_scale || 1);
export function baseQuantity(
    value: string | number,
    product?: Measured,
): number {
    const text = String(value).trim().replace(',', '.');
    const scale = measureScale(product);
    if (!(scale === 1000 ? /^\d{1,7}(\.\d{1,3})?$/ : /^\d{1,9}$/).test(text))
        throw new Error(
            scale === 1000
                ? 'Ingresa una cantidad con hasta tres decimales.'
                : 'Esta presentación se vende en cantidades enteras.',
        );
    const [whole, fraction = ''] = text.split('.');
    const amount =
        Number(whole) * scale +
        (scale === 1000 ? Number(fraction.padEnd(3, '0')) : 0);
    if (!Number.isSafeInteger(amount) || amount < 0 || amount > 1000000000)
        throw new Error('Cantidad fuera de los límites admitidos.');
    return amount;
}
export function quantity(value: number | string, product?: Measured): string {
    const units = Number(value);
    const scale = measureScale(product);
    if (scale === 1) return String(units);
    const absolute = Math.abs(units);
    return `${units < 0 ? '-' : ''}${Math.floor(absolute / scale)}.${String(absolute % scale).padStart(3, '0')}`;
}
export function lineAmount(
    priceMinor: number,
    units: number,
    product?: Measured,
): number {
    const scale = BigInt(measureScale(product));
    const amount = (BigInt(priceMinor) * BigInt(units) + scale / 2n) / scale;
    if (amount > 999999999n)
        throw new Error('El importe supera el límite por venta.');
    return Number(amount);
}
export const paymentMethods = [
    ['cash', 'Efectivo'],
    ['yape', 'Yape'],
    ['plin', 'Plin'],
    ['card', 'Tarjeta débito/crédito'],
    ['transfer', 'Transferencia'],
    ['bcp', 'BCP'],
    ['voucher', 'Vale / voucher'],
];
