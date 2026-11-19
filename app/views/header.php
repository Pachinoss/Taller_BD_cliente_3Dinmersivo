<!doctype html>
<html lang="es">
<head>
  <?php
  $seoPage = Seo::page((string) ($action ?? 'home'));
  $seoIndexable = Seo::isIndexable((string) ($action ?? 'home'));
  $seoUrl = $seoIndexable ? Seo::url($seoPage[2]) : null;
  $seoTitle = $seoPage[0] ?: ($pageTitle ?? 'JADRIAN Motor Performance');
  $seoDescription = $seoPage[1] ?: 'JADRIAN Motor Performance, taller de coches en Moraleja de Enmedio.';
  ?>
  <meta charset="utf-8">
  <meta name="csrf-token" content="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES) ?>">
  <meta name="session-expires" content="<?= isset($_SESSION['authenticated_at']) ? (int) $_SESSION['authenticated_at'] + SessionPolicy::LIFETIME : 0 ?>">
  <meta name="session-role" content="<?= !empty($_SESSION['is_admin']) ? 'admin' : 'client' ?>">
  <meta name="app-base-path" content="<?= htmlspecialchars(app_base_path(), ENT_QUOTES) ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <?php if (($action ?? '') === 'restablecer'): ?><meta name="referrer" content="no-referrer"><?php endif; ?>
  <meta name="description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>">
  <meta name="robots" content="<?= $seoIndexable ? 'index, follow, max-image-preview:large' : 'noindex, follow' ?>">
  <?php if ($seoUrl !== null): ?>
  <link rel="canonical" href="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="es_ES">
  <meta property="og:site_name" content="JADRIAN Motor Performance">
  <meta property="og:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:description" content="<?= htmlspecialchars($seoDescription, ENT_QUOTES, 'UTF-8') ?>">
  <meta property="og:url" content="<?= htmlspecialchars($seoUrl, ENT_QUOTES, 'UTF-8') ?>">
  <?php if (($action ?? 'home') === 'home' && ($businessJsonLd = Seo::businessJsonLd()) !== null): ?>
  <script type="application/ld+json"><?= $businessJsonLd ?></script>
  <?php endif; ?>
  <?php endif; ?>
  <title><?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="icon" type="image/png" href="/Taller_BD_cliente/img/Logo.png">
  <link rel="preload" as="image" href="/Taller_BD_cliente/img/Logo.webp">
  <link rel="stylesheet" href="/Taller_BD_cliente/public/css/style.css?v=<?= filemtime(__DIR__ . '/../../public/css/style.css') ?>">
  <?php if (($action ?? '') === 'admin'): ?>
  <link rel="preload" as="image" href="/Taller_BD_cliente/img/admin-taller-persiana.webp">
  <?php endif; ?>
  <script type="importmap">
    {
      "imports": {
        "three": "https://cdn.jsdelivr.net/npm/three@0.167.1/build/three.module.js",
        "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.167.1/examples/jsm/"
      }
    }
  </script>
  <script>window.APP_BASE_PATH = <?= json_encode(app_base_path(), JSON_UNESCAPED_SLASHES) ?>;</script>
</head>
<body<?= ($action ?? '') === 'admin' ? ' class="admin-workshop-page"' : '' ?>>
  <a class="skip-link" href="#main-content">Saltar al contenido principal</a>
  <div id="login-modal" class="modal hidden" role="dialog" aria-labelledby="login-modal-title">
    <div class="modal-content">
      <button class="close-btn" aria-label="Cerrar" onclick="hideAuth('login')">×</button>
      <form id="login-form" class="auth-form">
        <h2 id="login-modal-title">Iniciar sesión</h2>
        <label for="login-email">Correo electrónico</label>
        <input type="email" id="login-email" autocomplete="username" placeholder="Email" required>
        <label for="login-pass">Contraseña</label>
        <input type="password" id="login-pass" autocomplete="current-password" placeholder="Contraseña" required>
        <button type="submit" class="btn primary">Iniciar sesión</button>
        <a class="auth-recovery-link" href="/Taller_BD_cliente/recuperar">¿Olvidaste tu contraseña?</a>
      </form>
    </div>
  </div>

  <div id="stage" aria-hidden="true">
    <?php $shutterClass = 'car-shutter-backdrop'; include __DIR__ . '/shutter.php'; ?>
    <?php if (($action ?? '') === 'admin'): ?>
    <div class="admin-workshop">
      <img class="admin-workshop-image" src="/Taller_BD_cliente/img/admin-taller-persiana.webp" alt="" fetchpriority="high">
      <div class="admin-workshop-shade"></div>
      <?php $shutterClass = 'admin-workshop-shutter'; include __DIR__ . '/shutter.php'; ?>
    </div>
    <?php endif; ?>
  </div><div class="grain"></div>
  <header>
    <a class="brand" href="/Taller_BD_cliente/"><img class="brand-logo" src="/Taller_BD_cliente/img/Logo.webp" alt="" width="44" height="44"><span class="brand-wordmark">MOTOR <span>PERFORMANCE</span></span></a>
    <div class="header-actions">
    <nav id="nav">
        <?php if (!in_array($action ?? 'home', ['register', 'vehicles', 'admin'], true)): ?>
        <a href="/Taller_BD_cliente/#inicio">Inicio</a>
        <a href="/Taller_BD_cliente/servicios">Servicios</a>
        <a href="/Taller_BD_cliente/contacto">Contacto</a>
        <?php endif; ?>
        <?php if (!empty($_SESSION['user_id'])): ?>
        <?php
        $displayName = trim($_SESSION['user_name'] ?? '') ?: 'Cliente';
        $nameParts = preg_split('/\s+/u', $displayName);
        $initials = mb_substr($nameParts[0], 0, 1);
        if (count($nameParts) > 1) $initials .= mb_substr(end($nameParts), 0, 1);
        ?>
        <a class="user-identity user-account-link" href="/Taller_BD_cliente/vehicles" title="Abrir mi panel" aria-label="Abrir el panel de <?= htmlspecialchars($displayName, ENT_QUOTES) ?>">
          <span class="user-avatar" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper($initials), ENT_QUOTES) ?></span>
          <span class="user-details">
            <span class="user-caption">Área de cliente</span>
            <strong class="user-name"><?= htmlspecialchars($displayName, ENT_QUOTES) ?></strong>
          </span>
          <span class="account-arrow" aria-hidden="true">›</span>
        </a>
        <?php elseif (!empty($_SESSION['is_admin'])): ?>
        <a class="user-identity user-account-link" href="/Taller_BD_cliente/admin" title="Abrir administración">
          <span class="user-avatar" aria-hidden="true">AD</span>
          <span class="user-details"><span class="user-caption">Administración</span><strong class="user-name">Panel del taller</strong></span>
          <span class="account-arrow" aria-hidden="true">›</span>
        </a>
        <?php endif; ?>
    </nav>
    <div class="auth-buttons">
        <?php if (!empty($_SESSION['user_id'])): ?>
        <a class="btn primary" href="/Taller_BD_cliente/cita">Pedir cita</a>
        <button class="btn" id="logout-button">Cerrar sesión</button>
        <?php elseif (!empty($_SESSION['is_admin'])): ?>
        <button class="btn" id="logout-button">Cerrar sesión</button>
        <?php else: ?>
        <button class="btn" onclick="showAuth('login')">Iniciar Sesión</button>
        <a href="/Taller_BD_cliente/register" class="btn primary">Registrarse</a>
        <?php endif; ?>
    </div>
    </div>
    <button class="menu" aria-label="Abrir menú" aria-controls="nav" aria-expanded="false">MENÚ</button>
  </header>
