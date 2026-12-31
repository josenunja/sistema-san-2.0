param([ValidateSet(8102)][int]$Puerto=8102,[switch]$Recrear,[switch]$Detener)
$ErrorActionPreference='Stop'
$demoRoot=[IO.Path]::GetFullPath($PSScriptRoot)
$demoPhp=[IO.Path]::GetFullPath((Join-Path $demoRoot '.runtime/php/php.exe'))
$demoMetadata=Join-Path $demoRoot ".runtime/demo-roles-$Puerto-server.json"
$demoAccess=Join-Path $demoRoot ".runtime/demo-roles-$Puerto.json"
$demoGuide=Join-Path $demoRoot '.runtime/ACCESOS_DEMO_ROLES.md'
$previousEnvironment=@{}
function Stop-RoleDemo($Metadata) {
    $parent=Get-CimInstance Win32_Process -Filter ('ProcessId='+[int]$Metadata.pid) -ErrorAction SilentlyContinue
    if(!$parent -or !$parent.ExecutablePath -or [IO.Path]::GetFullPath($parent.ExecutablePath) -ne $demoPhp -or $parent.CommandLine -notmatch "--port=$Puerto" -or $parent.CommandLine -notmatch '--env=testing') {throw 'No se pudo verificar el proceso propio de demostración. No se detuvo otro servicio.'}
    foreach($wrapper in @(Get-CimInstance Win32_Process -Filter ('ParentProcessId='+$parent.ProcessId))){
        foreach($child in @(Get-CimInstance Win32_Process -Filter ('ParentProcessId='+$wrapper.ProcessId))){
            if($child.ExecutablePath -and [IO.Path]::GetFullPath($child.ExecutablePath) -eq $demoPhp -and $child.CommandLine -match "127.0.0.1:$Puerto"){Stop-Process -Id $child.ProcessId -ErrorAction SilentlyContinue;Stop-Process -Id $wrapper.ProcessId -ErrorAction SilentlyContinue}
        }
        if($wrapper.ExecutablePath -and [IO.Path]::GetFullPath($wrapper.ExecutablePath) -eq $demoPhp){Stop-Process -Id $wrapper.ProcessId -ErrorAction SilentlyContinue}
    }
    Stop-Process -Id $parent.ProcessId -ErrorAction SilentlyContinue
}
if(Get-NetTCPConnection -LocalPort $Puerto -State Listen -ErrorAction SilentlyContinue){
    if(!(Test-Path -LiteralPath $demoMetadata)){throw 'El puerto está ocupado por otro servicio; no se reemplazó.'}
    $metadata=Get-Content -LiteralPath $demoMetadata -Raw | ConvertFrom-Json
    if($metadata.database -ne 'sas_san_test'){throw 'No es una demostración reconocida.'}
    $demoIdentity=Get-CimInstance Win32_Process -Filter ('ProcessId='+[int]$metadata.pid) -ErrorAction SilentlyContinue
    if(!$demoIdentity -or !$demoIdentity.ExecutablePath -or [IO.Path]::GetFullPath($demoIdentity.ExecutablePath) -ne $demoPhp -or $demoIdentity.CommandLine -notmatch "--port=$Puerto" -or $demoIdentity.CommandLine -notmatch '--env=testing'){throw 'El puerto no corresponde al servidor de demostración registrado. Se conservó el servicio existente.'}
    if($Recrear -or $Detener){Stop-RoleDemo $metadata}else{Write-Output "Demostración: http://localhost:$Puerto";Write-Output "Accesos privados: $demoGuide";return}
}
if($Detener){Write-Output 'Demostración detenida; datos y servicios de la instalación real conservados.';return}
Push-Location (Join-Path $demoRoot 'app')
try {
    foreach($line in Get-Content -LiteralPath '.env.native'){
        if($line -match '^([A-Z_][A-Z0-9_]*)=(.*)$'){$previousEnvironment[$matches[1]]=[Environment]::GetEnvironmentVariable($matches[1],'Process');[Environment]::SetEnvironmentVariable($matches[1],$matches[2].Trim().Trim('"'),'Process')}
    }
    $demoEnvironment=@{APP_ENV='testing';APP_URL="http://localhost:$Puerto";DB_CONNECTION='pgsql';DB_DATABASE='sas_san_test';DB_USERNAME='sas_runtime';DB_URL='';MAIL_MAILER='array';BUSINESS_MODE='platform';REQUIRE_MFA='true';SESSION_COOKIE="sas_demo_roles_$Puerto";PRIVATE_STORAGE_ROOT=(Join-Path $demoRoot '.runtime/test-objects')}
    foreach($name in $demoEnvironment.Keys){if(!$previousEnvironment.ContainsKey($name)){$previousEnvironment[$name]=[Environment]::GetEnvironmentVariable($name,'Process')};[Environment]::SetEnvironmentVariable($name,[string]$demoEnvironment[$name],'Process')}
    & $demoPhp -d opcache.enable_cli=0 artisan testing:demo $demoAccess
    if($LASTEXITCODE -ne 0){throw 'No se pudo preparar sas_san_test; no se crearon usuarios en la base real.'}
    $demoData=Get-Content -LiteralPath $demoAccess -Raw | ConvertFrom-Json
    $labels=[ordered]@{superadmin='Administrador general';admin='Propietario de tienda';cashier='Caja';secondCashier='Segunda caja';warehouse='Almacén';catalog='Catálogo';buyer='Cliente online';otherBuyer='Otro cliente'}
    $guide=@('# Accesos privados de demostración','',"Abrir http://localhost:$Puerto",'', 'Exclusivos de sas_san_test. No son cuentas de la instalación real ni se incluyen en la entrega.','', '| Perfil | Correo | Contraseña |','|---|---|---|')
    foreach($role in $labels.Keys){$account=$demoData.accounts.PSObject.Properties[$role].Value;$guide+='| '+$labels[$role]+' | '+$account.email+' | '+$account.password+' |'}
    $guide+=@('', 'El personal utiliza MFA. Para obtener los códigos vigentes desde esta carpeta:', '', '```powershell', ('.\ver-accesos-demo.ps1 -Archivo "'+$demoAccess+'"'), '```','', 'Los compradores no necesitan MFA de personal. El cliente presencial puede registrarse en Clientes sin crear una cuenta online.','', 'Detener solo esta demostración: .\demo-roles.ps1 -Detener. Para renovar sus datos y claves: .\demo-roles.ps1 -Recrear. Las pruebas posteriores pueden renovar la demostración.','', 'Las claves reales de José se conservaron. El nuevo propietario de una entrega crea su cuenta y MFA en /instalacion.')
    [IO.File]::WriteAllLines($demoGuide,$guide,[Text.UTF8Encoding]::new($false))
    $server=Start-Process -FilePath $demoPhp -ArgumentList @('artisan','serve','--env=testing','--no-reload','--host=127.0.0.1',"--port=$Puerto",'--tries=1') -WorkingDirectory (Get-Location).Path -WindowStyle Hidden -RedirectStandardOutput (Join-Path $demoRoot ".runtime/demo-roles-$Puerto-out.log") -RedirectStandardError (Join-Path $demoRoot ".runtime/demo-roles-$Puerto-error.log") -PassThru
    [ordered]@{pid=$server.Id;database='sas_san_test';url="http://localhost:$Puerto";access=$demoAccess;created_utc=[DateTime]::UtcNow.ToString('o')}|ConvertTo-Json|Set-Content $demoMetadata
    $ready=$false
    foreach($attempt in 1..20){try{if((Invoke-WebRequest "http://localhost:$Puerto/login" -TimeoutSec 5).StatusCode -eq 200){$ready=$true;break}}catch{Start-Sleep -Seconds 1}}
    if(!$ready){Stop-RoleDemo (Get-Content $demoMetadata -Raw|ConvertFrom-Json);throw 'La demostración no respondió y su servidor propio se cerró.'}
    Write-Output "Demostración: http://localhost:$Puerto"
    Write-Output "Accesos privados: $demoGuide"
} finally {
    foreach($name in $previousEnvironment.Keys){[Environment]::SetEnvironmentVariable($name,$previousEnvironment[$name],'Process')}
    Pop-Location
}
