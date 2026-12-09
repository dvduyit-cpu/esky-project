param(
    [ValidateSet('serve', 'artisan', 'composer')]
    [string]$Action = 'serve',
    [Parameter(ValueFromRemainingArguments = $true)]
    [string[]]$Arguments
)
$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
$laragonRoot = if ($env:LARAGON_ROOT) { $env:LARAGON_ROOT } else { 'C:\laragon' }
$php = Get-ChildItem (Join-Path $laragonRoot 'bin\php') -Filter php.exe -Recurse |
    Where-Object { $_.Directory.Name -match '^php-8\.[2-9]\.' } |
    Sort-Object { [version]([regex]::Match($_.Directory.Name, '\d+\.\d+\.\d+').Value) } -Descending |
    Select-Object -First 1
if (!$php) { throw 'Can PHP >= 8.2 trong Laragon. Dat LARAGON_ROOT neu Laragon o thu muc khac.' }
$env:Path = $php.Directory.FullName + ';' + $env:Path
switch ($Action) {
    'serve' { & $php.FullName artisan serve --host=127.0.0.1 --port=8000 @Arguments }
    'artisan' { & $php.FullName artisan @Arguments }
    'composer' { & $php.FullName (Join-Path $laragonRoot 'bin\composer\composer.phar') @Arguments }
}
exit $LASTEXITCODE
