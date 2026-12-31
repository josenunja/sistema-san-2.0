param([Parameter(Mandatory)][string]$Root)
. (Join-Path $PSScriptRoot 'common.ps1')
$instance=Read-Installation $Root
if($instance.role -ne 'central') {throw 'Solo la central inicia servicios.'}
$mutex=New-Object Threading.Mutex($false,('Local\SAS_SAN_Central_'+$instance.instance))
if(!$mutex.WaitOne(0)) {exit 0}
$children=@{}
$executables=@{}
try {
 $values=Import-InstallationEnv $Root
 $pg=Join-Path $Root '.runtime/pg18/pgsql/bin/pg_ctl.exe'
 & $pg status -D (Join-Path $Root '.runtime/pgdata') | Out-Null
 if($LASTEXITCODE -ne 0) {
  $pgStart=Start-Hidden $pg ('-D "'+(Join-Path $Root '.runtime/pgdata')+'" -l "'+(Join-Path $Root '.runtime/postgres.log')+'" -w start') $Root 'postgres-start'
  if(!$pgStart.WaitForExit(60000)) {throw 'El arranque de PostgreSQL agotó el tiempo permitido.'}
  & $pg status -D (Join-Path $Root '.runtime/pgdata') | Out-Null
  if($LASTEXITCODE -ne 0) {throw 'No se pudo iniciar el PostgreSQL de esta central.'}
 }
 $cgi=Join-Path $Root '.runtime/php/php-cgi.exe'
 $php=Join-Path $Root '.runtime/php/php.exe'
 $caddy=Join-Path $Root '.runtime/caddy/caddy.exe'
 $env:PHP_FCGI_MAX_REQUESTS='1000'
 $env:XDG_DATA_HOME=Join-Path $Root '.runtime/caddy-data'
 $env:XDG_CONFIG_HOME=Join-Path $Root '.runtime/caddy-config'
 $stop=Join-Path $Root '.runtime/stop-central.request'
 if(Test-Path -LiteralPath $stop) {Remove-Item -LiteralPath $stop -Force}
 while(!(Test-Path -LiteralPath $stop)) {
  for($i=0;$i -lt 4;$i++) {
   $name='php-cgi-'+$i
   if(!$children.ContainsKey($name) -or $children[$name].HasExited) {
    $children[$name]=Start-Hidden $cgi ('-c "'+(Join-Path $Root '.runtime/php/php.ini')+'" -b 127.0.0.1:'+([int]$instance.fastcgiPort+$i)) $Root $name
    $executables[$name]=$cgi
   }
  }
  if(!$children.ContainsKey('caddy') -or $children['caddy'].HasExited) {
   $children['caddy']=Start-Hidden $caddy ('run --config "'+(Join-Path $Root 'Caddyfile')+'" --adapter caddyfile') $Root 'caddy'
   $executables['caddy']=$caddy
  }
  if(!$children.ContainsKey('scheduler') -or $children['scheduler'].HasExited) {
   $children['scheduler']=Start-Hidden $php ('"'+(Join-Path $Root 'app/artisan')+'" schedule:work') $Root 'scheduler'
   $executables['scheduler']=$php
  }
  Save-Json ([ordered]@{ready=$true;instance=$instance.instance;supervisor_pid=$PID;updated=[DateTime]::UtcNow.ToString('o');children=@($children.Keys | ForEach-Object { @{name=$_;pid=$children[$_].Id} })}) (Join-Path $Root '.runtime/central-status.json')
  Start-Sleep -Seconds 2
 }
} finally {
 foreach($name in $children.Keys) {Stop-OwnedProcess $children[$name] $executables[$name]}
 $mutex.ReleaseMutex();$mutex.Dispose()
}
