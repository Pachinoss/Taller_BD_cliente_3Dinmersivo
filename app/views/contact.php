<main class="contact-page" id="main-content" tabindex="-1">
  <section class="contact-intro">
    <span class="kicker">Motor Performance · Contacto</span>
    <h1>Hablemos de<br><span>tu coche.</span></h1>
    <p>Envíanos tu consulta y te responderemos lo antes posible.</p>
    <p class="contact-visit">Avenida Fuenlabrada 34, Nave 33 · Moraleja de Enmedio<br><strong>Horario:</strong> lunes a viernes, 9:30–14:00 y 16:00–18:00.</p>
  </section>
  <section class="contact-card">
    <div class="booking-heading"><span>01</span><h2>Datos de contacto</h2></div>
    <form id="contact-form" action="https://api.web3forms.com/submit" method="POST" class="contact-form">
      <input type="hidden" name="access_key" value="<?= htmlspecialchars(Environment::get('WEB3FORMS_ACCESS_KEY', ''), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="from_name" value="Motor Performance - Formulario web">
      <input type="checkbox" name="botcheck" tabindex="-1" autocomplete="off" aria-hidden="true" style="display:none">
      <fieldset class="contact-treatment"><legend>Tratamiento</legend>
        <label><input type="radio" name="Tratamiento" value="Sr." required> Sr.</label>
        <label><input type="radio" name="Tratamiento" value="Sra." required> Sra.</label>
      </fieldset>
      <div class="contact-fields">
        <div><label for="contact-name">Nombre</label><input id="contact-name" name="Nombre" type="text" maxlength="100" autocomplete="given-name" required></div>
        <div><label for="contact-surname">Apellido</label><input id="contact-surname" name="Apellido" type="text" maxlength="100" autocomplete="family-name" required></div>
        <div><label for="contact-phone">Teléfono de contacto</label><input id="contact-phone" name="Telefono" type="tel" maxlength="20" autocomplete="tel" required></div>
        <div><label for="contact-email">Correo electrónico</label><input id="contact-email" name="email" type="email" maxlength="100" autocomplete="email" required></div>
      </div>
      <label for="contact-subject">Asunto</label>
      <input id="contact-subject" name="subject" type="text" maxlength="150" required>
      <label for="contact-message">Tu mensaje</label>
      <textarea id="contact-message" name="message" maxlength="3000" rows="7" required></textarea>
      <p class="form-privacy-note">Responsable: JADRIAN MOTOR PERFORMANCE. Usaremos estos datos para responder a tu consulta. El envío se realiza mediante Web3Forms. Puedes ejercer tus derechos escribiendo a <a href="mailto:motorperformancemp@icloud.com">motorperformancemp@icloud.com</a>. <a href="/Taller_BD_cliente/privacidad">Información de privacidad</a>.</p>
      <label class="form-privacy-check"><input type="checkbox" required><span>He leído la <a href="/Taller_BD_cliente/privacidad">política de privacidad</a> y autorizo el envío de esta consulta mediante Web3Forms.</span></label>
      <button type="submit" class="btn primary">Enviar mensaje</button>
      <p id="contact-status" class="form-error" role="status" hidden></p>
    </form>
  </section>
</main>
