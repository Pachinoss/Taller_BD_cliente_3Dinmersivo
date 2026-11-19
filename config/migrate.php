<?php
// Migración aditiva e idempotente; ejecutar exclusivamente desde consola.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/database.php';
$db = (new Database())->getConnection();
$db->exec('CREATE TABLE IF NOT EXISTS taller_agenda_lock (id TINYINT NOT NULL PRIMARY KEY) ENGINE=InnoDB');
$db->exec('INSERT IGNORE INTO taller_agenda_lock (id) VALUES (1)');
$vehicleArchiveColumns = $db->query('SHOW COLUMNS FROM vehiculos')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('archivado_en', $vehicleArchiveColumns, true)) {
    $db->exec('ALTER TABLE vehiculos ADD COLUMN archivado_en DATETIME NULL');
    echo "Archivo de vehículos preparado.\n";
}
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

$serviceColumn = $db->query("SHOW COLUMNS FROM citas LIKE 'servicio'")->fetch(PDO::FETCH_ASSOC);
if (strtolower($serviceColumn['Type']) === 'varchar(50)') {
    $db->exec('ALTER TABLE citas MODIFY servicio VARCHAR(255) NULL');
    echo "Servicios ampliados para admitir hasta cuatro selecciones.\n";
}

$db->exec('CREATE TABLE IF NOT EXISTS vehicle_catalog_cache (
    cache_key VARCHAR(180) PRIMARY KEY,
    payload MEDIUMTEXT NULL,
    updated_at BIGINT NOT NULL DEFAULT 0,
    retry_after BIGINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
foreach (['marca', 'modelo'] as $column) {
    $field = $db->query("SHOW COLUMNS FROM vehiculos LIKE '$column'")->fetch(PDO::FETCH_ASSOC);
    if (strtolower($field['Type']) === 'varchar(50)') $db->exec("ALTER TABLE vehiculos MODIFY $column VARCHAR(150) NULL");
}
echo "Catálogo híbrido preparado.\n";

if (!in_array('cancelada_por', $columns, true)) {
    $db->exec("ALTER TABLE citas ADD COLUMN cancelada_por VARCHAR(10) NULL");
    echo "Origen de cancelación añadido.\n";
}

if (!in_array('aviso_reprogramacion_aceptado_en', $columns, true)) {
    $db->exec('ALTER TABLE citas ADD COLUMN aviso_reprogramacion_aceptado_en DATETIME NULL');
    echo "Aceptación del aviso de reprogramación añadida.\n";
}

$db->exec('CREATE TABLE IF NOT EXISTS consultas_dtc (
    id INT NOT NULL AUTO_INCREMENT,
    usuario_id INT NOT NULL,
    codigo CHAR(5) NOT NULL,
    consultado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY usuario_codigo (usuario_id, codigo),
    KEY consultado_en (consultado_en),
    CONSTRAINT consultas_dtc_usuario_fk FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
echo "Consultas DTC sincronizadas con administración.\n";
$dtcColumns = $db->query('SHOW COLUMNS FROM consultas_dtc')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('vehiculo_id', $dtcColumns, true)) {
    $db->exec('ALTER TABLE consultas_dtc ADD COLUMN vehiculo_id INT NULL AFTER usuario_id');
    echo "Vehículo de la consulta DTC preparado.\n";
}

$db->exec('CREATE TABLE IF NOT EXISTS password_resets (
    id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    UNIQUE KEY usuario_id (usuario_id),
    UNIQUE KEY token_hash (token_hash),
    KEY expires_at (expires_at),
    CONSTRAINT password_resets_usuario_fk FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
echo "Recuperación de contraseña preparada.\n";

$vehicleColumns = $db->query('SHOW COLUMNS FROM vehiculos')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('fotos_urls', $vehicleColumns, true)) {
    $db->exec('ALTER TABLE vehiculos ADD COLUMN fotos_urls JSON NULL');
    echo "Fotos de vehículos preparadas.\n";
}

$userColumns = $db->query('SHOW COLUMNS FROM usuarios')->fetchAll(PDO::FETCH_COLUMN);
if (!in_array('foto_perfil_url', $userColumns, true)) {
    $db->exec('ALTER TABLE usuarios ADD COLUMN foto_perfil_url VARCHAR(2048) NULL');
    echo "Foto de perfil preparada.\n";
}
