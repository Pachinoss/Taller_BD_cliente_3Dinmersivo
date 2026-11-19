param(
    [string]$PublicUrl = 'https://tallerperformance.dpdns.org'
)
$ErrorActionPreference = 'Stop'
$origin = [uri]$PublicUrl
if ($origin.Scheme -ne 'https' -or $origin.AbsolutePath -ne '/' -or $origin.Query -or $origin.Fragment -or $origin.UserInfo) {
    throw 'Indica un origen HTTPS sin ruta, usuario, consulta ni fragmento.'
}
$root = Split-Path -Parent $PSScriptRoot
$output = Join-Path $root 'dist'
New-Item -ItemType Directory -Path $output -Force | Out-Null
$archivePath = Join-Path $output 'tallerperformance-produccion.zip'
if (Test-Path -LiteralPath $archivePath) {
    throw 'El ZIP ya existe. Renómbralo antes de crear una nueva versión.'
}
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem
$files = [System.Collections.Generic.List[string]]::new()
foreach ($file in @('index.php', '.htaccess', 'COPYRIGHT.txt', 'composer.json', 'composer.lock',
    'img/Logo.png', 'img/Logo.webp', 'img/admin-taller-persiana.webp',
    'img/facebook.svg', 'img/instagram.svg', 'img/tiktok.svg',
    'public/models/audi.glb', 'public/img/engine-bay-v2.png', 'public/uploads/vehicles/.htaccess',
    'bin/check-production.php', 'bin/check-database.php', 'bin/set-admin-password.php',
    'bin/send_appointment_reminders.php')) { $files.Add($file) }
foreach ($folder in @('app', 'config', 'public/css', 'public/js', 'vendor')) {
    Get-ChildItem -LiteralPath (Join-Path $root $folder) -File -Recurse | ForEach-Object {
        $relative = $_.FullName.Substring($root.Length + 1).Replace('\', '/')
        if ($relative -match '(^|/)(\.|tests?/|examples?/)' -or
            $relative -match '\.(md|log|bak|sql)$' -or $relative -eq 'config/migrate.php') { return }
        $files.Add($relative)
    }
}
if (!(Test-Path -LiteralPath (Join-Path $root 'vendor/autoload.php'))) { throw 'Falta vendor/autoload.php; instala las dependencias con Composer.' }
$archive = [System.IO.Compression.ZipFile]::Open($archivePath, [System.IO.Compression.ZipArchiveMode]::Create)
try {
    foreach ($relative in ($files | Sort-Object -Unique)) {
        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($archive, (Join-Path $root $relative), $relative, [System.IO.Compression.CompressionLevel]::Optimal) | Out-Null
    }
    # Siempre generar la configuración desde la plantilla; nunca leer el .env local.
    $template = [System.IO.File]::ReadAllText((Join-Path $root '.env.example'))
    $template = $template -replace '(?m)^APP_PUBLIC_URL=.*$', ('APP_PUBLIC_URL="' + $origin.GetLeftPart([System.UriPartial]::Authority) + '"')
    foreach ($name in @('.env', '.env.example')) {
        $entry = $archive.CreateEntry($name)
        $writer = [System.IO.StreamWriter]::new($entry.Open(), [System.Text.UTF8Encoding]::new($false))
        try { $writer.Write($template) } finally { $writer.Dispose() }
    }
} finally { $archive.Dispose() }
# Esquema independiente para phpMyAdmin, sin CREATE DATABASE ni USE: seleccionar
# la base asignada por el alojamiento antes de importar. Nunca incluye datos locales.
$schema = [System.IO.File]::ReadAllText((Join-Path $root 'SQL/00_instalacion_completa.sql'))
$schema = $schema -replace '(?ms)^CREATE DATABASE IF NOT EXISTS.*?;\r?\n', ''
$schema = $schema -replace '(?m)^USE .*;\r?\n', ''
[System.IO.File]::WriteAllText((Join-Path $output 'instalacion-nueva-mysql8.sql'), $schema, [System.Text.UTF8Encoding]::new($false))
Copy-Item -LiteralPath (Join-Path $root 'docs/despliegue-produccion.md') -Destination (Join-Path $output 'LEEME-ANTES-DE-SUBIR.md')
$hash = (Get-FileHash -LiteralPath $archivePath -Algorithm SHA256).Hash.ToLowerInvariant()
[System.IO.File]::WriteAllText((Join-Path $output 'SHA256SUMS.txt'), "$hash  tallerperformance-produccion.zip`n", [System.Text.UTF8Encoding]::new($false))
Write-Output "Paquete: $archivePath"
Write-Output "SHA256: $hash"
