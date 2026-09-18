<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../app/models/DtcCatalog.php';

$catalog = new DtcCatalog();
if ($catalog->importedCount() !== 70) {
    throw new RuntimeException('No se cargaron los 70 códigos del diccionario DTC');
}
$known = $catalog->lookup(' p-0300 ');
if ($known['code'] !== 'P0300' || !$known['known'] || !str_contains($known['meaning'], 'encendido')) {
    throw new RuntimeException('No se interpretó el código conocido');
}
$imported = $catalog->lookup('P0102');
if (!$imported['known'] || $imported['category'] === null || $imported['causes'] === null || $imported['symptoms'] === null || $imported['severity'] !== 'Diagnóstico requerido') {
    throw new RuntimeException('El código importado no incluye todos sus datos de diagnóstico');
}
$unknown = $catalog->lookup('U1234');
if ($unknown['known'] || $unknown['system'] !== 'Comunicación entre unidades electrónicas') {
    throw new RuntimeException('No se clasificó el código desconocido');
}
if (!str_contains($unknown['recommendation'], 'Acude al taller')) {
    throw new RuntimeException('El código sin información no recomienda acudir al taller');
}
foreach (['', '0300', 'P300', 'P09999', 'Z0300', '<script>'] as $invalid) {
    try {
        $catalog->lookup($invalid);
        throw new RuntimeException('Se aceptó un código inválido: ' . $invalid);
    } catch (InvalidArgumentException) {}
}
echo "Catálogo DTC verificado.\n";
