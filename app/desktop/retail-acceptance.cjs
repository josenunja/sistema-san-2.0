const { _electron, expect } = require('../node_modules/@playwright/test');
const { createHmac, randomUUID } = require('node:crypto');
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const { ORIGIN } = require('./runtime.cjs');
const root = path.resolve(__dirname, '../..');
const evidenceName = process.env.SAS_RETAIL_EVIDENCE_NAME || 'retail-completo';
assert.match(evidenceName, /^[a-z0-9-]+$/);
const evidence = path.join(root, '.runtime', evidenceName);
fs.mkdirSync(evidence, { recursive: true });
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
    const executable = path.join(
        root,
        'output/escritorio-demo/SAS SAN Demo-win32-x64/SAS SAN Demo.exe',
    );
    const env = { ...process.env };
    delete env.ELECTRON_RUN_AS_NODE;
    electronApp = await _electron.launch({
        executablePath: executable,
        env,
        timeout: 60000,
    });
    page = await electronApp.firstWindow({ timeout: 60000 });
    page.setDefaultTimeout(15000);
    await page.waitForURL((url) => url.origin === ORIGIN, { timeout: 60000 });
    await page.waitForLoadState('networkidle');
    const jsErrors = [];
    page.on('pageerror', (error) => jsErrors.push(error.message));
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
    const initial = await props('inventario');
    assert.equal(initial.retailOnly, true);
    assert.equal(initial.demoReceipts, true);
    await expect(
        page.getByRole('link', { name: /Ver mi tienda|Tienda pública/ }),
    ).toHaveCount(0);
    const blocked = await page.evaluate(async (slug) => {
        const paths = [
            `/tienda/${slug}`,
            `/gestion/${slug}/configurar`,
            '/registro',
        ];
        return Promise.all(paths.map(async (p) => (await fetch(p)).status));
    }, slug);
    assert.deepEqual(blocked, [404, 404, 404]);
    assert.equal(
        await page.evaluate(() =>
            window.sasDesktop.saveReceiptPdf().then(
                () => false,
                () => true,
            ),
        ),
        true,
    );
    const depot = initial.warehouses.find(
        (w) => w.name === 'Depósito Demo Escritorio',
    );
    const store = initial.warehouses.find(
        (w) => w.name === 'Tienda Demo Escritorio',
    );
    assert.ok(depot && store);
    await post(
        '/user/confirm-password',
        { password: access.accounts.admin.password },
        [200, 201, 204],
    );
    await go('configuracion');
    const configuration = page.locator('form').filter({
        has: page.getByRole('button', {
            name: 'Guardar configuración',
            exact: true,
        }),
    });
    await configuration
        .getByLabel('Razón social o nombre comercial', { exact: true })
        .fill('Minimarket SAS · Demostración');
    await configuration
        .getByLabel('Dirección', { exact: true })
        .fill('Local ficticio de demostración');
    await configuration
        .getByLabel('Mensaje al pie del comprobante', { exact: true })
        .fill('Gracias por probar SAS SAN · SIN VALIDEZ FISCAL');
    await configuration
        .getByRole('button', { name: 'Guardar configuración', exact: true })
        .click();
    await expect(page.getByRole('status')).toContainText('Operación guardada');
    assert.equal(
        (await props('configuracion')).tenant.name,
        'Minimarket SAS · Demostración',
    );
    const stamp = String(Date.now());
    const products = [
        {
            name: `Pollo fresco DEMO ${stamp}`,
            sku: `POLLO-${stamp}`,
            barcode: `00${stamp}1`,
            unit: 'kg',
            price: '9.80',
            minimum: '1.000',
            category: 'Carnes',
            presentation: 'Granel',
        },
        {
            name: `Abarrote DEMO ${stamp}`,
            sku: `ABAR-${stamp}`,
            barcode: `00${stamp}2`,
            unit: 'un',
            price: '3.50',
            minimum: '2',
            category: 'Abarrotes',
            presentation: 'Unidad',
        },
    ];
    await page.goto(`${ORIGIN}${base}`);
    for (const p of products) {
        await page
            .getByRole('button', { name: 'Nuevo producto', exact: true })
            .click();
        const form = page.locator('form').filter({
            has: page.getByRole('heading', {
                name: 'Registrar producto',
                exact: true,
            }),
        });
        await form
            .getByLabel('Nombre del producto', { exact: true })
            .fill(p.name);
        await form
            .getByLabel('Código de barras', { exact: true })
            .fill(p.barcode);
        await form.getByLabel('SKU interno', { exact: true }).fill(p.sku);
        await form.getByLabel('Categoría', { exact: true }).fill(p.category);
        await form.getByLabel('Unidad de venta').selectOption(p.unit);
        await form
            .getByLabel('Presentación', { exact: true })
            .fill(p.presentation);
        await form
            .getByLabel(`Precio por ${p.unit} S/`, { exact: true })
            .fill(p.price);
        await form
            .getByLabel(`Stock mínimo (${p.unit})`, { exact: true })
            .fill(p.minimum);
        await form
            .getByRole('button', { name: 'Guardar producto', exact: true })
            .click();
        await expect(form).not.toBeVisible();
        const found = await page.evaluate(
            async (url) => (await fetch(url)).json(),
            `${base}/buscar-productos?code=${p.barcode}`,
        );
        assert.equal(found.length, 1);
        p.id = Number(found[0].id);
        assert.equal(found[0].measure_unit, p.unit);
    }
    const [chicken, unit] = products;
    await page.screenshot({
        path: path.join(evidence, 'productos.png'),
        fullPage: true,
    });
    const expires = new Date(Date.now() + 7 * 86400000)
        .toISOString()
        .slice(0, 10);
    for (const p of products) {
        await go('inventario');
        await tab('Recepción de mercadería');
        const f = await operationForm('Recibir mercadería');
        await f
            .getByRole('combobox', { name: 'Almacén', exact: true })
            .selectOption(String(depot.id));
        await f
            .getByRole('combobox', { name: 'Producto / variante', exact: true })
            .selectOption(String(p.id));
        await f
            .getByLabel(p.unit === 'kg' ? 'Unidades (kg)' : 'Unidades', {
                exact: true,
            })
            .fill(p.unit === 'kg' ? '5.500' : '12');
        await f
            .getByLabel('Costo unitario S/', { exact: true })
            .fill(p.unit === 'kg' ? '6.00' : '2.00');
        await f.getByLabel('Proveedor', { exact: true }).fill('Proveedor DEMO');
        await f
            .getByLabel('Documento o referencia', { exact: true })
            .fill(p.sku);
        await f
            .getByLabel('Lote del proveedor', { exact: true })
            .fill(`LOTE-${p.sku}`);
        await f
            .getByLabel('Fecha de vencimiento', { exact: true })
            .fill(expires);
        await save(f);
        await tab('Traslados a tienda');
        const t = await operationForm('Enviar traslado');
        await t
            .getByRole('combobox', { name: 'Origen', exact: true })
            .selectOption(String(depot.id));
        await t
            .getByRole('combobox', { name: 'Destino', exact: true })
            .selectOption(String(store.id));
        await t
            .getByRole('combobox', { name: 'Producto / variante', exact: true })
            .selectOption(String(p.id));
        await t
            .getByLabel(p.unit === 'kg' ? 'Unidades (kg)' : 'Unidades', {
                exact: true,
            })
            .fill(p.unit === 'kg' ? '4.000' : '6');
        await save(t);
        const transfer = (await props('inventario')).data.transferHistory.find(
            (t) => Number(t.product_id) === p.id,
        );
        assert.ok(transfer);
        await post(`${base}/operacion`, {
            action: 'receive_transfer',
            key: randomUUID(),
            transfer_id: transfer.id,
            quantity: p.unit === 'kg' ? 1500 : 2,
            damaged: 0,
        });
        await post(`${base}/operacion`, {
            action: 'receive_transfer',
            key: randomUUID(),
            transfer_id: transfer.id,
            quantity: p.unit === 'kg' ? 2500 : 4,
            damaged: 0,
        });
    }
    const stock = async (p, w) => {
        const snapshot = await props('pos');
        const row = snapshot.data.stock.find(
            (r) =>
                Number(r.product_id) === p.id &&
                Number(r.warehouse_id) === w.id,
        );
        assert.ok(row, 'Producto visible en inventario paginado');
        return Number(row.physical);
    };
    assert.equal(await stock(chicken, depot), 1500);
    assert.equal(await stock(chicken, store), 4000);
    await go('inventario');
    await tab('Lotes y vencimientos');
    await expect(page.getByText(`LOTE-${chicken.sku}`).first()).toBeVisible();
    await page.screenshot({
        path: path.join(evidence, 'lotes.png'),
        fullPage: true,
    });
    await go('caja');
    let cash = (await props('caja')).data.cashSessions.find(
        (r) => !r.closed_at && Number(r.warehouse_id) === store.id,
    );
    if (!cash) {
        await post(`${base}/operacion`, {
            action: 'open_cash',
            key: randomUUID(),
            warehouse_id: store.id,
            opening_minor: 0,
        });
        cash = (await props('caja')).data.cashSessions.find(
            (r) => !r.closed_at && Number(r.warehouse_id) === store.id,
        );
    }
    assert.ok(cash);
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
    const scan = page.getByPlaceholder('Nombre, SKU o código de barras');
    await scan.fill('NO-SAS-PRODUCT');
    await scan.press('Enter');
    await expect(
        page.getByRole('alert').filter({ hasText: 'Código no encontrado' }),
    ).toBeVisible();
    await page.route('**/buscar-productos?code=*', async (route) => {
        await new Promise((resolve) => setTimeout(resolve, 750));
        await route.continue();
    });
    // Two fast reader inputs must wait for two weight entries without losing either reading.
    await scan.fill(chicken.barcode);
    await scan.press('Enter');
    await scan.fill(chicken.barcode);
    await scan.press('Enter');
    await expect(page.locator('#weighted-amount')).toBeFocused();
    await page.locator('#weighted-amount').fill('1.000');
    await page.locator('#weighted-amount').press('Enter');
    await expect(page.locator('#weighted-amount')).toHaveCount(0);
    await expect(page.locator('#weighted-amount')).toBeFocused();
    await page.locator('#weighted-amount').fill('1.350');
    await page.locator('#weighted-amount').press('Enter');
    await expect(page.locator('#weighted-amount')).toHaveCount(0);
    await expect(scan).toBeFocused();
    await page.unroute('**/buscar-productos?code=*');
    for (let i = 0; i < 2; i++) {
        await scan.fill(unit.barcode);
        await scan.press('Enter');
    }
    await expect(page.locator('.pos-sale-total')).toContainText('30.03');
    const cart = page.getByRole('list', { name: 'Productos de la venta' });
    await expect(cart).toContainText('2.350 kg');
    await cart
        .getByRole('button', { name: 'Quitar', exact: true })
        .last()
        .click();
    await expect(page.locator('.pos-sale-total')).toContainText('23.03');
    for (let i = 0; i < 2; i++) {
        await scan.fill(unit.barcode);
        await scan.press('Enter');
    }
    assert.equal(await stock(chicken, store), 4000);
    await checkout
        .getByLabel('Nombre', { exact: true })
        .fill('Cliente ficticio minimarket');
    await checkout.getByPlaceholder('8 dígitos').fill('12345678');
    await checkout
        .getByLabel('Efectivo aplicado S/', { exact: true })
        .fill('10.03');
    await checkout
        .getByLabel('Efectivo recibido S/', { exact: true })
        .fill('20.03');
    for (const method of ['yape', 'card']) {
        await checkout
            .getByRole('button', { name: 'Agregar medio de pago', exact: true })
            .click();
        const row = checkout.locator('.retail-payment-row').last();
        await row.getByLabel('Medio de pago').selectOption(method);
        await row
            .getByLabel('Importe digital S/', { exact: true })
            .fill('10.00');
        await row
            .getByLabel('Referencia / operación', { exact: true })
            .fill(`${method}-${stamp}`);
    }
    await checkout
        .getByLabel('Verifiqué todos los pagos en la cuenta o terminal', {
            exact: true,
        })
        .check();
    await page.screenshot({
        path: path.join(evidence, 'venta-peso-pago-mixto.png'),
        fullPage: true,
    });
    const request = page.waitForRequest(
        (r) =>
            r.method() === 'POST' &&
            r.url().endsWith('/operacion') &&
            r.postDataJSON()?.action === 'pos_sale',
    );
    await checkout
        .getByRole('button', { name: 'Confirmar venta', exact: true })
        .click();
    const payload = (await request).postDataJSON();
    await expect(cart.getByRole('listitem')).toHaveCount(0);
    assert.equal(await stock(chicken, store), 1650);
    assert.equal(await stock(unit, store), 4);
    let paid = await props('caja');
    assert.equal(
        Number(
            paid.data.cashSessions.find((r) => r.id === cash.id).expected_minor,
        ),
        cashBefore + 1003,
    );
    await post(`${base}/operacion`, payload);
    assert.equal(await stock(chicken, store), 1650);
    await page.getByRole('link', { name: 'Ver última operación' }).click();
    await expect(page.getByText(/SIN VALIDEZ FISCAL/).first()).toBeVisible();
    await expect(
        page.getByText('DNI: 12345678', { exact: true }).first(),
    ).toBeVisible();
    const orderUrl = page.url();
    const pdfPath = path.join(evidence, 'boleta-demo.pdf');
    await electronApp.evaluate(({ dialog }, p) => {
        dialog.showSaveDialog = async () => ({ canceled: false, filePath: p });
    }, pdfPath);
    await page
        .getByRole('button', { name: 'Guardar comprobante PDF', exact: true })
        .click();
    await expect
        .poll(() => fs.existsSync(pdfPath) && fs.statSync(pdfPath).size > 0)
        .toBeTruthy();
    assert.equal(fs.readFileSync(pdfPath).subarray(0, 4).toString(), '%PDF');
    await page.screenshot({
        path: path.join(evidence, 'boleta-demo.png'),
        fullPage: true,
    });
    await post(
        `${base}/operacion`,
        {
            ...payload,
            key: randomUUID(),
            items: [{ product_id: chicken.id, quantity: 2000 }],
            cash_minor: 1960,
            cash_received_minor: 2000,
            payments: [],
            digital_verified: false,
        },
        [422],
    );
    assert.equal(await stock(chicken, store), 1650);
    await go('reportes');
    const xlsxPath = path.join(evidence, 'SAS-SAN-demo-completo.xlsx');
    await electronApp.evaluate(({ BrowserWindow }, p) => {
        global.retailDownload = { state: 'waiting' };
        BrowserWindow.getAllWindows()[0].webContents.session.once(
            'will-download',
            (_e, item) => {
                item.setSavePath(p);
                item.once('done', (_e, state) => {
                    global.retailDownload = { state };
                });
            },
        );
    }, xlsxPath);
    await page
        .locator('article')
        .filter({
            has: page.getByRole('heading', {
                name: 'Libro completo del negocio',
                exact: true,
            }),
        })
        .getByRole('link', { name: 'Descargar Excel .xlsx', exact: true })
        .click();
    await expect
        .poll(() => electronApp.evaluate(() => global.retailDownload.state), {
            timeout: 30000,
        })
        .toBe('completed');
    assert.ok(fs.statSync(xlsxPath).size > 1000);
    await page.screenshot({
        path: path.join(evidence, 'reportes-excel.png'),
        fullPage: true,
    });
    await post(`${base}/operacion`, {
        action: 'close_cash',
        key: randomUUID(),
        cash_session_id: cash.id,
        counted_minor: cashBefore + 1003,
    });
    await go('caja');
    paid = await props('caja');
    assert.ok(paid.data.cashSessions.find((r) => r.id === cash.id).closed_at);
    await page.screenshot({
        path: path.join(evidence, 'caja-medios-pago.png'),
        fullPage: true,
    });
    assert.deepEqual(jsErrors, []);
    fs.writeFileSync(
        path.join(evidence, 'acceptance-result.json'),
        JSON.stringify(
            {
                database: 'sas_san_test',
                products,
                depot: depot.id,
                store: store.id,
                orderUrl,
                cash_id: cash.id,
                total_minor: 3003,
                change_minor: 1000,
                cash_increment_minor: 1003,
                payments: ['cash', 'yape', 'card'],
                chicken_depot: 1500,
                chicken_store: 1650,
                unit_depot: 6,
                unit_store: 4,
                expired: expires,
                pdf: true,
                xlsx: xlsxPath,
                virtual_routes: blocked,
                replay_no_duplicate: true,
                insufficient_stock_rejected: true,
                cash_closed: true,
                jsErrors,
            },
            null,
            2,
        ),
    );
    console.log(
        'PASS minimarket escritorio: productos UI, kg/un, ingreso, traslado, lotes, escaneo 2.350kg+2un, S/30.03, pago mixto, vuelto, stock, replay, sin stock, boleta PDF, Excel y cierre de caja.',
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
