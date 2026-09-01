<?php
require_once '../config/database.php';
require_once '../app/models/Vehicle.php';

class VehicleController {
    public function index() {
        $database = new Database();
        $db = $database->getConnection();
        $vehicle = new Vehicle($db);
        $stmt = $vehicle->getAll();
        
        $vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode($vehicles);
    }
}
