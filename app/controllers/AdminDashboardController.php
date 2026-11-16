<?php
class AdminDashboardController {
    public function index(): void {
        $db = (new Database())->getConnection();
        $appointments = (new Appointment($db))->forAdmin();
        foreach ($appointments as &$appointment) {
            $appointment['servicio_nombre'] = AppointmentService::label($appointment['servicio']);
        }
        unset($appointment);

        $catalog = new DtcCatalog();
        $queries = array_values(array_filter(
            (new DtcQuery($db))->forAdmin(),
            static fn($query) => $catalog->lookup($query['codigo'])['known']
        ));
        echo json_encode(['appointments' => $appointments, 'dtc_queries' => $queries]);
    }
}
