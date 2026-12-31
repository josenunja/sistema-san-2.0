const fs = require('node:fs');
const path = require('node:path');

const ORIGIN = 'http://127.0.0.1:8110';

function localEnvironment(text) {
    const values = {};
    for (const line of text.split(/\r?\n/)) {
        const match = line.match(/^([A-Z_][A-Z0-9_]*)=(.*)$/);
        if (match) values[match[1]] = match[2].trim().replace(/^"(.*)"$/, '$1');
    }
    return values;
}

function demoEnvironment(workspace, nonce, inherited = process.env) {
    const local = localEnvironment(
        fs.readFileSync(path.join(workspace, 'app/.env.native'), 'utf8'),
    );
    const storage = path.join(workspace, '.runtime/desktop-demo/storage');
    for (const folder of [
        'framework/cache/data',
        'framework/sessions',
        'framework/views',
        'logs',
    ]) {
        fs.mkdirSync(path.join(storage, folder), { recursive: true });
    }
    // Overrides are applied LAST. No web process may inherit the company's DB_URL or owner role.
    return {
        ...inherited,
        ...local,
        APP_ENV: 'testing',
        APP_DEBUG: 'false',
        APP_URL: ORIGIN,
        APP_CONFIG_CACHE: path.join(storage, 'config-unused.php'),
        APP_ROUTES_CACHE: path.join(storage, 'routes-unused.php'),
        LARAVEL_STORAGE_PATH: storage,
        DB_CONNECTION: 'pgsql',
        DB_HOST: '127.0.0.1',
        DB_PORT: '55432',
        DB_DATABASE: 'sas_san_test',
        DB_USERNAME: 'sas_runtime',
        DB_URL: '',
        DATABASE_URL: '',
        SESSION_DRIVER: 'file',
        SESSION_COOKIE: 'sas_desktop_demo_8110',
        SESSION_DOMAIN: '',
        SESSION_SECURE_COOKIE: 'false',
        CACHE_STORE: 'file',
        CACHE_PREFIX: 'sas_desktop_demo',
        QUEUE_CONNECTION: 'sync',
        MAIL_MAILER: 'array',
        BUSINESS_MODE: 'platform',
        REQUIRE_MFA: 'true',
        BUSINESS_INTERNAL_DOCUMENTS_ONLY: 'true',
        BUSINESS_RETAIL_ONLY: 'true',
        BUSINESS_DEMO_RECEIPTS: 'true',
        PRIVATE_STORAGE_ROOT: path.join(workspace, '.runtime/test-objects'),
        DESKTOP_DEMO: 'true',
        DESKTOP_DEMO_NONCE: nonce,
    };
}

function isLocalUrl(value) {
    try {
        const url = new URL(value);
        return url.origin === ORIGIN && !url.username && !url.password;
    } catch {
        return false;
    }
}

function assertDemoStatus(status, nonce) {
    if (
        status.database !== 'sas_san_test' ||
        status.role !== 'sas_runtime' ||
        status.superuser !== false ||
        status.bypassrls !== false ||
        status.environment !== 'testing' ||
        status.nonce !== nonce
    ) {
        throw new Error(
            'La aplicación rechazó un servicio que no es la demostración aislada.',
        );
    }
}

function demoEntry(workspace) {
    const file = path.join(workspace, '.runtime/demo-roles-8102.json');
    const access = JSON.parse(fs.readFileSync(file, 'utf8'));
    const slug = access.companies?.moda?.slug;
    if (typeof slug !== 'string' || !/^demo-[a-z0-9-]+$/.test(slug)) {
        throw new Error(
            'Falta la empresa ficticia. No se crearon ni reemplazaron cuentas.',
        );
    }
    return `${ORIGIN}/gestion/${slug}/operacion/pos`;
}

function receiptId(value) {
    if (!isLocalUrl(value)) return null;
    return (
        new URL(value).pathname.match(
            /^\/gestion\/[a-z0-9-]+\/pedido\/([a-f0-9-]{36})\/?$/,
        )?.[1] || null
    );
}

module.exports = {
    ORIGIN,
    localEnvironment,
    demoEnvironment,
    isLocalUrl,
    assertDemoStatus,
    demoEntry,
    receiptId,
};
