param([string]$Filter = '')
$ErrorActionPreference = 'Stop'
$previousEnvironment = @{}
Push-Location (Join-Path $PSScriptRoot 'app')
try {
foreach ($line in Get-Content -LiteralPath '.env.native') {
    if ($line -match '^([A-Z_][A-Z0-9_]*)=(.*)$') {
        $previousEnvironment[$matches[1]] = [Environment]::GetEnvironmentVariable($matches[1], 'Process')
        [Environment]::SetEnvironmentVariable($matches[1], $matches[2].Trim().Trim('"'), 'Process')
    }
}
$testEnvironment = @{
    APP_ENV = 'testing'; BUSINESS_MODE = 'platform'; DB_CONNECTION = 'pgsql'; DB_URL = ''
    DB_DATABASE = 'sas_san_test'; DB_USERNAME = 'sas_runtime'; MAIL_MAILER = 'array'
    CACHE_STORE = 'array'; SESSION_DRIVER = 'array'; QUEUE_CONNECTION = 'sync'
    PRIVATE_STORAGE_ROOT = (Join-Path $PSScriptRoot '.runtime\test-objects')
}
foreach ($name in $testEnvironment.Keys) {
    if (!$previousEnvironment.ContainsKey($name)) { $previousEnvironment[$name] = [Environment]::GetEnvironmentVariable($name, 'Process') }
    [Environment]::SetEnvironmentVariable($name, $testEnvironment[$name], 'Process')
}
$testArguments = @('artisan', 'test')
if ($Filter) { $testArguments += "--filter=$Filter" }
& '..\.runtime\php\php.exe' @testArguments
if ($LASTEXITCODE -ne 0) { throw 'Las pruebas fallaron.' }
& '..\.runtime\php\php.exe' artisan testing:stock-race
if ($LASTEXITCODE -ne 0) { throw 'La prueba de concurrencia falló.' }
& '..\.runtime\php\php.exe' artisan testing:operation-races
if ($LASTEXITCODE -ne 0) { throw 'Falló una carrera de cupón, cobro, devolución u offline.' }
} finally {
    foreach ($name in $previousEnvironment.Keys) {
        [Environment]::SetEnvironmentVariable($name, $previousEnvironment[$name], 'Process')
    }
    Pop-Location
}
