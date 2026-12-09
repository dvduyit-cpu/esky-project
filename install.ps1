$ErrorActionPreference = 'Stop'
$source = $PSScriptRoot
$target = Join-Path (Split-Path $source -Parent) 'esky-web'
if (Test-Path $target) { throw 'Thu muc esky-web da ton tai. Hay doi ten hoac sao luu truoc.' }
composer create-project laravel/laravel $target '^12.0' --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Composer create-project failed' }
foreach ($folder in @('app','routes','resources','database','public')) { Copy-Item (Join-Path $source $folder) -Destination $target -Recurse -Force }
New-Item -ItemType Directory -Force (Join-Path $target 'storage/app/private/templates') | Out-Null
Copy-Item (Join-Path $source 'templates/phieu.docx') (Join-Path $target 'storage/app/private/templates/phieu.docx')
Set-Location $target
composer require phpoffice/phpword --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'PHPWord installation failed' }
Write-Host 'Da tao du an. Chinh .env theo README, sau do chay migrate va tao tai khoan.'
