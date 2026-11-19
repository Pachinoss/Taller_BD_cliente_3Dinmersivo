<?php
if (PHP_SAPI !== 'cli') exit;
require_once __DIR__ . '/../app/models/DtcCatalog.php';
require_once __DIR__ . '/../app/models/AppointmentService.php';
require_once __DIR__ . '/../app/models/AppointmentSchedule.php';
function verifyVehicleDtc(bool $ok, string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "OK: $label\n";
}
$catalog = new DtcCatalog();
foreach (['P0087','P0088','P00C6','P0191','P0443','P0452','P0456','P0457','P0460','P0496','P0506','P2195','P2196','P2014','P2015','P0A80','P0A7F'] as $code) {
    $result = $catalog->lookup($code);
    verifyVehicleDtc($result['known'] && str_starts_with($result['source']['url'], 'https://'), "$code incluye definición y fuente");
}
$ford = ['marca' => 'Ford', 'modelo' => 'Focus'];
$toyota = ['marca' => 'Toyota', 'modelo' => 'Prius'];
verifyVehicleDtc(!$catalog->lookup('P1450')['known'], 'P1450 no se interpreta sin vehículo');
verifyVehicleDtc($catalog->lookup('P1450', $ford)['known'], 'P1450 se interpreta para Ford Focus');
verifyVehicleDtc(!$catalog->lookup('P1450', $toyota)['known'], 'La definición Ford no se aplica a Toyota');
verifyVehicleDtc(!$catalog->lookup('P1450', ['marca' => 'Ford', 'modelo' => 'Fiesta'])['known'], 'No se amplía una referencia Focus a modelos no verificados');
foreach ([
    ['P2015', ['marca' => 'Volkswagen', 'modelo' => 'Golf']],
    ['P0A80', $toyota],
    ['P0172', ['marca' => 'Honda', 'modelo' => 'CR-V']],
    ['P1326', ['marca' => 'Kia', 'modelo' => 'Sportage']],
] as [$code, $vehicle]) {
    $reference = $catalog->lookup($code, $vehicle)['vehicle_reference'];
    verifyVehicleDtc($reference !== null && str_contains($reference['applicability'], 'no está confirmada') && str_contains($reference['scope'], 'estadounidense'), "$code conserva los límites de aplicación del fabricante");
}
verifyVehicleDtc($catalog->lookup('P2015', ['marca' => 'Audi', 'modelo' => 'A3'])['vehicle_reference'] === null, 'No se aplica el boletín Volkswagen a Audi');
verifyVehicleDtc(!$catalog->lookup('P1326', $ford)['known'], 'El código Kia no se atribuye a Ford');
verifyVehicleDtc($catalog->lookup('P0300', $ford)['meaning'] === $catalog->lookup('P0300', $toyota)['meaning'], 'Un código genérico conserva su significado al cambiar de vehículo');
foreach (AppointmentService::groups() as $group => $keys) {
    $expected = $group === 'Mantenimiento y motor' ? 105 : (in_array($group, ['Tecnología y confort', 'Reprogramaciones'], true) ? 30 : 15);
    foreach ($keys as $key) verifyVehicleDtc(AppointmentService::duration($key) === $expected, "$key reduce su duración 15 minutos");
}
foreach (['stage_1','stage_2','stage_3'] as $key) verifyVehicleDtc(AppointmentService::duration($key) === 30, "$key antiguo usa 30 minutos");
verifyVehicleDtc(AppointmentService::totalDuration(['mantenimiento','frenos','diagnostico']) === 150, 'Los servicios combinados descuentan 15 minutos por cada servicio');
verifyVehicleDtc(AppointmentService::duration('inventado') === 0, 'Un servicio inválido no crea un turno');
foreach ([15,30,105,150] as $duration) {
    foreach (AppointmentSchedule::slots($duration) as $time) {
        [$hour, $minute] = array_map('intval', explode(':', $time));
        $start = $hour * 60 + $minute;
        verifyVehicleDtc(($start >= 570 && $start + $duration <= 840) || ($start >= 960 && $start + $duration <= 1080), "Turno de $duration minutos respeta los cierres");
    }
}
verifyVehicleDtc(AppointmentSchedule::accepts(new DateTimeImmutable('2026-11-13'), '17:45', 15), 'El servicio de 15 minutos cabe a las 17:45');
verifyVehicleDtc(!AppointmentSchedule::accepts(new DateTimeImmutable('2026-11-14'), '09:30', 15), 'El sábado sigue cerrado');
