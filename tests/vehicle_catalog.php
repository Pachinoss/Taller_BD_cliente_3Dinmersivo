<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/models/VehicleCatalog.php';
$db = (new Database())->getConnection();
// La tabla temporal oculta la real solo en esta conexión; no altera el catálogo de clientes.
$db->exec('CREATE TEMPORARY TABLE vehicle_catalog_cache (cache_key VARCHAR(180) PRIMARY KEY, payload MEDIUMTEXT NULL, updated_at BIGINT NOT NULL DEFAULT 0, retry_after BIGINT NOT NULL DEFAULT 0)');
$id = '00000000-0000-0000-0000-000000000001';
$calls = 0;
$catalog = new VehicleCatalog($db, function ($key, $page) use (&$calls, $id) {
    $calls++;
    return ['total' => 1, 'items' => [['id' => $id, 'name' => $key === 'makes' ? 'SEAT' : 'Ibiza']]];
});
function verify($condition, $message) {
    if (!$condition) throw new RuntimeException($message);
    echo "OK: $message\n";
}
verify($catalog->accepts('SEAT', 'Ibiza'), 'Pareja válida aceptada');
verify(!$catalog->accepts('SEAT', 'Inventado'), 'Modelo inventado rechazado');
verify($calls === 2, 'Caché evita repetir consultas externas');
$db->exec('UPDATE vehicle_catalog_cache SET updated_at = 0');
$offlineCalls = 0;
$offline = new VehicleCatalog($db, function () use (&$offlineCalls) { $offlineCalls++; throw new RuntimeException('Fallo de red simulado'); });
verify($offline->makes()['stale'] === true, 'Copia local disponible si falla la API');
$offline->makes();
verify($offlineCalls === 1, 'Espera antes de reintentar proveedor caído');
verify($offline->accepts('SEAT', 'Ibiza'), 'Se pueden guardar coches del catálogo local sin conexión');
$db->exec('TRUNCATE TABLE vehicle_catalog_cache');
try { $offline->makes(); throw new LogicException('Se esperaba un error'); }
catch (RuntimeException $error) { verify(str_contains($error->getMessage(), 'no está disponible'), 'Sin copia local se informa del fallo'); }
