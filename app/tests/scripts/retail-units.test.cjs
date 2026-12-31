const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');
const ts = require('typescript');
const code = ts.transpileModule(
    fs.readFileSync(
        path.resolve(__dirname, '../../resources/js/lib/units.ts'),
        'utf8',
    ),
    {
        compilerOptions: {
            module: ts.ModuleKind.CommonJS,
            target: ts.ScriptTarget.ES2022,
        },
    },
).outputText;
const sandbox = { exports: {} };
vm.runInNewContext(code, sandbox, { filename: 'retail-units.js' });
const { baseQuantity, lineAmount, quantity } = sandbox.exports;
const kg = { measure_unit: 'kg', measure_scale: 1000 };
void test('cantidades fraccionadas se convierten exactamente a gramos y mililitros', () => {
    assert.equal(baseQuantity('2.350', kg), 2350);
    assert.equal(baseQuantity('0,125', kg), 125);
    assert.equal(baseQuantity('1.5', { measure_scale: 1000 }), 1500);
    assert.equal(quantity(2350, kg), '2.350');
    assert.equal(quantity(-125, kg), '-0.125');
    assert.equal(baseQuantity('12', { measure_scale: 1 }), 12);
    for (const value of ['2.3500', 'NaN', '-1', '1e3', '1000001'])
        assert.throws(() => baseQuantity(value, kg));
    assert.throws(() => baseQuantity('1.5', { measure_scale: 1 }));
});
void test('precio por kg y redondeo al centimo coinciden con caja', () => {
    assert.equal(lineAmount(980, 2350, kg), 2303);
    assert.equal(lineAmount(850, 1250, kg), 1063);
    assert.equal(lineAmount(1, 500, kg), 1);
    assert.equal(lineAmount(350, 2, { measure_scale: 1 }), 700);
    assert.equal(
        lineAmount(980, 2350, kg) + lineAmount(350, 2, { measure_scale: 1 }),
        3003,
    );
});
void test('los limites de venta se rechazan sin perder precision intermedia', () => {
    assert.equal(lineAmount(999999999, 1000, kg), 999999999);
    assert.throws(() => lineAmount(999999999, 1000000000, kg));
    assert.throws(() => lineAmount(999999999, 2, { measure_scale: 1 }));
});
