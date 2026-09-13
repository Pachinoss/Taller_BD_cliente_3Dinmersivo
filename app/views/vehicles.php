<?php
$profileName = trim($dashboardUser['nombre'] ?? ($_SESSION['user_name'] ?? 'Cliente'));
?>
<main class="dashboard-page vehicles-page">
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
    <article class="dashboard-card">
      <span class="kicker">Tus datos</span>
      <h2><?= htmlspecialchars($profileName) ?></h2>
      <dl><dt>Correo</dt><dd><?= htmlspecialchars($dashboardUser['email'] ?? '') ?></dd><dt>Teléfono</dt><dd><?= htmlspecialchars($dashboardUser['telefono'] ?? '') ?></dd></dl>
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
        <input id="vehicle-brand" maxlength="50" required>
        <label for="vehicle-model">Modelo</label>
        <input id="vehicle-model" maxlength="50" required>
        <label for="vehicle-plate">Matrícula</label>
        <input id="vehicle-plate" maxlength="20" required>
        <label for="vehicle-km">Kilometraje</label>
        <input type="number" id="vehicle-km" min="0" max="2147483647" step="1" value="0" required>
        <button type="submit" class="btn primary">Guardar</button>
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
  </div>
</main>
