<?php
$serviceOptions = AppointmentService::options();
$appointmentCount = count($adminAppointments);
$pendingCount = count(array_filter($adminAppointments, static fn($appointment) => ($appointment['estado'] ?? '') === 'pendiente'));
$dtcCount = count($adminDtcQueries);
$dtcCatalog = new DtcCatalog();
?>
<main class="admin-page">
  <section class="admin-hero">
    <div><span class="kicker">Administración del taller</span><h1>Panel del taller</h1><p>Consulta las citas, los datos del cliente, sus vehículos y los códigos DTC enviados desde su panel.</p></div>
    <div class="admin-stats" aria-label="Resumen de citas">
      <article><strong id="admin-appointment-count"><?= $appointmentCount ?></strong><span>Citas registradas</span></article>
      <article><strong id="admin-pending-count"><?= $pendingCount ?></strong><span>Pendientes</span></article>
      <article><strong><?= $dtcCount ?></strong><span>DTC consultados</span></article>
    </div>
  </section>

  <?php if (!$adminAppointments): ?>
    <section class="admin-empty"><span aria-hidden="true">✓</span><h2>No hay citas registradas</h2><p>Las nuevas solicitudes aparecerán aquí con los datos del cliente y de su vehículo.</p></section>
  <?php else: ?>
    <section class="admin-appointments" aria-label="Solicitudes de cita">
      <?php foreach ($adminAppointments as $appointment):
        $service = [AppointmentService::label($appointment['servicio']), ''];
        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $appointment['fecha_cita']);
      ?>
      <article class="appointment-admin-card" data-appointment-id="<?= (int) $appointment['id'] ?>">
        <header class="appointment-admin-heading">
          <div><span class="appointment-id">Cita #<?= (int) $appointment['id'] ?></span><h2><?= htmlspecialchars($service[0], ENT_QUOTES) ?></h2></div>
          <div class="appointment-admin-actions">
            <span class="appointment-status status-<?= htmlspecialchars($appointment['estado'] ?? 'pendiente', ENT_QUOTES) ?>"><?= htmlspecialchars(ucfirst($appointment['estado'] ?? 'pendiente'), ENT_QUOTES) ?></span>
            <?php if (($appointment['estado'] ?? '') === 'pendiente'): ?>
              <button type="button" class="btn appointment-cancel" data-cancel-appointment="<?= (int) $appointment['id'] ?>">Cancelar cita</button>
            <?php elseif (($appointment['estado'] ?? '') === 'cancelada' && ($appointment['cancelada_por'] ?? '') === 'admin'): ?>
              <button type="button" class="btn appointment-cancel" data-delete-appointment="<?= (int) $appointment['id'] ?>">Borrar cita</button>
            <?php endif; ?>
          </div>
        </header>
        <div class="appointment-admin-grid">
          <section><h3>Fecha solicitada</h3><p class="appointment-date"><?= $date ? $date->format('d/m/Y · H:i') : htmlspecialchars($appointment['fecha_cita'], ENT_QUOTES) ?></p><?php if ($appointment['latitud'] !== null && $appointment['longitud'] !== null): ?><small class="appointment-location">Ubicación: <?= htmlspecialchars($appointment['latitud'] . ', ' . $appointment['longitud'], ENT_QUOTES) ?></small><?php endif; ?></section>
          <section><h3>Cliente</h3><p><strong><?= htmlspecialchars($appointment['nombre'], ENT_QUOTES) ?></strong><br><a href="tel:<?= htmlspecialchars($appointment['telefono'], ENT_QUOTES) ?>"><?= htmlspecialchars($appointment['telefono'], ENT_QUOTES) ?></a><br><a href="mailto:<?= htmlspecialchars($appointment['email'], ENT_QUOTES) ?>"><?= htmlspecialchars($appointment['email'], ENT_QUOTES) ?></a></p></section>
          <section><h3>Vehículo</h3><p><strong><?= htmlspecialchars($appointment['marca'] . ' ' . $appointment['modelo'], ENT_QUOTES) ?></strong><br><?= htmlspecialchars($appointment['matricula'], ENT_QUOTES) ?><br><?= number_format((int) $appointment['km_actual'], 0, ',', '.') ?> km</p></section>
          <section class="appointment-problem"><h3>Descripción del problema</h3><p><?= nl2br(htmlspecialchars(trim($appointment['descripcion'] ?? '') ?: 'Sin observaciones adicionales.', ENT_QUOTES)) ?></p></section>
        </div>
      </article>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
  <section class="admin-dtc-section" aria-labelledby="admin-dtc-title">
    <div class="admin-section-heading"><span class="kicker">Diagnóstico conectado</span><h2 id="admin-dtc-title">Consultas DTC de clientes</h2><p>Los códigos aparecen aquí en cuanto el cliente los consulta desde su panel.</p></div>
    <?php if (!$adminDtcQueries): ?>
      <div class="admin-dtc-empty">Todavía no se ha consultado ningún código DTC.</div>
    <?php else: ?>
      <div class="admin-dtc-grid">
        <?php foreach ($adminDtcQueries as $query):
          $diagnosis = $dtcCatalog->lookup($query['codigo']);
          $consultedAt = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $query['consultado_en']);
        ?>
          <article class="admin-dtc-card">
            <header><span class="admin-dtc-code"><?= htmlspecialchars($diagnosis['code'], ENT_QUOTES) ?></span><time datetime="<?= htmlspecialchars($query['consultado_en'], ENT_QUOTES) ?>"><?= $consultedAt ? $consultedAt->format('d/m/Y · H:i') : htmlspecialchars($query['consultado_en'], ENT_QUOTES) ?></time></header>
            <h3><?= htmlspecialchars($diagnosis['meaning'], ENT_QUOTES) ?></h3>
            <p class="admin-dtc-client"><strong><?= htmlspecialchars($query['nombre'], ENT_QUOTES) ?></strong><br><a href="tel:<?= htmlspecialchars($query['telefono'], ENT_QUOTES) ?>"><?= htmlspecialchars($query['telefono'], ENT_QUOTES) ?></a> · <a href="mailto:<?= htmlspecialchars($query['email'], ENT_QUOTES) ?>"><?= htmlspecialchars($query['email'], ENT_QUOTES) ?></a></p>
            <p><span>Vehículos</span><?= htmlspecialchars($query['vehiculos'] ?: 'Sin vehículo registrado', ENT_QUOTES) ?></p>
            <p><span>Diagnóstico inicial</span><?= htmlspecialchars($diagnosis['recommendation'], ENT_QUOTES) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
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
</main>
