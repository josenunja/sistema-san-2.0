$ErrorActionPreference = 'Stop'
$desktopWorkspace = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$desktopExecutable = Join-Path $desktopWorkspace 'output/escritorio-demo/SAS SAN Demo-win32-x64/SAS SAN Demo.exe'
if (!(Test-Path -LiteralPath $desktopExecutable)) { throw 'No existe el ejecutable de demostracion.' }
$desktopShortcutPath = Join-Path $desktopWorkspace 'SAS SAN Escritorio Demo.lnk'
$desktopShell = New-Object -ComObject WScript.Shell
$desktopShortcut = $desktopShell.CreateShortcut($desktopShortcutPath)
$desktopShortcut.TargetPath = $desktopExecutable
$desktopShortcut.WorkingDirectory = $desktopWorkspace
$desktopShortcut.IconLocation = "$desktopExecutable,0"
$desktopShortcut.Description = 'Ventas, almacen, inventario y caja con datos ficticios. Base sas_san_test.'
$desktopShortcut.Save()
Write-Output 'Acceso directo SAS SAN Escritorio Demo creado en la carpeta del sistema.'
