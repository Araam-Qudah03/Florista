# Florista site (Baianati): local development helpers for Windows.
#   powershell -ExecutionPolicy Bypass -File site\scripts\dev-windows.ps1
# 1. Starts the project's own MySQL 8.4 on 127.0.0.1:3307 (data outside OneDrive) if it is not running.
# 2. Makes sure site\vendor and site\node_modules are links to a folder outside OneDrive
#    (OneDrive locks freshly downloaded files, which breaks composer and npm inside the synced folder).
# No passwords here: they live in .env, copied from %USERPROFILE%\baianati-secrets\florista\local-mysql.env.
$ErrorActionPreference = 'Stop'
$site  = Split-Path $PSScriptRoot -Parent
$data  = Join-Path $env:USERPROFILE 'baianati-data'
$mysql = 'C:\Program Files\MySQL\MySQL Server 8.4\bin\mysqld.exe'
$cnf   = Join-Path $data 'florista-mysql\my.ini'
$deps  = Join-Path $data 'florista-site-deps'

if (-not (Get-NetTCPConnection -LocalPort 3307 -State Listen -ErrorAction SilentlyContinue)) {
    if (-not (Test-Path $cnf)) { throw "MySQL config not found: $cnf (see docs/MIGRATION-LOG.md, Step 5)" }
    Start-Process -FilePath $mysql -ArgumentList "--defaults-file=`"$cnf`"" -WindowStyle Hidden
    for ($i = 0; $i -lt 30 -and -not (Get-NetTCPConnection -LocalPort 3307 -State Listen -ErrorAction SilentlyContinue); $i++) { Start-Sleep 1 }
    Write-Host 'MySQL started on 127.0.0.1:3307'
} else { Write-Host 'MySQL already running on 127.0.0.1:3307' }

foreach ($name in 'vendor', 'node_modules') {
    $link = Join-Path $site $name; $target = Join-Path $deps $name
    New-Item -ItemType Directory -Force $target | Out-Null
    $item = Get-Item $link -Force -ErrorAction SilentlyContinue
    if (-not $item) { New-Item -ItemType Junction -Path $link -Target $target | Out-Null; Write-Host "linked $name -> $target" }
    elseif ($item.LinkType -ne 'Junction') { Write-Warning "$link is a real folder; move it to $target and run again" }
}
