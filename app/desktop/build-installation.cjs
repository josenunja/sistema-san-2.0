const fs = require('node:fs');
const path = require('node:path');
const { createHash } = require('node:crypto');
const { spawnSync } = require('node:child_process');
const root = path.resolve(__dirname, '../..');
const revision = process.argv[2] || '2.0.0';
if (!/^[a-zA-Z0-9.-]+$/.test(revision))
    throw new Error('Versión de compilación no válida.');
const stage = path.join(root, `output/instalador-${revision}/componentes`);
const output = path.dirname(stage);
function copy(from, to) {
    fs.cpSync(path.join(root, from), path.join(stage, to), {
        recursive: true,
        filter: (file) =>
            !/(^|[\\/])(?:\.git|auth\.json|\.env(?:\.native)?|php\.ini|php\.ini-development|php\.ini-production|\.phpunit\.cache|\.phpunit\.result\.cache)([\\/]|$)/.test(
                file,
            ),
    });
}
function sha(file) {
    return createHash('sha256').update(fs.readFileSync(file)).digest('hex');
}
async function main() {
    if (fs.existsSync(stage))
        throw new Error(
            'La entrega ya existe; use una versión nueva o retire manualmente la compilación fallida.',
        );
    fs.mkdirSync(stage, { recursive: true });
    for (const dir of [
        'app',
        'bootstrap',
        'config',
        'database/migrations',
        'public',
        'resources/views',
        'routes',
        'vendor',
    ]) {
        if (dir === 'bootstrap') {
            fs.mkdirSync(path.join(stage, 'app/bootstrap/cache'), {
                recursive: true,
            });
            for (const file of ['app.php', 'providers.php'])
                copy(`app/bootstrap/${file}`, `app/bootstrap/${file}`);
        } else copy(`app/${dir}`, `app/${dir}`);
    }
    for (const file of [
        'artisan',
        'composer.json',
        'composer.lock',
        '.env.example',
    ])
        copy(`app/${file}`, `app/${file}`);
    for (const file of [
        'armar-entorno-portatil.ps1',
        'respaldo-cliente.ps1',
        'restaurar-cliente.ps1',
        'scripts/entrega-comun.ps1',
        'app/tools/backup-crypt.php',
    ])
        copy(file, file);
    copy('.runtime/php', '.runtime/php');
    fs.writeFileSync(
        path.join(stage, '.runtime/php/php.ini'),
        'extension_dir="ext"\nextension=pdo_pgsql\nextension=pgsql\nextension=mbstring\nextension=openssl\nextension=sodium\nextension=fileinfo\nextension=gd\nextension=zip\nextension=intl\nextension=curl\nextension=exif\nmax_execution_time=120\nmemory_limit=512M\nupload_max_filesize=20M\npost_max_size=24M\ncurl.cainfo="cacert.pem"\nopenssl.cafile="cacert.pem"\ndisplay_errors=Off\nlog_errors=On\n',
    );
    for (const folder of ['bin', 'lib', 'share'])
        copy(`.runtime/pg18/pgsql/${folder}`, `.runtime/pg18/pgsql/${folder}`);
    copy('.runtime/instalador-red/caddy', '.runtime/caddy');
    copy(
        '.runtime/instalador-red/vc_redist.x64.exe',
        '.runtime/prerequisitos/vc_redist.x64.exe',
    );
    copy('app/desktop/installation', 'tools');
    copy('licenses', 'licenses');
    fs.mkdirSync(path.join(stage, 'terminal/resources/app'), {
        recursive: true,
    });
    const dist = path.dirname(require('electron'));
    fs.cpSync(dist, path.join(stage, 'terminal'), {
        recursive: true,
        filter: (file) =>
            file !== path.join(dist, 'resources/default_app.asar'),
    });
    fs.renameSync(
        path.join(stage, 'terminal/electron.exe'),
        path.join(stage, 'terminal/SAS SAN.exe'),
    );
    for (const name of ['main.cjs', 'runtime.cjs'])
        copy(`app/desktop/network/${name}`, `terminal/resources/app/${name}`);
    for (const name of ['preload.cjs', 'icon.ico'])
        copy(`app/desktop/${name}`, `terminal/resources/app/${name}`);
    fs.writeFileSync(
        path.join(stage, 'terminal/resources/app/package.json'),
        JSON.stringify({
            name: 'sas-san-terminal',
            version: '2.0.0',
            main: 'main.cjs',
            productName: 'SAS SAN',
            license: 'UNLICENSED',
        }),
    );
    const files = [];
    function walk(folder) {
        for (const entry of fs.readdirSync(folder, { withFileTypes: true })) {
            const file = path.join(folder, entry.name);
            if (entry.isSymbolicLink())
                throw new Error('No se admiten enlaces en la entrega.');
            if (entry.isDirectory()) walk(file);
            else
                files.push({
                    path: path.relative(stage, file).replaceAll('\\', '/'),
                    sha256: sha(file),
                });
        }
    }
    walk(stage);
    for (const file of files)
        if (
            /(?:pgdata|backup\.key|pg-password|runtime-password|connection\.json|demo-roles|\.env\.native|^app\/storage\/)/i.test(
                file.path,
            )
        )
            throw new Error(`Archivo privado no permitido: ${file.path}`);
    fs.writeFileSync(
        path.join(stage, 'manifest.json'),
        JSON.stringify({ version: '2.0.0', files }, null, 2),
    );
    const archive = path.join(output, 'SAS-SAN-componentes.zip');
    const script = `Add-Type -AssemblyName System.IO.Compression.FileSystem; [IO.Compression.ZipFile]::CreateFromDirectory('${stage.replaceAll("'", "''")}','${archive.replaceAll("'", "''")}',[IO.Compression.CompressionLevel]::Optimal,$false)`;
    const packed = spawnSync(
        'powershell.exe',
        ['-NoProfile', '-NonInteractive', '-Command', script],
        { encoding: 'utf8', windowsHide: true },
    );
    if (packed.status !== 0)
        throw new Error(packed.stderr || 'No se pudo comprimir la entrega.');
    const source = fs
        .readFileSync(path.join(__dirname, 'installation/Installer.cs'), 'utf8')
        .replace('__PAYLOAD_SHA256__', sha(archive));
    const cs = path.join(output, 'Installer.build.cs');
    fs.writeFileSync(cs, source);
    const csc = path.join(
        process.env.WINDIR,
        'Microsoft.NET/Framework64/v4.0.30319/csc.exe',
    );
    const exe = path.join(output, 'SAS-SAN-Instalar.exe');
    const compiled = spawnSync(
        csc,
        [
            '/nologo',
            '/target:winexe',
            '/platform:x64',
            `/out:${exe}`,
            '/reference:System.Windows.Forms.dll',
            '/reference:System.Drawing.dll',
            '/reference:System.IO.Compression.dll',
            '/reference:System.IO.Compression.FileSystem.dll',
            cs,
        ],
        { encoding: 'utf8', windowsHide: true },
    );
    if (compiled.status !== 0)
        throw new Error(compiled.stdout + compiled.stderr);
    fs.unlinkSync(cs);
    fs.writeFileSync(
        path.join(output, 'SHA256SUMS.txt'),
        `${sha(exe)}  SAS-SAN-Instalar.exe\n${sha(archive)}  SAS-SAN-componentes.zip\n`,
    );
    console.log(
        `PASS instalador offline ${exe}; ${files.length} componentes sin datos, cuentas o claves.`,
    );
}
main().catch((error) => {
    console.error(error.message);
    process.exitCode = 1;
});
