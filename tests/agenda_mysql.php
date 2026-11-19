<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/models/Appointment.php';
require_once __DIR__ . '/../app/models/Vehicle.php';
if (!in_array(Environment::get('DB_HOST'), ['localhost','127.0.0.1'], true)) throw new RuntimeException('Solo se permite MySQL local');
// Redirige el SQL de los modelos a tablas de prueba aisladas, compartidas por los workers.
final class AgendaTestPDO extends PDO {
    public function __construct(private PDO $inner, private string $prefix, private bool $pause = false) {
        if (!preg_match('/^mp_agenda_test_[a-f0-9]{12}_$/', $prefix)) throw new InvalidArgumentException('Prefijo de prueba inválido');
    }
    private function sql(string $sql): string {
        return preg_replace_callback('/\b(citas|vehiculos|usuarios|taller_agenda_lock)\b/', fn($m) => '`' . $this->prefix . $m[1] . '`', $sql);
    }
    public function prepare(string $query, array $options = []): PDOStatement|false { return $this->inner->prepare($this->sql($query), $options); }
    public function query(string $query, ?int $fetchMode = null, mixed ...$args): PDOStatement|false {
        $result = $fetchMode === null ? $this->inner->query($this->sql($query)) : $this->inner->query($this->sql($query), $fetchMode, ...$args);
        if ($this->pause && str_contains($query, 'taller_agenda_lock')) usleep(250000);
        return $result;
    }
    public function getAttribute(int $attribute): mixed { return $this->inner->getAttribute($attribute); }
    public function beginTransaction(): bool { return $this->inner->beginTransaction(); }
    public function inTransaction(): bool { return $this->inner->inTransaction(); }
    public function commit(): bool { return $this->inner->commit(); }
    public function rollBack(): bool { return $this->inner->rollBack(); }
}
$db = (new Database())->getConnection();
putenv('WORKSHOP_CAPACITY=1');
if (($argv[1] ?? '') === 'worker') {
    $testDb = new AgendaTestPDO($db, $argv[2], true);
    echo "READY\n"; flush(); fgets(STDIN);
    try { echo (new Appointment($testDb))->confirmByAdmin((int) $argv[3]) ? "CONFIRMED\n" : "UNCHANGED\n"; }
    catch (DomainException) { echo "CONFLICT\n"; }
    exit;
}
$prefix = 'mp_agenda_test_' . bin2hex(random_bytes(6)) . '_';
$tables = ['usuarios','vehiculos','citas','taller_agenda_lock'];
$created = [];
$workers = [];
try {
    foreach ($tables as $table) {
        $db->exec('CREATE TABLE `' . $prefix . $table . '` LIKE `' . $table . '`');
        $created[] = $prefix . $table;
    }
    $db->exec("INSERT INTO `{$prefix}taller_agenda_lock` (id) VALUES (1)");
    $db->exec("INSERT INTO `{$prefix}usuarios` (id,nombre,email,password) VALUES (1,'Prueba','test@example.test','not-a-login'),(2,'Prueba2','test2@example.test','not-a-login')");
    $db->exec("INSERT INTO `{$prefix}vehiculos` (id,usuario_id,marca,modelo,matricula) VALUES (1,1,'Marca','Uno','TEST1'),(2,2,'Marca','Dos','TEST2')");
    $model = new Appointment(new AgendaTestPDO($db, $prefix));
    $model->create(1,1,'2099-01-02 09:30:00','mantenimiento');
    $model->create(2,2,'2099-01-02 09:30:00','mantenimiento');
    foreach ([1,2] as $id) {
        $process = proc_open([PHP_BINARY, __FILE__, 'worker', $prefix, (string) $id], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes);
        if (!is_resource($process)) throw new RuntimeException('No se pudo crear el worker');
        $workers[] = [$process, $pipes];
        if (trim(fgets($pipes[1])) !== 'READY') throw new RuntimeException('Worker no preparado');
    }
    foreach ($workers as [, $pipes]) { fwrite($pipes[0], "GO\n"); fclose($pipes[0]); }
    $results = [];
    foreach ($workers as [$process, $pipes]) {
        $results[] = trim(stream_get_contents($pipes[1])); fclose($pipes[1]);
        $errors = stream_get_contents($pipes[2]); fclose($pipes[2]);
        if (proc_close($process) !== 0) throw new RuntimeException('Falló el worker: ' . $errors);
    }
    $workers = [];
    sort($results);
    if ($results !== ['CONFIRMED','CONFLICT']) throw new RuntimeException('Confirmación concurrente incorrecta: ' . implode(',',$results));
    if ((int) $db->query("SELECT COUNT(*) FROM `{$prefix}citas` WHERE estado='confirmada'")->fetchColumn() !== 1) throw new RuntimeException('Exceso de capacidad');
    echo "OK: dos procesos simultáneos MySQL; solo una cita se confirma para el puesto.\n";
    $archive = new Vehicle(new AgendaTestPDO($db, $prefix));
    foreach ([1,2] as $id) $model->cancelOwned($id,$id);
    if (!$archive->delete(1,1)) throw new RuntimeException('No se archivó el vehículo');
    if ((int) $db->query("SELECT COUNT(*) FROM `{$prefix}citas`")->fetchColumn() !== 2) throw new RuntimeException('Se borró el historial');
    echo "OK: archivo en MySQL conserva ambas citas y sus datos.\n";
} finally {
    foreach ($workers as [$process]) if (is_resource($process)) { proc_terminate($process); proc_close($process); }
    // Solo las tablas creadas por esta ejecución y con el prefijo aleatorio validado.
    foreach (array_reverse($created) as $table) {
        if (!preg_match('/^mp_agenda_test_[a-f0-9]{12}_(usuarios|vehiculos|citas|taller_agenda_lock)$/', $table)) throw new RuntimeException('Destino de limpieza inválido');
        $db->exec('DROP TABLE `' . $table . '`');
    }
}
