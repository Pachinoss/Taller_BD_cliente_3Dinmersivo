<?php
/** Límites compartidos entre sesiones, con reserva atómica de cada intento. */
final class AuthRateLimiter {
    private string $file;
    private const WINDOW = 900;

    public function __construct(?string $directory = null) {
        $directory ??= $this->defaultDirectory();
        if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
            throw new RuntimeException('No se pudo preparar la protección de acceso');
        }
        $this->file = $directory . '/attempts.json';
    }

    public function reserve(string $account, string $ip, ?int $now = null): int {
        $now ??= time();
        return $this->locked(function (array &$records) use ($account, $ip, $now): int {
            $records = array_filter($records, static fn($entry) => $entry['until'] > $now);
            $limits = [$this->key('account', $account) => 5, $this->key('ip', $ip) => 30];
            $retry = 0;
            foreach ($limits as $key => $limit) {
                if (($records[$key]['count'] ?? 0) >= $limit) {
                    $retry = max($retry, $records[$key]['until'] - $now);
                }
            }
            if ($retry > 0) return $retry;
            foreach ($limits as $key => $limit) {
                $records[$key] ??= ['count' => 0, 'until' => $now + self::WINDOW];
                $records[$key]['count']++;
            }
            return 0;
        });
    }

    public function success(string $account): void {
        $this->locked(function (array &$records) use ($account): int {
            unset($records[$this->key('account', $account)]);
            return 0;
        });
    }

    private function key(string $kind, string $value): string {
        return $kind . ':' . hash('sha256', mb_strtolower(trim($value)));
    }

    private function defaultDirectory(): string {
        $base = session_save_path();
        if (str_contains($base, ';')) {
            $parts = explode(';', $base);
            $base = end($parts);
        }
        $base = trim($base) !== '' ? $base : sys_get_temp_dir();
        return rtrim($base, DIRECTORY_SEPARATOR) . '/motor-performance-auth-' . substr(hash('sha256', __DIR__ . PHP_SAPI), 0, 16);
    }

    private function locked(callable $operation): int {
        $handle = fopen($this->file, 'c+');
        if ($handle === false) throw new RuntimeException('Protección de acceso no disponible');
        @chmod($this->file, 0600);
        try {
            if (!flock($handle, LOCK_EX)) throw new RuntimeException('No se pudo bloquear el contador de acceso');
            $raw = stream_get_contents($handle);
            $records = $raw === '' ? [] : json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            $result = $operation($records);
            $json = json_encode($records, JSON_THROW_ON_ERROR);
            rewind($handle);
            if (!ftruncate($handle, 0) || fwrite($handle, $json) !== strlen($json) || !fflush($handle)) {
                throw new RuntimeException('No se pudo guardar el contador de acceso');
            }
            return $result;
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
