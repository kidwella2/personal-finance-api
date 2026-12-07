$ErrorActionPreference = 'Stop'
$stage2 = Join-Path $PSScriptRoot '..\..\stage2'
$envFile = Join-Path $stage2 '.env.docker'
$composeFile = Join-Path $stage2 'compose.yaml'

if (-not (Get-Command node -ErrorAction SilentlyContinue)) {
    throw 'Node.js is required.'
}
if (-not (Test-Path $envFile)) {
    throw 'Run code/stage2/setup.sh first.'
}

$composeArgs = @('compose', '--project-directory', $stage2, '--env-file', $envFile, '-f', $composeFile)
& docker @composeArgs exec -T app sh -c 'test ! -f bootstrap/cache/config.php'
if ($LASTEXITCODE -ne 0) {
    throw 'Could not verify the Docker app configuration. Ensure it is running and its configuration is not cached.'
}
& docker @composeArgs exec -T app php artisan migrate:fresh --seed --force
if ($LASTEXITCODE -ne 0) {
    throw 'Stage 2 database reset failed; tests were not run.'
}

$oldApiBaseUrl = $env:API_BASE_URL
$oldResultsFile = $env:RESULTS_FILE
Push-Location (Join-Path $PSScriptRoot '..\..\..')
try {
    $env:API_BASE_URL = 'http://127.0.0.1:8001'
    $env:RESULTS_FILE = 'code\tests\javascript\stage2_test_results.txt'
    & node (Join-Path $PSScriptRoot 'test_runner.js') @args
    if ($LASTEXITCODE -ne 0) {
        throw 'Stage 2 acceptance tests failed.'
    }
} finally {
    $env:API_BASE_URL = $oldApiBaseUrl
    $env:RESULTS_FILE = $oldResultsFile
    Pop-Location
}
