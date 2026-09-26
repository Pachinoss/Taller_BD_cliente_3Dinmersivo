<?php
class DtcController {
    public function lookup(): void {
        $code = $_GET['code'] ?? '';
        if (!is_string($code) || mb_strlen($code) > 16) {
            AuthController::reply('Código DTC inválido', 422);
            return;
        }
        try {
            $result = (new DtcCatalog())->lookup($code);
            if ($result['known']) (new DtcQuery((new Database())->getConnection()))->record((int) $_SESSION['user_id'], $result['code']);
            echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (InvalidArgumentException $error) {
            AuthController::reply($error->getMessage(), 422);
        }
    }
}
