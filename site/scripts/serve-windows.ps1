# Florista site (Baianati): run the site locally on http://127.0.0.1:8000 (Windows).
#   powershell -ExecutionPolicy Bypass -File site\scripts\serve-windows.ps1
#   ... -Lan   also serves the dashboard app's API (/api/* only) on this computer's Wi-Fi address, port 8000,
#              for a real phone on the same network (Caddyfile.lan)
# Starts MySQL (dev-windows.ps1), php-cgi on 127.0.0.1:9123 and Caddy in front of it (see Caddyfile for why).
# Stopping this script (Ctrl+C) also stops php-cgi.
param([switch]$Lan)
$ErrorActionPreference = 'Stop'
$site = Split-Path $PSScriptRoot -Parent
& (Join-Path $PSScriptRoot 'dev-windows.ps1')

# Fall back to winget's folders: a shell opened before an install does not have them on PATH yet
$links = Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Links'
$php = (Get-Command php -ErrorAction SilentlyContinue).Source
if (-not $php) { $php = (Get-ChildItem (Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages\PHP.PHP.NTS.8.5*\php.exe')).FullName }
$caddy = (Get-Command caddy -ErrorAction SilentlyContinue).Source
if (-not $caddy) { $caddy = Join-Path $links 'caddy.exe' }
$phpCgi = Join-Path (Split-Path $php -Parent) 'php-cgi.exe'
$env:PHP_FCGI_MAX_REQUESTS = '0'   # php-cgi otherwise exits after 500 requests
$env:FLORISTA_PUBLIC = (Join-Path $site 'public')
$config = 'Caddyfile'
if ($Lan) {
    # The Wi-Fi adapter's address (a private network address), not a virtual adapter's
    $env:FLORISTA_LAN_IP = (Get-NetIPAddress -AddressFamily IPv4 -InterfaceAlias 'Wi-Fi*' |
        Where-Object { $_.IPAddress -notlike '169.254*' } | Select-Object -First 1).IPAddress
    if (-not $env:FLORISTA_LAN_IP) { throw 'No Wi-Fi address found.' }
    $config = 'Caddyfile.lan'
    $env:FLORISTA_APK_DIR = Join-Path $env:USERPROFILE 'baianati-data\florista-app-build\apk'
    Write-Host "Dashboard app API on the network: http://$($env:FLORISTA_LAN_IP):8000/api/v1"
    Write-Host "Phone build of the app: http://$($env:FLORISTA_LAN_IP):8000/florista-dashboard.apk"
}
$cgi = Start-Process -FilePath $phpCgi -ArgumentList '-b', '127.0.0.1:9123' -WindowStyle Hidden -PassThru
try {
    & $caddy run --config (Join-Path $PSScriptRoot $config) --adapter caddyfile
} finally {
    Stop-Process -Id $cgi.Id -ErrorAction SilentlyContinue
}
