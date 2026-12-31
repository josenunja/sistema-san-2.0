param([Parameter(Mandatory)][string]$Root)
. (Join-Path $PSScriptRoot 'common.ps1')
$instance=Read-Installation $Root
if($instance.role -ne 'central') {throw 'El respaldo se ejecuta solo en la central.'}
$lock=New-Object Threading.Mutex($false,('Local\SAS_SAN_Backup_'+$instance.instance))
if(!$lock.WaitOne(0)) {exit 0}
$maintenance=$false
$php=Join-Path $Root '.runtime/php/php.exe'
$localFile=''
try {
 $values=Import-InstallationEnv $Root
 $settings=Get-Content -LiteralPath (Join-Path $Root 'backup-settings.json') -Raw -Encoding UTF8 | ConvertFrom-Json
 $external=[string]$settings.external
 $missing=''
 if($settings.volumeId) {
  $volume=Get-Volume | Where-Object {$_.UniqueId -eq $settings.volumeId} | Select-Object -First 1
  if(!$volume -or !$volume.DriveLetter) {$missing='La unidad externa configurada no está conectada.';$external=''}
  else {$external=Join-Path ($volume.DriveLetter+':\') $settings.relative}
 }
 if($external -and !(Test-Path -LiteralPath $external -PathType Container)) {$missing='El destino externo no está disponible. No se sustituyó por otra ubicación.';$external=''}
 $artisan=Join-Path $Root 'app/artisan'
 & $php $artisan down --retry=15 | Out-Null
 if($LASTEXITCODE -ne 0) {throw 'No se pudo pausar la central para un respaldo consistente.'}
 $maintenance=$true
 Start-Sleep -Seconds 2
 # Wait for in-flight runtime transactions to finish before freezing the snapshot/files.
 $owner=[IO.File]::ReadAllText((Join-Path $Root '.runtime/pg-password.txt')).Trim()
 $previousPg=$env:PGPASSWORD
 $previousTimeout=$env:PGCONNECT_TIMEOUT
 $previousOptions=$env:PGOPTIONS
 try {
  $env:PGPASSWORD=$owner
  $env:PGCONNECT_TIMEOUT='5'
  $env:PGOPTIONS='-c statement_timeout=5000'
  $psql=Join-Path $Root '.runtime/pg18/pgsql/bin/psql.exe'
  for($attempt=0;$attempt -lt 30;$attempt++) {
   $active=& $psql -h 127.0.0.1 -p $values['DB_PORT'] -U sas_owner -d $values['DB_DATABASE'] -tAc "SELECT count(*) FROM pg_stat_activity WHERE datname=current_database() AND usename='sas_runtime' AND state IN ('active','idle in transaction')"
   if($LASTEXITCODE -ne 0) {throw 'No se pudo comprobar el estado de las transacciones.'}
   if(($active -join '').Trim() -eq '0') {break}
   Start-Sleep -Seconds 1
  }
  if(($active -join '').Trim() -ne '0') {throw 'Hay operaciones pendientes; se canceló este respaldo y se conserva el anterior.'}
 } finally {$env:PGPASSWORD=$previousPg;$env:PGCONNECT_TIMEOUT=$previousTimeout;$env:PGOPTIONS=$previousOptions}
 & (Join-Path $Root 'respaldo-cliente.ps1') -Modo Nativo -Destino (Join-Path $Root 'respaldos') -CopiaSecundaria $external -Configuracion (Join-Path $Root 'app/.env.native') -RetencionDias 0
 if($LASTEXITCODE -ne 0) {throw 'El respaldo devolvió un error.'}
 $status=Get-Content (Join-Path $Root 'ESTADO_ULTIMO_RESPALDO.txt') -Raw -Encoding UTF8 | ConvertFrom-Json
 $localFile=$status.archivo
 if($missing) {throw ('Copia local creada; copia externa pendiente: '+$missing)}
 Save-Json ([ordered]@{result='success';lastSuccessUtc=[DateTime]::UtcNow.ToString('o');file=$status.archivo;external=$status.secundaria;externalConfigured=[bool]$external;notice=if($external){'Copia local y externa verificadas.'}else{'Solo copia local. Configure un disco externo o USB.'}}) (Join-Path $Root 'backup-status.json')
} catch {
 Save-Json ([ordered]@{result='error';timeUtc=[DateTime]::UtcNow.ToString('o');message=$_.Exception.Message;localFile=$localFile;previousBackupsPreserved=$true}) (Join-Path $Root 'backup-status.json')
 throw
} finally {
 if($maintenance) {& $php (Join-Path $Root 'app/artisan') up | Out-Null}
 $lock.ReleaseMutex();$lock.Dispose()
}
