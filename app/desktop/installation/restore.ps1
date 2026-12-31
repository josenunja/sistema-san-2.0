param([Parameter(Mandatory)][string]$Root,[Parameter(Mandatory)][string]$BackupFile)
. (Join-Path $PSScriptRoot 'common.ps1')
$instance=Read-Installation $Root
if($instance.role -ne 'central') {throw 'Restaure desde la central que conserva su clave de respaldo.'}
$values=Import-InstallationEnv $Root
& (Join-Path $Root 'restaurar-cliente.ps1') -ArchivoSsbk $BackupFile -Modo Nativo -Configuracion (Join-Path $Root 'app/.env.native') -Confirmar
if($LASTEXITCODE -ne 0) {throw 'La recuperación no se completó.'}
Write-Output 'Restauración de comprobación terminada en una BASE NUEVA. La central activa conserva sus datos y configuración.'
