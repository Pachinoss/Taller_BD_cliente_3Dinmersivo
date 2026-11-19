<?php
class DtcController {
    public function lookup(): void {
        $code = $_GET['code'] ?? '';
        if (!is_string($code) || mb_strlen($code) > 16) {
            AuthController::reply('Código DTC inválido', 422);
            return;
        }
        $vehicle = null;
        $vehicleId = null;
        $db = null;
        if (isset($_GET['vehiculo_id']) && $_GET['vehiculo_id'] !== '') {
            $vehicleId = filter_var($_GET['vehiculo_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($vehicleId === false) { AuthController::reply('Selecciona un vehículo válido', 422); return; }
            $db = (new Database())->getConnection();
            $vehicle = (new Vehicle($db))->findOwned($vehicleId, (int) $_SESSION['user_id']);
            if (!$vehicle) { AuthController::reply('Selecciona uno de tus vehículos', 403); return; }
        }
        try {
            $result = (new DtcCatalog())->lookup($code, $vehicle);
            if ($result['known']) (new DtcQuery($db ?? (new Database())->getConnection()))->record((int) $_SESSION['user_id'], $result['code'], $vehicleId);
            echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (InvalidArgumentException $error) {
            AuthController::reply($error->getMessage(), 422);
        }
    }
}
