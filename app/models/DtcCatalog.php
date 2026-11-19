<?php
require_once __DIR__ . '/DtcVehicleKnowledge.php';
class DtcCatalog {
    private const DATA_FILE = __DIR__ . '/../data/dtc_obd2.csv';
    private static ?array $importedCodes = null;

    private const CODES = [
        'P0010' => ['Circuito del actuador de posición del árbol de levas A', 'Revisar distribución variable, cableado, conectores y nivel de aceite.'],
        'P0011' => ['Posición del árbol de levas A adelantada o rendimiento incorrecto', 'Revisar aceite, solenoide de distribución variable y sincronización.'],
        'P0016' => ['Correlación incorrecta entre cigüeñal y árbol de levas', 'Evita forzar el motor y solicita una revisión de la distribución.'],
        'P0100' => ['Fallo en el circuito del caudalímetro de aire', 'Revisar caudalímetro, conector, cableado y posibles entradas de aire.'],
        'P0101' => ['Caudalímetro: rango o rendimiento incorrecto', 'Revisar suciedad del sensor, fugas de admisión y filtro de aire.'],
        'P0113' => ['Señal alta del sensor de temperatura del aire de admisión', 'Revisar sensor, conector y cableado de admisión.'],
        'P0128' => ['Temperatura del refrigerante por debajo de la prevista', 'Revisar termostato, sensor y nivel de refrigerante.'],
        'P0130' => ['Fallo en el circuito de la sonda lambda, banco 1 sensor 1', 'Revisar sonda, cableado, fugas de escape y mezcla.'],
        'P0135' => ['Fallo del calentador de la sonda lambda, banco 1 sensor 1', 'Revisar fusible, alimentación, cableado y calentador de la sonda.'],
        'P0171' => ['Mezcla demasiado pobre, banco 1', 'Revisar fugas de admisión, presión de combustible, caudalímetro e inyectores.'],
        'P0172' => ['Mezcla demasiado rica, banco 1', 'Revisar inyectores, presión de combustible, sensores de aire y sonda lambda.'],
        'P0201' => ['Fallo en el circuito del inyector del cilindro 1', 'Revisar inyector, conector, cableado y unidad de control.'],
        'P0299' => ['Presión de sobrealimentación insuficiente', 'Revisar manguitos, fugas, actuador, turbo y sensores de presión.'],
        'P0300' => ['Fallos de encendido aleatorios o en varios cilindros', 'Reduce el uso del vehículo y revisa bujías, bobinas, inyección y compresión.'],
        'P0301' => ['Fallo de encendido detectado en el cilindro 1', 'Revisar bujía, bobina, inyector y compresión del cilindro 1.'],
        'P0302' => ['Fallo de encendido detectado en el cilindro 2', 'Revisar bujía, bobina, inyector y compresión del cilindro 2.'],
        'P0303' => ['Fallo de encendido detectado en el cilindro 3', 'Revisar bujía, bobina, inyector y compresión del cilindro 3.'],
        'P0304' => ['Fallo de encendido detectado en el cilindro 4', 'Revisar bujía, bobina, inyector y compresión del cilindro 4.'],
        'P0401' => ['Flujo insuficiente en el sistema EGR', 'Revisar válvula EGR, conductos, sensor y acumulación de carbonilla.'],
        'P0402' => ['Flujo excesivo en el sistema EGR', 'Revisar si la EGR queda abierta y comprobar sensores y conductos.'],
        'P0420' => ['Eficiencia del catalizador por debajo del umbral, banco 1', 'Revisar catalizador, sondas lambda, fugas de escape y combustión.'],
        'P0442' => ['Pequeña fuga detectada en el sistema EVAP', 'Comprobar tapón de combustible, tubos, válvulas y estanqueidad del sistema.'],
        'P0562' => ['Tensión del sistema demasiado baja', 'Revisar batería, alternador, bornes y conexiones de masa.'],
        'P0700' => ['La transmisión ha solicitado encender el testigo de avería', 'Leer también los códigos de la unidad de transmisión para localizar la causa.'],
        'P2002' => ['Eficiencia del filtro de partículas por debajo del umbral, banco 1', 'Revisar carga del FAP, sensores de presión, temperatura y sistema de regeneración.'],
        'P2453' => ['Rango o rendimiento del sensor de presión del filtro de partículas', 'Revisar sensor diferencial, tubos, conectores y estado del FAP.'],
        'P2463' => ['Acumulación excesiva de hollín en el filtro de partículas', 'Evita seguir forzando el vehículo y solicita diagnóstico del FAP.'],
        'U0100' => ['Pérdida de comunicación con la unidad de control del motor', 'Revisar batería, alimentación, masas y red CAN.'],
        'U0121' => ['Pérdida de comunicación con la unidad ABS', 'Revisar alimentación del ABS, conectores, batería y red CAN.'],
        'C0035' => ['Fallo en el circuito del sensor de velocidad de la rueda delantera izquierda', 'Revisar sensor ABS, cableado, conector y aro reluctor.'],
        'B0020' => ['Fallo relacionado con el circuito del airbag lateral izquierdo', 'No manipules el sistema de airbag; solicita diagnóstico profesional.'],
    ];

    public function lookup(string $input, ?array $vehicle = null): array {
        $code = strtoupper(preg_replace('/[\s-]+/', '', trim($input)) ?? '');
        if (!preg_match('/^[PBCU][0-3][0-9A-F]{3}$/', $code)) {
            throw new InvalidArgumentException('Introduce un código DTC válido, por ejemplo P0300.');
        }
        $systems = ['P' => 'Motor y transmisión', 'B' => 'Carrocería y habitáculo', 'C' => 'Chasis, frenos y dirección', 'U' => 'Comunicación entre unidades electrónicas'];
        $origins = ['0' => 'Código genérico OBD2', '1' => 'Código específico del fabricante', '2' => 'Código OBD2; su definición puede variar según el sistema', '3' => 'Código genérico o específico según el fabricante'];
        $imported = self::importedCodes()[$code] ?? null;
        $legacy = self::CODES[$code] ?? null;
        $extra = DtcVehicleKnowledge::extra($code);
        $reference = $vehicle !== null ? DtcVehicleKnowledge::reference($code, $vehicle) : null;
        $known = $imported !== null || $legacy !== null || $extra !== null || !empty($reference['meaning']);
        return [
            'code' => $code,
            'system' => $systems[$code[0]],
            'origin' => $origins[$code[1]],
            'known' => $known,
            'meaning' => $reference['meaning'] ?? $imported['description'] ?? $legacy[0] ?? $extra['meaning'] ?? 'No hemos encontrado información suficiente para interpretar este código DTC.',
            'category' => $imported['category'] ?? $extra['category'] ?? null,
            'causes' => $imported['causes'] ?? null,
            'symptoms' => $imported['symptoms'] ?? null,
            'severity' => $imported['severity'] ?? null,
            'recommendation' => $imported['diagnosis'] ?? $legacy[1] ?? $extra['recommendation'] ?? 'Acude al taller para realizar un diagnóstico más completo y preciso antes de sustituir piezas.',
            'vehicle' => $vehicle !== null ? ['marca' => $vehicle['marca'], 'modelo' => $vehicle['modelo']] : null,
            'vehicle_reference' => $reference,
            'vehicle_note' => $vehicle === null ? 'Selecciona tu vehículo para buscar referencias del fabricante.' : ($reference === null ? 'No hay una referencia específica verificada para esta combinación de código, marca y modelo. Se muestra la orientación general disponible.' : $reference['applicability']),
            'source' => $extra['source'] ?? null,
        ];
    }

    public function importedCount(): int {
        return count(self::importedCodes());
    }

    private static function importedCodes(): array {
        if (self::$importedCodes !== null) {
            return self::$importedCodes;
        }

        $handle = @fopen(self::DATA_FILE, 'rb');
        if ($handle === false) {
            return self::$importedCodes = [];
        }

        $header = fgetcsv($handle, null, ',', '"', '');
        $expected = ['codigo_dtc', 'sistema', 'descripcion', 'causas_posibles', 'sintomas', 'diagnostico_inicial', 'tipo', 'severidad', 'fuente'];
        if ($header !== $expected) {
            fclose($handle);
            return self::$importedCodes = [];
        }

        $codes = [];
        while (($values = fgetcsv($handle, null, ',', '"', '')) !== false) {
            if (count($values) !== count($expected)) {
                continue;
            }
            $row = array_combine($expected, $values);
            $code = strtoupper(trim($row['codigo_dtc']));
            if (!preg_match('/^[PBCU][0-3][0-9A-F]{3}$/', $code) || isset($codes[$code])) {
                continue;
            }
            $codes[$code] = [
                'category' => trim($row['sistema']),
                'description' => trim($row['descripcion']),
                'causes' => trim($row['causas_posibles']),
                'symptoms' => trim($row['sintomas']),
                'diagnosis' => trim($row['diagnostico_inicial']),
                'severity' => trim($row['severidad']),
            ];
        }
        fclose($handle);

        return self::$importedCodes = $codes;
    }
}
