<?php
class VehicleCatalogController {
    public function index(): void {
        $make = $_GET['make'] ?? null;
        if ($make !== null && (!is_string($make) || !preg_match('/^[a-f0-9-]{36}$/i', $make))) {
            AuthController::reply('Marca inválida', 422);
            return;
        }
        try {
            $catalog = new VehicleCatalog((new Database())->getConnection());
            echo json_encode($make === null ? $catalog->makes() : $catalog->models($make), JSON_THROW_ON_ERROR);
        } catch (InvalidArgumentException $error) {
            AuthController::reply($error->getMessage(), 422);
        } catch (RuntimeException $error) {
            AuthController::reply('No se pudo cargar el catálogo. Reintenta en unos minutos.', 503);
        }
    }
}
