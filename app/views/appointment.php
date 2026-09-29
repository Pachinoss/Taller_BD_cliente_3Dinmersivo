<main class="booking-page" id="main-content" tabindex="-1">
  <div class="kicker">Motor Performance · Cita para tu coche</div>
  <h1>Volvamos a poner<br><span>tu coche a punto.</span></h1>
  <p class="booking-lead">Cuéntanos qué necesita tu coche. Elige un turno de lunes a viernes, de 9:30 a 14:00 o de 16:00 a 18:00. La duración aproximada dependerá de los servicios elegidos.</p>
  <div class="hood-controls"><button type="button" class="btn" id="hood-toggle" aria-pressed="false" disabled>Abrir capó</button></div>
  <div class="booking-layout">
    <form id="booking-form" data-authenticated="<?= empty($_SESSION['user_id']) ? 'false' : 'true' ?>">
      <section class="booking-section">
        <div class="booking-heading"><span>01</span><h2>¿Qué le pasa a tu coche?</h2></div>
        <p id="service-selection-count" role="status">Selecciona entre 1 y 4 servicios · 0 de 4 seleccionados</p>
        <fieldset class="problem-grid" aria-describedby="service-selection-count"><legend class="sr-only">Selecciona entre uno y cuatro servicios</legend>
        <?php $options = AppointmentService::options(); foreach (AppointmentService::groups() as $group => $keys): ?>
          <div class="problem-group"><h3><?= htmlspecialchars($group) ?></h3><div class="problem-group-options">
          <?php foreach ($keys as $key): [$label, $description] = $options[$key]; ?>
            <label class="problem-option"><input type="checkbox" name="servicio" value="<?= htmlspecialchars($key, ENT_QUOTES) ?>" data-duration="<?= AppointmentService::duration($key) ?>" <?= $group === 'Reprogramaciones' ? 'data-reprogramming="true"' : '' ?>><span><strong><?= htmlspecialchars($label, ENT_QUOTES) ?></strong><small><?= htmlspecialchars($description, ENT_QUOTES) ?></small></span></label>
          <?php endforeach; ?></div></div>
        <?php endforeach; ?>
        </fieldset>
        <label for="booking-description" id="description-label">Cuéntanos más (opcional)</label>
        <textarea id="booking-description" maxlength="2000" rows="4" placeholder="Por ejemplo: al frenar noto una vibración en el volante…"></textarea>
      </section>
      <section class="booking-section">
        <div class="booking-heading"><span>02</span><h2>Tu coche y tu cita</h2></div>
        <?php if (empty($_SESSION['user_id'])): ?>
          <p>Inicia sesión para seleccionar tu coche y enviar la solicitud.</p>
          <button type="button" class="btn" onclick="showAuth('login')">Iniciar sesión</button>
          <a class="btn" href="/Taller_BD_cliente/register">Crear cuenta</a>
        <?php else: ?>
          <label for="booking-vehicle">Selecciona tu coche</label>
          <select id="booking-vehicle" required><option value="">Cargando coches…</option></select>
          <p><a href="/Taller_BD_cliente/vehicles">Añadir o gestionar mis vehículos →</a></p>
        <?php endif; ?>
        <div class="booking-dates">
          <div class="booking-date-field"><label for="booking-date">Fecha solicitada</label><input id="booking-date" type="text" placeholder="Elige una fecha" readonly required aria-describedby="booking-schedule-note"><button type="button" id="booking-calendar-toggle" class="booking-calendar-toggle" aria-label="Abrir calendario de citas" aria-expanded="false" aria-controls="booking-calendar">▦</button><div id="booking-calendar" class="booking-calendar" hidden><div class="booking-calendar-header"><button type="button" id="booking-calendar-prev" aria-label="Mes anterior">‹</button><strong id="booking-calendar-month"></strong><button type="button" id="booking-calendar-next" aria-label="Mes siguiente">›</button></div><div class="booking-calendar-weekdays" aria-hidden="true"><span>L</span><span>M</span><span>X</span><span>J</span><span>V</span><span>S</span><span>D</span></div><div id="booking-calendar-days" class="booking-calendar-days"></div><p class="booking-calendar-legend"><span class="booking-calendar-closed-key"></span> Rojo: taller cerrado</p></div></div>
          <div><label for="booking-time">Hora solicitada</label><select id="booking-time" required><option value="">Selecciona fecha y servicios</option></select></div>
        </div>
        <p id="booking-schedule-note" role="status">Cerrado sábados y domingos. Selecciona los servicios para ver la duración aproximada y los turnos disponibles.</p>
      </section>
      <section class="booking-section">
        <div class="booking-heading"><span>03</span><h2>Ubicación opcional</h2></div>
        <p>Puedes adjuntar tu ubicación a la solicitud para que el taller sepa desde dónde vienes. También puedes continuar sin compartirla.</p>
        <button type="button" class="btn" id="location-request">Compartir mi ubicación</button>
        <button type="button" class="btn" id="location-remove" hidden>Quitar ubicación</button>
        <p id="location-status" role="status">Tu navegador te pedirá permiso. Puedes aceptarlo o denegarlo.</p>
      </section>
      <p id="booking-error" class="form-error" role="alert" hidden></p>
      <p class="form-privacy-note">Responsable: JADRIAN MOTOR PERFORMANCE. Trataremos los datos de tu vehículo y solicitud para gestionar la cita. La ubicación solo se adjunta si eliges compartirla. Puedes ejercer tus derechos en <a href="mailto:motorperformancemp@icloud.com">motorperformancemp@icloud.com</a>. <a href="/Taller_BD_cliente/privacidad">Más información</a>.</p>
      <label class="form-privacy-check"><input type="checkbox" id="booking-privacy" required><span>He leído la <a href="/Taller_BD_cliente/privacidad">política de privacidad</a> y las <a href="/Taller_BD_cliente/terminos">condiciones de la solicitud de cita</a>.</span></label>
      <button type="submit" class="btn primary booking-submit" <?= empty($_SESSION['user_id']) ? 'disabled' : '' ?>>Enviar solicitud de cita</button>
    </form>
    <aside class="booking-summary">
      <span class="kicker">Tu próxima visita</span>
      <h2>Tu coche,<br>en buenas manos.</h2>
      <dl><dt>Servicio</dt><dd id="summary-service">Selecciona un problema</dd><dt>Duración aproximada</dt><dd id="summary-duration">Selecciona un servicio</dd><dt>Fecha y hora</dt><dd id="summary-date">Elige cuándo te viene bien</dd></dl>
      <p>Atendemos exclusivamente coches.</p>
      <p>La solicitud queda pendiente hasta que el taller confirme la disponibilidad.</p>
    </aside>
  </div>
  <section id="booking-success" class="booking-section registration-success" tabindex="-1" hidden>
    <div class="success-emblem" aria-hidden="true">✓</div><h2>Solicitud enviada</h2>
    <p>Hemos recibido los datos de tu coche y del problema. Tu cita está pendiente de confirmación por el taller.</p>
    <a class="btn primary" href="/Taller_BD_cliente/">Volver al inicio</a>
  </section>
  <dialog id="reprogramming-confirm" class="dashboard-confirm reprogramming-confirm" aria-labelledby="reprogramming-confirm-title" aria-describedby="reprogramming-confirm-description">
    <form method="dialog">
      <span class="kicker">Motor Performance · Reprogramaciones</span>
      <h2 id="reprogramming-confirm-title">⚠️ Aviso importante</h2>
      <div id="reprogramming-confirm-description">
        <p>Las modificaciones, ajustes y reprogramaciones realizadas por <strong>Motor Performance</strong> se efectúan bajo solicitud expresa del cliente. Algunas de estas modificaciones pueden requerir homologación o no estar autorizadas para la circulación por vía pública.</p>
        <p>El cliente declara conocer estas circunstancias y asume la responsabilidad sobre el uso posterior del vehículo, así como sobre el cumplimiento de la normativa, homologaciones e inspecciones que puedan resultar aplicables.</p>
        <p><strong>Motor Performance no se responsabiliza del uso indebido, no autorizado o contrario a la normativa que el cliente realice del vehículo una vez efectuado el servicio.</strong></p>
        <p>Este aviso no limita las garantías legales ni excluye las responsabilidades que correspondan al taller por la prestación del servicio.</p>
      </div>
      <div class="dashboard-confirm-actions">
        <button type="submit" class="btn" value="cancel" autofocus>Cancelar</button>
        <button type="submit" class="btn primary" value="accept">Aceptar y enviar</button>
      </div>
    </form>
  </dialog>
</main>
