$ErrorActionPreference = 'Stop'
$workerRunner = Join-Path $PSScriptRoot 'run.ps1'
$workerUser = [System.Security.Principal.WindowsIdentity]::GetCurrent().Name
$workerAction = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument ('-NoProfile -WindowStyle Hidden -File "' + $workerRunner + '" --limit 1')
$workerTriggers = @('06:00','12:00','18:00') | ForEach-Object { New-ScheduledTaskTrigger -Daily -At $_ }
$workerPrincipal = New-ScheduledTaskPrincipal -UserId $workerUser -LogonType Interactive -RunLevel Limited
$workerSettings = New-ScheduledTaskSettingsSet -StartWhenAvailable -MultipleInstances IgnoreNew -ExecutionTimeLimit (New-TimeSpan -Hours 2) -AllowStartIfOnBatteries -DontStopIfGoingOnBatteries
Register-ScheduledTask -TaskName 'SeputarFranchise - Draf Berita AI Lokal' -Action $workerAction -Trigger $workerTriggers -Principal $workerPrincipal -Settings $workerSettings -Description 'Buat maksimal 1 draf tiap jadwal 06, 12, 18 WIB dari 7 hari terakhir; maksimal 3 draf aktif per hari.' -Force
