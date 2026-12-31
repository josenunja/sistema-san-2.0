import { test, expect, type Page } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { createHmac } from 'node:crypto';

type Account = { email: string; password: string; totp: string };
const access = JSON.parse(
    readFileSync(
        process.env.E2E_ACCESS_FILE || '../.runtime/demo-access.json',
        'utf8',
    ),
) as {
    accounts: { admin: Account; cashier: Account };
    companies: { moda: { slug: string } };
    fixtures: { warehouse_id: number };
};
const slug = access.companies.moda.slug;
const posUrl = `/gestion/${slug}/operacion/pos`;

function code(secret: string): string {
    const bits = secret
        .split('')
        .map((char) =>
            'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'
                .indexOf(char)
                .toString(2)
                .padStart(5, '0'),
        )
        .join('');
    const key = Buffer.from(
        (bits.match(/.{8}/g) || []).map((byte) => Number.parseInt(byte, 2)),
    );
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)));
    const hash = createHmac('sha1', key).update(counter).digest();
    return (
        (hash.readUInt32BE(hash[hash.length - 1] & 15) & 0x7fffffff) %
        1000000
    )
        .toString()
        .padStart(6, '0');
}

async function login(page: Page, account: Account) {
    await page.goto('/login');
    await page.locator('#email').fill(account.email);
    await page.locator('#password').fill(account.password);
    await page.locator('[data-test="login-button"]').click();
    await expect(page).toHaveURL(/two-factor-challenge/);
    await page.waitForTimeout(31000 - (Date.now() % 30000));
    await page
        .locator('input[autocomplete="one-time-code"]')
        .fill(code(account.totp));
    await page.getByRole('button', { name: 'Continuar', exact: true }).click();
    await expect(page).not.toHaveURL(/two-factor-challenge|\/login$/);
}

async function post(page: Page, url: string, body: Record<string, unknown>) {
    const cookies = await page.context().cookies();
    const xsrf = decodeURIComponent(
        cookies.find((cookie) => cookie.name === 'XSRF-TOKEN')?.value || '',
    );
    const response = await page.request.post(url, {
        headers: { 'X-XSRF-TOKEN': xsrf, Accept: 'application/json' },
        data: body,
    });
    expect([200, 204], await response.text()).toContain(response.status());
}

type Position = {
    product_id: number;
    warehouse_id: number;
    physical: number;
    reserved: number;
};
async function state(page: Page) {
    const response = await page.request.get(posUrl, {
        headers: { Accept: 'text/html' },
    });
    expect(response.status()).toBe(200);
    return page.evaluate(
        (html) => {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const el = doc.querySelector('[data-page]')!;
            return JSON.parse(
                el.tagName === 'SCRIPT'
                    ? el.textContent!
                    : el.getAttribute('data-page')!,
            ).props;
        },
        await response.text(),
    ) as Promise<{
        data: {
            stock: Position[];
            cashSessions: {
                id: number;
                warehouse_id: number;
                closed_at: string | null;
                expected_minor: number;
            }[];
        };
    }>;
}

test('lector POS: cada lectura suma una unidad, conserva la cola y descuenta stock solo al cobrar', async ({
    page,
}) => {
    test.setTimeout(180000);
    const jsErrors: string[] = [];
    page.on('pageerror', (error) => jsErrors.push(error.message));
    await login(page, access.accounts.admin);
    const stamp = String(Date.now());
    const products = [
        {
            sku: `SCAN-A-${stamp}`,
            barcode: `00${stamp}1`,
            name: `Escaneo prueba A ${stamp}`,
            price_minor: 1250,
            quantity: 6,
            id: 0,
        },
        {
            sku: `SCAN-B-${stamp}`,
            barcode: `00${stamp}2`,
            name: `Escaneo prueba B ${stamp}`,
            price_minor: 725,
            quantity: 5,
            id: 0,
        },
    ];
    for (const product of products) {
        await post(page, `/gestion/${slug}/productos`, {
            sku: product.sku,
            barcode: product.barcode,
            name: product.name,
            price_minor: product.price_minor,
            published: true,
        });
        const response = await page.request.get(
            `/gestion/${slug}/buscar-productos?code=${product.barcode}`,
        );
        const rows = await response.json();
        expect(rows).toHaveLength(1);
        product.id = rows[0].id;
        await post(page, `/gestion/${slug}/operacion`, {
            action: 'receipt',
            key: crypto.randomUUID(),
            warehouse_id: access.fixtures.warehouse_id,
            product_id: product.id,
            quantity: product.quantity,
            unit_cost_minor: 300,
            supplier: 'Proveedor sintético escaneo',
            reference: product.sku,
        });
    }
    await post(page, '/logout', {});
    await login(page, access.accounts.cashier);
    await page.goto(posUrl);
    let before = await state(page);
    let cash = before.data.cashSessions.find(
        (row) =>
            !row.closed_at &&
            Number(row.warehouse_id) === access.fixtures.warehouse_id,
    );
    if (!cash) {
        await post(page, `/gestion/${slug}/operacion`, {
            action: 'open_cash',
            key: crypto.randomUUID(),
            warehouse_id: access.fixtures.warehouse_id,
            opening_minor: 0,
        });
        await page.reload();
        before = await state(page);
        cash = before.data.cashSessions.find(
            (row) =>
                !row.closed_at &&
                Number(row.warehouse_id) === access.fixtures.warehouse_id,
        );
    }
    expect(cash).toBeTruthy();
    const stock = (
        snapshot: Awaited<ReturnType<typeof state>>,
        product: (typeof products)[number],
    ) =>
        snapshot.data.stock.find(
            (row) =>
                Number(row.product_id) === product.id &&
                Number(row.warehouse_id) === access.fixtures.warehouse_id,
        )!;
    const search = page.getByPlaceholder('Nombre, SKU o código de barras');
    const cart = page.getByRole('list', { name: 'Productos de la venta' });
    const confirm = page.getByRole('button', {
        name: 'Confirmar venta',
        exact: true,
    });
    const scan = async (value: string) => {
        await search.fill(value);
        await search.press('Enter');
    };
    // El selector manual de cantidad no cambia la regla de una unidad por lectura.
    await page.getByLabel('Cantidad', { exact: true }).fill('5');
    let release!: () => void;
    const held = new Promise<void>((resolve) => {
        release = resolve;
    });
    let first = true;
    await page.route('**/buscar-productos?code=*', async (route) => {
        if (first) {
            first = false;
            await held;
        }
        await route.continue();
    });
    await scan(products[0].barcode);
    await scan(products[1].barcode);
    await scan(products[0].barcode);
    await expect(search).toBeEmpty();
    await expect(confirm).toBeDisabled();
    await expect(
        page.getByText('Procesando 3 lectura(s)…', { exact: true }),
    ).toBeVisible();
    release();
    await expect(cart).toContainText(`2 × ${products[0].name}`);
    await expect(cart).toContainText(`1 × ${products[1].name}`);
    await scan(products[0].barcode);
    await scan(products[1].sku);
    await expect(cart).toContainText(`3 × ${products[0].name}`);
    await expect(cart).toContainText(`2 × ${products[1].name}`);
    await expect(page.getByText(/Subtotal/)).toContainText('52.00');
    await expect(search).toBeFocused();
    await scan(products[0].barcode.slice(0, -1));
    await expect(page.getByRole('alert')).toContainText('Código no encontrado');
    await expect(page.getByText(/Subtotal/)).toContainText('52.00');
    const afterScans = await state(page);
    for (const product of products)
        expect(stock(afterScans, product).physical).toBe(product.quantity);
    const form = page.locator('form').filter({
        has: page.getByRole('heading', {
            name: 'Cobrar o registrar crédito',
        }),
    });
    await form
        .getByRole('combobox', { name: 'Almacén', exact: true })
        .selectOption(String(access.fixtures.warehouse_id));
    await form
        .getByRole('combobox', { name: 'Mi caja abierta', exact: true })
        .selectOption(String(cash!.id));
    await form
        .getByLabel('Nombre', { exact: true })
        .fill('Cliente sintético escaneo');
    await form.getByLabel('Teléfono', { exact: true }).fill('000000000');
    await form
        .getByLabel('Efectivo aplicado S/', { exact: true })
        .fill('52.00');
    await form
        .getByLabel('Efectivo recibido S/', { exact: true })
        .fill('60.00');
    await expect(confirm).toBeEnabled();
    await page.screenshot({
        path: '../.runtime/escaneo-pos/caja-antes-del-cobro.png',
        fullPage: true,
    });
    const request = page.waitForRequest(
        (req) =>
            req.method() === 'POST' &&
            req.url().endsWith('/operacion') &&
            req.postDataJSON()?.action === 'pos_sale',
    );
    await confirm.click();
    const sale = (await request).postDataJSON() as Record<string, unknown>;
    await expect(page.getByRole('status')).toContainText('Operación guardada');
    await expect(cart.getByRole('listitem')).toHaveCount(0);
    const paid = await state(page);
    expect(stock(paid, products[0]).physical).toBe(3);
    expect(stock(paid, products[1]).physical).toBe(3);
    expect(
        paid.data.cashSessions.find((row) => row.id === cash!.id)!
            .expected_minor,
    ).toBe(Number(cash!.expected_minor) + 5200);
    // Reintentar el mismo cobro no descuenta otras unidades ni duplica el ingreso.
    await post(page, `/gestion/${slug}/operacion`, sale);
    const retried = await state(page);
    expect(stock(retried, products[0]).physical).toBe(3);
    expect(stock(retried, products[1]).physical).toBe(3);
    expect(
        retried.data.cashSessions.find((row) => row.id === cash!.id)!
            .expected_minor,
    ).toBe(Number(cash!.expected_minor) + 5200);
    await page.reload();
    for (let index = 0; index < 4; index++) await scan(products[0].barcode);
    await expect(cart).toContainText(`4 × ${products[0].name}`);
    await expect(page.getByText(/Subtotal/)).toContainText('50.00');
    await form
        .getByRole('combobox', { name: 'Almacén', exact: true })
        .selectOption(String(access.fixtures.warehouse_id));
    await form
        .getByRole('combobox', { name: 'Mi caja abierta', exact: true })
        .selectOption(String(cash!.id));
    await form
        .getByLabel('Nombre', { exact: true })
        .fill('Stock insuficiente sintético');
    await form.getByLabel('Teléfono', { exact: true }).fill('000000000');
    await form
        .getByLabel('Efectivo aplicado S/', { exact: true })
        .fill('50.00');
    await confirm.click();
    await expect(
        page.getByText(
            'Existencias insuficientes o comprometidas en otra operación.',
            { exact: false },
        ),
    ).toBeVisible();
    const rejected = await state(page);
    expect(stock(rejected, products[0]).physical).toBe(3);
    expect(
        rejected.data.cashSessions.find((row) => row.id === cash!.id)!
            .expected_minor,
    ).toBe(Number(cash!.expected_minor) + 5200);
    expect(jsErrors).toEqual([]);
});
