<?php
class AppointmentService {
    public static function options(): array {
        return [
            'mantenimiento' => ['Mantenimiento', 'Revisiones del motor, cambio de aceite y filtros'],
            'frenos' => ['Frenos', 'Cambio de discos y pastillas; ruidos, vibraciones o poca frenada'],
            'neumaticos' => ['Neumáticos', 'Cambio, reparación de pinchazos, permutación y alineación'],
            'motor' => ['Motor', 'Pérdida de potencia o averías del motor'],
            'bateria' => ['Batería y arranque', 'Revisión y sustitución de batería; problemas de arranque'],
            'climatizacion' => ['Climatización', 'Recarga de aire acondicionado, detección de averías y eliminación de malos olores'],
            'suspension' => ['Dirección y suspensión', 'Amortiguadores, trapecios y rótulas de dirección'],
            'diagnostico' => ['Diagnóstico electrónico / OBD', 'Lectura de averías y testigos con LAUNCH con licencia'],
            'embrague' => ['Embrague', 'Revisión y cambio de embrague'],
            'correas' => ['Correas de servicio y distribución', 'Revisión y sustitución de correas'],
            'fap' => ['Filtro de partículas (FAP)', 'Limpieza y vaciado del filtro de partículas'],
            'scr' => ['Sistema SCR / AdBlue', 'Mantenimiento y sustitución del sistema SCR'],
            'egr' => ['Sistema EGR', 'Mantenimiento y sustitución del sistema EGR'],
            'reparacion' => ['Sustitución de piezas', 'Indica qué pieza necesitas revisar o sustituir'],
            'reprogramacion' => ['Reprogramación', 'Consulta sobre software y electrónica del motor'],
            'dtc_off' => ['DTC off', 'Consulta sobre gestión de códigos DTC'],
            'scr_off' => ['SCR off (AdBlue)', 'Consulta sobre sistema SCR / AdBlue'],
            'dpf_off' => ['DPF off', 'Consulta sobre filtro de partículas'],
            'egr_off' => ['EGR off', 'Consulta sobre sistema EGR'],
            'flame' => ['Flame', 'Consulta sobre programación Flame'],
            'pops_bang' => ['Pops and Bang', 'Consulta sobre programación Pops and Bang'],
            'cat_off' => ['CAT off', 'Consulta sobre catalizador'],
            'stage_123' => ['Stage 1, 2 y 3', 'Indica en los detalles qué Stage te interesa'],
            // Se conservan para mostrar correctamente las citas anteriores.
            'stage_1' => ['Stage 1', 'Consulta sobre Stage 1'],
            'stage_2' => ['Stage 2', 'Consulta sobre Stage 2'],
            'stage_3' => ['Stage 3', 'Consulta sobre Stage 3'],
            'multimedia' => ['Radio y cámara trasera', 'Cambio del sistema de radio e instalación de cámara trasera'],
            'iluminacion' => ['Faros y bombillas', 'Cambio de bombillas, reglaje y pulido de faros'],
            'escobillas' => ['Escobillas', 'Cambio de escobillas limpiaparabrisas'],
            'pre_itv' => ['Revisión pre-ITV', 'Preparación y revisión del coche antes de la ITV'],
            'itv' => ['Gestión de ITV', 'Solicitud para llevar tu coche a pasar la ITV'],
            'matriculas' => ['Placas de matrícula', 'Sustitución de placas de matrícula'],
            'otro' => ['Otro problema', 'Otros productos o servicios: describe lo que necesita tu coche'],
        ];
    }

    public static function accepts($service): bool {
        return is_string($service) && array_key_exists($service, self::options());
    }

    public static function isReprogramming(array $services): bool {
        return (bool) array_intersect($services, [...self::groups()['Reprogramaciones'], 'stage_1', 'stage_2', 'stage_3']);
    }

    public static function selection($value): ?array {
        $items = is_string($value) ? [$value] : $value;
        if (!is_array($items) || !array_is_list($items) || count($items) < 1 || count($items) > 4) return null;
        foreach ($items as $item) if (!self::accepts($item)) return null;
        return count(array_unique($items)) === count($items) ? $items : null;
    }

    public static function label(?string $stored): string {
        $options = self::options();
        return implode(' · ', array_map(static fn($key) => $options[$key][0] ?? 'Servicio del taller', explode(',', $stored ?? '')));
    }

    public static function groups(): array {
        return [
            'Mantenimiento y motor' => ['mantenimiento', 'motor', 'correas', 'fap', 'scr', 'egr', 'embrague', 'reparacion'],
            'Seguridad y rodaje' => ['frenos', 'neumaticos', 'suspension', 'iluminacion', 'escobillas', 'bateria'],
            'Tecnología y confort' => ['diagnostico', 'climatizacion', 'multimedia'],
            'Reprogramaciones' => ['reprogramacion', 'dtc_off', 'scr_off', 'dpf_off', 'egr_off', 'flame', 'pops_bang', 'cat_off', 'stage_123'],
            'ITV y otros servicios' => ['pre_itv', 'itv', 'matriculas', 'otro'],
        ];
    }

    public static function duration(string $service): int {
        foreach (self::groups() as $group => $keys) {
            if (in_array($service, $keys, true)) {
                return match ($group) {
                    'Mantenimiento y motor' => 120,
                    'Tecnología y confort', 'Reprogramaciones' => 45,
                    default => 30,
                };
            }
        }
        return in_array($service, ['stage_1', 'stage_2', 'stage_3'], true) ? 45 : 0;
    }

    public static function totalDuration(array $services): int {
        return array_sum(array_map([self::class, 'duration'], $services));
    }
}
