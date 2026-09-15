<?php
// Ejecutar una vez al día mediante cron: php bin/send_appointment_reminders.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

date_default_timezone_set('Europe/Madrid');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/models/Appointment.php';
require_once __DIR__ . '/../app/models/AppointmentService.php';

$dryRun = in_array('--dry-run', $argv, true);
$tomorrow = new DateTimeImmutable('tomorrow');
$end = $tomorrow->modify('+1 day');
$model = new Appointment((new Database())->getConnection());
$appointments = $model->dueForReminder($tomorrow->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'));
$services = AppointmentService::options();
$sent = 0;
$failed = 0;

foreach ($appointments as $appointment) {
    if (!filter_var($appointment['email'], FILTER_VALIDATE_EMAIL)) {
        $failed++;
        continue;
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $appointment['fecha_cita']);
    $service = $services[$appointment['servicio']][0] ?? 'Servicio del taller';
    $subject = 'Recordatorio de tu cita en JADRIAN MOTOR PERFORMANCE';
    $body = "Hola {$appointment['nombre']},\n\n"
        . "Te recordamos que mañana tienes una cita en JADRIAN MOTOR PERFORMANCE.\n\n"
        . 'Fecha: ' . ($date ? $date->format('d/m/Y H:i') : $appointment['fecha_cita']) . "\n"
        . "Servicio: {$service}\n"
        . "Vehículo: {$appointment['marca']} {$appointment['modelo']} · {$appointment['matricula']}\n\n"
        . "Dirección: Avenida Fuenlabrada 34, Nave 33, Moraleja de Enmedio, Madrid.\n"
        . "Si necesitas cambiar la cita, llámanos al 613 987 304 o al 919 515 580.\n\n"
        . "JADRIAN MOTOR PERFORMANCE";

    if ($dryRun) {
        echo "[SIMULACIÓN] Cita #{$appointment['id']} · {$appointment['email']} · {$appointment['fecha_cita']}\n";
        continue;
    }

    $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $headers = implode("\r\n", [
        'From: JADRIAN MOTOR PERFORMANCE <motorperformancemp@icloud.com>',
        'Reply-To: motorperformancemp@icloud.com',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ]);
    if (mail($appointment['email'], $encodedSubject, $body, $headers)) {
        $model->markReminderSent((int) $appointment['id']);
        $sent++;
    } else {
        $failed++;
    }
}

echo $dryRun
    ? 'Simulación terminada: ' . count($appointments) . " recordatorio(s) previsto(s).\n"
    : "Recordatorios enviados: {$sent}. Fallidos: {$failed}.\n";
exit($failed > 0 ? 1 : 0);
