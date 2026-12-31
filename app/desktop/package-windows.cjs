const fs = require('node:fs');
const path = require('node:path');

async function packageDemo() {
    const { Data, NtExecutable, NtExecutableResource, Resource } =
        await import('resedit');
    const workspace = path.resolve(__dirname, '../..');
    const folder = path.join(
        workspace,
        'output/escritorio-demo/SAS SAN Demo-win32-x64',
    );
    if (!folder.startsWith(`${workspace}${path.sep}`))
        throw new Error('Ruta fuera del proyecto.');
    // Manual packaging from official Electron binaries; Windows only. No macOS tooling is installed.
    const dist = path.dirname(require('electron'));
    fs.cpSync(dist, folder, {
        recursive: true,
        filter: (file) =>
            file !== path.join(dist, 'resources/default_app.asar'),
    });
    const executable = path.join(folder, 'SAS SAN Demo.exe');
    fs.copyFileSync(path.join(folder, 'electron.exe'), executable);
    fs.unlinkSync(path.join(folder, 'electron.exe'));
    const exe = NtExecutable.from(fs.readFileSync(executable));
    const resources = NtExecutableResource.from(exe);
    const group = Resource.IconGroupEntry.fromEntries(resources.entries)[0];
    const icon = Data.IconFile.from(
        fs.readFileSync(path.join(__dirname, 'icon.ico')),
    );
    Resource.IconGroupEntry.replaceIconsForResource(
        resources.entries,
        group.id,
        group.lang,
        icon.icons.map((item) => item.data),
    );
    const version = Resource.VersionInfo.fromEntries(resources.entries)[0];
    version.setStringValues(version.getAllLanguagesForStringValues()[0], {
        CompanyName: 'SAS SAN',
        ProductName: 'SAS SAN Demo',
        FileDescription: 'SAS SAN Escritorio - Demostración',
        OriginalFilename: 'SAS SAN Demo.exe',
    });
    version.setFileVersion(1, 0, 0, 0);
    version.setProductVersion(1, 0, 0, 0);
    version.outputToResourceEntries(resources.entries);
    resources.outputResource(exe);
    fs.writeFileSync(executable, Buffer.from(exe.generate()));
    const application = path.join(folder, 'resources/app');
    fs.mkdirSync(application, { recursive: true });
    // Explicit allowlist. Company data, .env, demo accounts and credentials NEVER enter the package.
    for (const name of ['main.cjs', 'runtime.cjs', 'preload.cjs', 'icon.ico'])
        fs.copyFileSync(
            path.join(__dirname, name),
            path.join(application, name),
        );
    fs.writeFileSync(
        path.join(application, 'package.json'),
        JSON.stringify(
            {
                name: 'sas-san-escritorio-demo',
                productName: 'SAS SAN Demo',
                version: '1.0.0',
                main: 'main.cjs',
                license: 'UNLICENSED',
            },
            null,
            2,
        ),
    );
    fs.writeFileSync(
        path.join(folder, 'resources/desktop-location.json'),
        JSON.stringify({ workspace }, null, 2),
    );
    const packaged = fs.readdirSync(application).sort();
    if (
        JSON.stringify(packaged) !==
        JSON.stringify([
            'icon.ico',
            'main.cjs',
            'package.json',
            'preload.cjs',
            'runtime.cjs',
        ])
    )
        throw new Error('Contenido inesperado en el paquete.');
    fs.writeFileSync(
        path.join(workspace, '.runtime/desktop-demo/package-result.json'),
        JSON.stringify({ executable, files: packaged }, null, 2),
    );
    console.log(`Aplicación Windows creada: ${executable}`);
}
packageDemo().catch((error) => {
    console.error(error.message);
    process.exitCode = 1;
});
