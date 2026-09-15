<?php
$serviceOptions = AppointmentService::options();
$appointmentCount = count($adminAppointments);
$pendingCount = count(array_filter($adminAppointments, static fn($appointment) => ($appointment['estado'] ?? '') === 'pendiente'));
?>
<main class="admin-page">
  <section class="admin-hero">
    <div><span class="kicker">Administración del taller</span><h1>Panel de citas</h1><p>Consulta los datos del cliente, el vehículo registrado y el problema indicado en cada solicitud.</p></div>
    <div class="admin-stats" aria-label="Resumen de citas">
      <article><strong><?= $appointmentCount ?></strong><span>Citas registradas</span></article>
      <article><strong id="admin-pending-count"><?= $pendingCount ?></strong><span>Pendientes</span></article>
    </div>
  </section>

  <?php if (!$adminAppointments): ?>
    <section class="admin-empty"><span aria-hidden="true">✓</span><h2>No hay citas registradas</h2><p>Las nuevas solicitudes aparecerán aquí con los datos del cliente y de su vehículo.</p></section>
  <?php else: ?>
    <section class="admin-appointments" aria-label="Solicitudes de cita">
      <?php foreach ($adminAppointments as $appointment):
        $service = $serviceOptions[$appointment['servicio']] ?? ['Servicio del taller', ''];
        $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $appointment['fecha_cita']);
      ?>
      <article class="appointment-admin-card" data-appointment-id="<?= (int) $appointment['id'] ?>">
        <header class="appointment-admin-heading">
          <div><span class="appointment-id">Cita #<?= (int) $appointment['id'] ?></span><h2><?= htmlspecialchars($service[0], ENT_QUOTES) ?></h2></div>
          <div class="appointment-admin-actions">
            <span class="appointment-status status-<?= htmlspecialchars($appointment['estado'] ?? 'pendiente', ENT_QUOTES) ?>"><?= htmlspecialchars(ucfirst($appointment['estado'] ?? 'pendiente'), ENT_QUOTES) ?></span>
            <?php if (($appointment['estado'] ?? '') === 'pendiente'): ?>
              <button type="button" class="btn appointment-cancel" data-cancel-appointment="<?= (int) $appointment['id'] ?>">Cancelar cita</button>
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
</main>
