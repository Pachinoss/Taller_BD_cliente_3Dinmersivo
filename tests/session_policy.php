<?php
require_once __DIR__ . '/../config/SessionPolicy.php';
foreach (['user_id' => 42, 'is_admin' => true] as $role => $value) {
    $session = [$role => $value, 'authenticated_at' => 1000];
    if (SessionPolicy::expired($session, 1000 + 57599)) throw new RuntimeException('Caduca antes de 16 horas');
    if (!SessionPolicy::expired($session, 1000 + 57600)) throw new RuntimeException('No caduca a las 16 horas');
    if (!SessionPolicy::expired([$role => $value], 1000)) throw new RuntimeException('Sesión sin fecha aceptada');
}
if (SessionPolicy::expired([], 1000)) throw new RuntimeException('Visitante tratado como sesión caducada');
echo "Política de 16 horas verificada para cliente y administrador.\n";
