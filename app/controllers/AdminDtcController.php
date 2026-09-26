<?php
class AdminDtcController {
    public function delete(): void {
        $data = AuthController::input();
        if ($data === null) return;
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            AuthController::reply('Consulta inválida', 422);
            return;
        }
        if (!(new DtcQuery((new Database())->getConnection()))->delete($id)) {
            AuthController::reply('La consulta ya no existe', 404);
            return;
        }
        AuthController::reply('Consulta DTC eliminada');
    }
}
