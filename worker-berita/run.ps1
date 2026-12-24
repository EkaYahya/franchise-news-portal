$ErrorActionPreference = 'Stop'
$workerData = Join-Path $env:LOCALAPPDATA 'SeputarFranchiseNews'
$workerPython = Join-Path $workerData 'venv\Scripts\python.exe'
$workerLog = Join-Path $workerData ('worker-' + (Get-Date -Format 'yyyy-MM-dd') + '.log')
$workerScript = Join-Path $PSScriptRoot 'worker.py'
$env:PYTHONUTF8 = '1'
& $workerPython -u $workerScript @args 2>&1 | Out-File -LiteralPath $workerLog -Append -Encoding utf8
exit $LASTEXITCODE
