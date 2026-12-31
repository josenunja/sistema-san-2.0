import { test, expect, type Page } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { createHmac } from 'node:crypto';

type Account = { email: string; password: string; totp?: string };
const access = JSON.parse(
    readFileSync(
        process.env.E2E_ACCESS_FILE || '../.runtime/demo-access.json',
        'utf8',
    ),
) as {
    accounts: Record<string, Account>;
    companies: { moda: { slug: string }; calzado: { slug: string } };
    fixtures: {
        warehouse_id: number;
        product_id: number;
        buyer_history: string[];
    };
};
if (!access.accounts.cashier || !access.fixtures?.buyer_history)
    throw new Error(
        'Recrear la aceptación con testing:demo para probar todos los perfiles.',
    );
const slug = access.companies.moda.slug;
const pageErrors = new WeakMap<Page, string[]>();
test.beforeEach(({ page }) => {
    const errors: string[] = [];
    pageErrors.set(page, errors);
    page.on('pageerror', (error) => errors.push(error.message));
});
test.afterEach(({ page }) => {
    expect(pageErrors.get(page)).toEqual([]);
});

function totp(secret: string): string {
    let bits = '';
    for (const char of secret.toUpperCase().replace(/=+$/, ''))
        bits += 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'
            .indexOf(char)
            .toString(2)
            .padStart(5, '0');
    const key = Buffer.from(
        (bits.match(/.{8}/g) || []).map((byte) => Number.parseInt(byte, 2)),
    );
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30000)));
    const digest = createHmac('sha1', key).update(counter).digest();
    return (
        (digest.readUInt32BE(digest[digest.length - 1] & 15) & 0x7fffffff) %
        1000000
    )
        .toString()
        .padStart(6, '0');
}

async function confirmPassword(page: Page, account: Account) {
    if (page.url().includes('confirm-password')) {
        await page.locator('input[type="password"]').fill(account.password);
        await page.getByRole('button', { name: /Confirmar/ }).click();
        await expect(page).not.toHaveURL(/confirm-password/);
    }
}

async function login(page: Page, role: string) {
    const account = access.accounts[role];
    await page.goto('/login');
    await page.locator('#email').fill(account.email);
    await page.locator('#password').fill(account.password);
    await page.locator('[data-test="login-button"]').click();
    if (account.totp) {
        await expect(page).toHaveURL(/two-factor-challenge/);
        await page.waitForTimeout(31000 - (Date.now() % 30000));
        await page
            .locator('input[autocomplete="one-time-code"]')
            .fill(totp(account.totp));
        await page
            .getByRole('button', { name: 'Continuar', exact: true })
            .click();
    }
    await expect(page).not.toHaveURL(/\/(login|two-factor-challenge)$/);
    await confirmPassword(page, account);
}

async function data(page: Page, url: string) {
    const response = await page.request.get(url, {
        headers: { Accept: 'text/html' },
    });
    expect(response.status()).toBe(200);
    return page.evaluate(
        (html) => {
            const document = new DOMParser().parseFromString(html, 'text/html');
            const element = document.querySelector('[data-page]');
            const payload =
                element?.tagName === 'SCRIPT'
                    ? element.textContent
                    : element?.getAttribute('data-page');
            if (!payload)
                throw new Error(
                    'No se encontró la página Inertia de aceptación.',
                );
            return JSON.parse(payload).props;
        },
        await response.text(),
    );
}

test('administrador general: empresa e invitación sin acceso comercial automático', async ({
    page,
}) => {
    test.setTimeout(120000);
    await login(page, 'superadmin');
    await expect(page).toHaveURL(/plataforma/);
    await expect(
        page.getByRole('heading', { name: 'Empresas y planes' }),
    ).toBeVisible();
    const form = page.locator('form').filter({
        has: page.getByRole('heading', {
            name: 'Crear empresa y dar acceso',
        }),
    });
    const suffix = String(Date.now());
    const name = `000000 Aceptación de empresa ${suffix}`;
    await form.getByLabel('Nombre', { exact: true }).fill(name);
    await form
        .getByLabel('Identificador', { exact: true })
        .fill(`role-business-${suffix}`);
    await form
        .getByLabel('Correo del propietario')
        .fill(`owner-${suffix}@example.test`);
    await form.getByRole('checkbox').uncheck();
    await form
        .getByRole('button', { name: 'Crear y enviar invitación' })
        .click();
    await expect(page.getByRole('status')).toBeVisible();
    await expect(
        page.getByRole('heading', { name, exact: true }),
    ).toBeVisible();
    expect((await page.request.get(`/gestion/${slug}`)).status()).toBe(403);
    await page.goto(`/tienda/${slug}`);
    await expect(
        page.getByRole('region', { name: 'Administración de esta tienda' }),
    ).not.toBeVisible();
});

test('propietario: todas las entradas del menú y vista móvil', async ({
    page,
}) => {
    test.setTimeout(120000);
    await login(page, 'admin');
    for (const section of [
        'resumen',
        'inventario',
        'compras',
        'pedidos',
        'pos',
        'caja',
        'clientes',
        'promociones',
        'configuracion',
        'auditoria',
    ]) {
        const response = await page.goto(
            `/gestion/${slug}/operacion/${section}`,
        );
        expect(response?.status()).toBe(200);
        await confirmPassword(page, access.accounts.admin);
        await expect(page.locator('body')).not.toContainText(
            'Internal Server Error',
        );
    }
    for (const url of [
        `/gestion/${slug}`,
        `/gestion/${slug}/configurar`,
        `/gestion/${slug}/offline`,
    ]) {
        expect((await page.goto(url))?.status()).toBe(200);
    }
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto(`/gestion/${slug}/operacion/pos`);
    expect(
        await page.evaluate(
            () => document.documentElement.scrollWidth <= window.innerWidth + 1,
        ),
    ).toBeTruthy();
});

test('cajero: cliente presencial, apertura, venta con vuelto y arqueo propio', async ({
    page,
}) => {
    test.setTimeout(120000);
    await login(page, 'cashier');
    await expect(page).toHaveURL(new RegExp(`/gestion/${slug}/operacion/pos$`));
    await expect(
        page.getByText('Pago mixto verificado (opcional)', { exact: true }),
    ).not.toBeVisible();
    expect(
        (await page.request.get(`/gestion/${slug}/configurar`)).status(),
    ).toBe(403);
    await page.goto(`/gestion/${slug}/operacion/caja`);
    await page
        .getByRole('button', { name: 'Abrir mi caja', exact: true })
        .click();
    let form = page.locator('form').filter({
        has: page.getByRole('heading', {
            name: 'Abrir mi caja',
            exact: true,
        }),
    });
    await form
        .getByRole('combobox', { name: 'Almacén', exact: true })
        .selectOption(String(access.fixtures.warehouse_id));
    await form.getByLabel('Fondo inicial S/').fill('100.00');
    await form.getByRole('button', { name: /Guardar/ }).click();
    await expect(page.getByRole('status')).toContainText('Operación guardada');
    await page.goto(`/gestion/${slug}/operacion/clientes`);
    await page
        .getByRole('button', { name: 'Nuevo cliente', exact: true })
        .click();
    form = page.locator('form').filter({
        has: page.getByRole('heading', {
            name: 'Nuevo cliente',
            exact: true,
        }),
    });
    const name = `Presencial navegador ${Date.now()}`;
    await form.getByLabel('Nombre', { exact: true }).fill(name);
    await form.getByLabel('Teléfono', { exact: true }).fill('000000010');
    await form.getByRole('button', { name: /Guardar/ }).click();
    await expect(page.getByRole('status')).toContainText('Operación guardada');
    await page.goto(`/gestion/${slug}/operacion/pos`);
    await page
        .getByRole('combobox', { name: 'Producto', exact: true })
        .selectOption(String(access.fixtures.product_id));
    await page.getByLabel('Cantidad', { exact: true }).fill('2');
    await page.getByRole('button', { name: 'Añadir', exact: true }).click();
    form = page.locator('form').filter({
        has: page.getByRole('heading', {
            name: 'Cobrar o registrar crédito',
        }),
    });
    await form
        .getByRole('combobox', { name: 'Almacén', exact: true })
        .selectOption(String(access.fixtures.warehouse_id));
    await form
        .getByRole('combobox', { name: 'Mi caja abierta', exact: true })
        .selectOption({ index: 1 });
    await form
        .getByRole('combobox', { name: 'Cliente para crédito' })
        .selectOption({ label: name });
    await form
        .getByLabel('Efectivo aplicado S/', { exact: true })
        .fill('70.00');
    await form
        .getByLabel('Efectivo recibido S/', { exact: true })
        .fill('100.00');
    await form
        .getByRole('button', { name: 'Confirmar venta', exact: true })
        .click();
    await expect(page.getByRole('status')).toContainText('Operación guardada');
    await page.getByRole('link', { name: 'Ver última operación' }).click();
    await expect(page).toHaveURL(/\/pedido\/[a-f0-9-]+$/);
    const detail = await data(page, page.url());
    expect(detail.order.change_minor).toBe(3000);
    expect(detail.order.delivery_status).toBe('delivered');
    expect(detail.order.channel).toBe('pos');
    await expect(
        page.getByRole('heading', { name: 'Recibir devolución' }),
    ).not.toBeVisible();
    await page.goto(`/gestion/${slug}/operacion/caja`);
    await page
        .getByRole('button', { name: 'Cerrar y arquear', exact: true })
        .click();
    form = page.locator('form').filter({
        has: page.getByRole('heading', {
            name: 'Cerrar y arquear',
            exact: true,
        }),
    });
    await form.getByLabel('Efectivo contado S/').fill('170.00');
    await form.getByRole('button', { name: /Guardar/ }).click();
    await expect(page.getByRole('status')).toContainText('Operación guardada');
    const cash = await data(page, `/gestion/${slug}/operacion/caja`);
    expect(cash.data.cashSessions[0].closed_at).not.toBeNull();
    expect(cash.data.cashSessions[0].expected_minor).toBe(17000);
    expect(cash.data.cashSessions[0].counted_minor).toBe(17000);
});

test('almacén: recepción autorizada y aislamiento de caja y almacenes', async ({
    page,
}) => {
    test.setTimeout(120000);
    await login(page, 'warehouse');
    await expect(page).toHaveURL(/operacion\/inventario$/);
    expect(
        (await page.request.get(`/gestion/${slug}/operacion/caja`)).status(),
    ).toBe(403);
    const before = await data(page, `/gestion/${slug}/operacion/inventario`);
    const position = before.data.stock.find(
        (row: { product_id: number }) =>
            row.product_id === access.fixtures.product_id,
    );
    await page
        .getByRole('button', {
            name: /Recibir mercadería|Recepción de mercadería|Registrar recepción/,
        })
        .click();
    const form = page.locator('form').filter({
        has: page.getByRole('heading', {
            name: 'Recibir mercadería',
            exact: true,
        }),
    });
    await form
        .getByRole('combobox', { name: 'Producto / variante', exact: true })
        .selectOption(String(access.fixtures.product_id));
    await form.getByLabel('Unidades', { exact: true }).fill('5');
    await form.getByLabel(/Costo unitario/).fill('18.00');
    await form
        .getByLabel('Proveedor', { exact: true })
        .fill('Proveedor sintético');
    await form
        .getByLabel('Documento o referencia', { exact: true })
        .fill(`ROLE-RECEIPT-${Date.now()}`);
    await form.getByRole('button', { name: /Guardar/ }).click();
    await expect(page.getByRole('status')).toContainText('Operación guardada');
    const after = await data(page, `/gestion/${slug}/operacion/inventario`);
    expect(after.warehouses).toHaveLength(1);
    expect(
        after.data.stock.find(
            (row: { product_id: number }) =>
                row.product_id === access.fixtures.product_id,
        ).physical,
    ).toBe(Number(position.physical) + 5);
});

test('catálogo: alta de producto y ausencia de permisos de caja y diseño', async ({
    page,
}) => {
    test.setTimeout(120000);
    await login(page, 'catalog');
    await expect(page).toHaveURL(new RegExp(`/gestion/${slug}$`));
    expect(
        (await page.request.get(`/gestion/${slug}/configurar`)).status(),
    ).toBe(403);
    expect(
        (await page.request.get(`/gestion/${slug}/operacion/pos`)).status(),
    ).toBe(403);
    const name = `Catálogo navegador ${Date.now()}`;
    await page.getByLabel('Nombre del producto', { exact: false }).fill(name);
    await page
        .locator('#product-form')
        .getByLabel(/Precio/)
        .first()
        .fill('18.90');
    await page
        .getByRole('button', { name: 'Guardar producto', exact: true })
        .click();
    await expect(
        page.getByRole('heading', { name, exact: true }),
    ).toBeVisible();
});

test('comprador: acceso directo a su cuenta y permisos independientes del personal', async ({
    page,
}) => {
    await login(page, 'buyer');
    await expect(page).toHaveURL(/\/mi-cuenta$/);
    await expect(
        page.getByRole('link', { name: 'Mis pedidos', exact: true }).first(),
    ).toBeVisible();
    expect((await page.request.get(`/gestion/${slug}`)).status()).toBe(403);
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/mi-cuenta$/);
});

test('comprador: historial completo con segunda página y contraste en modo oscuro', async ({
    page,
}) => {
    await login(page, 'buyer');
    await page.emulateMedia({ colorScheme: 'dark' });
    await page.goto(`/tienda/${slug}/cuenta`);
    await expect(page.locator('a[href*="/cuenta/pedido/"]')).toHaveCount(20);
    const pagination = page.getByRole('navigation', {
        name: 'Paginación de mis pedidos',
    });
    await expect(pagination).toBeVisible();
    await pagination
        .getByRole('link', { name: 'Siguiente', exact: true })
        .click();
    await expect(page).toHaveURL(/page=2/);
    await expect(page.locator('a[href*="/cuenta/pedido/"]')).toHaveCount(6);
    await page.setViewportSize({ width: 390, height: 844 });
    expect(
        await page.evaluate(
            () => document.documentElement.scrollWidth <= window.innerWidth + 1,
        ),
    ).toBeTruthy();
    const contrast = await page
        .getByRole('heading', { name: 'Tu cuenta en esta tienda' })
        .evaluate((el) => {
            const canvas = document.createElement('canvas');
            canvas.width = canvas.height = 1;
            const drawing = canvas.getContext('2d', {
                willReadFrequently: true,
            });
            if (!drawing)
                throw new Error(
                    'Canvas no disponible para comprobar contraste.',
                );
            const rgb = (value: string) => {
                drawing.clearRect(0, 0, 1, 1);
                drawing.fillStyle = value;
                drawing.fillRect(0, 0, 1, 1);
                return Array.from(drawing.getImageData(0, 0, 1, 1).data);
            };
            const luminance = (c: number[]) =>
                c
                    .slice(0, 3)
                    .map((v) => v / 255)
                    .map((v) =>
                        v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4,
                    )
                    .reduce(
                        (sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i],
                        0,
                    );
            let parent: Element | null = el;
            let background = [255, 255, 255];
            while (parent) {
                const color = rgb(getComputedStyle(parent).backgroundColor);
                if (color.length < 4 || color[3] !== 0) {
                    background = color;
                    break;
                }
                parent = parent.parentElement;
            }
            const a = luminance(rgb(getComputedStyle(el).color));
            const b = luminance(background);
            return (Math.max(a, b) + 0.05) / (Math.min(a, b) + 0.05);
        });
    expect(contrast).toBeGreaterThanOrEqual(4.5);
});

test('cliente online: registro, pedido y pago pendiente revisado por propietario', async ({
    page,
    browser,
}) => {
    test.setTimeout(150000);
    const account = access.accounts.registerBuyer;
    await page.goto(`/tienda/${slug}/cuenta`);
    await page
        .getByLabel('Nombre', { exact: true })
        .fill('Comprador online sintético');
    await page.getByLabel('Correo', { exact: true }).fill(account.email);
    await page.getByLabel('Contraseña', { exact: true }).fill(account.password);
    await page
        .getByLabel('Repetir contraseña', { exact: true })
        .fill(account.password);
    await page.getByLabel('Teléfono', { exact: true }).fill('000000020');
    await page
        .getByRole('checkbox', {
            name: 'Quiero guardar mi perfil en esta empresa.',
        })
        .check();
    await page
        .getByRole('button', { name: 'Crear cuenta', exact: true })
        .click();
    await expect(page.getByRole('status')).toContainText(
        'Cuenta de comprador creada',
    );
    await page.goto('/mis-pedidos');
    await expect(page).toHaveURL(/email\/verify/);
    await page.goto(`/tienda/${slug}`);
    await page
        .getByRole('button', { name: /Añadir al carrito/ })
        .first()
        .click();
    await page
        .getByRole('button', { name: /Calcular total|Aplicar cupón/ })
        .click();
    await page
        .getByLabel('Tu nombre', { exact: true })
        .fill('Comprador online sintético');
    await page.getByLabel('Teléfono', { exact: true }).fill('000000020');
    await page
        .getByLabel('Atención desde')
        .selectOption(String(access.fixtures.warehouse_id));
    await page
        .getByRole('button', { name: 'Actualizar total', exact: true })
        .click();
    await page
        .getByRole('button', { name: 'Confirmar pedido', exact: true })
        .click();
    await expect(page).toHaveURL(/\/seguimiento$/);
    const order = (await data(page, page.url())).order;
    expect(order.status).toBe('reserved');
    expect(order.channel).toBe('web');
    const payment = page.locator('form').filter({
        has: page.getByRole('button', {
            name: 'Enviar a revisión',
            exact: true,
        }),
    });
    await payment
        .getByLabel(/Importe/)
        .fill((order.total_minor / 100).toFixed(2));
    await payment.getByLabel(/Referencia/).fill(`TEST-ONLY-${Date.now()}`);
    await payment
        .getByRole('button', { name: 'Enviar a revisión', exact: true })
        .click();
    await expect(
        page.getByText('Pendiente', { exact: true }).first(),
    ).toBeVisible();
    const ownerContext = await browser.newContext({
        baseURL: process.env.E2E_BASE_URL || 'http://localhost:8002',
    });
    try {
        const owner = await ownerContext.newPage();
        await login(owner, 'admin');
        await owner.goto(`/gestion/${slug}/pedido/${order.id}`);
        await owner
            .getByRole('button', {
                name: 'Verificar pago recibido',
                exact: true,
            })
            .click();
        await owner
            .getByRole('button', {
                name: 'Confirmar venta pagada',
                exact: true,
            })
            .click();
        for (const label of [
            'Pasar a En preparación',
            'Pasar a Listo',
            'Pasar a Entregado',
        ]) {
            await owner
                .getByRole('button', { name: label, exact: true })
                .click();
        }
        await page.reload();
        expect((await data(page, page.url())).order.delivery_status).toBe(
            'delivered',
        );
        await expect(
            page.getByRole('region', { name: 'Administración de esta tienda' }),
        ).not.toBeVisible();
    } finally {
        await ownerContext.close();
    }
});
