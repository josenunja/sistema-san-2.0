param([Parameter(Mandatory)][string]$Root,[switch]$StopDatabase)
. (Join-Path $PSScriptRoot 'common.ps1')
$instance=Read-Installation $Root
if($instance.role -ne 'central') {throw 'Este puesto no administra el servidor.'}
[IO.File]::WriteAllText((Join-Path $Root '.runtime/stop-central.request'),'stop')
for($i=0;$i -lt 15;$i++) {
 $statusPath=Join-Path $Root '.runtime/central-status.json'
 if(!(Test-Path -LiteralPath $statusPath)) {break}
 $state=Get-Content $statusPath -Raw -Encoding UTF8 | ConvertFrom-Json
 if(!(Get-Process -Id $state.supervisor_pid -ErrorAction SilentlyContinue)) {break}
 Start-Sleep -Seconds 1
}
if($StopDatabase) {
 $pg=Join-Path $Root '.runtime/pg18/pgsql/bin/pg_ctl.exe'
 & $pg -D (Join-Path $Root '.runtime/pgdata') -m fast -w stop
 if($LASTEXITCODE -ne 0) {throw 'No se pudo detener el clúster de esta instalación.'}
}
Write-Output 'Servicios de esta instalación detenidos; bases y archivos conservados.'
