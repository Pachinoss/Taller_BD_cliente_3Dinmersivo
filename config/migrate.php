<?php
// Migración aditiva e idempotente; ejecutar exclusivamente desde consola.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/database.php';
$db = (new Database())->getConnection();
$columns = $db->query('SHOW COLUMNS FROM citas')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('servicio', $columns, true)) {
    $db->exec('ALTER TABLE citas ADD COLUMN servicio VARCHAR(50) NULL');
    echo "Columna servicio añadida a citas.\n";
} else {
    echo "El esquema ya está actualizado.\n";
}

foreach (['descripcion' => 'TEXT NULL', 'latitud' => 'DECIMAL(10,7) NULL', 'longitud' => 'DECIMAL(10,7) NULL', 'recordatorio_enviado' => 'TINYINT(1) NOT NULL DEFAULT 0'] as $column => $type) {
    if (!in_array($column, $columns, true)) {
        $db->exec('ALTER TABLE citas ADD COLUMN ' . $column . ' ' . $type);
        echo "Columna $column añadida a citas.\n";
    }
}
