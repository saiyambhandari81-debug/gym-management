# FitLife Gym — PHP built-in server (from project root)
$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $root

$php = $null
foreach ($c in @(
    "C:\wamp64\bin\php\php8.3.28\php.exe",
    "C:\wamp64\bin\php\php8.4.15\php.exe",
    "C:\wamp64\bin\php\php8.5.0\php.exe",
    "C:\xampp\php\php.exe"
)) {
    if (Test-Path $c) { $php = $c; break }
}
if (-not $php) { $php = (Get-Command php -ErrorAction SilentlyContinue).Source }
if (-not $php) {
    Write-Host "PHP not found. Install WAMP/XAMPP or add PHP to PATH." -ForegroundColor Red
    exit 1
}

$port = if ($env:GYM_PORT) { $env:GYM_PORT } else { "8080" }
Write-Host "Starting http://localhost:$port/ (Ctrl+C to stop)" -ForegroundColor Green
Write-Host "Using: $php"
& $php -S "localhost:$port"
