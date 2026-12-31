const {
    app,
    BrowserWindow,
    session,
    dialog,
    Menu,
    ipcMain,
} = require('electron');
const path = require('node:path');
const fs = require('node:fs/promises');
const { connection, allowed, trusted, assertStatus } = require('./runtime.cjs');
const root = path.resolve(process.resourcesPath, '../..');
const fileArgument = process.argv.find((v) =>
    v.startsWith('--sas-connection='),
);
const config = connection(
    fileArgument
        ? fileArgument.slice('--sas-connection='.length)
        : path.join(root, 'connection.json'),
);
const profile = path.join(root, 'profiles', `caja-${config.terminal}`);
require('node:fs').mkdirSync(profile, { recursive: true });
app.setPath('userData', profile);
app.setPath('sessionData', profile);
app.setName(`SAS SAN Caja ${config.terminal}`);
if (!app.requestSingleInstanceLock()) app.quit();
else
    app.whenReady()
        .then(async () => {
            const isolated = session.fromPartition(
                `persist:sas-${config.instance}-${config.terminal}`,
            );
            isolated.setCertificateVerifyProc((request, callback) =>
                callback(trusted(request, config) ? 0 : -2),
            );
            isolated.setPermissionRequestHandler(
                (_contents, _permission, callback) => callback(false),
            );
            isolated.setPermissionCheckHandler(() => false);
            isolated.webRequest.onBeforeRequest((details, callback) =>
                callback({
                    cancel:
                        !allowed(details.url, config) &&
                        !/^(data|blob):/.test(details.url),
                }),
            );
            isolated.webRequest.onBeforeSendHeaders((details, callback) =>
                callback({
                    requestHeaders: {
                        ...details.requestHeaders,
                        'X-SAS-Terminal': String(config.terminal),
                        ...(config.setupToken
                            ? { 'X-SAS-Setup-Token': config.setupToken }
                            : {}),
                    },
                }),
            );
            let status;
            for (let attempt = 0; attempt < 15; attempt++) {
                try {
                    const response = await isolated.fetch(
                        `${config.origin}/escritorio/instalacion`,
                        {
                            redirect: 'error',
                            signal: AbortSignal.timeout(1500),
                        },
                    );
                    if (response.ok) {
                        status = await response.json();
                        break;
                    }
                } catch {
                    /* Allow central startup or a short planned backup pause. */
                }
                await new Promise((resolve) => setTimeout(resolve, 1000));
            }
            if (!status)
                throw new Error(
                    'El servidor central no está disponible. Inícialo antes de abrir caja.',
                );
            assertStatus(status, config);
            const win = new BrowserWindow({
                width: 1440,
                height: 960,
                minWidth: 1000,
                minHeight: 700,
                show: false,
                title: `SAS SAN · Caja ${config.terminal}${config.demo ? ' · DEMOSTRACIÓN' : ''}`,
                icon: path.join(__dirname, 'icon.ico'),
                webPreferences: {
                    session: isolated,
                    preload: path.join(__dirname, 'preload.cjs'),
                    nodeIntegration: false,
                    contextIsolation: true,
                    sandbox: true,
                    webSecurity: true,
                    devTools: !app.isPackaged,
                },
            });
            win.webContents.setWindowOpenHandler(() => ({ action: 'deny' }));
            for (const event of ['will-navigate', 'will-redirect'])
                win.webContents.on(event, (e, url) => {
                    if (!allowed(url, config)) e.preventDefault();
                });
            win.on('page-title-updated', (e) => e.preventDefault());
            ipcMain.handle('sas:save-receipt-pdf', async (event) => {
                const url = event.senderFrame?.url || '';
                if (
                    event.sender !== win.webContents ||
                    event.senderFrame !== win.webContents.mainFrame ||
                    !allowed(url, config) ||
                    !/^\/gestion\/[a-z0-9-]+\/pedido\/[a-f0-9-]{36}\/?$/.test(
                        new URL(url).pathname,
                    )
                )
                    throw new Error('Abre un comprobante autorizado.');
                const choice = await dialog.showSaveDialog(win, {
                    defaultPath: 'Comprobante.pdf',
                    filters: [{ name: 'PDF', extensions: ['pdf'] }],
                });
                if (choice.canceled || !choice.filePath)
                    return { saved: false };
                if (win.webContents.getURL() !== url)
                    throw new Error('El comprobante cambió.');
                await fs.writeFile(
                    choice.filePath.endsWith('.pdf')
                        ? choice.filePath
                        : `${choice.filePath}.pdf`,
                    await win.webContents.printToPDF({
                        printBackground: true,
                        preferCSSPageSize: true,
                    }),
                );
                return { saved: true };
            });
            Menu.setApplicationMenu(
                Menu.buildFromTemplate([
                    {
                        label: `Caja ${config.terminal}`,
                        submenu: [
                            {
                                label: 'Inicio',
                                click: () =>
                                    win.loadURL(`${config.origin}/dashboard`),
                            },
                            { role: 'reload', label: 'Actualizar' },
                            { type: 'separator' },
                            { role: 'quit', label: 'Salir de este puesto' },
                        ],
                    },
                    {
                        label: 'Edición',
                        submenu: [
                            { role: 'copy', label: 'Copiar' },
                            { role: 'paste', label: 'Pegar' },
                            { role: 'selectAll', label: 'Seleccionar todo' },
                        ],
                    },
                ]),
            );
            win.once('ready-to-show', () => win.show());
            await win.loadURL(
                `${config.origin}${status.setupRequired ? '/instalacion' : '/dashboard'}`,
            );
        })
        .catch((error) => {
            if (process.env.SAS_ACCEPTANCE === '1') {
                console.error(error.message);
                app.exit(1);
                return;
            }
            dialog.showErrorBox('SAS SAN · Conexión central', error.message);
            app.quit();
        });
app.on('window-all-closed', () => app.quit());
