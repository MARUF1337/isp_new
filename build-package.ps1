# MINJU ISP BILLING — cPanel Shared Hosting Deployment Package
# ============================================================
# Creates a production-ready zip: source + vendor + compiled assets,
# excluding dev-only files (git, node tools, local caches, logs).

param(
    [string]$ProjectRoot = "E:\Project\Billing Software\minju-isp",
    [string]$OutputDir   = "E:\Project\Billing Software\dist"
)

$ErrorActionPreference = "Stop"

if (-not (Test-Path $ProjectRoot)) { throw "Project root not found: $ProjectRoot" }
if (-not (Test-Path "$ProjectRoot\vendor")) { throw "vendor/ missing — run composer install first" }
if (-not (Test-Path "$ProjectRoot\public\build\manifest.json")) { throw "public/build/manifest.json missing" }

New-Item -ItemType Directory -Force -Path $OutputDir | Out-Null
$stamp   = Get-Date -Format "yyyyMMdd-HHmm"
$staging = Join-Path $env:TEMP "minju-isp-pkg-$stamp"
$outZip  = Join-Path $OutputDir "minju-isp-cpanel-$stamp.zip"

if (Test-Path $staging) { Remove-Item $staging -Recurse -Force }

Write-Host "[1/4] Copying project to staging..."
 robocopy $ProjectRoot $staging /E /NFL /NDL /NJH /NJS /NP |
    Out-Null

Write-Host "[2/4] Removing dev-only files from staging..."
$excludes = @(
    ".git", ".github", ".idea", ".vscode",
    "node_modules",
    "storage\logs\*.log",
    "storage\framework\views\*.php",
    "storage\framework\sessions\*",
    "storage\framework\cache\data\*",
    "bootstrap\cache\*.php"
)
foreach ($e in $excludes) {
    $p = Join-Path $staging $e
    if ($e -like "*.log") { Get-ChildItem (Split-Path $p) -Filter (Split-Path $e -Leaf) -ErrorAction SilentlyContinue | Remove-Item -Force -ErrorAction SilentlyContinue }
    elseif ($e -like "*\*") { if (Test-Path $p) { Remove-Item $p -Recurse -Force } }
}
# keep empty cache dirs with .gitignore so structure persists
foreach ($d in @(
    "storage\framework\sessions",
    "storage\framework\cache\data",
    "storage\framework\views",
    "bootstrap\cache"
)) {
    $p = Join-Path $staging $d
    if (-not (Test-Path $p)) { New-Item -ItemType Directory -Force -Path $p | Out-Null }
    $gi = Join-Path $p ".gitignore"
    if (-not (Test-Path $gi)) { Set-Content -Path $gi -Value "*`n!.gitignore" }
}

Write-Host "[3/4] Sanitizing .env for distribution..."
$envPath = Join-Path $staging ".env"
$envDist = Join-Path $staging ".env.example"
if (Test-Path $envPath) {
    $envContent = Get-Content $envPath -Raw
    $envContent = $envContent -replace "(?m)^APP_KEY=.*$", "APP_KEY="
    $envContent = $envContent -replace "(?m)^DB_DATABASE=.*$", "DB_DATABASE="
    $envContent = $envContent -replace "(?m)^DB_USERNAME=.*$", "DB_USERNAME="
    $envContent = $envContent -replace "(?m)^DB_PASSWORD=.*$", "DB_PASSWORD="
    $envContent = $envContent -replace "(?m)^APP_ENV=.*$",  "APP_ENV=production"
    Set-Content -Path $envDist -Value $envContent -NoNewline
    Remove-Item $envPath -Force   # never ship real credentials
}

Write-Host "[4/4] Compressing..."
Compress-Archive -Path "$staging\*" -DestinationPath $outZip -Force
Remove-Item $staging -Recurse -Force

$size = "{0:N1} MB" -f ((Get-Item $outZip).Length / 1MB)
Write-Host ""
Write-Host "PACKAGE READY: $outZip ($size)"
