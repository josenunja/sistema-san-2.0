const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { demoEnvironment } = require('../runtime.cjs');
const { receiptId } = require('../runtime.cjs');
void test('guardar PDF solo admite una venta del origen local de demostracion', () => {
    const id = 'd308d175-85c4-413c-886f-0b734bb26c18';
    assert.equal(
        receiptId(`http://127.0.0.1:8110/gestion/demo-moda/pedido/${id}`),
        id,
    );
    for (const url of [
        `http://127.0.0.1:8000/gestion/demo-moda/pedido/${id}`,
        `https://example.test/gestion/demo-moda/pedido/${id}`,
        'http://127.0.0.1:8110/gestion/demo/operacion/pos',
        'file:///C:/empresa.pdf',
    ])
        assert.equal(receiptId(url), null);
});
const {
    isLocalUrl,
    assertDemoStatus,
    localEnvironment,
} = require('../runtime.cjs');
void test('solo permite el origen exacto de escritorio, sin credenciales ni esquemas externos', () => {
    assert.equal(
        isLocalUrl('http://127.0.0.1:8110/gestion/demo/operacion/pos'),
        true,
    );
    for (const url of [
        'http://localhost:8000',
        'http://127.0.0.1:8000',
        'https://127.0.0.1:8110',
        'http://127.0.0.1:8110.evil.test',
        'file:///C:/secrets',
        'javascript:alert(1)',
        'http://user:pass@127.0.0.1:8110/',
    ])
        assert.equal(isLocalUrl(url), false, url);
});
void test('rechaza empresa, rol propietario, privilegios elevados y otro proceso', () => {
    const safe = {
        database: 'sas_san_test',
        role: 'sas_runtime',
        superuser: false,
        bypassrls: false,
        environment: 'testing',
        nonce: 'owned-server',
    };
    assert.doesNotThrow(() => assertDemoStatus(safe, 'owned-server'));
    for (const patch of [
        { database: 'sas_san' },
        { role: 'sas_owner' },
        { superuser: true },
        { bypassrls: true },
        { environment: 'native' },
        { nonce: 'another-server' },
    ]) {
        assert.throws(() =>
            assertDemoStatus({ ...safe, ...patch }, 'owned-server'),
        );
    }
});
void test('lectura de configuración conserva valores literales sin ejecutar expresiones', () => {
    assert.deepEqual(
        localEnvironment(
            '# comment\nDB_PASSWORD="literal$(secret)`value"\nDB_DATABASE=sas_san\n',
        ),
        { DB_PASSWORD: 'literal$(secret)`value', DB_DATABASE: 'sas_san' },
    );
});
void test('sobrescribe todas las rutas hacia la empresa aunque se hereden del proceso', () => {
    const workspace = path.resolve(
        __dirname,
        '../../../.runtime/desktop-demo/environment-fixture',
    );
    fs.mkdirSync(path.join(workspace, 'app'), { recursive: true });
    fs.writeFileSync(
        path.join(workspace, 'app/.env.native'),
        'APP_ENV=native\nDB_DATABASE=sas_san\nDB_USERNAME=sas_owner\nDB_URL=pgsql://owner/company\nMAIL_MAILER=smtp\n',
    );
    const env = demoEnvironment(workspace, 'private-nonce', {
        DB_URL: 'pgsql://inherited/company',
        DATABASE_URL: 'pgsql://inherited/company',
        APP_ENV: 'production',
    });
    for (const [key, value] of Object.entries({
        APP_ENV: 'testing',
        DB_DATABASE: 'sas_san_test',
        DB_USERNAME: 'sas_runtime',
        DB_HOST: '127.0.0.1',
        DB_URL: '',
        DATABASE_URL: '',
        MAIL_MAILER: 'array',
        SESSION_COOKIE: 'sas_desktop_demo_8110',
        DESKTOP_DEMO: 'true',
    }))
        assert.equal(env[key], value, key);
    assert.ok(env.LARAVEL_STORAGE_PATH.startsWith(workspace));
    assert.equal(env.DESKTOP_DEMO_NONCE, 'private-nonce');
});
