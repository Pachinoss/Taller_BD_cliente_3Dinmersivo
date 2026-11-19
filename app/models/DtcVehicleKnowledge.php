<?php
/** Resúmenes propios de documentación del fabricante; no son diagnósticos confirmados. */
final class DtcVehicleKnowledge {
    private const SOURCES = [
        'ford_obd' => ['title' => 'Ford · funcionamiento OBD, gasolina 2020–2023', 'url' => 'https://www.fordservicecontent.com/Ford_Content/Catalog/OBDII/OBD-Operations-Summary-Gasoline-2020-2023-Update.pdf'],
        'ford_focus' => ['title' => 'Ford · referencia 18S32, Focus', 'url' => 'https://static.nhtsa.gov/odi/rcl/2018/RCMN-18V735-4315.pdf'],
        'vw_intake' => ['title' => 'Volkswagen · boletín 2045138/4', 'url' => 'https://static.nhtsa.gov/odi/tsbs/2017/MC-10158548-9999.pdf'],
        'toyota_hv' => ['title' => 'Toyota · boletín T-SB-0074-20', 'url' => 'https://static.nhtsa.gov/odi/tsbs/2020/MC-10179698-9999.pdf'],
        'honda_crv' => ['title' => 'Honda · boletín 18-124, versión 2', 'url' => 'https://static.nhtsa.gov/odi/tsbs/2019/MC-10152741-0001.pdf'],
        'kia_ksds' => ['title' => 'Kia · campaña PI1802, KSDS', 'url' => 'https://static.nhtsa.gov/odi/tsbs/2019/MC-10167227-0001.pdf'],
    ];
    private const EXTRA = [
        'P0087' => ['Presión de combustible en rampa demasiado baja', 'Combustible', 'ford_obd'],
        'P0088' => ['Presión de combustible en rampa demasiado alta', 'Combustible', 'ford_obd'],
        'P00C6' => ['Presión de combustible insuficiente durante el arranque', 'Combustible', 'ford_obd'],
        'P0191' => ['Señal de presión de combustible fuera del comportamiento esperado', 'Combustible', 'ford_obd'],
        'P0443' => ['Fallo eléctrico en el control de purga EVAP', 'Emisiones', 'ford_obd'],
        'P0452' => ['Señal baja del sensor de presión del sistema EVAP', 'Emisiones', 'ford_obd'],
        'P0456' => ['Fuga muy pequeña detectada en el sistema EVAP', 'Emisiones', 'ford_obd'],
        'P0457' => ['Fuga EVAP asociada a cierre o tapón de combustible', 'Emisiones', 'ford_obd'],
        'P0460' => ['Fallo en el circuito del nivel de combustible', 'Combustible', 'ford_obd'],
        'P0496' => ['Flujo de purga EVAP superior al esperado', 'Emisiones', 'ford_obd'],
        'P0506' => ['Régimen de ralentí inferior al solicitado', 'Ralentí', 'ford_obd'],
        'P2195' => ['Señal de oxígeno bloqueada hacia mezcla pobre, banco 1 sensor 1', 'Mezcla', 'ford_obd'],
        'P2196' => ['Señal de oxígeno bloqueada hacia mezcla rica, banco 1 sensor 1', 'Mezcla', 'ford_obd'],
        'P2014' => ['Fallo del circuito de posición de las compuertas de admisión', 'Admisión', 'vw_intake'],
        'P2015' => ['Posición de las compuertas de admisión fuera del rango esperado', 'Admisión', 'vw_intake'],
        'P0A80' => ['El control híbrido solicita comprobar la batería de tracción', 'Sistema híbrido', 'toyota_hv'],
        'P0A7F' => ['Deterioro detectado en la batería de tracción híbrida', 'Sistema híbrido', 'toyota_hv'],
    ];

    public static function extra(string $code): ?array {
        if (!isset(self::EXTRA[$code])) return null;
        [$meaning, $category, $source] = self::EXTRA[$code];
        return ['meaning' => $meaning, 'category' => $category, 'source' => self::SOURCES[$source],
            'recommendation' => 'El taller debe contrastar los datos del escáner con el manual del vehículo antes de sustituir componentes.'];
    }

    public static function reference(string $code, array $vehicle): ?array {
        $brand = self::normalize($vehicle['marca'] ?? '');
        $model = self::normalize($vehicle['modelo'] ?? '');
        $guide = null;
        if ($brand === 'FORD' && in_array($model, ['FOCUS', 'FOCUSST'], true) && in_array($code, ['P1450', 'P0420', 'P0443', 'P0452', 'P0456', 'P0460', 'P2196'], true)) {
            $guide = ['ford_focus', 'Focus 2012–2018, determinadas unidades 2.0 GDI/GTDI, mercado estadounidense; confirmar VIN y campañas vigentes.',
                'En las unidades descritas, un fallo de purga puede relacionarse con avisos de emisiones y problemas de marcha. El taller debe revisar la aplicación de la referencia y el sistema EVAP.',
                $code === 'P1450' ? 'El depósito no consigue liberar el vacío excesivo detectado por el control EVAP de Ford' : null];
        } elseif (in_array($brand, ['VOLKSWAGEN', 'VW'], true) && in_array($code, ['P2014', 'P2015'], true)) {
            $guide = ['vw_intake', 'Volkswagen 2.0T BPY 2006–2008 o CCTA/CBFA 2008–2016, mercado estadounidense; confirmar motor, año y VIN.',
                'La referencia pide comprobar el mando por vacío y el mecanismo de admisión antes de decidir una sustitución. El código no confirma por sí solo que el colector esté averiado.', null];
        } elseif ($brand === 'TOYOTA' && in_array($model, ['PRIUS', 'PRIUSC', 'PRIUSV', 'CAMRY', 'CAMRYHYBRID', 'COROLLA', 'COROLLAHYBRID', 'AVALON', 'AVALONHYBRID', 'HIGHLANDER', 'HIGHLANDERHYBRID', 'RAV4', 'RAV4HYBRID', 'MIRAI'], true) && in_array($code, ['P0A80', 'P0A7F'], true)) {
            $guide = ['toyota_hv', 'Solo las versiones con batería de tracción indicadas en T-SB-0074-20: Prius 2003–2020; Camry HV 2007–2020; Avalon HV 2013–2020; Highlander HV 2006–2019; RAV4 HV/Mirai 2016–2020; Corolla HV 2020. Mercado estadounidense.',
                'La referencia contempla revisar la refrigeración de la batería además de su estado. No confirma que limpiar el filtro resuelva el código. No manipules la batería de alta tensión; requiere personal cualificado.', null];
        } elseif ($brand === 'HONDA' && $model === 'CRV' && in_array($code, ['P0172', 'P0300', 'P0301', 'P0302', 'P0303', 'P0304'], true)) {
            $guide = ['honda_crv', 'CR-V 2017–2018 EX, EX-L y Touring, mercado estadounidense; la elegibilidad se comprueba por VIN.',
                'Honda documentó una intervención de software para determinadas unidades con estos códigos. El taller debe comprobar versión y aplicación; no asumir que la avería sea una bobina o un inyector.', null];
        } elseif ($brand === 'KIA' && in_array($model, ['OPTIMA', 'SORENTO', 'SPORTAGE'], true) && $code === 'P1326') {
            $guide = ['kia_ksds', 'Optima 2011–2014, Sorento 2012–2014 y Sportage 2011–2013, únicamente motores y fechas incluidos en PI1802, mercado estadounidense.',
                'La referencia relaciona este aviso con la supervisión KSDS. Si hay ruido, testigo intermitente o pérdida de potencia, detén el vehículo en un lugar seguro y solicita asistencia. El taller debe confirmar la causa.',
                'Aviso de la supervisión de vibraciones del motor KSDS en las unidades Kia documentadas'];
        }
        if ($guide === null) return null;
        return ['source' => self::SOURCES[$guide[0]], 'scope' => $guide[1], 'guidance' => $guide[2], 'meaning' => $guide[3],
            'applicability' => 'Referencia relacionada por marca/modelo. Su aplicación no está confirmada: faltan año, motor, mercado y VIN.'];
    }

    private static function normalize(string $text): string {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper($text));
    }
}
