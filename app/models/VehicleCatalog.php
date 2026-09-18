<?php
class VehicleCatalog {
    private const BASE = 'https://fleetcatalog.disturbingbyte.pt/v1/';
    public function __construct(private PDO $db, private ?Closure $fetcher = null) {}

    public function makes(): array { return $this->read('makes'); }

    public function models(string $makeId): array {
        $makes = $this->makes()['items'];
        if (!in_array($makeId, array_column($makes, 'id'), true)) throw new InvalidArgumentException('Selecciona una marca del catálogo');
        return $this->read('makes/' . rawurlencode($makeId) . '/models');
    }

    public function accepts(string $make, string $model): bool {
        foreach ($this->makes()['items'] as $item) {
            if ($item['name'] === $make) return in_array($model, array_column($this->models($item['id'])['items'], 'name'), true);
        }
        return false;
    }

    private function read(string $key): array {
        $stmt = $this->db->prepare('SELECT payload, updated_at, retry_after FROM vehicle_catalog_cache WHERE cache_key = ?');
        $stmt->execute([$key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $cached = $row && $row['payload'] !== null ? json_decode($row['payload'], true, 512, JSON_THROW_ON_ERROR) : null;
        $fresh = $cached !== null && (int) $row['updated_at'] > time() - 7 * 86400;
        if ($fresh) return ['items' => $cached, 'stale' => false];
        if ($row && (int) $row['retry_after'] > time()) {
            if ($cached !== null) return ['items' => $cached, 'stale' => true];
            throw new RuntimeException('Catálogo temporalmente no disponible');
        }
        try {
            $items = [];
            $deadline = microtime(true) + 8;
            for ($page = 1; $page <= 30; $page++) {
                $response = $this->fetcher ? ($this->fetcher)($key, $page) : $this->fetch($key, $page, $deadline);
                if (!is_array($response['items'] ?? null) || !is_int($response['total'] ?? null) || $response['total'] < 0) throw new RuntimeException('Respuesta inválida del catálogo');
                foreach ($response['items'] as $item) {
                    if (!is_string($item['id'] ?? null) || !preg_match('/^[a-f0-9-]{36}$/i', $item['id']) || !is_string($item['name'] ?? null) || trim($item['name']) === '' || mb_strlen($item['name']) > 150) throw new RuntimeException('Entrada de catálogo inválida');
                    $items[$item['id']] = ['id' => $item['id'], 'name' => trim($item['name'])];
                }
                if (count($items) >= $response['total']) break;
                if (!$response['items'] || $page === 30) throw new RuntimeException('Catálogo incompleto');
            }
            $items = array_values($items);
            usort($items, static fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
            $stmt = $this->db->prepare('INSERT INTO vehicle_catalog_cache (cache_key, payload, updated_at, retry_after) VALUES (?, ?, ?, 0) ON DUPLICATE KEY UPDATE payload = VALUES(payload), updated_at = VALUES(updated_at), retry_after = 0');
            $stmt->execute([$key, json_encode($items, JSON_THROW_ON_ERROR), time()]);
            return ['items' => $items, 'stale' => false];
        } catch (Throwable $error) {
            error_log('VehicleCatalog: ' . $error->getMessage());
            $stmt = $this->db->prepare('INSERT INTO vehicle_catalog_cache (cache_key, payload, updated_at, retry_after) VALUES (?, NULL, 0, ?) ON DUPLICATE KEY UPDATE retry_after = VALUES(retry_after)');
            $stmt->execute([$key, time() + 300]);
            if ($cached !== null) return ['items' => $cached, 'stale' => true];
            throw new RuntimeException('El catálogo no está disponible. Inténtalo de nuevo en unos minutos.', 0, $error);
        }
    }

    private function fetch(string $key, int $page, float $deadline): array {
        $remaining = (int) (($deadline - microtime(true)) * 1000);
        if ($remaining <= 0) throw new RuntimeException('Tiempo de espera del catálogo agotado');
        $curl = curl_init(self::BASE . $key . '?pageSize=100&page=' . $page);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT_MS => min(2000, $remaining), CURLOPT_TIMEOUT_MS => $remaining, CURLOPT_HTTPHEADER => ['Accept: application/json'], CURLOPT_USERAGENT => 'JadrianMotorPerformance/1.0']);
        $body = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        unset($curl);
        if ($body === false || $status !== 200) throw new RuntimeException('Proveedor no disponible: HTTP ' . $status);
        return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }
}
