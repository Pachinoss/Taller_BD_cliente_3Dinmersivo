  <div class="auth-page-container" id="main-content" role="main" tabindex="-1">
    <div class="auth-card">
      <div id="register-fields">
      <h1>Crear Cuenta</h1>
      <p>Regístrate para gestionar tus vehículos y citas en nuestro taller.</p>
      
      <form id="register-form">
        <p id="register-error" class="form-error" role="alert" hidden></p>
        <div>
          <label for="reg-nombre">Nombre:</label>
          <input type="text" id="reg-nombre" maxlength="100" autocomplete="name" placeholder="Tu nombre completo" required>
        </div>
        
        <div>
          <label for="reg-telefono">Teléfono:</label>
          <input type="tel" id="reg-telefono" maxlength="20" autocomplete="tel" placeholder="Tu número de teléfono" required>
        </div>

        <div>
          <label for="reg-email">Email:</label>
          <input type="email" id="reg-email" maxlength="100" autocomplete="email" placeholder="correo@ejemplo.com" required>
        </div>

        <div>
          <label for="reg-pass">Contraseña (mínimo 8 caracteres):</label>
          <input type="password" id="reg-pass" minlength="8" autocomplete="new-password" placeholder="••••••••" required>
        </div>

        <div>
          <label for="reg-pass-conf">Repetir Contraseña:</label>
          <input type="password" id="reg-pass-conf" minlength="8" autocomplete="new-password" placeholder="••••••••" required>
        </div>
        
        <p class="form-privacy-note">Responsable: JADRIAN MOTOR PERFORMANCE. Trataremos tus datos para crear tu cuenta y gestionar tus vehículos y citas. Puedes ejercer tus derechos en <a href="mailto:motorperformancemp@icloud.com">motorperformancemp@icloud.com</a>. <a href="/Taller_BD_cliente/privacidad">Más información</a>.</p>
        <label class="form-privacy-check"><input type="checkbox" id="register-privacy" required><span>He leído la <a href="/Taller_BD_cliente/privacidad">política de privacidad</a> y acepto los <a href="/Taller_BD_cliente/terminos">términos de uso</a>.</span></label>
        <button type="submit" class="btn primary" style="width: 100%; margin-top: 10px; padding: 16px;">Crear mi cuenta</button>
      </form>
      </div>
      <section id="register-success" class="registration-success" aria-labelledby="register-success-title" tabindex="-1" hidden>
        <div class="success-emblem" aria-hidden="true">
          <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
        </div>
        <span class="kicker">Motor Performance · Tu cuenta</span>
        <h2 id="register-success-title">Registro exitoso</h2>
        <p id="register-welcome"></p>
        <p>Tu cuenta está lista. Añade tu vehículo para que el taller pueda identificarlo fácilmente cuando solicites una cita.</p>
        <button type="button" id="register-login" class="btn primary">Iniciar sesión y añadir vehículo</button>
      </section>
      
      <div style="text-align: center; margin-top: 20px;">
        <a href="/Taller_BD_cliente/" class="btn" style="display: inline-block; font-size: 11px; padding: 10px 20px;">← Volver al Inicio</a>
      </div>
    </div>
  </div>
