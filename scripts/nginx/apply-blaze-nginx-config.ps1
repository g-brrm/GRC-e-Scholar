$ErrorActionPreference = 'Stop'

$sourceServer = 'E:\attendance-grcV2\scripts\nginx\grc-attendance-blaze.conf'

function Resolve-NginxExe {
    $candidates = @(
        'C:\nginx\nginx.exe',
        'C:\laragon\bin\nginx\nginx.exe',
        'C:\tools\nginx\nginx.exe'
    )

    $wingetRoot = Join-Path $env:LOCALAPPDATA 'Microsoft\WinGet\Packages'
    if (Test-Path $wingetRoot) {
        $wingetMatch = Get-ChildItem -Path $wingetRoot -Recurse -Filter nginx.exe -ErrorAction SilentlyContinue |
            Sort-Object LastWriteTime -Descending |
            Select-Object -First 1 -ExpandProperty FullName
        if ($wingetMatch) {
            $candidates += $wingetMatch
        }
    }

    return $candidates | Where-Object { Test-Path $_ } | Select-Object -First 1
}

$nginxExe = Resolve-NginxExe
if (-not $nginxExe) {
    Write-Host 'Nginx executable not found. Install Nginx first, then run this script again.'
    exit 1
}

$nginxRoot = Split-Path -Parent $nginxExe
$confDir = Join-Path $nginxRoot 'conf'
$nginxConf = Join-Path $confDir 'nginx.conf'
$sitesDir = Join-Path $confDir 'sites-enabled'

if (-not (Test-Path $nginxConf)) {
    Write-Host "nginx.conf not found at $nginxConf"
    exit 1
}

if (-not (Test-Path $sitesDir)) {
    New-Item -ItemType Directory -Path $sitesDir | Out-Null
}

Copy-Item -Path $sourceServer -Destination (Join-Path $sitesDir 'grc-attendance-blaze.conf') -Force

$backupPath = "$nginxConf.bak.$((Get-Date).ToString('yyyyMMdd-HHmmss'))"
Copy-Item -Path $nginxConf -Destination $backupPath -Force

$nginxText = Get-Content -Path $nginxConf -Raw

if ($nginxText -notmatch 'include\s+sites-enabled/\*\.conf;') {
    $nginxText = $nginxText -replace '(http\s*\{\s*[\r\n]+\s*include\s+mime\.types;\s*[\r\n]+)', "`$1    include       sites-enabled/*.conf;`r`n"
}

if ($nginxText -match 'listen\s+80;') {
    $nginxText = [regex]::Replace($nginxText, 'listen\s+80;', 'listen 8081;', 1)
}

$utf8NoBom = New-Object System.Text.UTF8Encoding($false)
[System.IO.File]::WriteAllText($nginxConf, $nginxText, $utf8NoBom)

Write-Host "Nginx root: $nginxRoot"
Write-Host "Copied: $(Join-Path $sitesDir 'grc-attendance-blaze.conf')"
Write-Host "Backup: $backupPath"

& $nginxExe -t -p $nginxRoot -c conf/nginx.conf
if ($LASTEXITCODE -ne 0) {
    Write-Host 'nginx -t failed. Restoring backup.'
    Copy-Item -Path $backupPath -Destination $nginxConf -Force
    exit 1
}

$runningNginx = Get-Process nginx -ErrorAction SilentlyContinue
if ($runningNginx) {
    & $nginxExe -s reload -p $nginxRoot -c conf/nginx.conf
    Write-Host 'Nginx reloaded.'
} else {
    Start-Process -FilePath $nginxExe -ArgumentList "-p `"$nginxRoot`" -c conf/nginx.conf" -WindowStyle Hidden
    Write-Host 'Nginx started.'
}

Write-Host ''
Write-Host 'Open this URL for Blaze + Nginx:'
Write-Host 'http://127.0.0.1:8080'
Write-Host ''
Write-Host 'Keep your Laravel app running on:'
Write-Host 'http://127.0.0.1:8000'
