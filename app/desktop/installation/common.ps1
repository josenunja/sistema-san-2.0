Set-StrictMode -Version Latest
$ErrorActionPreference='Stop'
function Read-Installation([string]$Root) {
    $file=Join-Path $Root 'installation.json'
    if(!(Test-Path -LiteralPath $file)) {throw 'No existe una instalación independiente en esta carpeta.'}
    $value=Get-Content -LiteralPath $file -Raw -Encoding UTF8 | ConvertFrom-Json
    if($value.instance -notmatch '^[a-f0-9-]{36}$' -or $value.role -notin @('central','terminal') -or [IO.Path]::GetFullPath($value.root) -ne [IO.Path]::GetFullPath($Root)) {throw 'La identidad de instalación no coincide con esta carpeta.'}
    return $value
}
function Import-InstallationEnv([string]$Root) {
    . (Join-Path $Root 'scripts/entrega-comun.ps1')
    $values=Read-SasEnv (Join-Path $Root 'app/.env.native')
    if($values['DESKTOP_INSTALLED'] -ne 'true' -or $values['DB_USERNAME'] -ne 'sas_runtime' -or $values['DB_HOST'] -ne '127.0.0.1') {throw 'Configuración central no autorizada.'}
    if($values['DESKTOP_INSTALLATION_DEMO'] -eq 'true' -and ($values['DB_DATABASE'] -ne 'sas_san_test' -or $values['APP_ENV'] -ne 'testing')) {throw 'La demostración requiere su propia base de pruebas.'}
    foreach($name in $values.Keys) {[Environment]::SetEnvironmentVariable($name,[string]$values[$name],'Process')}
    $env:DB_URL='';$env:DATABASE_URL=''
    foreach($name in @('DB_PASSWORD_FILE','APP_KEY_FILE','RUNTIME_DB_PASSWORD_FILE')) {[Environment]::SetEnvironmentVariable($name,$null,'Process')}
    $env:LARAVEL_STORAGE_PATH=Join-Path $Root 'app/storage'
    $env:APP_CONFIG_CACHE=Join-Path $Root 'app/bootstrap/cache/desktop-config.php'
    $env:APP_ROUTES_CACHE=Join-Path $Root 'app/bootstrap/cache/desktop-routes.php'
    return $values
}
function Save-Json($Value,[string]$File) {
    [IO.File]::WriteAllText($File,($Value | ConvertTo-Json -Depth 8),[Text.UTF8Encoding]::new($false))
}
function Start-Hidden([string]$File,[string]$Arguments,[string]$Directory,[string]$Name) {
    $logs=Join-Path $Directory 'logs'
    New-Item -ItemType Directory -Path $logs -Force | Out-Null
    return Start-Process -FilePath $File -ArgumentList $Arguments -WorkingDirectory $Directory -WindowStyle Hidden -PassThru -RedirectStandardOutput (Join-Path $logs ($Name+'-out.log')) -RedirectStandardError (Join-Path $logs ($Name+'-error.log'))
}
function Stop-OwnedProcess($Process,[string]$Executable) {
    if(!$Process -or $Process.HasExited) {return}
    $actual=Get-Process -Id $Process.Id -ErrorAction SilentlyContinue
    if($actual -and $actual.Path -eq [IO.Path]::GetFullPath($Executable)) {Stop-Process -Id $actual.Id -Force}
}
