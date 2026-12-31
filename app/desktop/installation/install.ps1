param(
 [Parameter(Mandatory)][string]$Destination,
 [ValidateSet('central','terminal')][string]$Role='central',
 [ValidateRange(1,3)][int]$Terminal=1,
 [string]$ConnectionFile='',
 [string]$ServerAddress='127.0.0.1',
 [ValidateRange(1024,65535)][int]$HttpsPort=8443,
 [ValidateRange(1024,65535)][int]$PostgresPort=55452,
 [ValidateRange(1024,65530)][int]$FastcgiPort=19100,
 [string]$ExternalBackup='',
 [switch]$Demonstration,
 [switch]$SkipTasks,
 [switch]$Staged
)
$ErrorActionPreference='Stop'
[Console]::OutputEncoding=[Text.UTF8Encoding]::new($false)
$payload=[IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$target=[IO.Path]::GetFullPath($Destination)
if($target -match '["\r\n]' -or $target.TrimEnd('\') -eq [IO.Path]::GetPathRoot($target).TrimEnd('\')) {throw 'Seleccione una carpeta nueva para esta instalación.'}
$stagedValid=$Staged -and $payload -eq $target -and (Test-Path -LiteralPath (Join-Path $target '.setup-staging') -PathType Leaf)
if((Test-Path -LiteralPath (Join-Path $target 'installation.json')) -or (Test-Path -LiteralPath (Join-Path $target 'app/.env.native')) -or (Test-Path -LiteralPath (Join-Path $target '.runtime/pgdata/PG_VERSION'))) {throw 'Se detectó una instalación o base existente. No se reemplaza.'}
if((Test-Path -LiteralPath $target) -and @(Get-ChildItem -LiteralPath $target -Force).Count -and !$stagedValid) {throw 'La carpeta contiene archivos. No se reemplazan instalaciones o datos existentes.'}
if(!$Demonstration -and $env:OneDrive -and $target.StartsWith(([IO.Path]::GetFullPath($env:OneDrive).TrimEnd('\')+'\'),[StringComparison]::OrdinalIgnoreCase)) {throw 'Instale la central en un disco local, fuera de OneDrive. Use el disco externo solo para respaldos.'}
if($ServerAddress -notmatch '^(?:[a-zA-Z0-9][a-zA-Z0-9.-]{0,250})$' -or $ServerAddress.Contains('..')) {throw 'Dirección central no válida.'}
if($HttpsPort -eq $PostgresPort -or $HttpsPort -in ($FastcgiPort..($FastcgiPort+3)) -or $PostgresPort -in ($FastcgiPort..($FastcgiPort+3))) {throw 'Los puertos deben ser distintos.'}
Add-Type -ReferencedAssemblies System.Web.Extensions -TypeDefinition @'
using System; using System.IO; using System.Collections.Generic; using System.Security.Cryptography; using System.Web.Script.Serialization;
public static class SasPackageVerifier {
 public static void Verify(string folder,string role) {
  var parser=new JavaScriptSerializer {MaxJsonLength=int.MaxValue};
  var manifest=parser.Deserialize<Dictionary<string,object>>(File.ReadAllText(Path.Combine(folder,"manifest.json")));
  var root=Path.GetFullPath(folder).TrimEnd(Path.DirectorySeparatorChar)+Path.DirectorySeparatorChar;
  using(var sha=SHA256.Create()) {
   foreach(var item in (System.Collections.IEnumerable)manifest["files"]) {
    var entry=(Dictionary<string,object>)item; var relative=(string)entry["path"];
    if(role=="terminal" && !relative.StartsWith("terminal/") && !relative.StartsWith("tools/") && !relative.StartsWith("licenses/"))continue;
    var file=Path.GetFullPath(Path.Combine(folder,relative));
    if(!file.StartsWith(root,StringComparison.OrdinalIgnoreCase)||relative.Contains(":"))throw new Exception("Ruta inválida en el manifiesto.");
    using(var stream=File.OpenRead(file)) {var hash=BitConverter.ToString(sha.ComputeHash(stream)).Replace("-","");if(!hash.Equals((string)entry["sha256"],StringComparison.OrdinalIgnoreCase))throw new Exception("Componente alterado: "+relative);}
   }
  }
 }
}
'@
[SasPackageVerifier]::Verify($payload,$Role)
Write-Output 'Componentes del instalador verificados.'
function Copy-PayloadFolder([string]$Name) {
 Write-Output ('Instalando '+$Name+'...')
 if($payload -eq $target) {return}
 & robocopy (Join-Path $payload $Name) (Join-Path $target $Name) /E /XJ /R:0 /W:0 /MT:8 /NFL /NDL /NJH /NJS /NP | Out-Null
 if($LASTEXITCODE -ge 8) {throw ('No se pudo instalar '+$Name)}
 $global:LASTEXITCODE=0
}
New-Item -ItemType Directory -Path $target -Force | Out-Null
foreach($folder in @('terminal','tools','licenses')) {Copy-PayloadFolder $folder}
$instance=[guid]::NewGuid().ToString()
$url='https://'+$ServerAddress+':'+$HttpsPort
if($Role -eq 'terminal') {
 if(!(Test-Path -LiteralPath $ConnectionFile -PathType Leaf)) {throw 'Seleccione Conectar-cajas.json exportado por la central.'}
 $public=Get-Content -LiteralPath $ConnectionFile -Raw -Encoding UTF8 | ConvertFrom-Json
 if($public.instance -notmatch '^[a-f0-9-]{36}$' -or $public.caSha256 -notmatch '^[a-f0-9]{64}$' -or $public.url -notmatch '^https://[^/]+/?$') {throw 'Archivo de conexión no válido.'}
 $public | Add-Member -NotePropertyName terminal -NotePropertyValue $Terminal -Force
 $url=[string]$public.url
 [IO.File]::WriteAllText((Join-Path $target 'connection.json'),($public | ConvertTo-Json),[Text.UTF8Encoding]::new($false))
 $instance=$public.instance
} else {
 foreach($port in @($HttpsPort,$PostgresPort,$FastcgiPort,($FastcgiPort+1),($FastcgiPort+2),($FastcgiPort+3))) {
  $listener=New-Object Net.Sockets.TcpListener([Net.IPAddress]::Loopback,$port)
  try {$listener.Start()} finally {$listener.Stop()}
 }
 foreach($folder in @('app','.runtime','scripts')) {Copy-PayloadFolder $folder}
 if($payload -ne $target) {foreach($file in @('armar-entorno-portatil.ps1','respaldo-cliente.ps1','restaurar-cliente.ps1')) {Copy-Item -LiteralPath (Join-Path $payload $file) -Destination (Join-Path $target $file)}}
 $phpRuntime=Join-Path $target '.runtime/php/php.exe'
 if(!(Test-Path -LiteralPath (Join-Path $env:SystemRoot 'System32/vcruntime140.dll'))) {
  $prerequisite=Join-Path $target '.runtime/prerequisitos/vc_redist.x64.exe'
  $signature=Get-AuthenticodeSignature $prerequisite
  if($signature.Status -ne 'Valid' -or $signature.SignerCertificate.Subject -notmatch 'O=Microsoft Corporation') {throw 'No se validó la firma del prerrequisito Microsoft.'}
  $vc=Start-Process -FilePath $prerequisite -ArgumentList '/install /quiet /norestart' -WindowStyle Hidden -PassThru -Wait
  if($vc.ExitCode -notin @(0,3010)) {throw 'Instale el prerrequisito Microsoft incluido con permiso de administrador y vuelva a probar en una carpeta nueva.'}
 }
 foreach($folder in @('storage/framework/cache/data','storage/framework/sessions','storage/framework/views','storage/logs','storage/app/private','bootstrap/cache')) {New-Item -ItemType Directory -Path (Join-Path (Join-Path $target 'app') $folder) -Force | Out-Null}
 . (Join-Path $target 'scripts/entrega-comun.ps1')
 $env:DB_URL='';$env:DATABASE_URL=''
 foreach($name in @('DB_PASSWORD_FILE','APP_KEY_FILE','RUNTIME_DB_PASSWORD_FILE')) {[Environment]::SetEnvironmentVariable($name,$null,'Process')}
 $env:LARAVEL_STORAGE_PATH=Join-Path $target 'app/storage'
 $env:APP_CONFIG_CACHE=Join-Path $target 'app/bootstrap/cache/desktop-config.php'
 $env:APP_ROUTES_CACHE=Join-Path $target 'app/bootstrap/cache/desktop-routes.php'
 $database=if($Demonstration){'sas_san_test'}else{'sas_san'}
 & (Join-Path $target 'armar-entorno-portatil.ps1') -PuertoWeb $HttpsPort -PuertoPostgres $PostgresPort -BaseDatos $database -Pruebas:$Demonstration
 $values=Read-SasEnv (Join-Path $target 'app/.env.native')
 $values['APP_ENV']=if($Demonstration){'testing'}else{'production'}
 $values['APP_URL']=$url
 $values['APP_DEBUG']='false'
 $values['DB_URL']=''
 $values['BUSINESS_MODE']='single'
 $values['BUSINESS_SLUG']=''
 $values['BUSINESS_RETAIL_ONLY']='true'
 $values['BUSINESS_DEMO_RECEIPTS']=if($Demonstration){'true'}else{'false'}
 $values['BUSINESS_INTERNAL_DOCUMENTS_ONLY']='true'
 $values['DESKTOP_DEMO']='false'
 $values['DESKTOP_INSTALLED']='true'
 $values['DESKTOP_INSTALLATION_DEMO']=if($Demonstration){'true'}else{'false'}
 $values['DESKTOP_INSTANCE']=$instance
 $values['DESKTOP_SETUP_TOKEN']=New-SasSecret
 $values['REQUIRE_MFA']='true'
 $values['SESSION_DRIVER']='file'
 $values['SESSION_SECURE_COOKIE']='true'
 $values['CACHE_STORE']='file'
 $values['QUEUE_CONNECTION']='sync'
 $values['MAIL_MAILER']='log'
 $values['PRIVATE_STORAGE_ROOT']=(Join-Path $target 'app/storage/app/private').Replace('\','/')
 Write-SasEnv $values (Join-Path $target 'app/.env.native')
 # PHP loads this release's config even if the invoking shell contains a company DB_URL.
 [IO.File]::Copy((Join-Path $target 'app/.env.native'),(Join-Path $target 'app/.env'))
 $upstreams=($FastcgiPort..($FastcgiPort+3) | ForEach-Object {'127.0.0.1:'+$_}) -join ' '
 $publicPath=(Join-Path $target 'app/public').Replace('\','/')
 $caddy=@"
{
 admin off
 auto_https disable_redirects
 skip_install_trust
}
$url {
 bind $ServerAddress
 tls internal
 root * "$publicPath"
 encode gzip
 php_fastcgi $upstreams
 file_server
}
"@
 [IO.File]::WriteAllText((Join-Path $target 'Caddyfile'),$caddy,[Text.UTF8Encoding]::new($false))
 $external=[string]$ExternalBackup
 $volumeId='';$relative=''
 if($external) {
  $external=[IO.Path]::GetFullPath($external)
  if(!(Test-Path -LiteralPath $external -PathType Container)) {throw 'Elija una carpeta existente del disco externo o USB.'}
  $drive=[IO.Path]::GetPathRoot($external)
  if($drive -match '^([A-Za-z]):\\$') {
   $volume=Get-Volume -DriveLetter $matches[1] -ErrorAction SilentlyContinue
   if($volume) {$volumeId=$volume.UniqueId;$relative=$external.Substring($drive.Length)}
  }
 }
 [IO.File]::WriteAllText((Join-Path $target 'backup-settings.json'),(@{external=$external;volumeId=$volumeId;relative=$relative} | ConvertTo-Json),[Text.UTF8Encoding]::new($false))
}
$identity=@{version='2.0.0';instance=$instance;role=$Role;terminal=$Terminal;root=$target;demo=$(if($Role -eq 'terminal'){[bool]$public.demo}else{[bool]$Demonstration});fastcgiPort=$FastcgiPort;postgresPort=$PostgresPort;url=$url}
[IO.File]::WriteAllText((Join-Path $target 'installation.json'),($identity | ConvertTo-Json),[Text.UTF8Encoding]::new($false))
if($Role -eq 'central') {
 $shell=Join-Path $env:SystemRoot 'System32/WindowsPowerShell/v1.0/powershell.exe'
 $start=Start-Process -FilePath $shell -ArgumentList ('-NoProfile -NonInteractive -ExecutionPolicy Bypass -WindowStyle Hidden -File "'+(Join-Path $target 'tools/supervisor.ps1')+'" -Root "'+$target+'"') -WindowStyle Hidden -PassThru
 $certRoot=Join-Path $target '.runtime/caddy-data/caddy/pki/authorities/local/root.crt'
 for($attempt=0;$attempt -lt 90 -and !(Test-Path -LiteralPath $certRoot);$attempt++) {if($start.HasExited){throw 'La central no pudo iniciar.'};Start-Sleep -Seconds 1}
 if(!(Test-Path -LiteralPath $certRoot)) {throw 'No se pudo generar el certificado local de la central.'}
 $cert=New-Object Security.Cryptography.X509Certificates.X509Certificate2($certRoot)
 $sha=[Security.Cryptography.SHA256]::Create()
 try {$fingerprint=([BitConverter]::ToString($sha.ComputeHash($cert.RawData))).Replace('-','').ToLowerInvariant()} finally {$sha.Dispose();$cert.Dispose()}
 $public=@{version=1;url=$url;instance=$instance;demo=[bool]$Demonstration;caSha256=$fingerprint;caCertificate=[IO.File]::ReadAllText($certRoot);terminal=$Terminal}
 [IO.File]::WriteAllText((Join-Path $target 'Conectar-cajas.json'),($public | ConvertTo-Json),[Text.UTF8Encoding]::new($false))
 $public['setupToken']=$values['DESKTOP_SETUP_TOKEN']
 [IO.File]::WriteAllText((Join-Path $target 'connection.json'),($public | ConvertTo-Json),[Text.UTF8Encoding]::new($false))
 if(!$SkipTasks) {& (Join-Path $target 'tools/schedule.ps1') -Root $target}
}
$wsh=New-Object -ComObject WScript.Shell
$shortcut=$wsh.CreateShortcut((Join-Path $target ('SAS SAN Caja '+$Terminal+'.lnk')))
$shortcut.TargetPath=Join-Path $target 'terminal/SAS SAN.exe'
$shortcut.WorkingDirectory=$target
$shortcut.Save()
$group=Join-Path ([Environment]::GetFolderPath('Programs')) ('SAS SAN - '+$(if($Role -eq 'central'){'Central'}else{'Caja '+$Terminal})+' - '+$instance.Substring(0,8))
New-Item -ItemType Directory -Path $group -Force | Out-Null
Copy-Item -LiteralPath (Join-Path $target ('SAS SAN Caja '+$Terminal+'.lnk')) -Destination (Join-Path $group ('SAS SAN Caja '+$Terminal+'.lnk'))
if($Role -eq 'central') {
 foreach($item in @(@('Configurar respaldo USB','configure-backup.ps1'),@('Respaldar ahora','backup.ps1'),@('Configurar red local','configure-network.ps1'))) {
  $link=$wsh.CreateShortcut((Join-Path $group ($item[0]+'.lnk')))
  $link.TargetPath=Join-Path $env:SystemRoot 'System32/WindowsPowerShell/v1.0/powershell.exe'
  $link.Arguments='-NoProfile -STA -ExecutionPolicy Bypass -WindowStyle Hidden -File "'+(Join-Path $target ('tools/'+$item[1]))+'" -Root "'+$target+'"'
  $link.WorkingDirectory=$target
  $link.Save()
 }
}
Write-Output ('Instalación independiente terminada: '+$target)
Write-Output 'No se importaron cuentas ni datos. El propietario crea su acceso y MFA en el primer inicio.'
