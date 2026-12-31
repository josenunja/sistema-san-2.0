param([Parameter(Mandatory)][string]$Root)
. (Join-Path $PSScriptRoot 'common.ps1')
$instance=Read-Installation $Root
if($instance.role -eq 'central') {
 & (Join-Path $PSScriptRoot 'schedule.ps1') -Root $Root -Remove
 & (Join-Path $PSScriptRoot 'stop.ps1') -Root $Root -StopDatabase
}
Write-Output 'Inicio automático retirado. Se conservan programa, base, comprobantes, archivos y claves. No se elimina información comercial.'
