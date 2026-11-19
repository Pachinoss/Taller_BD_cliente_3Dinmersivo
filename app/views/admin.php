<?php
/** @var array<int, array<string, mixed>> $adminAppointments Citas cargadas por index.php. */
/** @var array<int, array<string, mixed>> $adminDtcQueries Consultas cargadas por index.php. */
$serviceOptions = AppointmentService::options();
$appointmentCount = count($adminAppointments);
$pendingCount = count(array_filter($adminAppointments, static fn($appointment) => ($appointment['estado'] ?? '') === 'pendiente'));
$dtcCount = count($adminDtcQueries);
$dtcCatalog = new DtcCatalog();
$archiveBefore = (new DateTimeImmutable('-7 days'))->format('Y-m-d H:i:s');
$activeDtcQueries = array_values(array_filter($adminDtcQueries, static fn($query) => $query['consultado_en'] >= $archiveBefore));
$archivedDtcQueries = array_values(array_filter($adminDtcQueries, static fn($query) => $query['consultado_en'] < $archiveBefore));
?>
<main class="admin-page" id="main-content" tabindex="-1">
  <section class="admin-hero">
    <div><span class="kicker">Administración del taller</span><h1>Panel del taller</h1><p>Consulta las citas, los datos del cliente, sus vehículos y los códigos DTC enviados desde su panel.</p></div>
    <div class="admin-stats" aria-label="Resumen de citas">
      <article><strong id="admin-appointment-count"><?= $appointmentCount ?></strong><span>Citas registradas</span></article>
      <article><strong id="admin-pending-count"><?= $pendingCount ?></strong><span>Pendientes</span></article>
      <article><strong><?= $dtcCount ?></strong><span>DTC consultados</span></article>
    </div>
  </section>

  <p class="admin-agenda-note">Capacidad de agenda: <?= WorkshopAgenda::capacity() ?> vehículo(s) a la vez. Las solicitudes pendientes no reservan una franja hasta que las confirmes.</p>
  <?php if (!$adminAppointments): ?>
    <section class="admin-empty"><span aria-hidden="true">✓</span><h2>No hay citas registradas</h2><p>Las nuevas solicitudes aparecerán aquí con los datos del cliente y de su vehículo.</p></section>
  <?php else: ?>
    <section class="admin-appointments" aria-label="Solicitudes de cita">
      <?php foreach ($adminAppointments as $appointment):
        $profilePhoto = $appointment['foto_perfil_url'] ?? '';
        $photoScheme = strtolower((string) parse_url($profilePhoto, PHP_URL_SCHEME));
        if (!(str_starts_with($profilePhoto, app_url('public/uploads/vehicles/')) || (filter_var($profilePhoto, FILTER_VALIDATE_URL) && in_array($photoScheme, ['http', 'https'], true)))) $profilePhoto = '';
        $service = [AppointmentService::label($appointment['servicio']), ''];
        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $appointment['fecha_cita']);
      ?>
      <article class="appointment-admin-card" data-appointment-id="<?= (int) $appointment['id'] ?>">
        <header class="appointment-admin-heading">
          <div><span class="appointment-id">Cita #<?= (int) $appointment['id'] ?></span><h2><?= htmlspecialchars($service[0], ENT_QUOTES) ?></h2></div>
          <div class="appointment-admin-actions">
            <button type="button" class="btn" data-email-vehicle="<?= (int) $appointment['vehiculo_id'] ?>">Enviar actualización</button>
            <span class="appointment-status status-<?= htmlspecialchars($appointment['estado'] ?? 'pendiente', ENT_QUOTES) ?>"><?= htmlspecialchars(ucfirst($appointment['estado'] ?? 'pendiente'), ENT_QUOTES) ?></span>
            <?php if ($appointment['aviso_reprogramacion_aceptado_en']): ?>
              <span class="appointment-reprogramming-ack" title="Aviso de reprogramación aceptado por el cliente">Aviso aceptado · <?= htmlspecialchars((new DateTimeImmutable($appointment['aviso_reprogramacion_aceptado_en']))->format('d/m/Y H:i'), ENT_QUOTES) ?></span>
            <?php endif; ?>
            <?php if (($appointment['estado'] ?? '') === 'pendiente'): ?>
              <button type="button" class="btn primary appointment-confirm" data-confirm-appointment="<?= (int) $appointment['id'] ?>">Confirmar cita</button>
            <?php endif; ?>
            <?php if (in_array($appointment['estado'] ?? '', ['pendiente', 'confirmada'], true)): ?>
              <button type="button" class="btn appointment-cancel" data-cancel-appointment="<?= (int) $appointment['id'] ?>">Cancelar cita</button>
            <?php elseif (($appointment['estado'] ?? '') === 'cancelada' && ($appointment['cancelada_por'] ?? '') === 'admin'): ?>
              <button type="button" class="btn appointment-cancel" data-delete-appointment="<?= (int) $appointment['id'] ?>">Borrar cita</button>
            <?php endif; ?>
          </div>
        </header>
        <div class="appointment-admin-grid">
          <section><h3>Fecha solicitada</h3><p class="appointment-date"><?= $date ? $date->format('d/m/Y · H:i') : htmlspecialchars($appointment['fecha_cita'], ENT_QUOTES) ?></p><?php if ($appointment['latitud'] !== null && $appointment['longitud'] !== null): ?><small class="appointment-location">Ubicación: <?= htmlspecialchars($appointment['latitud'] . ', ' . $appointment['longitud'], ENT_QUOTES) ?></small><?php endif; ?></section>
          <section><h3>Cliente</h3>
            <?php if ($profilePhoto): ?>
              <button type="button" class="admin-client-photo" data-client-photo="<?= htmlspecialchars($profilePhoto, ENT_QUOTES) ?>" data-client-name="<?= htmlspecialchars($appointment['nombre'], ENT_QUOTES) ?>" aria-label="Ver foto de <?= htmlspecialchars($appointment['nombre'], ENT_QUOTES) ?>">
                <img src="<?= htmlspecialchars($profilePhoto, ENT_QUOTES) ?>" alt="Foto de perfil de <?= htmlspecialchars($appointment['nombre'], ENT_QUOTES) ?>" loading="lazy" referrerpolicy="no-referrer">
              </button>
            <?php else: ?><span class="admin-client-no-photo">Sin foto de perfil</span><?php endif; ?>
            <p><strong><?= htmlspecialchars($appointment['nombre'], ENT_QUOTES) ?></strong><br><a href="tel:<?= htmlspecialchars($appointment['telefono'], ENT_QUOTES) ?>"><?= htmlspecialchars($appointment['telefono'], ENT_QUOTES) ?></a><br><a href="mailto:<?= htmlspecialchars($appointment['email'], ENT_QUOTES) ?>"><?= htmlspecialchars($appointment['email'], ENT_QUOTES) ?></a></p></section>
          <section><h3>Vehículo</h3><p><strong><?= htmlspecialchars($appointment['marca'] . ' ' . $appointment['modelo'], ENT_QUOTES) ?></strong><br><?= htmlspecialchars($appointment['matricula'], ENT_QUOTES) ?><br><?= number_format((int) $appointment['km_actual'], 0, ',', '.') ?> km<?php if (!empty($appointment['vehiculo_archivado_en'])): ?><br><small>Vehículo archivado · historial conservado</small><?php endif; ?></p></section>
          <section class="appointment-problem"><h3>Descripción del problema</h3><p><?= nl2br(htmlspecialchars(trim($appointment['descripcion'] ?? '') ?: 'Sin observaciones adicionales.', ENT_QUOTES)) ?></p></section>
        </div>
      </article>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
  <dialog id="admin-client-photo-dialog" class="admin-client-photo-dialog" aria-labelledby="admin-client-photo-title">
    <h2 id="admin-client-photo-title">Foto del cliente</h2>
    <img id="admin-client-photo-preview" alt="Foto de perfil del cliente" referrerpolicy="no-referrer">
    <form method="dialog"><button class="btn">Cerrar</button></form>
  </dialog>
  <section class="admin-dtc-section" aria-labelledby="admin-dtc-title">
    <div class="admin-section-heading"><span class="kicker">Diagnóstico conectado</span><h2 id="admin-dtc-title">Consultas DTC de clientes</h2><p>Los códigos aparecen aquí en cuanto el cliente los consulta desde su panel.</p></div>
    <?php if (!$activeDtcQueries): ?>
      <div class="admin-dtc-empty"><?= $archivedDtcQueries ? 'No hay consultas DTC recientes. Las anteriores están en el archivo.' : 'Todavía no se ha consultado ningún código DTC.' ?></div>
    <?php else: ?>
      <div class="admin-dtc-grid<?= count($activeDtcQueries) > 6 ? ' is-compact' : '' ?>">
        <?php foreach ($activeDtcQueries as $query) include __DIR__ . '/admin-dtc-card.php'; ?>
      </div>
    <?php endif; ?>
    <details class="admin-dtc-archive" <?= $archivedDtcQueries ? '' : 'hidden' ?>>
      <summary>Archivo DTC · <span class="admin-dtc-archive-count"><?= count($archivedDtcQueries) ?></span> consulta(s) de más de 7 días</summary>
      <p>Las consultas se archivan automáticamente a los siete días. Puedes revisarlas y eliminarlas desde aquí.</p>
      <div class="admin-dtc-grid is-compact">
        <?php foreach ($archivedDtcQueries as $query) include __DIR__ . '/admin-dtc-card.php'; ?>
      </div>
    </details>
  </section>
  <details id="admin-email-accordion" class="admin-email-section">
    <summary class="admin-email-summary"><span><span class="kicker">Comunicación con el cliente</span><span class="admin-email-title" id="admin-email-title">Informar sobre su vehículo</span><span class="admin-email-description">Envía un correo con los avances de la reparación, una consulta o el aviso de recogida.</span></span></summary>
    <?php if (empty($adminMailVehicles)): ?>
      <p class="admin-empty">Cuando un cliente registre su vehículo, podrás enviarle un aviso desde aquí.</p>
    <?php else: ?>
      <form id="admin-vehicle-email-form" class="admin-email-form" method="post" action="<?= htmlspecialchars(app_url('api/adminVehicleEmail'), ENT_QUOTES) ?>">
        <div class="admin-email-grid">
          <label for="admin-email-vehicle">Cliente y vehículo
            <select id="admin-email-vehicle" name="vehiculo_id" required>
              <option value="">Selecciona un cliente y su vehículo</option>
              <?php foreach ($adminMailVehicles as $mailVehicle): ?>
                <option value="<?= (int) $mailVehicle['id'] ?>" data-email="<?= htmlspecialchars($mailVehicle['email'], ENT_QUOTES) ?>"><?= htmlspecialchars($mailVehicle['nombre'] . ' · ' . $mailVehicle['marca'] . ' ' . $mailVehicle['modelo'] . ' · ' . $mailVehicle['matricula'], ENT_QUOTES) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label for="admin-email-recipient">Correo del cliente
            <input id="admin-email-recipient" type="email" readonly placeholder="Se completa al seleccionar el vehículo">
          </label>
        </div>
        <label for="admin-email-subject">Asunto
          <input id="admin-email-subject" name="asunto" type="text" maxlength="150" required value="Novedades sobre tu vehículo">
        </label>
        <label for="admin-email-message">Mensaje
          <textarea id="admin-email-message" name="mensaje" rows="6" maxlength="5000" required placeholder="Explica al cliente el estado de su vehículo y los siguientes pasos."></textarea>
        </label>
        <p class="admin-email-hint">El correo incluirá el vehículo, su matrícula y los datos de contacto del taller.</p>
        <div class="admin-email-actions"><button type="submit" class="btn primary">Enviar correo al cliente</button><p id="admin-email-status" role="status" aria-live="polite"></p></div>
      </form>
    <?php endif; ?>
  </details>

  <dialog id="admin-delete-confirm" class="dashboard-confirm" aria-labelledby="admin-delete-title" aria-describedby="admin-delete-description">
    <form method="dialog">
      <span class="kicker">Motor Performance · Administración</span>
      <h2 id="admin-delete-title">Borrar cita</h2>
      <p id="admin-delete-description">La cita se eliminará definitivamente de la base de datos y del panel del cliente. Esta acción no se puede deshacer.</p>
      <div class="dashboard-confirm-actions">
        <button class="btn" value="cancel" autofocus>Volver</button>
        <button class="btn primary" value="delete">Borrar definitivamente</button>
      </div>
    </form>
  </dialog>
  <dialog id="admin-dtc-delete-confirm" class="dashboard-confirm" aria-labelledby="admin-dtc-delete-title" aria-describedby="admin-dtc-delete-description">
    <form method="dialog">
      <span class="kicker">Motor Performance · Administración</span>
      <h2 id="admin-dtc-delete-title">Eliminar consulta DTC</h2>
      <p id="admin-dtc-delete-description">La consulta se borrará definitivamente de la base de datos. Esta acción no se puede deshacer.</p>
      <div class="dashboard-confirm-actions">
        <button class="btn" value="cancel" autofocus>Volver</button>
        <button class="btn primary" value="delete">Eliminar definitivamente</button>
      </div>
    </form>
  </dialog>
</main>
