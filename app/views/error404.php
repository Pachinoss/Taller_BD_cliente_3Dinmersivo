<main class="not-found-page" id="main-content" tabindex="-1" data-missing-route="<?= htmlspecialchars($missingRoute ?? '', ENT_QUOTES) ?>">
  <section class="not-found-hero" aria-labelledby="not-found-title">
    <div class="not-found-copy">
      <span class="kicker">Error 404</span>
      <h1 id="not-found-title" tabindex="-1">Ruta fuera de pista</h1>
      <p>No hemos encontrado esa página. Mientras vuelves al taller, rompe unos bloques y vuelve al inicio cuando quieras.</p>
      <div class="actions">
        <a class="btn primary" href="/Taller_BD_cliente/">Volver al inicio</a>
        <a class="btn" href="/Taller_BD_cliente/cita">Pedir cita</a>
      </div>
    </div>

    <article class="arkanoid-card" aria-labelledby="arkanoid-title">
      <div class="arkanoid-head">
        <div>
          <span class="kicker">Motor Performance Arcade</span>
          <h2 id="arkanoid-title">Arkanoid 404</h2>
        </div>
        <div class="arkanoid-score" aria-live="polite">
          <span>Puntos</span>
          <strong id="arkanoid-score">0</strong>
        </div>
      </div>
      <canvas id="arkanoid-canvas" width="720" height="430" aria-label="Juego Arkanoid 404"></canvas>
      <div class="arkanoid-controls">
        <button type="button" class="btn primary" id="arkanoid-start">Jugar</button>
        <button type="button" class="btn" id="arkanoid-reset">Reiniciar</button>
      </div>
      <p id="arkanoid-status">Pulsa jugar. Usa las flechas, A/D, el ratón o desliza en móvil.</p>
    </article>
  </section>
</main>
