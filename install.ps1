$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
& "$PSScriptRoot\laragon.ps1" composer install --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Composer install failed' }
if (!(Test-Path .env)) { Copy-Item .env.example .env }
if (!(Select-String -Path .env -Pattern '^APP_KEY=.+$' -Quiet)) {
    & "$PSScriptRoot\laragon.ps1" artisan key:generate
    if ($LASTEXITCODE -ne 0) { throw 'Key generation failed' }
}
& "$PSScriptRoot\laragon.ps1" artisan migrate
if ($LASTEXITCODE -ne 0) { throw 'Migration failed. Kiem tra MySQL va .env.' }
& "$PSScriptRoot\laragon.ps1" artisan security:encrypt-files
if ($LASTEXITCODE -ne 0) { throw 'File encryption failed' }
& "$PSScriptRoot\laragon.ps1" artisan db:seed --class=EskySeeder
if ($LASTEXITCODE -ne 0) { throw 'Seeding failed' }
New-Item -ItemType Directory -Force storage/app/private/templates | Out-Null
Copy-Item templates/phieu.docx storage/app/private/templates/phieu.docx -Force
Write-Host 'Da cau hinh xong. Chay: powershell -ExecutionPolicy Bypass -File .\laragon.ps1'
