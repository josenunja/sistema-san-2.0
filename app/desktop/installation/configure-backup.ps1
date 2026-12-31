param([Parameter(Mandatory)][string]$Root)
. (Join-Path $PSScriptRoot 'common.ps1')
$instance=Read-Installation $Root
if($instance.role -ne 'central') {throw 'Los respaldos se configuran en la central.'}
Add-Type -AssemblyName System.Windows.Forms
$dialog=New-Object Windows.Forms.FolderBrowserDialog
$dialog.Description='Seleccione una carpeta existente de su disco externo o memoria USB. Las copias se cifran; conserve backup.key aparte.'
$dialog.ShowNewFolderButton=$true
try {
 if($dialog.ShowDialog() -ne [Windows.Forms.DialogResult]::OK) {return}
 $selected=[IO.Path]::GetFullPath($dialog.SelectedPath)
 $drive=[IO.Path]::GetPathRoot($selected)
 $volumeId='';$relative=''
 if($drive -match '^([A-Za-z]):\\$') {
  $volume=Get-Volume -DriveLetter $matches[1] -ErrorAction SilentlyContinue
  if($volume) {$volumeId=$volume.UniqueId;$relative=$selected.Substring($drive.Length)}
  if(!$instance.demo -and $drive -eq [IO.Path]::GetPathRoot($Root)) {throw 'Seleccione un disco distinto al que contiene la central.'}
 }
 Save-Json @{external=$selected;volumeId=$volumeId;relative=$relative} (Join-Path $Root 'backup-settings.json')
 [void][Windows.Forms.MessageBox]::Show('Destino guardado. Use Respaldar ahora para comprobar el disco. La tarea copia cada hora y a las 22:00; requiere Windows con sesión activa.','SAS SAN · Respaldo USB')
} finally {$dialog.Dispose()}
