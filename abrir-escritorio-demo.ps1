$ErrorActionPreference = 'Stop'
$desktopExecutable = Join-Path $PSScriptRoot 'output/escritorio-demo/SAS SAN Demo-win32-x64/SAS SAN Demo.exe'
if (!(Test-Path -LiteralPath $desktopExecutable)) { throw 'Falta compilar la aplicacion: ejecutar npm run package dentro de app/desktop.' }
# La aplicacion inicia y verifica exclusivamente sas_san_test. No ejecuta migraciones ni recrea datos.
Start-Process -FilePath $desktopExecutable -WorkingDirectory $PSScriptRoot
