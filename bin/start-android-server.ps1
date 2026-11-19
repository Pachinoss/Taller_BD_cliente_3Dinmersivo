$ErrorActionPreference = 'Stop'
$project = Split-Path -Parent $PSScriptRoot
$php = 'C:/xampp/php/php.exe'
$env:APP_ENV = 'local'
$env:APP_BASE_PATH = '/Taller_BD_cliente'
$env:DB_SOCKET = ''
& $php -S 127.0.0.1:8787 -t $project "$PSScriptRoot/preview-router.php"
