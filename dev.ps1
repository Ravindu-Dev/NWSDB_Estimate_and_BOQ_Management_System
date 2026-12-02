param(
    [ValidateSet('serve', 'full', 'php', 'composer', 'npm')]
    [string]$Tool = 'serve',
    [Parameter(ValueFromRemainingArguments = $true)]
    [string[]]$ToolArguments
)

$ErrorActionPreference = 'Stop'
$runtimeRoot = Join-Path $env:LOCALAPPDATA 'EstiBOQ\tools'
$phpDirectory = Join-Path $runtimeRoot 'php84'
$phpExecutable = Join-Path $phpDirectory 'php.exe'
if (-not (Test-Path -LiteralPath $phpExecutable)) {
    $pathPhp = Get-Command php -CommandType Application -ErrorAction SilentlyContinue | Select-Object -First 1
    if (-not $pathPhp) {
        throw 'Install PHP 8.3 or newer with BCMath and SQLite support, then add PHP to PATH.'
    }
    $phpExecutable = $pathPhp.Source
    $phpDirectory = Split-Path -Parent $phpExecutable
}
$originalPath = $env:PATH
Push-Location $PSScriptRoot
try {
    $env:PATH = $phpDirectory + ';' + $env:PATH
    switch ($Tool) {
        'serve' { & $phpExecutable artisan serve --host=127.0.0.1 --port=8000 @ToolArguments }
        'full' {
            $developmentPort = 8000
            if ($env:ESTIBOQ_DEV_PORT) {
                if (-not [int]::TryParse($env:ESTIBOQ_DEV_PORT, [ref]$developmentPort) -or $developmentPort -lt 1024 -or $developmentPort -gt 65535) {
                    throw 'ESTIBOQ_DEV_PORT must be an integer from 1024 to 65535.'
                }
            }
            $serverCommand = 'php artisan serve --host=127.0.0.1 --port=' + $developmentPort
            & (Join-Path $PSScriptRoot 'node_modules\.bin\concurrently.cmd') --kill-others --names 'Laravel,React' $serverCommand 'npm run dev'
        }
        'php' { & $phpExecutable @ToolArguments }
        'composer' {
            $bundledComposer = Join-Path $runtimeRoot 'composer.phar'
            if (Test-Path -LiteralPath $bundledComposer) {
                & $phpExecutable $bundledComposer @ToolArguments
            } else {
                $pathComposer = Get-Command composer -CommandType Application -ErrorAction SilentlyContinue | Select-Object -First 1
                if (-not $pathComposer) { throw 'Install Composer 2 and add it to PATH.' }
                & $pathComposer.Source @ToolArguments
            }
        }
        'npm' { & npm.cmd @ToolArguments }
    }
    $toolExitCode = $LASTEXITCODE
} finally {
    $env:PATH = $originalPath
    Pop-Location
}
exit $toolExitCode
