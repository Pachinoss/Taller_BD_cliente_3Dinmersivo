<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once dirname(__DIR__) . '/config/Environment.php';
require_once dirname(__DIR__) . '/config/database.php';

foreach (['DB_HOST', 'DB_PORT', 'DB_SOCKET', 'DB_NAME', 'DB_USER'] as $key) {
    $value = Environment::get($key, $key === 'DB_PORT' ? '3306' : '');
    fwrite(STDOUT, $key . '=' . ($value === '' ? 'empty' : $value) . PHP_EOL);
}
fwrite(STDOUT, 'DB_PASS=' . (Environment::get('DB_PASS', '') !== '' ? 'configured' : 'empty') . PHP_EOL);

try {
    $pdo = (new Database())->getConnection();
    fwrite(STDOUT, 'DB_CONNECTION=ok' . PHP_EOL);
    fwrite(STDOUT, 'MYSQL_VERSION=' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . PHP_EOL);
} catch (Throwable $error) {
    fwrite(STDOUT, 'DB_CONNECTION=failed' . PHP_EOL);
    fwrite(STDOUT, 'ERROR_CLASS=' . get_class($error) . PHP_EOL);
    fwrite(STDOUT, 'ERROR_CODE=' . $error->getCode() . PHP_EOL);
    fwrite(STDOUT, 'ERROR_MESSAGE=' . preg_replace('/password=[^;\s]*/i', 'password=hidden', $error->getMessage()) . PHP_EOL);
    exit(1);
}
   









