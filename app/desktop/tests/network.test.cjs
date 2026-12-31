const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const {
    connection,
    allowed,
    trusted,
    assertStatus,
} = require('../network/runtime.cjs');
void test('las cajas solo conectan al origen HTTPS exacto y una identidad de instalación', () => {
    const file = path.join(os.tmpdir(), `sas-connection-${process.pid}.json`);
    const value = {
        url: 'https://127.0.0.1:18443',
        instance: '11111111-2222-3333-4444-555555555555',
        terminal: 2,
        caSha256: 'a'.repeat(64),
        demo: true,
    };
    try {
        fs.writeFileSync(file, JSON.stringify(value));
        const cfg = connection(file);
        assert.equal(allowed('https://127.0.0.1:18443/dashboard', cfg), true);
        for (const url of [
            'http://127.0.0.1:18443/',
            'https://127.0.0.1:8443/',
            'https://127.0.0.1.evil.test:18443/',
            'https://user:pass@127.0.0.1:18443/',
            'file:///C:/empresa',
        ])
            assert.equal(allowed(url, cfg), false);
        assert.doesNotThrow(() =>
            assertStatus(
                {
                    ready: true,
                    instance: value.instance,
                    demo: true,
                    terminals: 3,
                },
                cfg,
            ),
        );
        for (const patch of [
            { ready: false },
            { instance: 'other' },
            { demo: false },
            { terminals: 4 },
        ])
            assert.throws(() =>
                assertStatus(
                    {
                        ready: true,
                        instance: value.instance,
                        demo: true,
                        terminals: 3,
                        ...patch,
                    },
                    cfg,
                ),
            );
        assert.equal(
            trusted({ hostname: 'otro-equipo', certificate: {} }, cfg),
            false,
        );
        assert.equal(
            trusted(
                { hostname: '127.0.0.1', certificate: { data: 'invalid' } },
                cfg,
            ),
            false,
        );
        for (const patch of [
            { terminal: 0 },
            { terminal: 4 },
            { url: 'http://127.0.0.1:18443' },
            { caSha256: '' },
        ]) {
            fs.writeFileSync(file, JSON.stringify({ ...value, ...patch }));
            assert.throws(() => connection(file));
        }
    } finally {
        fs.unlinkSync(file);
    }
});
