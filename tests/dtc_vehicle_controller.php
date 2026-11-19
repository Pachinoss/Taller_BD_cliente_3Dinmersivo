<?php
if (PHP_SAPI !== 'cli') exit;
// Base efímera y registro simulado: no modifica consultas ni vehículos reales.
class AuthController {
    public static function reply($message, $code = 200): void { http_response_code($code); echo json_encode(['message' => $message]); }
}
class Database {
    public static PDO $db;
    public function getConnection(): PDO { return self::$db; }
}
class DtcQuery {
    public static array $records = [];
    public function __construct(PDO $db) {}
    public function record(int $user, string $code, ?int $vehicle = null): void { self::$records[] = [$user, $code, $vehicle]; }
}
require_once __DIR__ . '/../app/models/Vehicle.php';
require_once __DIR__ . '/../app/models/DtcCatalog.php';
require_once __DIR__ . '/../app/controllers/DtcController.php';
Database::$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
Database::$db->exec("CREATE TABLE vehiculos (id INTEGER PRIMARY KEY, usuario_id INTEGER, marca TEXT, modelo TEXT, archivado_en TEXT);
INSERT INTO vehiculos VALUES (1, 10, 'Ford', 'Focus', NULL);
INSERT INTO vehiculos VALUES (2, 20, 'Toyota', 'Prius', NULL);");
$_SESSION = ['user_id' => 10];
function dtcRequest(array $query): array {
    $_GET = $query; http_response_code(200); ob_start();
    try { (new DtcController())->lookup(); return [http_response_code(), json_decode(ob_get_contents(), true, 32, JSON_THROW_ON_ERROR)]; }
    finally { ob_end_clean(); }
}
function dtcAssert(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "OK: $label\n";
}
dtcAssert(dtcRequest(['code' => 'P1450', 'vehiculo_id' => 2])[0] === 403 && !DtcQuery::$records, 'No se consulta ni registra el vehículo de otro cliente');
foreach ([0, [], '1 OR 1=1'] as $id) dtcAssert(dtcRequest(['code' => 'P1450', 'vehiculo_id' => $id])[0] === 422, 'Identificador de vehículo inválido rechazado');
[$status, $result] = dtcRequest(['code' => 'P1450', 'vehiculo_id' => 1, 'marca' => 'Toyota']);
dtcAssert($status === 200 && $result['vehicle']['marca'] === 'Ford' && $result['known'], 'Se utiliza el propietario y la marca de la BD');
dtcAssert(DtcQuery::$records === [[10, 'P1450', 1]], 'El registro conserva el vehículo consultado');
dtcAssert(dtcRequest(['code' => 'P1450'])[1]['known'] === false && count(DtcQuery::$records) === 1, 'Sin vehículo no se inventa una definición de fabricante');
dtcAssert(dtcRequest(['code' => 'P0300'])[0] === 200 && DtcQuery::$records[1] === [10, 'P0300', null], 'Las consultas generales siguen disponibles');
