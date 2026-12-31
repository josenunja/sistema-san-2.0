const {
    app,
    BrowserWindow,
    Menu,
    dialog,
    session,
    ipcMain,
} = require('electron');
const { spawn, execFile } = require('node:child_process');
const { promisify } = require('node:util');
const { randomUUID } = require('node:crypto');
const fs = require('node:fs');
const path = require('node:path');
const {
    ORIGIN,
    demoEnvironment,
    isLocalUrl,
    assertDemoStatus,
    demoEntry,
    receiptId,
} = require('./runtime.cjs');
const run = promisify(execFile);
const locationFile = path.join(process.resourcesPath, 'desktop-location.json');
const workspace = app.isPackaged
    ? JSON.parse(fs.readFileSync(locationFile, 'utf8')).workspace
    : path.resolve(__dirname, '../..');
const privateRoot = path.join(workspace, '.runtime/desktop-demo');
fs.mkdirSync(privateRoot, { recursive: true });
app.setPath('userData', path.join(privateRoot, 'profile'));
app.setPath('sessionData', path.join(privateRoot, 'profile'));
app.setAppUserModelId('SAS.SAN.Desktop.Demo');
app.userAgentFallback = `${app.userAgentFallback} SASDesktopDemo/1.0`;
let server;
let win;
let quitAllowed = false;
let entry;
const nonce = randomUUID();
const env = demoEnvironment(workspace, nonce);
const php = path.join(workspace, '.runtime/php/php.exe');
const pg = path.join(workspace, '.runtime/pg18/pgsql/bin');
const log = (message) =>
    fs.appendFileSync(
        path.join(privateRoot, 'desktop.log'),
        `${new Date().toISOString()} ${message}\n`,
    );

async function stopServer() {
    if (!server || server.exitCode !== null) return;
    // Only the direct PHP server owned by this app; PostgreSQL and other web servers stay running.
    server.kill();
    await Promise.race([
        new Promise((resolve) => server.once('exit', resolve)),
        new Promise((resolve) => setTimeout(resolve, 2000)),
    ]);
}

function go(section) {
    const prefix = new URL(entry).pathname.replace(/\/operacion\/pos$/, '');
    win?.loadURL(`${ORIGIN}${prefix}/operacion/${section}`);
}

async function start() {
    entry = demoEntry(workspace);
    try {
        await run(
            path.join(pg, 'pg_isready.exe'),
            ['-h', '127.0.0.1', '-p', '55432'],
            { windowsHide: true },
        );
    } catch {
        await run(
            path.join(pg, 'pg_ctl.exe'),
            [
                '-D',
                path.join(workspace, '.runtime/pgdata'),
                '-l',
                path.join(workspace, '.runtime/postgres.log'),
                '-w',
                'start',
            ],
            { windowsHide: true, timeout: 30000 },
        );
    }
    const verified = await run(
        php,
        [path.join(workspace, 'app/desktop/verify-demo.php')],
        { env, windowsHide: true, timeout: 30000 },
    );
    assertDemoStatus(JSON.parse(verified.stdout), nonce);
    server = spawn(
        php,
        [
            '-S',
            '127.0.0.1:8110',
            path.join(
                workspace,
                'app/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php',
            ),
        ],
        {
            cwd: path.join(workspace, 'app/public'),
            env,
            windowsHide: true,
            stdio: ['ignore', 'ignore', 'pipe'],
        },
    );
    server.stderr.on('data', () => {}); // Requests and private inputs are never copied into the desktop log.
    server.on('error', () => log('No se pudo iniciar PHP.'));
    let ready = false;
    for (let attempt = 0; attempt < 80; attempt++) {
        if (server.exitCode !== null)
            throw new Error(
                'El puerto 8110 está ocupado o PHP no pudo arrancar. No se reutilizó otro servicio.',
            );
        try {
            const response = await fetch(`${ORIGIN}/escritorio/estado`, {
                headers: { 'X-SAS-Desktop-Nonce': nonce },
                signal: AbortSignal.timeout(1500),
                redirect: 'error',
            });
            if (response.ok) {
                assertDemoStatus(await response.json(), nonce);
                ready = true;
                break;
            }
        } catch {
            /* Wait only for our own server and nonce. */
        }
        await new Promise((resolve) => setTimeout(resolve, 250));
    }
    if (!ready)
        throw new Error(
            'No se verificó la base aislada. Revisa el servicio local de demostración.',
        );
    const isolated = session.fromPartition('persist:sas-desktop-demo');
    ipcMain.handle('sas:save-receipt-pdf', async (event) => {
        const url = event.senderFrame?.url || '';
        const id = receiptId(url);
        if (
            !id ||
            event.sender !== win?.webContents ||
            event.senderFrame !== win.webContents.mainFrame
        )
            throw new Error(
                'Abre una venta confirmada para guardar su comprobante.',
            );
        const choice = await dialog.showSaveDialog(win, {
            title: 'Guardar comprobante PDF',
            defaultPath: `Comprobante-${id.slice(0, 8)}.pdf`,
            filters: [{ name: 'Documento PDF', extensions: ['pdf'] }],
        });
        if (choice.canceled || !choice.filePath) return { saved: false };
        if (win.webContents.getURL() !== url)
            throw new Error('La venta cambió. Vuelve a abrir su comprobante.');
        const pdf = await win.webContents.printToPDF({
            printBackground: true,
            preferCSSPageSize: true,
        });
        await fs.promises.writeFile(
            choice.filePath.endsWith('.pdf')
                ? choice.filePath
                : `${choice.filePath}.pdf`,
            pdf,
        );
        return { saved: true };
    });
    isolated.setPermissionRequestHandler((_contents, _permission, callback) =>
        callback(false),
    );
    isolated.setPermissionCheckHandler(() => false);
    isolated.webRequest.onBeforeRequest((details, callback) => {
        callback({
            cancel:
                !isLocalUrl(details.url) && !/^(data|blob):/.test(details.url),
        });
    });
    win = new BrowserWindow({
        width: 1440,
        height: 960,
        minWidth: 1000,
        minHeight: 700,
        show: false,
        title: 'SAS SAN Escritorio · DEMOSTRACIÓN',
        icon: path.join(__dirname, 'icon.ico'),
        backgroundColor: '#f1f5f5',
        webPreferences: {
            preload: path.join(__dirname, 'preload.cjs'),
            session: isolated,
            nodeIntegration: false,
            contextIsolation: true,
            sandbox: true,
            webSecurity: true,
            devTools: !app.isPackaged,
        },
    });
    win.webContents.setWindowOpenHandler(() => ({ action: 'deny' }));
    for (const event of ['will-navigate', 'will-redirect']) {
        win.webContents.on(event, (e, url) => {
            if (!isLocalUrl(url)) e.preventDefault();
        });
    }
    win.on('page-title-updated', (e) => e.preventDefault());
    Menu.setApplicationMenu(
        Menu.buildFromTemplate([
            {
                label: 'Operación',
                submenu: [
                    {
                        label: 'Ventas / POS',
                        accelerator: 'F6',
                        click: () => go('pos'),
                    },
                    {
                        label: 'Inventario y almacenes',
                        accelerator: 'F7',
                        click: () => go('inventario'),
                    },
                    {
                        label: 'Caja y turnos',
                        accelerator: 'F9',
                        click: () => go('caja'),
                    },
                    { type: 'separator' },
                    { role: 'quit', label: 'Salir' },
                ],
            },
            {
                label: 'Edición',
                submenu: [
                    { role: 'undo', label: 'Deshacer' },
                    { role: 'cut', label: 'Cortar' },
                    { role: 'copy', label: 'Copiar' },
                    { role: 'paste', label: 'Pegar' },
                    { role: 'selectAll', label: 'Seleccionar todo' },
                ],
            },
            {
                label: 'Vista',
                submenu: [
                    { role: 'reload', label: 'Actualizar pantalla' },
                    { role: 'resetZoom', label: 'Tamaño normal' },
                    { role: 'zoomIn', label: 'Ampliar' },
                    { role: 'zoomOut', label: 'Reducir' },
                    { role: 'togglefullscreen', label: 'Pantalla completa' },
                ],
            },
            {
                label: 'Ayuda',
                submenu: [
                    {
                        label: 'Acerca de la demostración',
                        click: () =>
                            dialog.showMessageBox(win, {
                                title: 'SAS SAN Escritorio',
                                message: 'Demostración con datos ficticios',
                                detail: 'Base sas_san_test. No se conecta a la empresa real. Documentos internos; SUNAT no está activada. Esta aplicación local utiliza el entorno portátil de esta instalación.',
                            }),
                    },
                ],
            },
        ]),
    );
    win.once('ready-to-show', () => win.show());
    await win.loadURL(entry);
    log('Aplicación iniciada: sas_san_test, sas_runtime, sin BYPASSRLS.');
}

if (!app.requestSingleInstanceLock()) app.quit();
else {
    app.on('second-instance', () => {
        if (win) {
            if (win.isMinimized()) win.restore();
            win.show();
            win.focus();
        }
    });
    app.whenReady()
        .then(start)
        .catch(async () => {
            log(
                'Arranque rechazado. Verificar PostgreSQL, entorno portátil y puerto 8110.',
            );
            await dialog.showMessageBox({
                type: 'error',
                title: 'Demostración no iniciada',
                message: 'No se pudo iniciar la demostración de forma segura.',
                detail: 'No se modificaron datos de la empresa. Comprueba que exista el entorno portátil y la demostración, y que el puerto 8110 esté libre.',
            });
            app.quit();
        });
    app.on('window-all-closed', () => app.quit());
    app.on('before-quit', (e) => {
        if (quitAllowed) return;
        e.preventDefault();
        void stopServer().finally(() => {
            quitAllowed = true;
            app.quit();
        });
    });
}
