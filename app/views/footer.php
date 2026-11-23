  <footer class="site-footer">
    <div class="footer-grid">
      <div class="footer-brand">
        <a href="/Taller_BD_cliente/" aria-label="Ir al inicio de JADRIAN Motor Performance">
          <img src="/Taller_BD_cliente/img/Logo.webp" alt="JADRIAN Motor Performance" width="1984" height="793" loading="lazy">
        </a>
        <p>Diagnóstico, mantenimiento y reparación de vehículos con atención personalizada.</p>
      </div>

      <section class="footer-block" aria-labelledby="footer-account-title">
        <h2 id="footer-account-title">Mi cuenta</h2>
        <?php if (!empty($_SESSION['is_admin'])): ?>
          <p><strong>Sesión de administración</strong></p>
          <a class="footer-account-button" href="/Taller_BD_cliente/admin">Abrir panel</a>
        <?php elseif (!empty($_SESSION['user_id'])): ?>
          <p><strong>Hola, <?= htmlspecialchars($_SESSION['user_name'] ?? 'Cliente', ENT_QUOTES) ?></strong></p>
          <a class="footer-account-button" href="/Taller_BD_cliente/vehicles">Abrir mi panel</a>
        <?php else: ?>
          <p>Accede a tu área de cliente o a la administración del taller.</p>
          <button type="button" class="footer-account-button" onclick="showAuth('footer-login')">Iniciar sesión</button>
          <a class="footer-register-link" href="/Taller_BD_cliente/register">Crear una cuenta</a>
        <?php endif; ?><br>
          <a class="footer-faq-link" href="/Taller_BD_cliente/faq">Preguntas frecuentes</a>


      </section>

      <section class="footer-block" aria-labelledby="footer-contact-title">
        <h2 id="footer-contact-title">Contacto</h2>
        <address>
          Avenida Fuenlabrada 34<br>
          Nave 33<br>
          Moraleja de Enmedio, Madrid
        </address>
        <a class="footer-phone" href="tel:+34919515580">Citas por teléfono: 919 515 580</a>
        <a class="footer-email" href="mailto:motorperformancemp@icloud.com">motorperformancemp@icloud.com</a>
        <p class="footer-hours"><strong>Horario · lunes a viernes</strong><br>9:30–14:00 y 16:00–18:00</p>
      </section>

      <nav class="footer-block footer-legal" aria-labelledby="footer-legal-title">
        <h2 id="footer-legal-title">Legal y privacidad</h2>
        <a href="/Taller_BD_cliente/privacidad">Política de privacidad</a>
        <a href="/Taller_BD_cliente/cookies">Política de cookies</a>
        <a href="/Taller_BD_cliente/proteccion-datos">Protección de datos</a>
        <a href="/Taller_BD_cliente/terminos">Términos y condiciones</a>
        <a href="/Taller_BD_cliente/reembolsos">Cancelaciones y reembolsos</a>
        <a href="/Taller_BD_cliente/aviso-legal">Aviso legal</a>
      </nav>
    </div>

    <div class="footer-bottom">
      <div class="footer-social" aria-label="Redes sociales">
        <a href="https://www.tiktok.com/@jadrian.naranjo?_r=1&amp;_t=ZG-99jRZP0gzI0" target="_blank" rel="noopener noreferrer" aria-label="TikTok de JADRIAN Motor Performance">
          <img src="/Taller_BD_cliente/img/tiktok.svg" alt="" width="22" height="22">
        </a>
        <a href="https://www.facebook.com/jaimeadrian.naranjoanchundia?mibextid=wwXIfr&amp;rdid=F7rGKXcGgauQhk0g&amp;share_url=https%3A%2F%2Fwww.facebook.com%2Fshare%2F1FrKjZKbfG%2F%3Fmibextid%3DwwXIfr#" target="_blank" rel="noopener noreferrer" aria-label="Facebook de JADRIAN Motor Performance">
          <img src="/Taller_BD_cliente/img/facebook.svg" alt="" width="22" height="22">
        </a>
        <a href="https://www.instagram.com/jadrian.motor?stkn=MTRwZjQ1anlvcXBiMQ%3D%3D&amp;utm_source=qr" target="_blank" rel="noopener noreferrer" aria-label="Instagram de JADRIAN Motor Performance">
          <img src="/Taller_BD_cliente/img/instagram.svg" alt="" width="22" height="22">
        </a>
      </div>
      <p class="footer-ownership">JADRIAN MOTOR PERFORMANCE · CIF B93828846<br>© 2026 GermaX · Diseño y desarrollo web. Todos los derechos reservados.</p>
      <p>Precisión · Potencia · Control</p>
    </div>
  </footer>
  <div id="footer-login-modal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="footer-login-title">
    <div class="modal-content footer-login-card">
      <button class="close-btn" aria-label="Cerrar" onclick="hideAuth('footer-login')">×</button>
      <form id="footer-login-form" class="auth-form">
        <span class="kicker">Mi cuenta</span>
        <h2 id="footer-login-title">Iniciar sesión</h2>
        <p>Clientes registrados y acceso privado del taller.</p>
        <label for="footer-login-user">Correo o usuario</label>
        <input type="text" id="footer-login-user" autocomplete="username" placeholder="correo@ejemplo.com o usuario" required>
        <label for="footer-login-pass">Contraseña</label>
        <input type="password" id="footer-login-pass" autocomplete="current-password" placeholder="Contraseña" required>
        <button type="submit" class="btn primary">Iniciar sesión</button>
        <a class="auth-recovery-link" href="/Taller_BD_cliente/recuperar">¿Olvidaste la contraseña de tu cuenta de cliente?</a>
      </form>
    </div>
  </div>
  <div id="app-toast" class="app-toast" role="status" aria-live="polite" hidden></div>

  <!-- Botón flotante de WhatsApp -->
  <a href="https://wa.me/34613987304?text=Hola,%20me%20gustar%C3%ADa%20pedir%20informaci%C3%B3n%20o%20cita%20para%20el%20taller." target="_blank" class="whatsapp-float" aria-label="Contacto por WhatsApp">
    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 16 16">
      <path d="M13.601 2.326A7.854 7.854 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.933 7.933 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.898 7.898 0 0 0 13.601 2.326zm-5.607 12.1a6.573 6.573 0 0 1-3.349-.914l-.24-.143-2.481.65.66-2.417-.156-.249a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.558 6.558 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592zm3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.833-.307-1.585-.977-.585-.522-.977-1.169-1.094-1.366-.114-.197-.012-.304.087-.403.088-.088.197-.232.296-.348.1-.114.133-.197.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34l-.38-.008c-.133 0-.348.048-.53.247-.182.198-.694.678-.694 1.654 0 .976.71 1.917.808 2.049.098.133 1.394 2.132 3.383 2.992.472.205.84.328 1.13.42.473.15.903.129 1.243.078.379-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.379-.232z"/>
    </svg>
  </a>

  <button type="button" id="help-bot-toggle" class="help-bot-toggle" aria-label="Abrir asistente del taller" aria-controls="help-bot" aria-expanded="false">
    <img src="/Taller_BD_cliente/img/Logo.webp" alt="" width="72" height="30">
    <span class="assistant-caption">ASISTENTE</span><span class="assistant-status" aria-hidden="true"></span>
  </button>
  <section id="help-bot" class="help-bot" role="dialog" aria-labelledby="help-bot-title" hidden>
    <div class="help-bot-heading"><img class="assistant-brand" src="/Taller_BD_cliente/img/Logo.webp" alt="" width="70" height="30"><div><strong id="help-bot-title">Asistente Motor Performance</strong><small>Tu asistente virtual · IA</small></div><button type="button" id="help-bot-close" aria-label="Cerrar asistente">×</button></div>
    <div id="help-bot-messages" class="help-bot-messages" role="log" aria-live="polite" aria-relevant="additions" aria-label="Conversación con el asistente"></div>
    <div class="help-bot-options" aria-label="Preguntas frecuentes"><button type="button">Pedir cita</button><button type="button">Mis vehículos</button><button type="button">Consultar DTC</button><button type="button">Contacto</button></div>
    <p id="help-assistant-status" class="help-assistant-status" role="status"></p>
    <form id="help-bot-form" class="help-bot-form"><label for="help-bot-input">¿En qué podemos ayudarte?</label><div><input id="help-bot-input" maxlength="800" autocomplete="off" placeholder="Escribe tu duda…" required><button type="submit">Enviar consulta</button></div><small>No escribas contraseñas ni datos personales.</small></form>
  </section>
  <script type="module" src="/Taller_BD_cliente/public/js/help-bot.js"></script>
  <script src="/Taller_BD_cliente/public/js/ui.js?v=<?= filemtime(__DIR__ . '/../../public/js/ui.js') ?>"></script>
  <script type="module" src="/Taller_BD_cliente/public/js/<?php echo $pageScript ?? 'main.js'; ?>?v=<?= filemtime(__DIR__ . '/../../public/js/' . ($pageScript ?? 'main.js')) ?>"></script>
</body>
</html>
