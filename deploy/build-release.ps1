<#
.SYNOPSIS
    Builds an upload-ready zip for cPanel / shared hosting (no SSH, no Node on the server).

.DESCRIPTION
    Packs the last commit (HEAD) with production PHP dependencies (vendor/), compiled
    front-end assets (public/build) and Filament assets. .env, tests, node_modules and
    git history are left out.

    Usage (from the project root, on your PC):
        powershell -ExecutionPolicy Bypass -File deploy\build-release.ps1

    Result: releases\bittech-<date>-<commit>.zip   → upload and follow DEPLOYMENT.md (cPanel).

.PARAMETER Php
    Path to php.exe (default: php on PATH, falling back to XAMPP).

.PARAMETER Composer
    Path to composer.phar (auto-detected when omitted).

.PARAMETER AllowDirty
    Build even if there are uncommitted changes (they are NOT included either way).
#>
param(
    [string]$Php = '',
    [string]$Composer = '',
    [switch]$AllowDirty
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

function Step($text) { Write-Host "==> $text" -ForegroundColor Cyan }
function Run($exe, [string[]]$arguments) {
    & $exe @arguments
    if ($LASTEXITCODE -ne 0) { throw "$exe $($arguments -join ' ') failed with exit code $LASTEXITCODE" }
}

if (-not $Php) {
    $Php = if (Get-Command php -ErrorAction SilentlyContinue) { 'php' } elseif (Test-Path 'C:\xampp\php\php.exe') { 'C:\xampp\php\php.exe' } else { throw 'php not found: pass -Php C:\path\to\php.exe' }
}
if (-not $Composer) {
    $onPath = (Get-Command composer -ErrorAction SilentlyContinue).Source
    $candidates = @()
    if ($onPath) { $candidates += (Join-Path (Split-Path $onPath) 'composer.phar') }
    $candidates += 'C:\php82\composer.phar', 'C:\ProgramData\ComposerSetup\bin\composer.phar', "$env:APPDATA\Composer\composer.phar"
    $Composer = $candidates | Where-Object { Test-Path $_ } | Select-Object -First 1
    if (-not $Composer) { throw 'composer.phar not found: pass -Composer C:\path\to\composer.phar' }
}
$composer = $Composer

# --- 1. Only committed code is shipped -------------------------------------------------
$dirty = git status --porcelain
if ($dirty -and -not $AllowDirty) {
    throw "Uncommitted changes found. Commit them first (or pass -AllowDirty to ship HEAD anyway):`n$dirty"
}
$commit = (git rev-parse --short HEAD).Trim()
$stamp = Get-Date -Format 'yyyyMMdd-HHmm'
$name = "bittech-$stamp-$commit"

$work = Join-Path ([IO.Path]::GetTempPath()) $name
$app = Join-Path $work 'app'
if (Test-Path $work) { Remove-Item $work -Recurse -Force }
New-Item -ItemType Directory -Path $app | Out-Null

Step "Exporting commit $commit"
Run git @('archive', '--format=zip', '-o', "$work\src.zip", 'HEAD')
Expand-Archive "$work\src.zip" -DestinationPath $app
Remove-Item "$work\src.zip"

# --- 2. Front-end assets (built from the same source) ---------------------------------
Step 'Building front-end assets'
Run npm @('run', 'build')
Copy-Item "$root\public\build" "$app\public\build" -Recurse

# --- 3. Production PHP dependencies (+ Filament assets via post-autoload-dump) --------
Step 'Installing production PHP dependencies'
Push-Location $app
try {
    Run $Php @($composer, 'install', '--no-dev', '--prefer-dist', '--optimize-autoloader', '--no-interaction', '--no-progress')
} finally {
    Pop-Location
}

# --- 4. Strip what the server does not need ------------------------------------------
Step 'Removing development files'
foreach ($path in @('tests', '.github', 'node_modules', 'phpunit.xml', 'docker-compose.yml', '.editorconfig', '.gitattributes')) {
    $p = Join-Path $app $path
    if (Test-Path $p) { Remove-Item $p -Recurse -Force }
}
# Empty runtime folders must exist on the server.
foreach ($dir in @('storage\app\public', 'storage\framework\cache\data', 'storage\framework\sessions', 'storage\framework\views', 'storage\logs', 'bootstrap\cache')) {
    New-Item -ItemType Directory -Force -Path (Join-Path $app $dir) | Out-Null
}
Get-ChildItem "$app\storage\framework\views", "$app\bootstrap\cache" -File -Exclude '.gitignore' | Remove-Item -Force
if (Test-Path "$app\.env") { Remove-Item "$app\.env" -Force }

# --- 5. Zip ----------------------------------------------------------------------------
$outDir = Join-Path $root 'releases'
New-Item -ItemType Directory -Force -Path $outDir | Out-Null
$zip = Join-Path $outDir "$name.zip"
Step 'Creating zip'
# Windows' bundled bsdtar writes real zip files and keeps dotfiles such as public/.htaccess.
Run tar @('-a', '-c', '-f', $zip, '-C', $app, '.')

Remove-Item $work -Recurse -Force
$size = '{0:N1} MB' -f ((Get-Item $zip).Length / 1MB)
Write-Host ''
Write-Host "Release ready: $zip ($size)" -ForegroundColor Green
Write-Host 'Next: upload it in cPanel File Manager and follow "Deploying on cPanel" in DEPLOYMENT.md.'
