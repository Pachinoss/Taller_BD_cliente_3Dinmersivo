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
        foreach ($vehicles as &$item) $item['fotos_urls'] = json_decode($item['fotos_urls'] ?? '[]', true) ?: [];
        unset($item);
        echo json_encode($vehicles);
    }

    private function save($updating) {
        $multipart = isset($_POST['payload']);
        $data = $multipart ? json_decode($_POST['payload'], true) : AuthController::input();
        if ($multipart && !is_array($data)) { AuthController::reply('Datos de vehículo inválidos', 422); return; }
        if ($multipart) $updating = !empty($data['id']);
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
        if (array_key_exists('fotos_urls', $data)) {
            if (!is_array($data['fotos_urls']) || count($data['fotos_urls']) > 5) {
                AuthController::reply('Puedes añadir hasta cinco fotos por vehículo', 422);
                return;
            }
            foreach ($data['fotos_urls'] as $url) {
                if (!is_string($url) || strlen($url) > 2048 || (!str_starts_with($url, app_url('public/uploads/vehicles/')) && !filter_var($url, FILTER_VALIDATE_URL)) || (!str_starts_with($url, app_url('public/uploads/vehicles/')) && !in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true)) || parse_url($url, PHP_URL_USER) !== null || parse_url($url, PHP_URL_PASS) !== null) {
                    AuthController::reply('Introduce URLs de fotos válidas que empiecen por http:// o https://', 422);
                    return;
                }
            }
            $data['fotos_urls'] = array_values(array_unique($data['fotos_urls']));
        }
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
        if (!array_key_exists('fotos_urls', $data)) $data['fotos_urls'] = json_decode($original['fotos_urls'] ?? '[]', true) ?: [];
        if ($multipart) {
            $ownedPhotos = json_decode($original['fotos_urls'] ?? '[]', true) ?: [];
            foreach ($data['fotos_urls'] as $url) if (!in_array($url, $ownedPhotos, true)) { AuthController::reply('Foto no asociada a este vehículo', 422); return; }
        }
        // Permitir conservar la pareja original de un vehículo previo al catálogo.
        $unchanged = $original && $original['marca'] === $data['marca'] && $original['modelo'] === $data['modelo'];
        if (!$unchanged && !(new VehicleCatalog($db))->accepts($data['marca'], $data['modelo'])) {
            AuthController::reply('Selecciona una marca y un modelo del catálogo', 422);
            return;
        }
        $savedFiles = [];
        try {
            $photos = $_FILES['photos'] ?? null;
            if ($photos && (!is_array($photos['error']) || count($photos['error']) + count($data['fotos_urls']) > 5)) throw new InvalidArgumentException('Puedes guardar hasta cinco fotos por vehículo');
            foreach ($photos['error'] ?? [] as $i => $error) {
                if ($error !== UPLOAD_ERR_OK) throw new InvalidArgumentException('No se pudo subir una foto. Máximo 5 MB por foto y 5 fotos en total');
                $tmp = $photos['tmp_name'][$i];
                if (!is_uploaded_file($tmp) || filesize($tmp) > 5 * 1024 * 1024) throw new InvalidArgumentException('Cada foto debe ocupar como máximo 5 MB');
                $info = @getimagesize($tmp);
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
                $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
                if (!$info || !isset($extensions[$mime]) || ($info['mime'] ?? '') !== $mime || $info[0] * $info[1] > 40000000) throw new InvalidArgumentException('Selecciona imágenes JPG, PNG o WebP válidas de hasta 40 megapíxeles');
                $directory = dirname(__DIR__, 2) . '/public/uploads/vehicles';
                if (!is_dir($directory) && !mkdir($directory, 0755, true)) throw new RuntimeException('No se pudo preparar la carpeta de fotos');
                $name = bin2hex(random_bytes(24)) . '.' . $extensions[$mime];
                $path = $directory . '/' . $name;
                if (!move_uploaded_file($tmp, $path)) throw new RuntimeException('No se pudo guardar la foto');
                $savedFiles[] = $path;
                $data['fotos_urls'][] = app_url('public/uploads/vehicles/' . $name);
            }
            if ($updating) $model->update($id, $_SESSION['user_id'], $data);
            else $model->create($_SESSION['user_id'], $data);
            // Conservar la selección mientras siga siendo una foto del usuario.
            $allPhotos = $model->photosForUser((int) $_SESSION['user_id']);
            $profile = $db->prepare('SELECT foto_perfil_url FROM usuarios WHERE id = ?');
            $profile->execute([$_SESSION['user_id']]);
            if (!in_array($profile->fetchColumn(), $allPhotos, true)) {
                $profile = $db->prepare('UPDATE usuarios SET foto_perfil_url = ? WHERE id = ?');
                $profile->execute([$allPhotos[0] ?? null, $_SESSION['user_id']]);
            }
        } catch (Throwable $error) {
            foreach ($savedFiles as $path) if (is_file($path)) unlink($path);
            if ($error instanceof InvalidArgumentException) { AuthController::reply($error->getMessage(), 422); return; }
            throw $error;
        }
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
        } catch (DomainException $error) {
            AuthController::reply($error->getMessage(), 409);
            return;
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? null) !== 1451) throw $error;
            $deleted = false;
        }
        AuthController::reply($deleted ? 'Vehículo archivado. Sus citas e historial se conservan.' : 'El vehículo ya no está disponible para archivarlo', $deleted ? 200 : 409);
    }
}
