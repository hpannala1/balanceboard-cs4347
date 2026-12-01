param(
    [string]$PhpPath = 'php',
    [int]$Port = 8000
)

$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$configPath = Join-Path $projectRoot 'config\database.php'

if (-not (Test-Path -LiteralPath $configPath)) {
    throw 'Missing config/database.php. Copy config/database.example.php and enter your local MySQL settings.'
}

$phpCommand = Get-Command $PhpPath -ErrorAction Stop
$phpExecutable = $phpCommand.Source
$phpModules = & $phpExecutable -m
$phpArguments = @()

if ($phpModules -notcontains 'pdo_mysql') {
    $phpDirectory = Split-Path -Parent $phpExecutable
    $extensionDirectory = Join-Path $phpDirectory 'ext'
    $pdoMySqlExtension = Join-Path $extensionDirectory 'php_pdo_mysql.dll'
    if (-not (Test-Path -LiteralPath $pdoMySqlExtension)) {
        throw 'PHP is installed, but the pdo_mysql extension is unavailable. Enable or install PDO MySQL before starting BalanceBoard.'
    }
    $phpArguments += @('-d', "extension_dir=$extensionDirectory", '-d', 'extension=pdo_mysql')
}

$phpArguments += @('-S', "127.0.0.1:$Port", '-t', $projectRoot)
Write-Host "BalanceBoard: http://127.0.0.1:$Port/index.php"
Write-Host 'Press Ctrl+C to stop the server.'
& $phpExecutable @phpArguments

