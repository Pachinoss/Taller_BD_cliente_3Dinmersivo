<?php /** @var string $action Ruta seleccionada por index.php. */ ?>
<main class="password-page" id="main-content" tabindex="-1">
  <section class="password-card">
    <span class="kicker">Área de cliente · Acceso</span>
    <?php if ($action === 'recuperar'): ?>
      <h1>Recuperar acceso</h1>
      <p>Introduce el correo de tu cuenta. Si está registrado, te enviaremos un enlace para crear una contraseña nueva.</p>
      <form id="forgot-password-form" class="auth-form">
        <label for="recovery-email">Correo electrónico</label>
        <input id="recovery-email" type="email" autocomplete="email" maxlength="100" required>
        <button type="submit" class="btn primary">Enviar enlace</button>
      </form>
    <?php else: ?>
      <h1>Crear nueva contraseña</h1>
      <p>El enlace es válido durante 30 minutos y solo se puede utilizar una vez.</p>
      <form id="reset-password-form" class="auth-form">
        <label for="new-password">Nueva contraseña</label>
        <input id="new-password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
        <label for="confirm-password">Repite la contraseña</label>
        <input id="confirm-password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
        <button type="submit" class="btn primary">Guardar contraseña</button>
      </form>
    <?php endif; ?>
    <p id="password-message" class="password-message" role="status" aria-live="polite" hidden></p>
    <a class="auth-recovery-link" href="/Taller_BD_cliente/">Volver al inicio</a>
  </section>
</main>
