<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../app/models/Appointment.php';
require_once __DIR__ . '/../app/models/Vehicle.php';
putenv('WORKSHOP_CAPACITY=1');
function agendaCheck(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "OK: $label\n";
}
$db = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$db->exec("CREATE TABLE taller_agenda_lock (id INT PRIMARY KEY); INSERT INTO taller_agenda_lock VALUES (1);
CREATE TABLE vehiculos (id INTEGER PRIMARY KEY, usuario_id INT, marca TEXT, modelo TEXT, matricula TEXT, km_actual INT, fotos_urls TEXT, archivado_en TEXT);
CREATE TABLE citas (id INTEGER PRIMARY KEY AUTOINCREMENT, usuario_id INT, vehiculo_id INT, fecha_cita TEXT, servicio TEXT, descripcion TEXT, latitud REAL, longitud REAL, aviso_reprogramacion_aceptado_en TEXT, estado TEXT, cancelada_por TEXT, recordatorio_enviado INT DEFAULT 0);
INSERT INTO vehiculos VALUES (1,1,'Marca','Uno','TEST1',10,'[]',NULL),(2,2,'Marca','Dos','TEST2',10,'[]',NULL);");
$appointments = new Appointment($db);
$vehicles = new Vehicle($db);
$appointments->create(1, 1, '2099-01-02 09:30:00', 'mantenimiento'); // 105 min
$appointments->create(2, 2, '2099-01-02 10:00:00', 'diagnostico');
agendaCheck($appointments->confirmByAdmin(1), 'Se confirma una franja libre');
try { $appointments->confirmByAdmin(2); throw new RuntimeException('Se permitió un solape'); }
catch (DomainException) { agendaCheck(true, 'Se rechaza el solape parcial, no solo la misma hora'); }
agendaCheck(!$db->inTransaction() && $db->query('SELECT estado FROM citas WHERE id=2')->fetchColumn() === 'pendiente', 'El conflicto conserva la solicitud pendiente y libera la transacción');
$appointments->create(2, 2, '2099-01-02 11:15:00', 'diagnostico');
agendaCheck($appointments->confirmByAdmin(3), 'Una cita puede empezar justo al terminar la anterior');
try { $vehicles->delete(1, 1); throw new RuntimeException('Se archivó con cita futura'); }
catch (DomainException) { agendaCheck(true, 'Se impide archivar un coche con citas futuras activas'); }
agendaCheck(!$vehicles->delete(1, 2), 'No se archiva un vehículo ajeno');
agendaCheck($appointments->cancelByAdmin(1), 'Cancelar libera la franja');
agendaCheck($appointments->confirmByAdmin(2), 'Se puede confirmar después de liberar la franja');
$before = (int) $db->query('SELECT COUNT(*) FROM citas')->fetchColumn();
$db->prepare('UPDATE vehiculos SET fotos_urls = ? WHERE id = 1')->execute([json_encode(['/public/uploads/vehicles/profile.jpg'])]);
agendaCheck($vehicles->delete(1, 1), 'Se archiva el vehículo después de cancelar su cita');
agendaCheck((int) $db->query('SELECT COUNT(*) FROM vehiculos')->fetchColumn() === 2 && (int) $db->query('SELECT COUNT(*) FROM citas')->fetchColumn() === $before, 'Archivar conserva el vehículo y todas sus citas');
agendaCheck(!$vehicles->findOwned(1, 1) && !$vehicles->hasAny(1) && !$vehicles->getAll(1)->fetchColumn(), 'Un vehículo archivado sale del garaje activo');
agendaCheck($vehicles->photosForUser(1) === ['/public/uploads/vehicles/profile.jpg'] && $vehicles->photosForUser(2) === [], 'El perfil conserva las fotos propias del vehículo archivado sin acceder a fotos ajenas');
agendaCheck(!empty($appointments->forUser(1)[0]['vehiculo_archivado_en']), 'La cita histórica sigue visible y marcada como vehículo archivado');
try { $appointments->create(1, 1, '2099-01-03 09:30:00', 'otro'); throw new RuntimeException('Se reservó un vehículo archivado'); }
catch (DomainException) { agendaCheck(true, 'No se crean nuevas citas para vehículos archivados'); }
agendaCheck(!$vehicles->delete(1, 1), 'Repetir el archivo no altera los datos');
$db->exec("INSERT INTO vehiculos VALUES (3,1,'Marca','En curso','TEST3',10,'[]',NULL)");
$appointments->create(1, 3, (new DateTimeImmutable('-5 minutes'))->format('Y-m-d H:i:s'), 'otro');
$currentId = (int) $db->lastInsertId();
$db->exec("UPDATE citas SET estado='confirmada' WHERE id=$currentId");
try { $vehicles->delete(3, 1); throw new RuntimeException('Se archivó un trabajo en curso'); }
catch (DomainException) { agendaCheck(true, 'El archivo también rechaza una cita que ha empezado pero todavía ocupa el taller'); }
agendaCheck(WorkshopAgenda::fits('2099-01-02 09:30:00', 'mantenimiento', [
    ['fecha_cita'=>'2099-01-02 09:30:00','servicio'=>'otro'],
    ['fecha_cita'=>'2099-01-02 10:00:00','servicio'=>'otro'],
], 2), 'Con varios puestos se cuentan ocupaciones simultáneas, no el total de citas que se cruzan');
agendaCheck(!WorkshopAgenda::fits('2099-01-02 09:30:00', 'mantenimiento', [
    ['fecha_cita'=>'2099-01-02 09:30:00','servicio'=>'otro'],
    ['fecha_cita'=>'2099-01-02 09:30:00','servicio'=>'otro'],
], 2), 'La capacidad máxima no se supera');
