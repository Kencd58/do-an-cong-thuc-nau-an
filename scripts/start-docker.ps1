param([switch]$CheckOnly)
$ErrorActionPreference = 'Stop'
Set-Location "$PSScriptRoot\.."
if (!(Test-Path .docker-local)) {
    New-Item -ItemType Directory .docker-local | Out-Null
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    function New-CookingSecret {
        $bytes = New-Object byte[] 32
        $rng.GetBytes($bytes)
        [Convert]::ToBase64String($bytes)
    }
    $password = New-CookingSecret
    @"
MYSQL_DATABASE=cookingweb
MYSQL_USER=cooking
MYSQL_PASSWORD=$password
MYSQL_RANDOM_ROOT_PASSWORD=yes
"@ | Set-Content .docker-local/mysql.env -Encoding ascii
    @"
APP_NAME=CookingWeb
APP_ENV=local
APP_KEY=base64:$(New-CookingSecret)
APP_URL=http://127.0.0.1:8080
APP_LOCALE=vi
HASH_DRIVER=argon2id
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=cookingweb
DB_USERNAME=cooking
DB_PASSWORD=$password
SESSION_DRIVER=file
SESSION_COOKIE=cookingweb_docker_session
CACHE_STORE=file
QUEUE_CONNECTION=sync
LOG_CHANNEL=stderr
"@ | Set-Content .docker-local/app.env -Encoding ascii
    $rng.Dispose()
}
docker compose config --quiet
if ($LASTEXITCODE) { throw 'Invalid Docker Compose configuration' }
if ($CheckOnly) { return }
docker compose up -d --build
if ($LASTEXITCODE) { throw 'Check Docker Desktop and the build output above.' }
for ($i = 0; $i -lt 30; $i++) {
    try {
        $page = Invoke-WebRequest http://127.0.0.1:8080/ -UseBasicParsing -TimeoutSec 4
        if ($page.StatusCode -eq 200) {
            Write-Host 'CookingWeb HTTP 200 - http://127.0.0.1:8080/'
            return
        }
    } catch { Start-Sleep -Seconds 2 }
}
docker compose logs --tail 30 app
throw 'CookingWeb did not return HTTP 200.'
