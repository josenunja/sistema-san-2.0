param([Parameter(Mandatory)][string]$Root,[switch]$Remove)
. (Join-Path $PSScriptRoot 'common.ps1')
$instance=Read-Installation $Root
if($instance.role -ne 'central') {throw 'Solo la central programa tareas.'}
$exe=Join-Path $env:SystemRoot 'System32/WindowsPowerShell/v1.0/powershell.exe'
$identity=[Security.Principal.WindowsIdentity]::GetCurrent().Name
$description='SAS SAN isolated installation '+$instance.instance
$names=@(('SAS_SAN_Central_'+$instance.instance),('SAS_SAN_Respaldo_'+$instance.instance))
foreach($name in $names) {
 $existing=Get-ScheduledTask -TaskName $name -ErrorAction SilentlyContinue
 if($existing -and $existing.Description -ne $description) {throw 'La tarea existente pertenece a otra instalación.'}
 if($Remove -and $existing) {Unregister-ScheduledTask -TaskName $name -Confirm:$false}
}
if($Remove) {return}
$principal=New-ScheduledTaskPrincipal -UserId $identity -LogonType Interactive -RunLevel Limited
$settings=New-ScheduledTaskSettingsSet -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Hours 1) -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 1)
$serverSettings=New-ScheduledTaskSettingsSet -StartWhenAvailable -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries -MultipleInstances IgnoreNew -ExecutionTimeLimit ([TimeSpan]::Zero) -RestartCount 3 -RestartInterval (New-TimeSpan -Minutes 1)
$server=New-ScheduledTaskAction -Execute $exe -Argument ('-NoProfile -NonInteractive -ExecutionPolicy Bypass -WindowStyle Hidden -File "'+(Join-Path $PSScriptRoot 'supervisor.ps1')+'" -Root "'+$Root+'"') -WorkingDirectory $Root
$backup=New-ScheduledTaskAction -Execute $exe -Argument ('-NoProfile -NonInteractive -ExecutionPolicy Bypass -WindowStyle Hidden -File "'+(Join-Path $PSScriptRoot 'backup.ps1')+'" -Root "'+$Root+'"') -WorkingDirectory $Root
$triggers=@((New-ScheduledTaskTrigger -Once -At (Get-Date).AddMinutes(5) -RepetitionInterval (New-TimeSpan -Hours 1)),(New-ScheduledTaskTrigger -Daily -At '22:00'))
Register-ScheduledTask -TaskName $names[0] -InputObject (New-ScheduledTask -Action $server -Trigger (New-ScheduledTaskTrigger -AtLogOn -User $identity) -Principal $principal -Settings $serverSettings -Description $description) -Force | Out-Null
Register-ScheduledTask -TaskName $names[1] -InputObject (New-ScheduledTask -Action $backup -Trigger $triggers -Principal $principal -Settings $settings -Description $description) -Force | Out-Null
Write-Output 'Inicio automático al iniciar sesión; respaldo cada hora y a las 22:00. Requiere equipo encendido y sesión Windows activa.'
