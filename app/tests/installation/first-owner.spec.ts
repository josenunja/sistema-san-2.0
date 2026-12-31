import { test, expect } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { createHmac } from 'node:crypto';

const owner = JSON.parse(
    readFileSync(process.env.E2E_FRESH_ACCESS_FILE!, 'utf8'),
) as {
    name: string;
    email: string;
    password: string;
    business: string;
    slug: string;
};

function code(secret: string) {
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

test('entrega vacía: nuevo titular crea su cuenta, empresa y MFA sin usuarios heredados', async ({
    page,
}) => {
    test.setTimeout(150000);
    const errors: string[] = [];
    page.on('pageerror', (error) => errors.push(error.message));
    await page.goto('/');
    await expect(page).toHaveURL(/\/instalacion$/);
    await expect(
        page.getByLabel('Correo electrónico', { exact: true }),
    ).toHaveValue('');
    await expect(
        page.getByLabel('Nombre del negocio', { exact: true }),
    ).toHaveValue('');
    await page.getByLabel('Nombre completo', { exact: true }).fill(owner.name);
    await page
        .getByLabel('Correo electrónico', { exact: true })
        .fill(owner.email);
    await page.getByPlaceholder('Mínimo 12 caracteres').fill(owner.password);
    await page.getByPlaceholder('Repite tu contraseña').fill(owner.password);
    await page
        .getByLabel('Nombre del negocio', { exact: true })
        .fill(owner.business);
    await page
        .getByLabel('Dirección corta de la tienda', { exact: true })
        .fill(owner.slug);
    await page.getByRole('checkbox').check();
    await page
        .getByRole('button', { name: 'Crear mi cuenta y empresa', exact: true })
        .click();
    await expect(page).toHaveURL(/\/login$/);
    await page.locator('#email').fill(owner.email);
    await page.locator('#password').fill(owner.password);
    await page.locator('[data-test="login-button"]').click();
    await expect(page).toHaveURL(/settings\/security|user\/confirm-password/);
    if (page.url().includes('confirm-password')) {
        await page.locator('#password').fill(owner.password);
        await page.locator('[data-test="confirm-password-button"]').click();
    }
    await expect(page).toHaveURL(/settings\/security/);
    await page
        .getByRole('button', {
            name: 'Activar verificación en dos pasos',
            exact: true,
        })
        .click();
    const dialog = page.getByRole('dialog');
    const manualKey = dialog.locator('input[readonly]');
    await expect(manualKey).toHaveValue(/^[A-Z2-7]+$/);
    const secret = await manualKey.inputValue();
    await dialog
        .getByRole('button', { name: 'Continuar', exact: true })
        .click();
    await dialog.locator('input:not([type="hidden"])').fill(code(secret));
    await dialog
        .getByRole('button', { name: 'Confirmar', exact: true })
        .click();
    await expect(dialog).not.toBeVisible();
    const access = page.getByRole('region', { name: 'Acceso a tu tienda' });
    await expect(
        access.getByText(owner.business, { exact: true }),
    ).toBeVisible();
    await access
        .getByRole('link', { name: 'Entrar a mi negocio', exact: true })
        .click();
    await expect(page).toHaveURL(
        new RegExp(`/gestion/${owner.slug}/operacion/resumen$`),
    );
    expect(
        (await page.request.get('/instalacion', { maxRedirects: 0 })).status(),
    ).toBe(404);
    await page.goto(`/tienda/${owner.slug}`);
    await expect(page.locator('body')).toContainText(owner.business);
    expect(errors).toEqual([]);
});
