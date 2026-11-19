<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/models/DtcQuery.php';
if (!in_array(Environment::get('DB_HOST'), ['localhost', '127.0.0.1'], true)) {
    throw new RuntimeException('Esta prueba solo admite MySQL local');
}
$db = (new Database())->getConnection();
// Tablas TEMPORARY: ocultan las reales solo en esta conexión, sin tocar sus datos.
$db->exec("CREATE TEMPORARY TABLE usuarios (id INT PRIMARY KEY, nombre VARCHAR(100), telefono VARCHAR(20), email VARCHAR(100));
CREATE TEMPORARY TABLE vehiculos (id INT PRIMARY KEY, usuario_id INT, marca VARCHAR(150), modelo VARCHAR(150), matricula VARCHAR(20));
CREATE TEMPORARY TABLE consultas_dtc (id INT AUTO_INCREMENT PRIMARY KEY, usuario_id INT, codigo CHAR(5), consultado_en DATETIME, vehiculo_id INT NULL, UNIQUE(usuario_id,codigo));
INSERT INTO usuarios VALUES (1, 'Prueba', '000000000', 'test@example.test'), (2, 'Otro', '000000000', 'otro@example.test');
INSERT INTO vehiculos VALUES (1,1,'Ford','Focus','TEST'), (2,1,'Toyota','Prius','TEST2'), (3,2,'Kia','Optima','PRIVADO');");
$model = new DtcQuery($db);
$model->record(1, 'P1450', 1);
$rows = $model->forAdmin();
if (count($rows) !== 1 || $rows[0]['dtc_marca'] !== 'Ford') throw new RuntimeException('No conserva vehículo');
$model->record(1, 'P1450', 2);
$rows = $model->forAdmin();
if (count($rows) !== 1 || $rows[0]['dtc_marca'] !== 'Toyota') throw new RuntimeException('No actualiza el contexto de la última consulta');
$model->record(1, 'P0300');
if (count($model->forAdmin()) !== 2) throw new RuntimeException('Falla consulta general');
$model->record(1, 'P1326', 3);
foreach ($model->forAdmin() as $row) {
    if ($row['codigo'] === 'P1326' && $row['dtc_marca'] !== null) throw new RuntimeException('Filtra datos de otro propietario');
}
echo "OK: inserción, actualización y lectura de consultas DTC por vehículo en MySQL temporal.\n";
