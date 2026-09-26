$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot
if (-not (Test-Path -LiteralPath '.env')) {
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    $secretBytes = New-Object byte[] 32
    $rng.GetBytes($secretBytes)
    $rootSecret = [BitConverter]::ToString($secretBytes).Replace('-', '')
    $rng.GetBytes($secretBytes)
    $appSecret = [BitConverter]::ToString($secretBytes).Replace('-', '')
    $rng.Dispose()
    $configuration = Get-Content -LiteralPath '.env.example' -Raw
    $configuration = $configuration.Replace('replace_with_random_alphanumeric_secret', $rootSecret).Replace('replace_with_another_random_alphanumeric_secret', $appSecret)
    [IO.File]::WriteAllText((Join-Path $PSScriptRoot '.env'), $configuration, [Text.UTF8Encoding]::new($false))
    Write-Host 'Created .env with generated database passwords.'
}
docker compose --profile tools up -d --build
if ($LASTEXITCODE -ne 0) { throw 'Docker startup failed. Check Docker Desktop and the output above.' }
Write-Host 'FixFlow KKU: http://localhost:8090 | phpMyAdmin: http://localhost:8091'
