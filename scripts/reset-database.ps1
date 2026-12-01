param(
    [string]$MySqlPath = 'mysql',
    [string]$HostName = '127.0.0.1',
    [int]$Port = 3306,
    [string]$User = 'root',
    [switch]$NoPassword,
    [switch]$Force
)

$ErrorActionPreference = 'Stop'
$projectRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$createScript = Join-Path $projectRoot 'create.sql'
$loadScript = Join-Path $projectRoot 'load.sql'

foreach ($requiredPath in @($createScript, $loadScript, (Join-Path $projectRoot 'data'))) {
    if (-not (Test-Path -LiteralPath $requiredPath)) {
        throw "Required reset input is missing: $requiredPath"
    }
}

if (-not $Force) {
    Write-Warning 'This resets only the local database named balanceboard. All current rows in that database will be replaced with the supplied dummy CSV data.'
    $answer = Read-Host 'Type RESET to continue'
    if ($answer -cne 'RESET') {
        Write-Host 'Reset canceled.'
        exit 0
    }
}

$mysqlCommand = Get-Command $MySqlPath -ErrorAction Stop
$commonArguments = @('--protocol=tcp', "--host=$HostName", "--port=$Port", "--user=$User", '--local-infile=1')
if (-not $NoPassword) {
    $commonArguments += '--password'
}

$createForMySql = $createScript.Replace('\', '/')
$loadForMySql = $loadScript.Replace('\', '/')

& $mysqlCommand.Source @commonArguments --execute="SOURCE $createForMySql;"
if ($LASTEXITCODE -ne 0) { throw 'create.sql failed.' }

& $mysqlCommand.Source @commonArguments --execute="SOURCE $loadForMySql;"
if ($LASTEXITCODE -ne 0) { throw 'load.sql failed.' }

Write-Host 'BalanceBoard was restored to the supplied dummy dataset.'

