param([Parameter(Mandatory)][string]$Root,[switch]$Remove)
. (Join-Path $PSScriptRoot 'common.ps1')
$instance=Read-Installation $Root
if($instance.role -ne 'central') {throw 'Solo la central abre su servicio HTTPS a la red local.'}
$uri=[uri]$instance.url
if($uri.Scheme -ne 'https' -or $uri.Host -in @('localhost','127.0.0.1')) {throw 'Esta instalación solo usa la computadora local. Para varias cajas instale la central con su IP fija de red.'}
$principal=New-Object Security.Principal.WindowsPrincipal([Security.Principal.WindowsIdentity]::GetCurrent())
if(!$principal.IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)) {
 $shell=Join-Path $env:SystemRoot 'System32/WindowsPowerShell/v1.0/powershell.exe'
 $arguments='-NoProfile -ExecutionPolicy Bypass -File "'+$PSCommandPath+'" -Root "'+$Root+'"'
 if($Remove) {$arguments+=' -Remove'}
 Start-Process -FilePath $shell -ArgumentList $arguments -Verb RunAs -WindowStyle Hidden
 return
}
$name='SAS_SAN_HTTPS_'+$instance.instance
$program=Join-Path $Root '.runtime/caddy/caddy.exe'
$existing=Get-NetFirewallRule -Name $name -ErrorAction SilentlyContinue
if($existing) {
 $filter=$existing | Get-NetFirewallApplicationFilter
 if($filter.Program -ne $program) {throw 'La regla existente no pertenece a este programa.'}
 if($Remove) {$existing | Remove-NetFirewallRule;return}
 Write-Output 'La regla de esta central ya existe.'
 return
}
if(!$Remove) {
 New-NetFirewallRule -Name $name -DisplayName ('SAS SAN HTTPS '+$instance.instance.Substring(0,8)) -Direction Inbound -Action Allow -Protocol TCP -LocalPort $uri.Port -LocalAddress $uri.Host -RemoteAddress LocalSubnet -Profile Private -Program $program | Out-Null
 Write-Output 'Solo HTTPS de esta central permitido en red privada y subred local. PostgreSQL sigue en loopback.'
}
