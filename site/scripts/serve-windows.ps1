# Florista site (Baianati): run the site locally on http://127.0.0.1:8000 (Windows).
#   powershell -ExecutionPolicy Bypass -File site\scripts\serve-windows.ps1
# Starts MySQL (dev-windows.ps1), php-cgi on 127.0.0.1:9123 and Caddy in front of it (see Caddyfile for why).
# Stopping this script (Ctrl+C) also stops php-cgi.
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
$cgi = Start-Process -FilePath $phpCgi -ArgumentList '-b', '127.0.0.1:9123' -WindowStyle Hidden -PassThru
try {
    & $caddy run --config (Join-Path $PSScriptRoot 'Caddyfile') --adapter caddyfile
} finally {
    Stop-Process -Id $cgi.Id -ErrorAction SilentlyContinue
}
