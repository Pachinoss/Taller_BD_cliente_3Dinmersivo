<?php
final class AppointmentSchedule {
    public static function slots(int $duration = 30): array {
        $slots = [];
        if ($duration < 1) return $slots;
        foreach ([['09:30', '14:00'], ['16:00', '18:00']] as [$start, $end]) {
            for ($minute = self::minutes($start); $minute + $duration <= self::minutes($end); $minute += $duration) {
                $slots[] = sprintf('%02d:%02d', intdiv($minute, 60), $minute % 60);
            }
        }
        return $slots;
    }

    public static function accepts(DateTimeImmutable $date, string $time, int $duration = 30): bool {
        return (int) $date->format('N') <= 5 && in_array($time, self::slots($duration), true);
    }

    private static function minutes(string $time): int {
        [$hour, $minute] = array_map('intval', explode(':', $time));
        return $hour * 60 + $minute;
    }
}
