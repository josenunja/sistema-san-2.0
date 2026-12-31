const assert = require('node:assert/strict');
const { execFileSync, spawnSync } = require('node:child_process');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { test } = require('node:test');

const checker = path.resolve(__dirname, '../../scripts/check-public-files.cjs');

function repository(t, files, tracked = Object.keys(files), deleted = []) {
    const root = fs.mkdtempSync(path.join(os.tmpdir(), 'sas-public-files-'));
    t.after(() => {
        assert.equal(
            path.dirname(path.resolve(root)),
            path.resolve(os.tmpdir()),
        );
        assert.ok(path.basename(root).startsWith('sas-public-files-'));
        fs.rmSync(root, { recursive: true, force: true });
    });
    execFileSync('git', ['init', '--quiet', root]);
    for (const [name, text] of Object.entries(files)) {
        const target = path.join(root, name);
        fs.mkdirSync(path.dirname(target), { recursive: true });
        fs.writeFileSync(target, text);
    }
    if (tracked.length)
        execFileSync('git', ['-C', root, 'add', '--force', '--', ...tracked]);
    for (const file of deleted) fs.unlinkSync(path.join(root, file));
    return spawnSync(process.execPath, [checker], {
        cwd: root,
        encoding: 'utf8',
    });
}

void test('acepta las plantillas en raíz y dentro de app', (t) => {
    const result = repository(t, {
        '.env.example': 'APP_KEY=\n',
        'app/.env.example': 'DB_PASSWORD=\n',
    });
    assert.equal(result.status, 0, result.stderr);
    assert.match(result.stdout, /2 archivos revisados/);
});

void test('rechaza configuraciones privadas y respaldos seguidos por Git', (t) => {
    const result = repository(t, {
        '.env.native': 'APP_KEY=synthetic',
        'app/.env': 'DB_PASSWORD=synthetic',
        'private.ssbk': 'synthetic',
    });
    assert.equal(result.status, 1);
    for (const file of ['.env.native', 'app/.env', 'private.ssbk'])
        assert.ok(result.stderr.includes(file));
});

void test('una plantilla no permite publicar directorios privados', (t) => {
    const result = repository(t, { 'secrets/.env.example': 'synthetic' });
    assert.equal(result.status, 1);
    assert.match(result.stderr, /archivo privado o generado/);
});

void test('incluye fuentes nuevas sin seguimiento y detecta posibles credenciales', (t) => {
    const result = repository(
        t,
        { 'new-source.js': 'ghp_' + 'x'.repeat(36) },
        [],
    );
    assert.equal(result.status, 1);
    assert.match(result.stderr, /new-source.js: posible credencial/);
});

void test('ignora archivos seguidos eliminados del árbol de trabajo', (t) => {
    const result = repository(
        t,
        { 'retired.yml': 'name: retired', 'source.js': 'export {};' },
        ['retired.yml', 'source.js'],
        ['retired.yml'],
    );
    assert.equal(result.status, 0, result.stderr);
    assert.match(result.stdout, /1 archivos revisados/);
});
