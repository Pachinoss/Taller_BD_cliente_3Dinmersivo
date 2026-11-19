<?php
require_once __DIR__ . '/../../config/Environment.php';
require_once __DIR__ . '/AppointmentService.php';

final class WorkshopAgenda {
    public static function capacity(): int {
        $capacity = Environment::get('WORKSHOP_CAPACITY', '1');
        if (!ctype_digit($capacity) || (int) $capacity < 1 || (int) $capacity > 50) {
            throw new RuntimeException('Capacidad de agenda inválida');
        }
        return (int) $capacity;
    }

    public static function lockSuffix(PDO $db): string {
        return $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    }

    public static function lock(PDO $db): void {
        if (!$db->inTransaction()) throw new LogicException('La agenda requiere una transacción');
        if (!$db->query('SELECT id FROM taller_agenda_lock WHERE id = 1' . self::lockSuffix($db))->fetchColumn()) {
            throw new RuntimeException('Falta preparar el bloqueo de agenda');
        }
    }

    public static function duration(string $stored): int {
        // Una entrada histórica sin servicio identificable nunca ocupa cero minutos.
        return max(15, AppointmentService::totalDuration(explode(',', $stored)));
    }

    public static function fits(string $dateTime, string $services, array $confirmed, ?int $capacity = null): bool {
        $capacity ??= self::capacity();
        $start = (new DateTimeImmutable($dateTime))->getTimestamp();
        $end = $start + self::duration($services) * 60;
        $events = [[$start, 1], [$end, -1]];
        foreach ($confirmed as $appointment) {
            $otherStart = (new DateTimeImmutable($appointment['fecha_cita']))->getTimestamp();
            $otherEnd = $otherStart + self::duration((string) $appointment['servicio']) * 60;
            if ($otherStart >= $end || $otherEnd <= $start) continue;
            $events[] = [max($start, $otherStart), 1];
            $events[] = [min($end, $otherEnd), -1];
        }
        // Los finales se procesan antes que los inicios: dos citas contiguas caben.
        usort($events, static fn($a, $b) => ($a[0] <=> $b[0]) ?: ($a[1] <=> $b[1]));
        $used = 0;
        foreach ($events as [, $change]) {
            $used += $change;
            if ($used > $capacity) return false;
        }
        return true;
    }
}
