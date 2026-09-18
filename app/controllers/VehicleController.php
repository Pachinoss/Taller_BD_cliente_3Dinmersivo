<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../models/Vehicle.php';

class VehicleController {
    public function index() {
        $database = new Database();
        $db = $database->getConnection();
        $vehicle = new Vehicle($db);
        $stmt = $vehicle->getAll($_SESSION['user_id']);
        
        $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($vehicles);
    }

    private function save($updating) {
        $data = AuthController::input();
        if ($data === null) return;
        foreach (['marca' => 150, 'modelo' => 150, 'matricula' => 20] as $field => $limit) {
            if (!is_string($data[$field] ?? null) || trim($data[$field]) === '' || mb_strlen(trim($data[$field])) > $limit) {
                AuthController::reply('Introduce marca, modelo y matrícula válidos', 422);
                return;
            }
            $data[$field] = trim($data[$field]);
        }
        $km = filter_var($data['km_actual'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 2147483647]]);
        if ($km === false) {
            AuthController::reply('El kilometraje debe ser un entero positivo o cero', 422);
            return;
        }
        $data['km_actual'] = $km;
        $db = (new Database())->getConnection();
        $model = new Vehicle($db);
        $original = null;
        if ($updating) {
            $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$id || !$model->findOwned($id, $_SESSION['user_id'])) {
                AuthController::reply('Vehículo no encontrado', 404);
                return;
            }
            $original = $model->findOwned($id, $_SESSION['user_id']);
        }
        // Permitir conservar la pareja original de un vehículo previo al catálogo.
        $unchanged = $original && $original['marca'] === $data['marca'] && $original['modelo'] === $data['modelo'];
        if (!$unchanged && !(new VehicleCatalog($db))->accepts($data['marca'], $data['modelo'])) {
            AuthController::reply('Selecciona una marca y un modelo del catálogo', 422);
            return;
        }
        if ($updating) $model->update($id, $_SESSION['user_id'], $data);
        else $model->create($_SESSION['user_id'], $data);
        AuthController::reply('Vehículo guardado', $updating ? 200 : 201);
    }

    public function create() { $this->save(false); }
    public function update() { $this->save(true); }

    public function delete() {
        $data = AuthController::input();
        if ($data === null) return;
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $model = new Vehicle((new Database())->getConnection());
        if (!$id || !$model->findOwned($id, $_SESSION['user_id'])) {
            AuthController::reply('Vehículo no encontrado', 404);
            return;
        }
        try {
            $deleted = $model->delete($id, $_SESSION['user_id']);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) !== 1451) throw $error;
            $deleted = false;
        }
        AuthController::reply($deleted ? 'Vehículo eliminado' : 'No se puede eliminar un vehículo con citas o historial asociado', $deleted ? 200 : 409);
    }
}
