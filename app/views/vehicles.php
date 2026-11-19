<?php
/** @var bool $showWelcome Indicador de bienvenida preparado por index.php. */
/** @var array<string, mixed> $dashboardUser Datos del cliente cargados por index.php. */
$profileName = trim($dashboardUser['nombre'] ?? ($_SESSION['user_name'] ?? 'Cliente'));
?>
<main class="dashboard-page vehicles-page" id="main-content" tabindex="-1">
  <?php if ($showWelcome): ?>
  <section class="dashboard-welcome" role="status" tabindex="-1">
    <div class="success-emblem" aria-hidden="true">✓</div>
    <div><span class="kicker">Motor Performance · Área de cliente</span><h2>Bienvenido, <?= htmlspecialchars($profileName) ?></h2><p>Tu panel está preparado. Desde aquí puedes gestionar tus coches y pedir una cita.</p></div>
  </section>
  <?php endif; ?>
  <section class="dashboard-hero">
    <div><span class="kicker">Área de cliente</span><h1>Tu panel</h1><p>Gestiona tus datos y vehículos desde un único lugar.</p></div>
  </section>
  <div class="dashboard-overview">
    <article class="dashboard-card profile-card">
      <div class="profile-card-details">
      <span class="kicker">Tus datos</span>
      <h2><?= htmlspecialchars($profileName) ?></h2>
      <dl><dt>Correo</dt><dd><?= htmlspecialchars($dashboardUser['email'] ?? '') ?></dd><dt>Teléfono</dt><dd><?= htmlspecialchars($dashboardUser['telefono'] ?? '') ?></dd></dl>
      <details class="profile-editor"><summary>Editar mis datos</summary>
        <form id="profile-form"><label for="profile-name">Nombre</label><input id="profile-name" maxlength="100" value="<?= htmlspecialchars($profileName, ENT_QUOTES) ?>" required><label for="profile-phone">Teléfono</label><input id="profile-phone" maxlength="20" value="<?= htmlspecialchars($dashboardUser['telefono'] ?? '', ENT_QUOTES) ?>" required><label for="profile-email">Correo electrónico</label><input id="profile-email" type="email" maxlength="100" value="<?= htmlspecialchars($dashboardUser['email'] ?? '', ENT_QUOTES) ?>" required><button class="btn" type="submit">Guardar datos</button></form>
      </details>
      </div>
      <button type="button" id="profile-photo-button" class="profile-photo-button" aria-label="Cambiar foto de perfil" aria-haspopup="dialog" data-selected="<?= htmlspecialchars($dashboardUser['foto_perfil_url'] ?? '', ENT_QUOTES) ?>">
        <img id="profile-photo" alt="Tu foto de perfil" referrerpolicy="no-referrer" <?php if (!empty($dashboardUser['foto_perfil_url'])): ?>src="<?= htmlspecialchars($dashboardUser['foto_perfil_url'], ENT_QUOTES) ?>"<?php else: ?>hidden<?php endif; ?>>
        <span id="profile-photo-empty" <?= !empty($dashboardUser['foto_perfil_url']) ? 'hidden' : '' ?>>Tu primera foto aparecerá aquí</span>
        <span class="profile-photo-caption">Cambiar foto</span>
      </button>
    </article>
  </div>
  <p id="vehicle-message" class="dashboard-feedback" role="status"></p>
  <div class="dashboard-modules">
    <details class="dashboard-module" id="add-vehicle-panel">
      <summary><span class="module-number">01</span><span><strong>Añadir vehículo</strong><small>Registra los datos de tu coche</small></span><span class="module-chevron" aria-hidden="true">⌄</span></summary>
      <div class="module-content">
      <form id="vehicle-form" class="auth-card dashboard-form">
        <h2 id="vehicle-form-title">Añadir vehículo</h2>
        <input type="hidden" id="vehicle-id">
        <label for="vehicle-brand">Marca</label>
        <select id="vehicle-brand" required disabled><option value="">Cargando marcas…</option></select>
        <label for="vehicle-model">Modelo</label>
        <select id="vehicle-model" required disabled><option value="">Selecciona primero una marca</option></select>
        <p id="vehicle-catalog-status" role="status"></p>
        <button type="button" class="btn" id="vehicle-catalog-retry" hidden>Reintentar catálogo</button>
        <label for="vehicle-plate">Matrícula</label>
        <input id="vehicle-plate" maxlength="20" required>
        <label for="vehicle-km">Kilometraje</label>
        <input type="number" id="vehicle-km" min="0" max="2147483647" step="1" value="0" required>
        <label for="vehicle-photos">Fotos del vehículo (opcional)</label>
        <input id="vehicle-photos" type="file" accept="image/jpeg,image/png,image/webp" multiple aria-describedby="vehicle-photos-help">
        <small id="vehicle-photos-help">Selecciona hasta 5 fotos JPG, PNG o WebP de tu dispositivo (máximo 5 MB cada una). Se subirán al guardar el vehículo.</small>
        <div id="vehicle-photo-editor" class="vehicle-photo-gallery"></div>
        <button type="submit" class="btn primary">Guardar vehículo</button>
        <button type="reset" class="btn">Cancelar</button>
      </form>
      </div>
    </details>
    <details class="dashboard-module" id="garage-panel">
      <summary><span class="module-number">02</span><span><strong>Garaje</strong><small id="garage-count">Tus vehículos guardados</small></span><span class="module-chevron" aria-hidden="true">⌄</span></summary>
      <div class="module-content"><div id="vehicle-list" class="service-grid"></div></div>
    </details>
    <details class="dashboard-module" id="quick-actions-panel">
      <summary><span class="module-number">03</span><span><strong>Accesos rápidos</strong><small>Citas y contacto con el taller</small></span><span class="module-chevron" aria-hidden="true">⌄</span></summary>
      <div class="module-content dashboard-actions">
        <a class="btn primary" href="/Taller_BD_cliente/cita">Pedir cita</a>
        <a class="btn" href="/Taller_BD_cliente/contacto">Contacto</a>
      </div>
    </details>
    <details class="dashboard-module appointments-module" id="appointments-panel" open>
      <summary><span class="module-number">04</span><span><strong>Mis citas</strong><small id="appointment-count">Consulta tus próximas citas</small></span><span class="module-chevron" aria-hidden="true">⌄</span></summary>
      <div class="module-content"><div id="user-appointment-list" class="user-appointment-list" aria-live="polite"><p>Cargando tus citas…</p></div></div>
    </details>
    <details class="dashboard-module dtc-module" id="dtc-panel">
      <summary><span class="module-number">05</span><span><strong>Diagnóstico OBD2</strong><small>Consulta el significado de tu código DTC</small></span><span class="module-chevron" aria-hidden="true">⌄</span></summary>
      <div class="module-content">
        <form id="dtc-form" class="dtc-form">
          <label for="dtc-vehicle">Vehículo que muestra el código</label>
          <select id="dtc-vehicle" name="vehiculo_id"><option value="">Consulta general (sin vehículo)</option></select>
          <label for="dtc-code">Código mostrado por el OBD2</label>
          <div class="dtc-search"><input id="dtc-code" name="code" maxlength="6" autocomplete="off" spellcheck="false" placeholder="Ejemplo: P0300" required><button class="btn primary" type="submit">Consultar código DTC</button></div>
          <small>El código orienta sobre el sistema afectado. No sustituye una comprobación mecánica.</small>
        </form>
        <article id="dtc-result" class="dtc-result" aria-live="polite" hidden>
          <div class="dtc-result-heading"><span id="dtc-result-code"></span><span id="dtc-result-origin"></span></div>
          <h3 id="dtc-result-meaning"></h3>
          <dl>
            <dt>Sistema afectado</dt><dd id="dtc-result-system"></dd>
            <dt data-dtc-field="category">Categoría</dt><dd id="dtc-result-category" data-dtc-field="category"></dd>
            <dt data-dtc-field="causes">Causas posibles</dt><dd id="dtc-result-causes" data-dtc-field="causes"></dd>
            <dt data-dtc-field="symptoms">Síntomas habituales</dt><dd id="dtc-result-symptoms" data-dtc-field="symptoms"></dd>
            <dt data-dtc-field="severity">Nivel</dt><dd id="dtc-result-severity" data-dtc-field="severity"></dd>
            <dt>Diagnóstico inicial</dt><dd id="dtc-result-recommendation"></dd>
          </dl>
          <p id="dtc-vehicle-note"></p>
          <section id="dtc-vehicle-reference" class="dtc-vehicle-reference" hidden>
            <h4>Referencia del fabricante para tu vehículo</h4>
            <p id="dtc-reference-scope"></p>
            <p id="dtc-reference-guidance"></p>
          </section>
          <div id="dtc-sources" class="dtc-sources"></div>
          <p id="dtc-result-note" hidden>Este código puede depender de la marca y el modelo. Acude al taller para obtener un diagnóstico más preciso.</p>
          <a class="btn" href="/Taller_BD_cliente/cita">Pedir revisión</a>
        </article>
        <p id="dtc-error" class="form-error" role="alert" hidden></p>
      </div>
    </details>
  </div>
<dialog id="profile-photo-dialog" class="dashboard-confirm" aria-labelledby="profile-photo-title">
  <h2 id="profile-photo-title">Elige tu foto de perfil</h2>
  <p>Selecciona una de las fotos que has subido a tus vehículos.</p>
  <div id="profile-photo-options" class="vehicle-photo-gallery"></div>
  <p id="profile-photo-status" role="status"></p>
  <form method="dialog"><button class="btn">Cerrar</button></form>
</dialog>
<dialog id="dashboard-confirm" class="dashboard-confirm" aria-labelledby="dashboard-confirm-title" aria-describedby="dashboard-confirm-message">
  <form method="dialog">
    <span class="kicker">Motor Performance</span>
    <h2 id="dashboard-confirm-title">Confirmar acción</h2>
    <p id="dashboard-confirm-message"></p>
    <div class="dashboard-confirm-actions">
      <button class="btn" value="cancel" autofocus>Cancelar</button>
      <button class="btn primary" id="dashboard-confirm-accept" value="accept">Eliminar</button>
    </div>
  </form>
</dialog>
</main>
