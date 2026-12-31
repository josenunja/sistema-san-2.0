import { defineConfig } from '@playwright/test';
import base from './playwright.config';

if (
    process.env.E2E_FRESH_INSTALL !== '1' ||
    new URL(process.env.E2E_BASE_URL || 'http://localhost').port !== '8103'
) {
    throw new Error(
        'La aceptación inicial requiere el harness de instalación vacía y su puerto 8103.',
    );
}

export default defineConfig(base, {
    testDir: './tests/installation',
    outputDir: '../.runtime/installation-browser-results',
});
