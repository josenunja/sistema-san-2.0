const fs = require('node:fs');
const path = require('node:path');
const { createHash } = require('node:crypto');
const { spawnSync } = require('node:child_process');
const root = path.resolve(__dirname, '../..');
const prior = path.join(root, 'output/instalador-2.0.0-r2');
const stage = path.join(prior, 'componentes');
const revision = process.argv[2] || '2.0.0-final2';
if (!/^[a-zA-Z0-9.-]+$/.test(revision)) throw new Error('Versión no válida.');
const output = path.join(root, `output/instalador-${revision}`);
const sha = (file) =>
    createHash('sha256').update(fs.readFileSync(file)).digest('hex');
if (fs.existsSync(output))
    throw new Error('La entrega final ya existe. No se reemplaza.');
fs.mkdirSync(output, { recursive: true });
const manifest = JSON.parse(
    fs.readFileSync(path.join(stage, 'manifest.json'), 'utf8'),
);
const changes = [];
function update(source, target) {
    const file = path.join(stage, target);
    fs.mkdirSync(path.dirname(file), { recursive: true });
    fs.copyFileSync(path.join(root, source), file);
    if (target.endsWith('.ps1'))
        fs.writeFileSync(
            file,
            '\uFEFF' + fs.readFileSync(file, 'utf8').replace(/^\uFEFF/, ''),
        );
    const entry = { path: target, sha256: sha(file) };
    const index = manifest.files.findIndex((v) => v.path === target);
    if (index < 0) manifest.files.push(entry);
    else manifest.files[index] = entry;
    changes.push(target);
}
for (const file of fs.readdirSync(path.join(__dirname, 'installation')))
    update(`app/desktop/installation/${file}`, `tools/${file}`);
for (const file of ['main.cjs', 'runtime.cjs'])
    update(`app/desktop/network/${file}`, `terminal/resources/app/${file}`);
for (const file of [
    'app/Http/Controllers/PlatformController.php',
    'app/Http/Controllers/DesktopInstallationController.php',
    'app/Http/Controllers/BusinessController.php',
    'app/Http/Middleware/HandleInertiaRequests.php',
    'app/Services/RetailTerminal.php',
    'app/Services/DesktopBackupStatus.php',
    'app/Services/Commerce.php',
    'config/desktop.php',
    'routes/web.php',
])
    update(`app/${file}`, `app/${file}`);
update(
    '.runtime/instalador-red/vc_redist.x64.exe',
    '.runtime/prerequisitos/vc_redist.x64.exe',
);
update('armar-entorno-portatil.ps1', 'armar-entorno-portatil.ps1');
for (const file of [
    'scripts/entrega-comun.ps1',
    'respaldo-cliente.ps1',
    'restaurar-cliente.ps1',
])
    update(file, file);
fs.writeFileSync(
    path.join(stage, 'manifest.json'),
    JSON.stringify(manifest, null, 2),
);
changes.push('manifest.json');
const archive = path.join(output, 'SAS-SAN-componentes.zip');
fs.copyFileSync(path.join(prior, 'SAS-SAN-componentes.zip'), archive);
const plan = path.join(output, 'patch-files.json');
fs.writeFileSync(plan, JSON.stringify(changes));
const escaped = (v) => v.replaceAll("'", "''");
const script = `Add-Type -AssemblyName System.IO.Compression; Add-Type -AssemblyName System.IO.Compression.FileSystem; $archive=[IO.Compression.ZipFile]::Open('${escaped(archive)}',[IO.Compression.ZipArchiveMode]::Update); try {foreach($name in (Get-Content '${escaped(plan)}' -Raw | ConvertFrom-Json)) {$old=$archive.GetEntry($name); if(!$old){$old=$archive.GetEntry($name.Replace('/','\\'))}; if($old){$old.Delete()}; [void][IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive,('${escaped(stage)}'+'/'+$name),$name,[IO.Compression.CompressionLevel]::Fastest)}} finally {$archive.Dispose()}`;
const packed = spawnSync(
    'powershell.exe',
    ['-NoProfile', '-NonInteractive', '-Command', script],
    { encoding: 'utf8', windowsHide: true },
);
if (packed.status !== 0)
    throw new Error(packed.stderr || 'No se pudo finalizar la entrega.');
const cs = path.join(output, 'Installer.build.cs');
fs.writeFileSync(
    cs,
    fs
        .readFileSync(path.join(__dirname, 'installation/Installer.cs'), 'utf8')
        .replace('__PAYLOAD_SHA256__', sha(archive)),
);
const exe = path.join(output, 'SAS-SAN-Instalar.exe');
const csc = path.join(
    process.env.WINDIR,
    'Microsoft.NET/Framework64/v4.0.30319/csc.exe',
);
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
if (compiled.status !== 0) throw new Error(compiled.stdout + compiled.stderr);
fs.unlinkSync(cs);
fs.unlinkSync(plan);
fs.writeFileSync(
    path.join(output, 'SHA256SUMS.txt'),
    `${sha(exe)}  SAS-SAN-Instalar.exe\n${sha(archive)}  SAS-SAN-componentes.zip\n`,
);
console.log(
    `PASS instalador final compilado: ${manifest.files.length} componentes sin datos ni claves; SHA256 embebido y manifiesto actualizado.`,
);
