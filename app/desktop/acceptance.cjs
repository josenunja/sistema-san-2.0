const { _electron, expect } = require('../node_modules/@playwright/test');
const { createHmac, randomUUID } = require('node:crypto');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const { ORIGIN } = require('./runtime.cjs');
const root = path.resolve(__dirname, '../..');
const evidence = path.join(root, '.runtime/desktop-demo');
const access = JSON.parse(
    fs.readFileSync(path.join(root, '.runtime/demo-roles-8102.json'), 'utf8'),
);
const slug = access.companies.moda.slug;
const base = `/gestion/${slug}`;
let electronApp;
let page;

function otp(secret) {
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

async function post(url, body, accepted = [200, 204]) {
    const status = await page.evaluate(
        async ({ url, body }) => {
            const token = decodeURIComponent(
                document.cookie
                    .split('; ')
                    .find((item) => item.startsWith('XSRF-TOKEN='))
                    ?.slice(11) || '',
            );
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-XSRF-TOKEN': token,
                },
                body: JSON.stringify(body),
            });
            return response.status;
        },
        { url, body },
    );
    assert.ok(
        accepted.includes(status),
        `${body.action || url}: HTTP ${status}`,
    );
}

async function props(section = 'pos') {
    return page.evaluate(async (url) => {
        const response = await fetch(url);
        if (!response.ok) throw new Error(`GET failed: ${response.status}`);
        const doc = new DOMParser().parseFromString(
            await response.text(),
            'text/html',
        );
        const el = doc.querySelector('[data-page]');
        return JSON.parse(
            el.tagName === 'SCRIPT'
                ? el.textContent
                : el.getAttribute('data-page'),
        ).props;
    }, `${base}/operacion/${section}`);
}

async function operationForm(label) {
    await page.getByRole('button', { name: label, exact: true }).click();
    const form = page.locator('form').filter({
        has: page.getByRole('heading', { name: label, exact: true }),
    });
    await expect(form).toBeVisible();
    return form;
}
async function save(form) {
    await form.getByRole('button', { name: 'Guardar', exact: true }).click();
    await expect(form).not.toBeVisible({ timeout: 15000 });
}
async function tab(label) {
    await page
        .getByRole('navigation', { name: 'Secciones de inventario' })
        .getByRole('button', { name: label, exact: true })
        .click();
}
async function go(section) {
    await page.goto(`${ORIGIN}${base}/operacion/${section}`);
}

async function run() {
    const executable = JSON.parse(
        fs.readFileSync(path.join(evidence, 'package-result.json'), 'utf8'),
    ).executable;
    const childEnv = { ...process.env };
    delete childEnv.ELECTRON_RUN_AS_NODE;
    electronApp = await _electron.launch({
        executablePath: executable,
        env: childEnv,
        timeout: 60000,
    });
    page = await electronApp.firstWindow({ timeout: 60000 });
    page.setDefaultTimeout(15000);
    await page.waitForLoadState('domcontentloaded');
    const jsErrors = [];
    page.on('pageerror', (error) => jsErrors.push(error.message));
    const native = await electronApp.evaluate(({ app, BrowserWindow }) => {
        const preferences =
            BrowserWindow.getAllWindows()[0].webContents.getLastWebPreferences();
        return {
            executable: app.getPath('exe'),
            electron: process.versions.electron,
            nodeIntegration: preferences.nodeIntegration,
            contextIsolation: preferences.contextIsolation,
            sandbox: preferences.sandbox,
        };
    });
    assert.ok(native.executable.endsWith('SAS SAN Demo.exe'));
    assert.equal(native.nodeIntegration, false);
    assert.equal(native.contextIsolation, true);
    assert.equal(native.sandbox, true);
    assert.equal(await page.evaluate(() => typeof window.require), 'undefined');
    await page.goto(`${ORIGIN}/login`);
    if (!page.url().endsWith('/login')) {
        await post('/logout', {});
        await page.goto(`${ORIGIN}/login`);
    }
    await page.locator('#email').fill(access.accounts.admin.email);
    await page.locator('#password').fill(access.accounts.admin.password);
    await page.locator('[data-test="login-button"]').click();
    await expect(page).toHaveURL(/two-factor-challenge/);
    await page.waitForTimeout(31000 - (Date.now() % 30000));
    await page
        .locator('input[autocomplete="one-time-code"]')
        .fill(otp(access.accounts.admin.totp));
    await page.getByRole('button', { name: 'Continuar', exact: true }).click();
    await expect(page).not.toHaveURL(/two-factor-challenge|\/login$/);
    await go('inventario');
    await expect(
        page.getByText('ESCRITORIO · DEMOSTRACIÓN', { exact: true }),
    ).toBeVisible();
    const warehouses = [];
    for (const name of ['Depósito Demo Escritorio', 'Tienda Demo Escritorio']) {
        let warehouse = (await props('inventario')).warehouses.find(
            (row) => row.name === name,
        );
        if (!warehouse) {
            await tab('Almacenes');
            const form = await operationForm('Crear almacén');
            await form.getByLabel('Nombre', { exact: true }).fill(name);
            await form
                .getByLabel('Sucursal', { exact: true })
                .fill('Local ficticio');
            await save(form);
            warehouse = (await props('inventario')).warehouses.find(
                (row) => row.name === name,
            );
        }
        assert.ok(warehouse, 'El almacén debe existir en la demostración');
        warehouses.push(warehouse);
    }
    const [depot, store] = warehouses;
    await tab('Almacenes');
    await page.screenshot({
        path: path.join(evidence, 'almacenes.png'),
        fullPage: true,
    });
    const stamp = String(Date.now());
    const product = {
        sku: `DESKTOP-${stamp}`,
        barcode: `00${stamp}8`,
        name: `Prueba escritorio ${stamp}`,
        price_minor: 1250,
        published: true,
    };
    await post(`${base}/productos`, product);
    const found = await page.evaluate(
        async (url) => (await fetch(url)).json(),
        `${base}/buscar-productos?code=${product.barcode}`,
    );
    assert.equal(found.length, 1);
    product.id = found[0].id;
    await go('inventario');
    await tab('Recepción de mercadería');
    const receipt = await operationForm('Recibir mercadería');
    await receipt
        .getByRole('combobox', { name: 'Almacén', exact: true })
        .selectOption(String(depot.id));
    await receipt
        .getByRole('combobox', { name: 'Producto / variante', exact: true })
        .selectOption(String(product.id));
    await receipt.getByLabel('Unidades', { exact: true }).fill('100');
    await receipt.getByLabel('Costo unitario S/', { exact: true }).fill('7.00');
    await receipt
        .getByLabel('Proveedor', { exact: true })
        .fill('Proveedor ficticio');
    await receipt
        .getByLabel('Documento o referencia', { exact: true })
        .fill(product.sku);
    await save(receipt);
    const position = (snapshot, warehouse) =>
        snapshot.data.stock.find(
            (row) =>
                Number(row.product_id) === product.id &&
                Number(row.warehouse_id) === warehouse.id,
        );
    assert.equal(Number(position(await props(), depot).physical), 100);
    await tab('Traslados a tienda');
    const transfer = await operationForm('Enviar traslado');
    await transfer
        .getByRole('combobox', { name: 'Origen', exact: true })
        .selectOption(String(depot.id));
    await transfer
        .getByRole('combobox', { name: 'Destino', exact: true })
        .selectOption(String(store.id));
    await transfer
        .getByRole('combobox', { name: 'Producto / variante', exact: true })
        .selectOption(String(product.id));
    await transfer.getByLabel('Unidades', { exact: true }).fill('20');
    await save(transfer);
    const transit = await props('inventario');
    const transferRow = transit.data.transferHistory.find(
        (row) => Number(row.product_id) === product.id,
    );
    assert.equal(Number(transferRow.quantity), 20);
    assert.equal(Number(transferRow.received), 0);
    assert.equal(Number(position(await props(), depot).physical), 80);
    assert.equal(Number(position(await props(), store)?.physical || 0), 0);
    await page.screenshot({
        path: path.join(evidence, 'traslado-en-transito.png'),
        fullPage: true,
    });
    // Partial receipt and duplicate/over-receipt protection use the real server and real PostgreSQL.
    await post(`${base}/operacion`, {
        action: 'receive_transfer',
        key: randomUUID(),
        transfer_id: transferRow.id,
        quantity: 8,
        damaged: 0,
    });
    assert.equal(Number(position(await props(), store).physical), 8);
    await post(
        `${base}/operacion`,
        {
            action: 'receive_transfer',
            key: randomUUID(),
            transfer_id: transferRow.id,
            quantity: 13,
            damaged: 0,
        },
        [422],
    );
    assert.equal(Number(position(await props(), store).physical), 8);
    await go('inventario');
    await tab('Traslados a tienda');
    const receiving = await operationForm('Recibir traslado');
    await receiving
        .getByRole('combobox', { name: 'Traslado', exact: true })
        .selectOption(String(transferRow.id));
    await receiving.getByLabel('Unidades', { exact: true }).fill('12');
    await save(receiving);
    assert.equal(Number(position(await props(), store).physical), 20);
    await expect(
        page
            .getByRole('table', { name: 'Traslados de mercadería' })
            .getByRole('row')
            .filter({ hasText: product.name }),
    ).toContainText('Recibido');
    await go('caja');
    let cash = (await props()).data.cashSessions.find(
        (row) => !row.closed_at && Number(row.warehouse_id) === store.id,
    );
    if (!cash) {
        await post(`${base}/operacion`, {
            action: 'open_cash',
            key: randomUUID(),
            warehouse_id: store.id,
            opening_minor: 0,
        });
        cash = (await props()).data.cashSessions.find(
            (row) => !row.closed_at && Number(row.warehouse_id) === store.id,
        );
    }
    assert.ok(cash, 'Caja propia abierta en tienda');
    const cashBefore = Number(cash.expected_minor);
    await go('pos');
    const checkout = page.locator('form').filter({
        has: page.getByRole('heading', {
            name: 'Cobrar o registrar crédito',
        }),
    });
    await checkout
        .getByRole('combobox', { name: 'Mi caja abierta', exact: true })
        .selectOption(String(cash.id));
    await expect(
        checkout.getByRole('combobox', { name: 'Almacén', exact: true }),
    ).toHaveValue(String(store.id));
    await expect(
        checkout.getByRole('combobox', { name: 'Almacén', exact: true }),
    ).toBeDisabled();
    const scan = page.getByPlaceholder('Nombre, SKU o código de barras');
    for (let index = 0; index < 3; index++) {
        await scan.fill(product.barcode);
        await scan.press('Enter');
    }
    await expect(
        page.getByRole('list', { name: 'Productos de la venta' }),
    ).toContainText(`3 × ${product.name}`);
    await expect(page.getByText(/Subtotal/)).toContainText('37.50');
    assert.equal(Number(position(await props(), store).physical), 20);
    await checkout
        .getByLabel('Nombre', { exact: true })
        .fill('Cliente ficticio escritorio');
    await checkout.getByLabel('Teléfono', { exact: true }).fill('000000000');
    await checkout
        .getByLabel('Efectivo aplicado S/', { exact: true })
        .fill('37.50');
    await checkout
        .getByLabel('Efectivo recibido S/', { exact: true })
        .fill('40.00');
    await page.screenshot({
        path: path.join(evidence, 'venta-antes-de-cobrar.png'),
        fullPage: true,
    });
    const saleRequest = page.waitForRequest(
        (request) =>
            request.method() === 'POST' &&
            request.url().endsWith('/operacion') &&
            request.postDataJSON()?.action === 'pos_sale',
    );
    await checkout
        .getByRole('button', { name: 'Confirmar venta', exact: true })
        .click();
    const payload = (await saleRequest).postDataJSON();
    await expect(
        page
            .getByRole('list', { name: 'Productos de la venta' })
            .getByRole('listitem'),
    ).toHaveCount(0);
    const paid = await props();
    assert.equal(Number(position(paid, depot).physical), 80);
    assert.equal(Number(position(paid, store).physical), 17);
    assert.equal(
        Number(
            paid.data.cashSessions.find((row) => row.id === cash.id)
                .expected_minor,
        ),
        cashBefore + 3750,
    );
    await post(`${base}/operacion`, payload);
    const retried = await props();
    assert.equal(Number(position(retried, store).physical), 17);
    assert.equal(
        Number(
            retried.data.cashSessions.find((row) => row.id === cash.id)
                .expected_minor,
        ),
        cashBefore + 3750,
    );
    await page.getByRole('link', { name: 'Ver última operación' }).click();
    await expect(page.getByText(/2.50/).first()).toBeVisible();
    await page.screenshot({
        path: path.join(evidence, 'venta-cobrada.png'),
        fullPage: true,
    });
    const pdf = await electronApp.evaluate(async ({ BrowserWindow }) => {
        const buffer =
            await BrowserWindow.getAllWindows()[0].webContents.printToPDF({
                printBackground: true,
                preferCSSPageSize: true,
            });
        return buffer.toString('base64');
    });
    const ticket = Buffer.from(pdf, 'base64');
    assert.equal(ticket.subarray(0, 4).toString(), '%PDF');
    fs.writeFileSync(path.join(evidence, 'ticket-interno.pdf'), ticket);
    // A new attempt for 18 units must fail when the store only has 17, even though the depot has 80.
    await go('pos');
    await checkout
        .getByRole('combobox', { name: 'Mi caja abierta', exact: true })
        .selectOption(String(cash.id));
    for (let index = 0; index < 18; index++) {
        await scan.fill(product.barcode);
        await scan.press('Enter');
    }
    await expect(
        page.getByRole('list', { name: 'Productos de la venta' }),
    ).toContainText(`18 × ${product.name}`);
    await checkout
        .getByLabel('Nombre', { exact: true })
        .fill('Rechazo ficticio sin stock');
    await checkout.getByLabel('Teléfono', { exact: true }).fill('000000000');
    await checkout
        .getByLabel('Efectivo aplicado S/', { exact: true })
        .fill('225.00');
    await checkout
        .getByRole('button', { name: 'Confirmar venta', exact: true })
        .click();
    await expect(page.getByRole('alert')).toContainText(
        'Existencias insuficientes',
    );
    const rejected = await props();
    assert.equal(Number(position(rejected, depot).physical), 80);
    assert.equal(Number(position(rejected, store).physical), 17);
    assert.equal(
        Number(
            rejected.data.cashSessions.find((row) => row.id === cash.id)
                .expected_minor,
        ),
        cashBefore + 3750,
    );
    await go('caja');
    const closing = await operationForm('Cerrar y arquear');
    await closing
        .getByRole('combobox', { name: 'Caja', exact: true })
        .selectOption(String(cash.id));
    await closing
        .getByLabel('Efectivo contado S/', { exact: true })
        .fill(((cashBefore + 3750) / 100).toFixed(2));
    await save(closing);
    assert.ok(
        (await props()).data.cashSessions.find((row) => row.id === cash.id)
            .closed_at,
    );
    await go('inventario');
    await tab('Kardex');
    await expect(
        page.getByText(product.name, { exact: false }).first(),
    ).toBeVisible();
    await page.screenshot({
        path: path.join(evidence, 'kardex.png'),
        fullPage: true,
    });
    assert.deepEqual(jsErrors, []);
    const blocked = await page.evaluate(async () => {
        try {
            await fetch('http://127.0.0.1:8000/');
            return false;
        } catch {
            return true;
        }
    });
    assert.equal(blocked, true);
    fs.writeFileSync(
        path.join(evidence, 'acceptance-result.json'),
        JSON.stringify(
            {
                native,
                database: 'sas_san_test',
                product,
                depot,
                store,
                transfer_id: transferRow.id,
                cash_id: cash.id,
                depot_stock: 80,
                store_stock: 17,
                total_stock: 97,
                total_minor: 3750,
                change_minor: 250,
                duplicate_charge: false,
                cash_closed: true,
                jsErrors,
            },
            null,
            2,
        ),
    );
    console.log(
        'PASS escritorio Windows: almacenes, ingreso 100, traslado 20, recepción parcial/total, sobre-recepción rechazada, 3 escaneos, cobro S/37.50, vuelto S/2.50, stock 80+17, reintento sin duplicar y cierre de caja.',
    );
}
run()
    .catch(async (error) => {
        if (page)
            await page
                .screenshot({
                    path: path.join(evidence, 'acceptance-failure.png'),
                    fullPage: true,
                })
                .catch(() => {});
        console.error(error.stack);
        process.exitCode = 1;
    })
    .finally(async () => {
        if (electronApp) await electronApp.close();
    });
