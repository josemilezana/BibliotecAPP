<?php
declare(strict_types=1);
require dirname(__DIR__) . '/src/bootstrap.php';
header('X-Content-Type-Options: nosniff');
// HTML incluye un token CSRF ligado a la sesión: nunca debe guardarse en caché.
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('Referrer-Policy: strict-origin-when-cross-origin');
// v1.0.0: configuración única de la descarga oficial Android.
// Solo se anuncia un APK ya publicado; nunca se genera ni firma aquí.
$androidApkConfig = require __DIR__ . '/android_apk_config.php';
$androidApkFilename = (string)($androidApkConfig['filename'] ?? '');
$androidApkVersion = (string)($androidApkConfig['version'] ?? '');
$androidApkDirectory = (string)($androidApkConfig['public_subdirectory'] ?? 'downloads');
$androidApkValidConfig = !empty($androidApkConfig['enabled'])
    && preg_match('/\A[A-Za-z0-9][A-Za-z0-9._-]*\.apk\z/D', $androidApkFilename) === 1
    && preg_match('/\A[A-Za-z0-9_-]+(?:\/[A-Za-z0-9_-]+)*\z/D', $androidApkDirectory) === 1;
$androidApkAvailable = false;
$androidApkUrl = '';
if ($androidApkValidConfig) {
    $androidApkFile = __DIR__ . '/' . $androidApkDirectory . '/' . $androidApkFilename;
    $androidApkAvailable = is_file($androidApkFile) && is_readable($androidApkFile) && filesize($androidApkFile) > 0;
    if ($androidApkAvailable) {
        $androidApkUrl = $androidApkDirectory . '/' . rawurlencode($androidApkFilename);
    }
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#19362d">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="default">
  <meta name="apple-mobile-web-app-title" content="BibliotecAPP">
  <meta name="mobile-web-app-capable" content="yes">
  <link rel="manifest" href="manifest.php?v=1.0.0">
  <title>BibliotecAPP · v1.0.0</title>
  <link rel="icon" type="image/png" href="assets/bibliotecapp_icon.png?v=1.0.0">
  <link rel="apple-touch-icon" href="assets/apple_touch_icon.png?v=1.0.0">
  <link rel="stylesheet" href="assets/style.css?v=1.0.0">
  <script>window.BIBLIOTECA_CSRF=<?= json_encode($_SESSION['csrf'],JSON_HEX_TAG|JSON_HEX_QUOT|JSON_HEX_AMP|JSON_HEX_APOS) ?>;</script>
  <script defer src="https://unpkg.com/@zxing/browser@0.2.1"></script>
  <script defer src="assets/app.js?v=1.0.0"></script>
  <style>
    #authView { position: relative; }
    #authView > .auth-github-link { position: absolute; top: 0; right: 0; display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; border: 1px solid #d0ded0; border-radius: 12px; background: #fff; color: #19362d; text-decoration: none; z-index: 1; }
    #authView > .auth-github-link:hover { background: #e6eee4; }
    #authView > .auth-github-link:focus-visible { outline: 2px solid #49705b; outline-offset: 3px; }
    #authView > .brand { margin-left: 48px; margin-right: 48px; }
    #authView > .brand img { max-width: 100%; height: auto; }
  </style>
</head>
<body>
  <div id="toast" role="status" aria-live="polite"></div>
  <main class="container">
    <section id="authView" class="auth-wrap" hidden>
      <a class="auth-github-link" href="https://github.com/josemilezana/BibliotecAPP" target="_blank" rel="noopener noreferrer" title="GitHub · Código fuente" aria-label="Ver BibliotecAPP en GitHub"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M10.226 17.284c-2.965-.36-5.054-2.493-5.054-5.256 0-1.123.404-2.336 1.078-3.144-.292-.741-.247-2.314.09-2.965.898-.112 2.111.36 2.83 1.01.853-.269 1.752-.404 2.853-.404 1.1 0 1.999.135 2.807.382.696-.629 1.932-1.1 2.83-.988.315.606.36 2.179.067 2.942.72.854 1.101 2 1.101 3.167 0 2.763-2.089 4.852-5.098 5.234.763.494 1.28 1.572 1.28 2.807v2.336c0 .674.561 1.056 1.235.786 4.066-1.55 7.255-5.615 7.255-10.646C23.5 6.188 18.334 1 11.978 1 5.62 1 .5 6.188.5 12.545c0 4.986 3.167 9.12 7.435 10.669.606.225 1.19-.18 1.19-.786V20.63a2.9 2.9 0 0 1-1.078.224c-1.483 0-2.359-.808-2.987-2.313-.247-.607-.517-.966-1.034-1.033-.27-.023-.359-.135-.359-.27 0-.27.45-.471.898-.471.652 0 1.213.404 1.797 1.235.45.651.921.943 1.483.943.561 0 .92-.202 1.437-.719.382-.381.674-.718.944-.943"/></svg></a>
      <div class="brand brand-logo large"><img class="brand-logo-image" src="assets/bibliotecapp_logo.png?v=1.0.0" alt="BibliotecAPP"></div>
      <p class="auth-version">BibliotecAPP · v1.0.0</p>
      <p class="subheading">Tus libros, y los de la comunidad, siempre a mano</p>
      <div class="panel auth-panel">
        <h1 id="authTitle">Iniciar sesión</h1>
        <form id="authForm">
          <label id="nameRow" hidden>Nombre <input name="nombre" autocomplete="name" maxlength="120"></label>
          <label>Correo electrónico <input name="email" type="email" autocomplete="email" required maxlength="190"></label>
          <label for="authPassword">Contraseña</label>
          <div class="password-visibility-field"><input id="authPassword" name="password" type="password" autocomplete="current-password" required minlength="10"><button id="togglePasswordVisibility" type="button" class="password-visibility-toggle" aria-label="Mostrar contraseña" aria-pressed="false" aria-controls="authPassword"><svg class="password-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3.1"/></svg><svg class="password-eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="M3 3l18 18M10.6 5.1A11.5 11.5 0 0 1 12 5c6.4 0 10 7 10 7a16 16 0 0 1-3.1 3.9M6.8 6.8C3.7 8.8 2 12 2 12s3.6 7 10 7c1.4 0 2.6-.3 3.7-.8M9.9 9.9a3.1 3.1 0 0 0 4.2 4.2"/></svg></button></div>
          <button id="authSubmit" class="button dark full" type="submit">Entrar</button>
        </form>
        <div id="verifyBlock" hidden>
          <p class="muted small-text">Hemos enviado un código de seis cifras a <strong id="verifyEmailLabel"></strong>. Caduca en 10 minutos.</p>
          <form id="verifyForm" class="verification-form">
            <label>Código de verificación<input name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" minlength="6" required placeholder="123456"></label>
            <button class="button dark full" type="submit">Verificar correo y entrar</button>
          </form>
          <p class="muted small-text"><button type="button" id="resendVerifyBtn" class="linkbtn">Reenviar código</button> · <button type="button" id="backToLoginBtn" class="linkbtn">Volver a entrar</button></p>
        </div>
        <p id="authInvitationMessage" class="muted center small-text">El registro está cerrado: para crear una cuenta necesitas una invitación.</p>
        <p class="muted center"><button id="toggleAuth" type="button" class="linkbtn" hidden>Crear cuenta con invitación</button></p>
      </div>
      <?php if ($androidApkAvailable): ?>
      <aside id="authAndroidApk" class="auth-android-apk" aria-label="Descarga oficial de BibliotecAPP para Android">
        <a class="auth-apk-download-link" href="<?= htmlspecialchars($androidApkUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" download="<?= htmlspecialchars($androidApkFilename, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" type="application/vnd.android.package-archive">
          <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m-4-4 4 4 4-4M5 16v4h14v-4"/></svg>
          <span class="auth-apk-link-copy"><strong>Descargar BibliotecAPP para Android</strong><small>Instala la aplicación en tu móvil · APK oficial <?= htmlspecialchars($androidApkVersion, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small></span>
        </a>
        <details class="auth-apk-instructions">
          <summary>¿Cómo se instala?</summary>
          <ol>
            <li>Descarga el APK desde BibliotecAPP y abre el archivo en Android.</li>
            <li>Si Android lo solicita, permite la instalación desde esa fuente.</li>
            <li>Si Play Protect ofrece analizar la aplicación, puedes aceptar el análisis.</li>
            <li>Instala y abre BibliotecAPP.</li>
          </ol>
          <p>Para utilizarla necesitas una cuenta de BibliotecAPP.</p>
        </details>
      </aside>
      <?php endif; ?>
      <aside id="authPwaInstall" class="auth-pwa-install" aria-label="Instalar BibliotecAPP" hidden>
        <img class="auth-pwa-icon" src="assets/bibliotecapp_icon.png?v=1.0.0" alt="" width="52" height="52">
        <div class="auth-pwa-content">
          <strong>BibliotecAPP en tu móvil</strong>
          <p class="muted small-text">Abre tu biblioteca desde un icono, sin entrar cada vez en el navegador.</p>
          <button id="authPwaButton" class="button dark auth-pwa-button" type="button">Instalar BibliotecAPP</button>
          <p id="authPwaStatus" class="auth-pwa-status muted small-text" role="status" aria-live="polite" hidden></p>
          <div id="authPwaGuide" class="auth-pwa-guide" hidden>
            <strong id="authPwaGuideTitle">Añadir BibliotecAPP al inicio</strong>
            <label class="auth-pwa-browser-label" for="authPwaBrowser">Selecciona tu navegador</label>
            <select id="authPwaBrowser" class="auth-pwa-browser" aria-label="Navegador utilizado"></select>
            <ol id="authPwaGuideSteps"></ol>
          </div>
        </div>
        <button id="authPwaDismiss" type="button" class="auth-pwa-dismiss" aria-label="Ocultar sugerencia de instalación" title="Ahora no">×</button>
      </aside>
    </section>

    <section id="appView" hidden>
      <div id="inviteBanner" class="invite-banner" hidden><span id="inviteText"></span><button type="button" class="button dark small" id="acceptInvite">Aceptar invitación</button><button type="button" class="button outline small" id="dismissInvite">Descartar</button></div>
      <header class="topbar">
        <div class="brand brand-logo"><img class="brand-logo-image" src="assets/bibliotecapp_logo.png?v=1.0.0" alt="BibliotecAPP"><span class="brand-version" aria-label="Versión de BibliotecAPP">v1.0.0</span></div>
      </header>
      <div id="collectionPage" class="app-content-page">
      <div class="hero collection-hero">
        <div class="collection-heading-bar">
          <h1 class="collection-heading">TU COLECCIÓN</h1>
          <div class="collection-library-control" id="collectionLibraryControl" aria-label="Biblioteca activa">
            <span class="collection-library-label" id="activeLibraryName">Mi biblioteca</span>
            <label class="sr-only" for="librarySelect">Seleccionar biblioteca activa</label>
            <select id="librarySelect" aria-label="Seleccionar biblioteca activa" hidden></select>
            <svg class="collection-library-chevron" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden><path d="m6 9 6 6 6-6"/></svg>
          </div>
        </div>
        <button id="addBtn" class="button dark big" hidden>▥ &nbsp; Añadir libro</button>
      </div>
      <!-- v0.2.61 · Resumen de la biblioteca activa (datos reales; no depende de filtros). -->
      <section id="readingOverview" class="reading-overview" aria-label="Tu biblioteca en cifras" hidden>
        <div class="reading-overview-head">
          <div><p class="eyebrow">TU RINCÓN DE LECTURA</p><h2>Tu biblioteca en cifras</h2></div>
          <button id="readingOverviewClose" type="button" class="reading-overview-close" aria-label="Ocultar resumen de la biblioteca" title="Ocultar resumen">×</button>
        </div>
        <div class="reading-overview-metrics" aria-live="polite">
          <div><strong class="reading-metric-figure"><span id="readingCountRead">–</span><small id="readingCountReadPct" class="reading-metric-pct" aria-label="Porcentaje del total"></small></strong><span>Leídos</span></div>
          <div><strong id="readingCountCurrent">–</strong><span>Leyendo</span></div>
          <div><strong class="reading-metric-figure"><span id="readingCountPending">–</span><small id="readingCountPendingPct" class="reading-metric-pct" aria-label="Porcentaje del total"></small></strong><span>Pendientes</span></div>
          <div><strong id="readingCountTotal">–</strong><span>Total en tu biblioteca</span></div>
        </div>
        <div class="reading-overview-chart">
          <div class="reading-chart-heading"><strong>Géneros de tu biblioteca</strong></div>
          <div class="reading-visual-grid">
            <div id="readingGenreChart" class="reading-genre-pie-layout" role="img" aria-label="Distribución por géneros"></div>
            <aside id="readingStatusViz" class="reading-status-viz" aria-label="Distribución de la biblioteca por estado de lectura"></aside>
          </div>
        </div>
      </section>
      <button id="readingOverviewRestore" type="button" class="reading-overview-restore linkbtn" hidden>▤ Mostrar resumen de mi biblioteca</button>
      <div class="toolbar"><div class="catalog-filters">
        <section class="modern-filters collection-filters" id="catalogFiltersAnchor" aria-label="Buscar y filtrar libros">
          <div class="filter-panel-header">
            <strong>Buscar en mi colección</strong>
            <button type="button" class="button outline filter-toggle" id="toggleCatalogFilters" aria-expanded="false" aria-controls="catalogAdvancedFilters">
              <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M7 12h10M10 17h4"/></svg>
              Filtros <span id="activeFiltersCount" class="filter-number" hidden>0</span>
              <svg class="filter-chevron" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
          </div>
          <div class="searchbox">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
            <input id="search" type="search" placeholder="Título, autor o ISBN" aria-label="Buscar en el catálogo">
          </div>
          <div class="selected-filters" id="activeFiltersRow" hidden>
            <div id="activeFiltersChips" class="selected-filter-chips" role="group" aria-label="Filtros activos"></div>
            <button type="button" class="linkbtn small-text" id="resetFilters">Limpiar filtros</button>
          </div>
          <div class="catalog-advanced-filters" id="catalogAdvancedFilters" hidden>
            <div class="filter-group">
              <div class="filter-head"><strong>Géneros</strong><span class="muted small-text">Puedes elegir varios</span></div>
              <div id="genreFilterOptions" class="filter-chips" role="group" aria-label="Filtrar por géneros"></div>
            </div>
            <div class="filter-group">
              <div class="filter-head"><strong>Estado de lectura</strong></div>
              <div id="readingFilterOptions" class="filter-chips reading-filters" role="group" aria-label="Filtrar por estado de lectura">
                <button type="button" data-reading="" class="filter-chip active" aria-pressed="true">Todos</button>
                <button type="button" data-reading="leido" class="filter-chip reading-chip reading-leido" aria-pressed="false">Leído</button>
                <button type="button" data-reading="leyendo" class="filter-chip reading-chip reading-leyendo" aria-pressed="false">En proceso</button>
                <button type="button" data-reading="pendiente" class="filter-chip reading-chip reading-pendiente" aria-pressed="false">Pendiente</button>
              </div>
            </div>
            <button type="button" class="linkbtn filter-clear-inside" id="resetFiltersAdvanced">Quitar todos los filtros</button>
          </div>
          <div class="sort-and-count collection-bottom-controls">
            <label class="catalog-sort" for="catalogSort">Ordenar por
              <select id="catalogSort" aria-label="Orden de los libros">
                <option value="recent">Últimos añadidos</option>
                <option value="title">Título (A–Z)</option>
                <option value="author">Autor (A–Z)</option>
                <option value="rating">Mi nota (más alta primero)</option>
              </select>
            </label>
            <span id="count" class="filter-count muted" aria-live="polite">0 fichas</span>
          </div>
        </section>
      </div></div>
      <div class="catalog-view-row">
        <span class="muted small-text">Vista de las fichas</span>
        <div class="catalog-view-switch" role="group" aria-label="Vista del catálogo">
          <button id="viewCompact" type="button" aria-pressed="true" class="active">Compacta</button>
          <button id="viewDetailed" type="button" aria-pressed="false">Detallada</button>
        </div>
      </div>
      <div id="bookGrid" class="book-grid" aria-label="Libros de la biblioteca"></div>
      <div id="empty" class="empty" hidden><div class="empty-icon">▤</div><h2>No hay libros que mostrar</h2><p>Prueba otra búsqueda o añade tu primer ejemplar.</p></div>
      <div id="booksMoreSentinel" class="load-sentinel" aria-live="polite"><span id="booksMoreStatus" class="muted small-text"></span><button id="booksRetry" type="button" class="button outline small" hidden>Reintentar carga</button></div>
      </div><!-- /collectionPage -->
    </section>
  </main>
  <!-- v0.2.61 · Novedades, mostradas solo al acceder con sesión y si existen. -->
  <dialog id="communityUpdatesDialog" class="community-updates-modal" aria-labelledby="communityUpdatesTitle">
    <div class="community-updates-inner">
      <div class="community-updates-header">
        <div><p class="eyebrow">NOVEDADES DE LA COMUNIDAD</p><h2 id="communityUpdatesTitle">¡Hay libros nuevos!</h2></div>
        <button id="communityUpdatesClose" type="button" class="community-updates-close" aria-label="Cerrar novedades">×</button>
      </div>
      <p id="communityUpdatesIntro" class="community-updates-intro"></p>
      <div class="community-updates-carousel-head">
        <strong>Últimos libros añadidos</strong>
        <div class="community-updates-arrows">
          <button type="button" id="communityUpdatesPrev" aria-label="Ver libros anteriores">‹</button>
          <button type="button" id="communityUpdatesNext" aria-label="Ver libros siguientes">›</button>
        </div>
      </div>
      <div id="communityUpdatesCarousel" class="community-updates-carousel" role="region" aria-label="Portadas de libros nuevos" tabindex="0"></div>
      <div class="community-updates-footer">
        <button type="button" class="button outline" id="communityUpdatesDismiss">Ahora no</button>
        <button type="button" class="button dark" id="communityUpdatesExplore">Ver libros de la comunidad</button>
      </div>
    </div>
  </dialog>
  <nav id="bottomNav" class="bottom-nav" aria-label="Navegación principal" hidden>
    <div class="bottom-nav-inner">
      <button id="navBooks" type="button" class="bottom-nav-btn" aria-label="Ir a mis libros">
        <span class="bottom-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5.5h6.5a2 2 0 0 1 2 2v12H6a2 2 0 0 0-2 2V5.5Z"/><path d="M20 5.5h-5a2 2 0 0 0-2 2v12h5a2 2 0 0 1 2 2V5.5Z"/><path d="M4 5.5A2 2 0 0 1 6 3.5h4.5a2 2 0 0 1 2 2"/><path d="M20 5.5A2 2 0 0 0 18 3.5h-3a2 2 0 0 0-2 2"/></svg></span>
        <span class="bottom-nav-label">Mis libros</span>
      </button>
      <button id="navAddBook" type="button" class="bottom-nav-btn" aria-label="Añadir libro">
        <span class="bottom-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="5"/><path d="M12 7.5v9M7.5 12h9"/></svg></span>
        <span class="bottom-nav-label">Añadir libro</span>
      </button>
      <button id="navCommunities" type="button" class="bottom-nav-btn" aria-label="Abrir libros de la comunidad">
        <span class="bottom-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3"/><path d="M2.5 20v-1.4a5.3 5.3 0 0 1 5.3-5.3h2.4a5.3 5.3 0 0 1 5.3 5.3V20"/><path d="M16.5 5.1a3 3 0 0 1 0 5.8"/><path d="M18 13.5a5 5 0 0 1 3.5 4.8V20"/></svg></span>
        <span class="bottom-nav-label">Libros de la comunidad</span>
      </button>
      <button id="navMailbox" type="button" class="bottom-nav-btn" aria-label="Abrir mensajes">
        <span class="bottom-nav-icon bottom-nav-icon-with-badge" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2.7" y="5.1" width="18.6" height="13.8" rx="2.4"/><path d="m3.6 6.5 8.4 6.4 8.4-6.4"/></svg><span id="navMailboxBadge" class="bottom-nav-badge" hidden>0</span></span>
        <span class="bottom-nav-label">Mensajes</span>
      </button>
      <button id="navAccount" type="button" class="bottom-nav-btn" aria-label="Abrir cuenta">
        <span class="bottom-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M4.6 20v-1.5a7.4 7.4 0 0 1 14.8 0V20"/></svg></span>
        <span class="bottom-nav-label">Cuenta</span>
      </button>
    </div>
  </nav>

  <!-- v0.2.35 · Las comunidades no contienen copias nuevas: indexan copias autorizadas de bibliotecas independientes. -->
  <dialog id="communitiesDialog" class="app-primary-page modal community-modal legacy-community-modal" inert>
    <div class="modal-inner">
      <div class="modal-head"><div><p class="eyebrow">FEDERACIÓN DE BIBLIOTECAS</p><h2 id="communitiesDialogTitle">Mis comunidades</h2></div><button type="button" class="icon-button" data-close="communitiesDialog" aria-label="Volver a mis libros">←</button></div>
      <p id="communityIntro" class="muted small-text">Tus libros permanecen en su biblioteca. Solo se muestran en una comunidad los ejemplares que compartas expresamente desde sus tarjetas.</p>
      <div id="communitiesList" class="federation-list"></div>
      <form id="createCommunityForm" class="community-section">
        <h3>Crear una comunidad privada</h3>
        <label>Nombre<input name="nombre" maxlength="150" placeholder="Biblioteca de la comunidad de vecinos" required></label>
        <label>Descripción (opcional)<textarea name="descripcion" maxlength="500" rows="2"></textarea></label>
        <label>Biblioteca propia con la que participas<select name="biblioteca_id" id="communityCreateLibrary" required></select></label>
        <button class="button dark" type="submit">Crear comunidad</button>
      </form>
      <section id="communityJoinSection" class="community-section" hidden>
        <h3>Has recibido una invitación</h3>
        <p class="community-invite-name" id="communityJoinName"></p>
        <p class="community-invite-description" id="communityJoinDescription" hidden></p>
        <p class="muted small-text">Para unirte, elige una biblioteca de la que seas propietario. No se compartirán libros automáticamente.</p>
        <label>Biblioteca propia que quieres incorporar<select id="communityJoinLibrary"></select></label>
        <div class="community-actions"><button class="button dark small" id="communityJoinBtn" type="button">Unirme a la comunidad</button><button class="button outline small" type="button" id="communityCancelJoin">Cancelar</button></div>
      </section>
      <div id="communityJoinSuccess" class="join-success" role="status" aria-live="polite" hidden></div>
      <section id="communityDetail" class="community-section" hidden>
        <div class="community-detail-heading"><h3 id="communityDetailName">Comunidad</h3><button id="communityBack" class="button outline small" type="button">← Volver</button></div>
        <p id="communityDetailDescription" class="muted small-text"></p>
        <div id="communityMembers" class="community-members"></div>
        <div id="communityAdminSection" class="community-section" hidden>
          <button id="communityInviteBtn" type="button" class="button outline small">+ Generar invitación (7 días)</button>
          <div id="communityInviteResult" class="community-invite-result" hidden><label>Enlace privado de un solo uso<input id="communityInviteLink" readonly></label><button id="communityCopyInviteBtn" class="button outline small" type="button">Copiar enlace</button></div>
          <label id="communityTransferRow" hidden>Transferir la administración a otro miembro<select id="communityTransferSelect"></select></label>
          <button id="communityTransferBtn" class="button outline small" type="button" hidden>Transferir administración</button>
        </div>
        <div class="community-actions"><button id="communityLeaveBtn" type="button" class="button danger-outline small">Abandonar comunidad</button></div>
        <section class="community-filters modern-filters collection-filters" aria-label="Buscar y filtrar libros de la comunidad">
          <div class="filter-panel-header">
            <strong>Buscar en la comunidad</strong>
            <button id="toggleCommunityFilters" type="button" class="button outline filter-toggle" aria-expanded="false" aria-controls="communityAdvancedFilters">
              <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M7 12h10M10 17h4"/></svg>
              Filtros <span id="communityActiveFiltersCount" class="filter-number" hidden>0</span>
              <svg class="filter-chevron" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
          </div>
          <p class="muted small-text community-privacy-note">Solo aparecen ejemplares compartidos voluntariamente. Su disponibilidad es visible; las notas y opiniones solo se muestran con autorización. Nunca se publica la ubicación ni a quién se ha prestado un libro.</p>
          <div class="searchbox">
            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
            <input id="communitySearch" type="search" maxlength="120" placeholder="Título, autor o ISBN" aria-label="Buscar en la comunidad">
          </div>
          <div class="selected-filters" id="communityActiveFiltersRow" hidden>
            <div id="communityActiveFiltersChips" class="selected-filter-chips" role="group" aria-label="Filtros comunitarios activos"></div>
            <button id="communityClearFilters" type="button" class="linkbtn small-text">Limpiar filtros</button>
          </div>
          <div class="catalog-advanced-filters" id="communityAdvancedFilters" hidden>
            <div class="filter-group"><div class="filter-head"><strong>Géneros</strong><span class="muted small-text">Puedes elegir varios</span></div><div id="communityGenreFilters" class="filter-chips" role="group" aria-label="Géneros de la comunidad"></div></div>
            <div class="filter-group"><div class="filter-head"><strong>Disponibilidad</strong></div><div id="communityAvailabilityFilters" class="filter-chips" role="group" aria-label="Filtrar ejemplares por disponibilidad"><button type="button" class="filter-chip active" data-community-availability="">Todos</button><button type="button" class="filter-chip" data-community-availability="disponible">Disponibles</button><button type="button" class="filter-chip" data-community-availability="prestado">Prestados</button></div></div>
            <div class="filter-group"><div class="filter-head"><strong>Aportaciones</strong></div><button type="button" id="communityHideOwn" class="filter-chip community-others-toggle active" aria-pressed="true"><span aria-hidden="true">◯</span> Ocultar mis libros</button></div>
            <button type="button" id="communityClearFiltersAdvanced" class="linkbtn filter-clear-inside">Quitar todos los filtros</button>
          </div>
          <div class="sort-and-count collection-bottom-controls"><label class="catalog-sort">Ordenar por<select id="communitySort"><option value="recent">Últimos compartidos</option><option value="title">Título (A–Z)</option><option value="author">Autor (A–Z)</option></select></label><span id="communityCount" class="filter-count muted" aria-live="polite"></span></div>
        </section>
        <div class="catalog-view-row community-view-row">
          <span class="muted small-text">Vista de las fichas</span>
          <div class="catalog-view-switch" role="group" aria-label="Vista del catálogo comunitario">
            <button type="button" id="communityViewCompact" class="active" aria-pressed="true">Compacta</button>
            <button type="button" id="communityViewDetailed" aria-pressed="false">Detallada</button>
          </div>
        </div>
        <div id="communityCatalog" class="community-catalog book-grid" aria-live="polite" aria-label="Libros de la comunidad"></div>
        <div class="community-pages"><button type="button" class="button outline small" id="communityPrev">← Anteriores</button><span id="communityPagesLabel" class="muted small-text"></span><button type="button" class="button outline small" id="communityNext">Siguientes →</button></div>
      </section>
    </div>
  </dialog>
  <dialog id="mailboxDialog" class="app-primary-page modal mailbox-modal">
    <div class="modal-inner">
      <div class="modal-head"><div><p class="eyebrow">BUZÓN PERSONAL</p><h2>Mis mensajes</h2></div><button class="icon-button" type="button" data-close="mailboxDialog" aria-label="Volver a mis libros">←</button></div>
      <p class="muted small-text">Conversaciones privadas sobre libros compartidos. Solo tú y la otra persona podéis leerlas. No se genera ningún préstamo automáticamente.</p>
      <div class="mailbox-layout">
        <section class="mailbox-threads" aria-label="Conversaciones"><div class="mailbox-column-head"><strong>Conversaciones</strong><button id="mailboxRefresh" type="button" class="linkbtn small-text">Actualizar</button></div><div id="mailboxList" class="mailbox-list"></div><div class="community-pages"><button id="mailboxPrev" type="button" class="button outline small">Anterior</button><span id="mailboxPages" class="muted small-text"></span><button id="mailboxNext" type="button" class="button outline small">Siguiente</button></div></section>
        <section class="mailbox-detail" aria-label="Contenido de conversación"><div id="mailboxThreadTitle" class="mailbox-thread-title"><strong>Selecciona una conversación</strong></div><div id="mailboxMessages" class="mailbox-messages"><p class="muted small-text">Cuando recibas una solicitud, aparecerá aquí.</p></div><form id="mailboxReplyForm" hidden><label>Responder<textarea name="mensaje" maxlength="2000" rows="3" required placeholder="Escribe tu mensaje…"></textarea></label><button class="button dark small" type="submit">Enviar respuesta</button></form></section>
      </div>
    </div>
  </dialog>
  <dialog id="messageComposeDialog" class="modal compact">
    <form class="modal-inner" id="messageComposeForm">
      <div class="modal-head"><div><p class="eyebrow">PEDIR UN LIBRO</p><h2>Escribir al propietario</h2></div><button class="icon-button" type="button" data-close="messageComposeDialog">✕</button></div>
      <p id="messageComposeInfo" class="muted small-text"></p>
      <label>Tu mensaje<textarea name="mensaje" rows="5" maxlength="2000" required placeholder="Hola, me interesaría tomar prestado este libro…"></textarea></label>
      <p class="muted small-text">El mensaje quedará en el buzón privado. El destinatario recibirá un aviso por correo solamente si lo ha activado. No se creará un préstamo.</p>
      <div class="modal-footer"><button type="button" class="button outline" data-close="messageComposeDialog">Cancelar</button><button class="button dark" type="submit">Enviar mensaje</button></div>
    </form>
  </dialog>
  <dialog id="shareCopyDialog" class="app-primary-page app-book-subpage modal">
    <form class="modal-inner" id="shareCopyForm">
      <div class="modal-head"><div><p class="eyebrow">VISIBILIDAD GLOBAL</p><h2>Compartición del ejemplar</h2></div><button type="button" class="icon-button" data-close="shareCopyDialog" aria-label="Volver a mis libros">←</button></div>
      <p class="muted small-text" id="shareCopyName"></p>
      <div id="shareCopyOptions" class="community-options"><label class="friends-visibility-label"><input id="shareGlobalToggle" type="checkbox"><span><strong>Compartir en la comunidad</strong><small>Este ejemplar será visible para todos los usuarios registrados. Solo se muestran título, autor, portada, disponibilidad y tu valoración; nunca las notas, la ubicación ni a quién se lo has prestado.</small></span></label></div>
      <div class="modal-footer"><button type="button" class="button outline" data-close="shareCopyDialog">Cancelar</button><button type="submit" class="button dark">Guardar</button></div>
    </form>
  </dialog>

  <dialog id="bookDialog" class="app-primary-page modal">
    <form id="bookForm" class="modal-inner">
      <div class="modal-head"><div><p class="eyebrow">NUEVO EJEMPLAR</p><h2>Añadir a mi biblioteca</h2></div><button type="button" class="icon-button" data-close="bookDialog" aria-label="Volver a mis libros">←</button></div>
      <nav class="add-wizard-progress" aria-label="Pasos para añadir un libro">
        <button class="add-wizard-step is-active" type="button" data-add-step-button="1" aria-current="step"><span class="add-step-number">1</span><span>Identificar</span></button>
        <span class="add-step-line" aria-hidden="true"></span>
        <button class="add-wizard-step" type="button" data-add-step-button="2" aria-disabled="true"><span class="add-step-number">2</span><span>Revisar</span></button>
        <span class="add-step-line" aria-hidden="true"></span>
        <button class="add-wizard-step" type="button" data-add-step-button="3" aria-disabled="true"><span class="add-step-number">3</span><span>Guardar</span></button>
      </nav>
      <section id="addStepIdentify" class="add-wizard-panel" aria-label="Paso 1: Identificar libro">
        <div class="add-identify-choices" role="group" aria-label="Cómo identificar el libro">
          <button id="scanBtn" type="button" class="button outline identify-choice" aria-label="Escanear código de barras ISBN con la cámara">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h3l2-2h6l2 2h3a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13.5" r="3.5"/></svg>
            <span>Escanear código de barras (ISBN)</span>
          </button>
          <button id="showManualIsbn" type="button" class="button outline identify-choice" aria-controls="isbnManualPanel" aria-expanded="false">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h4"/></svg>
            <span>Introducir manualmente ISBN</span>
          </button>
        </div>
        <div id="isbnManualPanel" class="isbn-manual-panel" hidden>
          <label for="isbn">ISBN (10 o 13 dígitos)</label>
          <div class="isbn-manual-actions">
            <input id="isbn" name="isbn" inputmode="numeric" placeholder="978…" maxlength="30" autocomplete="off">
            <button id="lookupBtn" type="button" class="button dark">Buscar ISBN</button>
          </div>
          <button id="addWithoutIsbn" class="linkbtn" type="button">Mi libro no tiene ISBN</button>
        </div>
        <input id="scanPhoto" type="file" accept="image/*" capture="environment" hidden>
        <div id="scanArea" class="scan-area" hidden>
          <p id="scanHint" class="scan-guidance" role="status" aria-live="polite" aria-atomic="true"></p>
          <video id="scannerVideo" autoplay muted playsinline></video>
          <div class="scan-tools">
            <label id="zoomRow" class="scan-zoom" hidden>Zoom <input id="scanZoom" type="range" min="1" max="3" step="0.1" value="1"><span id="zoomValue">1×</span></label>
            <button id="scanTorch" type="button" class="button outline small" hidden>🔦 Encender luz</button>
            <button type="button" id="stopScan" class="button outline small">Detener cámara</button>
          </div>
        </div>
        <p id="lookupStatus" class="muted small-text" role="status"></p>
        <div class="add-wizard-actions add-identify-actions"><button id="addIdentifyNext" class="button dark" type="button" hidden>Continuar a la ficha <span aria-hidden="true">→</span></button></div>
      </section>
      <section id="addStepReview" class="add-wizard-panel" aria-label="Paso 2: Revisar ficha" hidden>
        <div class="add-wizard-heading"><h3>Revisa la ficha del libro</h3></div>
        <p id="addReviewLookupStatus" hidden></p>
        <details id="pagesDiagnosticAdd" hidden><summary>Datos de páginas</summary><div id="pagesDiagnosticAddText"></div></details>
        <button id="retryExternal" type="button" class="linkbtn small-text" hidden>Volver a consultar ISBN</button>
        <a id="webIsbnSearch" href="" target="_blank" rel="noopener noreferrer" hidden>Buscar ISBN en la web</a>
        <div id="existingNotice" class="existing-notice" hidden></div>
        <div class="cover-preview-block" hidden><div class="cover-frame"><img id="previewCover" alt="Portada seleccionada" referrerpolicy="no-referrer" hidden><div id="coverPlaceholder">Sin portada</div></div><p id="defaultCoverStatus" hidden></p></div>
        <div class="form-fields">
          <label>Título *<input name="titulo" id="titulo" required maxlength="350"></label>
          <label>Autor(es)<input name="autores" id="autores" maxlength="500"></label>
          <div class="two-col"><label>Editorial<input name="editorial" id="editorial" maxlength="250"></label><label>Año de edición<input name="anio_publicacion" id="anio_publicacion" maxlength="40"></label></div>
          <label>Número de páginas de esta edición<input name="paginas" id="paginas" type="number" min="1" max="20000" step="1" placeholder="Ej. 680"></label>
        </div>
        <section class="cover-selection add-cover-selection" aria-label="Elegir portada del libro">
          <div class="add-cover-heading"><h4>Elige una portada</h4><button id="coverSearchAdd" class="linkbtn" type="button">Actualizar portadas</button></div>
          <div id="coverPickerAdd" class="cover-picker">
            <div id="coverChoicesAdd" class="cover-options" role="radiogroup" aria-label="Hasta cinco portadas posibles"></div>
            <p id="coverStatusAdd" class="muted small-text" role="status"></p>
            <a id="coverGoogleAdd" class="button outline small add-cover-google" href="https://www.google.com/imghp" target="_blank" rel="noopener noreferrer">Buscar con Google Imágenes ↗</a>
            <div class="add-cover-external">
              <label for="coverUrlAdd">Enlace directo de la portada
                <input id="coverUrlAdd" type="url" maxlength="900" inputmode="url" placeholder="https://…/portada.jpg" autocomplete="off">
              </label>
              <p class="cover-google-help">En Google Imágenes, abre una portada, mantenla pulsada (o haz clic derecho) y elige «Copiar dirección de imagen». Después pégala aquí.</p>
              <p id="coverUrlStatusAdd" class="muted small-text" role="status" aria-live="polite"></p>
            </div>
            <div id="coverDebugAdd" hidden></div>
          </div>
        </section>
        <div class="add-wizard-actions"><button class="button outline" id="addReviewBack" type="button">← Volver</button><button class="button dark" id="addReviewNext" type="button">Continuar <span aria-hidden="true">→</span></button></div>
      </section>
      <section id="addStepSave" class="add-wizard-panel" aria-label="Paso 3: Guardar ejemplar" hidden>
        <div class="add-wizard-heading"><h3>Completa tu ejemplar</h3><p>Los datos anteriores identifican el libro. Estos datos describen tu ejemplar físico.</p></div>
        <div id="addBookSummary" class="add-book-summary" aria-live="polite"></div>
        <div id="addMissingFieldsWarning" class="add-missing-fields-warning" role="status" aria-live="polite" hidden></div>
        <div class="add-personal-fields">
        <div class="genre-editor"><div class="genre-editor-heading"><strong>Géneros (hasta 3)</strong></div><div id="genrePickerAdd" class="genre-choices" role="group" aria-label="Seleccionar hasta tres géneros"></div></div>
        <div class="personal-rating-editor"><label for="personalRatingAdd">Mi valoración personal</label><div class="personal-rating-control"><input type="range" id="personalRatingAdd" min="0" max="5" step="0.5" value="0" aria-label="Mi valoración sobre cinco estrellas en pasos de media estrella"><span id="personalRatingPreviewAdd" class="personal-rating-preview"></span><output id="personalRatingLabelAdd" for="personalRatingAdd">Sin calificar</output></div></div>
        <label>Propietario del ejemplar<select name="propietario_usuario_id" id="newOwner" required></select></label>
        <label>Ubicación<input name="ubicacion" placeholder="Salón · Estantería 1" maxlength="180"></label>
        <label>Mis notas<textarea name="notas" rows="3" maxlength="5000" placeholder="Dedicatoria, estado, comentarios..."></textarea></label>
        </div>
      </section>
      <div class="modal-footer add-save-actions" id="addWizardSaveActions" hidden><button type="button" id="addSaveBack" class="button outline">← Volver</button><button id="saveBook" class="button dark" type="submit">Guardar ejemplar</button></div>
    </form>
  </dialog>

  <dialog id="metadataDialog" class="app-primary-page app-book-subpage modal">
    <form id="metadataForm" class="modal-inner"><div class="modal-head"><div><p class="eyebrow">LIBRO Y EJEMPLARES</p><h2>Ver y editar ficha</h2></div><button type="button" class="icon-button" data-close="metadataDialog" aria-label="Volver a mis libros">←</button></div>
      <p class="muted small-text">Los datos bibliográficos se comparten en esta biblioteca; ubicación, notas, lectura y propietario pertenecen a cada ejemplar.</p>
      <button id="metadataRefresh" type="button" class="button outline small" hidden>Completar metadatos</button>
      <p id="metadataRefreshStatus" class="muted small-text" role="status"></p>
      <details id="pagesDiagnosticMeta" class="cover-diagnostics" hidden>
        <summary>Ver consultas de páginas y resultados de cada fuente</summary>
        <div id="pagesDiagnosticMetaText" class="muted small-text" style="white-space:pre-line"></div>
      </details>
      <div id="metadataSuggestions" class="metadata-suggestions" hidden>
        <strong>Propuestas encontradas</strong>
        <p class="muted small-text">Selecciona los campos que quieres aplicar. Los datos existentes no se marcan por defecto. Nada se guarda hasta pulsar «Guardar ficha».</p>
        <div id="metadataSuggestionRows"></div>
        <button id="metadataApplySuggestions" type="button" class="button outline small">Aplicar campos seleccionados al formulario</button>
      </div>
      <label>Título *<input name="titulo" required maxlength="350"></label><label>Autores<input name="autores" maxlength="500"></label>
      <div class="two-col"><label>Editorial<input name="editorial" maxlength="250"></label><label>Año de edición<input name="anio_publicacion" maxlength="40"></label></div>
      <label>Número de páginas de esta edición<input name="paginas" type="number" min="1" max="20000" step="1" placeholder="Ej. 680"></label>
      <div class="genre-editor"><div class="genre-editor-heading"><strong>Géneros (hasta 3)</strong></div><div id="genrePickerMeta" class="genre-choices" role="group" aria-label="Seleccionar hasta tres géneros"></div></div>
      <div class="personal-rating-editor"><label for="personalRatingMeta">Mi valoración personal</label><div class="personal-rating-control"><input type="range" id="personalRatingMeta" min="0" max="5" step="0.5" value="0" aria-label="Mi valoración sobre cinco estrellas en pasos de media estrella"><span id="personalRatingPreviewMeta" class="personal-rating-preview"></span><output id="personalRatingLabelMeta" for="personalRatingMeta">Sin calificar</output><button type="button" class="button outline small" id="savePersonalRating">Guardar solo mi nota</button></div></div>
      <label>Resumen o descripción<textarea name="descripcion" rows="4" maxlength="15000"></textarea></label>
      <section class="edition-copies" aria-label="Datos de los ejemplares">
        <div class="section-heading"><div><h3>Ejemplares y datos personales</h3><p class="muted small-text">Selecciona un ejemplar para ver o modificar sus datos. Los cambios de otros ejemplares se conservarán.</p></div></div>
        <label>Ejemplar que quieres consultar o editar<select id="metadataCopySelect" aria-label="Seleccionar ejemplar"></select></label>
        <p id="metadataCopyProvenance" class="muted small-text"></p>
        <div id="metadataCopyFields" class="copy-edit-fields">
          <label id="metadataOwnerRow" hidden>Propietario<select name="copy_owner" id="metadataCopyOwner"></select></label>
          <label>Ubicación<input name="copy_ubicacion" maxlength="180" placeholder="Estantería, habitación…"></label>
          <label>Estado de lectura<select name="copy_estado_lectura"><option value="pendiente">Pendiente</option><option value="leyendo">Leyendo</option><option value="leido">Leído</option></select></label>
          <label>Notas del ejemplar<textarea name="copy_notas" rows="4" maxlength="5000"></textarea></label>
        </div>
        <button type="button" id="metadataDeleteCopy" class="button danger-outline small">Eliminar este ejemplar</button>
        <p id="metadataCopyReadOnly" class="muted small-text" hidden>No tienes permisos para modificar este ejemplar.</p>
      </section>
      <section class="cover-selection" aria-label="Portada de la ficha compartida">
        <div class="current-cover-line"><img id="metadataCover" class="metadata-cover" alt="Portada actual" hidden><span id="metadataCoverText" class="muted small-text">Actualmente sin portada</span></div>
        <button id="coverSearchMeta" class="button outline small" type="button">Buscar portadas para elegir</button>
        <div id="coverPickerMeta" class="cover-picker" hidden>
          <p class="muted small-text">La portada actual se conserva hasta que elijas otra entre Open Library, Google Books y Hardcover o la dejes vacía. Priorizamos el ISBN, después título y autor; la editorial solo ordena; solo afecta a esta biblioteca.</p>
          <p class="muted small-text">Las alternativas pueden corresponder a otras ediciones. Elegir una portada no modifica título, autor ni editorial.</p>
          <div id="coverChoicesMeta" class="cover-options" role="radiogroup" aria-label="Opciones de portada"></div>
          <section class="google-cover-tools" aria-label="Buscar portada en Google Imágenes">
            <a id="coverGoogleMeta" class="button outline small" href="https://www.google.com/imghp" target="_blank" rel="noopener noreferrer">↗ Abrir Google Imágenes</a>
            <p class="muted small-text">Se abre una pestaña nueva con la búsqueda escrita arriba. En Google, abre la imagen que quieras utilizar y copia su <strong>dirección de imagen</strong> (no el enlace a la página de resultados).</p>
            <label for="coverUrlMeta">Pegar enlace directo de la portada (HTTPS)
              <input id="coverUrlMeta" type="text" maxlength="900" inputmode="url" placeholder="https://editorial.es/portada.jpg" autocomplete="off">
            </label>
            <button id="coverUseUrlMeta" class="button outline small" type="button">Usar esta portada</button>
            <p id="coverUrlStatusMeta" class="muted small-text" role="status"></p>
          </section>

          <details class="cover-diagnostics"><summary>Ver consultas y resultados de las fuentes</summary><div id="coverDebugMeta"></div></details>
          <p id="coverStatusMeta" class="muted small-text" role="status"></p>
        </div>
      </section>
      <div class="modal-footer"><button type="button" class="button outline" data-close="metadataDialog">Cerrar</button><button type="submit" id="metadataSave" class="button dark">Guardar cambios</button></div>
    </form>
  </dialog>
  <dialog id="libraryDialog" class="modal compact"><div class="modal-inner">
    <div class="modal-head"><div><p class="eyebrow">BIBLIOTECA COMPARTIDA</p><h2 id="libraryDialogTitle">Miembros</h2></div><button type="button" class="icon-button" data-close="libraryDialog">✕</button></div>
    <p id="libraryRoleText" class="muted small-text"></p><div id="membersList" class="members-list"></div>
    <div id="adminPanel" hidden><button id="renameLibraryBtn" type="button" class="button outline small">Cambiar nombre</button>
      <p class="muted small-text">Estos enlaces sirven exclusivamente para incorporar a una biblioteca a personas que ya tienen cuenta en BibliotecAPP. No permiten crear usuarios nuevos. Caducan a los 7 días.</p>
      <button id="generateInviteBtn" type="button" class="button dark">Invitar miembro existente</button>
      <div id="invitationLinkArea" hidden><label>Enlace para compartir<input id="invitationLink" readonly></label><button id="copyInviteBtn" class="button outline small" type="button">Copiar enlace</button></div>
    </div>
  </div></dialog>
  <dialog id="adminUsersDialog" class="modal">
    <div class="modal-inner">
      <div class="modal-head"><div><p class="eyebrow">ADMINISTRACIÓN DE LA APLICACIÓN</p><h2>Usuarios de BibliotecAPP</h2></div><button type="button" class="icon-button" data-close="adminUsersDialog">✕</button></div>
      <p class="muted small-text">Bloquear una cuenta impide su acceso sin borrar libros. Darla de baja anonimiza sus datos personales; es irreversible y puede eliminar sus bibliotecas exclusivas.</p>
      <div class="account-tools"><button id="appAdminInviteBtn" type="button" class="button dark small">+ Invitar usuario</button><button id="refreshUsersBtn" type="button" class="button outline small">Actualizar</button></div>
      <label class="show-deleted-toggle"><input id="showDeletedAccounts" type="checkbox"> Mostrar cuentas ya eliminadas</label>
      <div id="adminUsersList" class="admin-users-list" aria-live="polite"></div>
    </div>
  </dialog>
  <!-- v0.2.61: catálogo global, sin relaciones de amistad ni comunidades privadas. -->
  <dialog id="friendsDialog" class="app-primary-page modal friends-page" aria-labelledby="friendsDialogTitle">
    <div class="modal-inner">
      <div class="modal-head"><div><p class="eyebrow">CATÁLOGO COMPARTIDO</p><h2 id="friendsDialogTitle">Libros de la comunidad</h2></div><button class="icon-button" type="button" data-close="friendsDialog" aria-label="Volver a Mis libros">←</button></div>
      <!-- v0.2.61 · Estadísticas del catálogo global (independientes del resto de los filtros). -->
      <section id="communityOverview" class="reading-overview" aria-label="La comunidad en cifras" hidden>
        <div class="reading-overview-head">
          <div><p class="eyebrow">LA COMUNIDAD EN CIFRAS</p><h2>Una biblioteca entre todos</h2></div>
          <button id="communityOverviewClose" type="button" class="reading-overview-close" aria-label="Ocultar estadísticas de la comunidad" title="Ocultar resumen">×</button>
        </div>
        <div class="reading-overview-metrics community-overview-metrics" aria-live="polite">
          <div><strong id="communityCountTitles">–</strong><span>Títulos distintos</span></div>
          <div><strong id="communityCountCopies">–</strong><span>Ejemplares compartidos</span></div>
          <div><strong id="communityCountUsers">–</strong><span>Usuarios que comparten</span></div>
        </div>
        <div class="reading-overview-chart">
          <div class="reading-chart-heading"><strong>Géneros de la comunidad</strong><span class="muted small-text">Por ejemplares · género principal</span></div>
          <div id="communityGenreChart" class="reading-genre-pie-layout" role="img" aria-label="Distribución de los géneros compartidos"></div>
        </div>
      </section>
      <button id="communityOverviewRestore" type="button" class="reading-overview-restore linkbtn" hidden>▤ Mostrar estadísticas de la comunidad</button>
      <section class="community-filters modern-filters collection-filters" id="globalFiltersAnchor" aria-label="Buscar y filtrar libros de la comunidad">
        <div class="filter-panel-header">
          <strong>Buscar en la comunidad</strong>
          <button type="button" id="globalToggleFilters" class="button outline filter-toggle" aria-expanded="false" aria-controls="globalAdvancedFilters">
            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M7 12h10M10 17h4"/></svg>
            Filtros <span id="globalFilterCount" class="filter-number" hidden>0</span>
            <svg class="filter-chevron" viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </button>
        </div>
        <div class="searchbox global-primary-search">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
          <input id="globalSearch" type="search" maxlength="120" placeholder="Título, autor o ISBN" aria-label="Buscar en el catálogo comunitario" autocomplete="off">
        </div>
        <div class="selected-filters" id="globalActiveFilters" hidden><div id="globalFilterChips" class="selected-filter-chips"></div><button id="globalClearFilters" class="linkbtn small-text" type="button">Limpiar filtros</button></div>
        <div id="globalAdvancedFilters" class="catalog-advanced-filters" hidden>
          <div class="filter-group"><div class="filter-head"><strong>Buscar por usuario</strong><span class="muted small-text">En directo, sin pulsar Intro</span></div><div class="searchbox"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg><input id="globalOwnerName" type="search" maxlength="100" placeholder="Nombre del usuario" autocomplete="off" aria-label="Buscar usuarios de la comunidad" aria-controls="globalOwnerSuggestions" aria-expanded="false" role="combobox"></div><div id="globalOwnerSuggestions" class="global-user-suggestions" role="listbox" hidden></div></div>
          <div class="filter-group"><div class="filter-head"><strong>Géneros</strong><span class="muted small-text">Puedes elegir varios</span></div><div id="globalGenres" class="filter-chips"></div></div>
          <div class="filter-group"><div class="filter-head"><strong>Disponibilidad</strong></div><div id="globalAvailability" class="filter-chips" role="group"><button type="button" class="filter-chip active" data-global-availability="">Todos</button><button type="button" class="filter-chip" data-global-availability="disponible">Disponibles</button><button type="button" class="filter-chip" data-global-availability="prestado">Prestados</button></div></div>
          <div class="filter-group"><div class="filter-head"><strong>Estado de lectura</strong></div><div id="globalReading" class="filter-chips" role="group"><button type="button" class="filter-chip active" data-global-reading="">Todos</button><button type="button" class="filter-chip" data-global-reading="pendiente">Pendientes</button><button type="button" class="filter-chip" data-global-reading="leyendo">Leyendo</button><button type="button" class="filter-chip" data-global-reading="leido">Leídos</button></div></div>
          <div class="filter-group"><div class="filter-head"><strong>Tus aportaciones</strong></div><button type="button" id="globalHideOwn" class="filter-chip" aria-pressed="false">Ocultar mis libros</button></div>
          <button type="button" id="globalClearFiltersAdvanced" class="linkbtn filter-clear-inside">Quitar todos los filtros</button>
        </div>
        <div class="sort-and-count collection-bottom-controls"><label class="catalog-sort">Ordenar por<select id="globalSort"><option value="recent">Últimos añadidos</option><option value="title" selected>Título (A–Z)</option><option value="author">Autor (A–Z)</option><option value="rating">Mejor valorados</option></select></label><span id="globalCount" class="filter-count muted" aria-live="polite"></span></div>
      </section>
      <div class="catalog-view-row"><span class="muted small-text">Vista de las fichas</span><div class="catalog-view-switch" role="group"><button type="button" id="globalCompact" class="active" aria-pressed="true">Compacta</button><button type="button" id="globalDetailed" aria-pressed="false">Detallada</button></div></div>
      <div id="globalStatus" class="muted small-text" aria-live="polite"></div>
      <div id="globalCatalog" class="community-catalog book-grid" aria-label="Libros de todos los usuarios"></div>
      <div id="globalMoreSentinel" class="load-sentinel" aria-live="polite"><span id="globalMoreStatus" class="muted small-text"></span><button id="globalRetry" class="button outline small" type="button" hidden>Reintentar carga</button></div>
    </div>
  </dialog>
  <dialog id="accountDialog" class="app-primary-page modal compact">
    <div class="modal-inner">
      <div class="modal-head account-page-head">
        <div><p class="eyebrow">CUENTAS Y PRIVACIDAD</p><h2 id="accountDialogTitle">Mi cuenta</h2></div>
        <button type="button" class="icon-button" data-close="accountDialog" aria-label="Volver a mis libros">←</button>
        <section id="accountSessionActions" class="account-session-actions">
          <button id="logoutBtn" type="button" class="button outline account-logout"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h4"/><path d="M16 17l5-5-5-5M21 12H9"/></svg> Cerrar sesión</button>
        </section>
      </div>
      <section class="account-group account-overview" aria-label="Datos de la cuenta">
        <h3 class="account-group-title">Tu cuenta</h3>
        <div id="accountDetails" class="account-details"></div>
      </section>
      <section class="account-group account-activity" id="accountActivity" aria-label="Actividad">
        <h3 class="account-group-title">Tu actividad</h3>
        <div id="accountLoansShortcut" class="account-loans-shortcut-wrapper">
          <button id="accountLoansBtn" class="account-loans-shortcut account-shortcut-row" type="button" aria-label="Abrir Mis préstamos">
            <span class="account-shortcut-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5V4.8c0-.8.6-1.3 1.4-1.3H11a3 3 0 0 1 3 3v13"/><path d="M20 19.5V4.8c0-.8-.6-1.3-1.4-1.3H14a3 3 0 0 0-3 3v13"/><path d="M4 19.5c3-1.1 6.7-1 8 0 1.3-1 5-1.1 8 0"/></svg></span>
            <span class="account-shortcut-copy"><strong>Mis préstamos</strong><span class="account-shortcut-desc">Activos, vencidos, devoluciones e historial</span></span>
            <svg class="account-shortcut-chevron" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
          </button>
        </div>
      </section>
      <section id="accountLibraryActions" class="account-library-actions account-group" aria-label="Gestión de bibliotecas">
        <h3 class="account-group-title">Tus bibliotecas</h3>
        <p class="muted small-text">Biblioteca activa: <strong id="accountActiveLibraryName">—</strong></p>
        <div class="account-library-buttons">
          <button id="libraryResetBtn" type="button" class="button outline">Resetear biblioteca</button>
          <button id="libraryDeleteBtn" type="button" class="button danger-outline">Borrar biblioteca</button>
          <button id="createLibraryBtn" type="button" class="button outline">+ Crear biblioteca</button>

        </div>
        <button id="adminUsersBtn" type="button" class="button outline account-admin-button" hidden>Administración de usuarios</button>
      </section>
      <section id="readerProfileSection" class="reader-profile-section account-group" hidden>
        <h3>Perfil de lector</h3>
        <div class="reader-profile-row"><button type="button" id="avatarChangeBtn" class="avatar-click-target" aria-label="Cambiar foto de perfil" title="Cambiar foto de perfil"><span id="myAvatarPreview" class="reader-avatar reader-avatar-large" aria-hidden="true">📖</span><svg class="avatar-camera-mark" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h4l2-3h4l2 3h4v13H4z"/><circle cx="12" cy="13" r="4"/></svg></button><div><strong id="myReaderLevel">Lector curioso · Nivel 0</strong><p id="myReaderProgress" class="muted small-text">0 ejemplares compartidos</p><button type="button" id="avatarRemove" class="linkbtn small-text" hidden>Quitar foto</button><p id="avatarUploadStatus" class="muted small-text" role="status" aria-live="polite"></p></div></div>
        <input type="file" id="avatarInput" name="avatar" accept="image/jpeg,image/png,image/webp" class="visually-hidden-file" aria-label="Elegir una foto de perfil (máximo 10 MB)">
      </section>
      <section id="changePasswordSection" class="password-change-section account-group" hidden>
        <h3>Seguridad</h3>
        <form id="changePasswordForm" autocomplete="off">
          <label>Contraseña actual<input type="password" name="actual" autocomplete="current-password" required></label>
          <label>Nueva contraseña (mínimo 10 caracteres)<input type="password" name="nueva" autocomplete="new-password" minlength="10" maxlength="200" required></label>
          <label>Repetir nueva contraseña<input type="password" name="confirmar" autocomplete="new-password" minlength="10" maxlength="200" required></label>
          <button type="submit" class="button dark small">Actualizar contraseña</button>
        </form>
      </section>
      <section id="emailNoticeSection" class="email-notice-section account-group" hidden>
        <h3>Notificaciones</h3>
        <label class="email-notice-toggle"><input id="emailNoticeOptIn" type="checkbox" checked><span>Recibir un correo cuando me escriban en BibliotecAPP</span></label>
        <label class="email-notice-toggle"><input id="newsletterOptIn" type="checkbox" checked><span>Recibir el boletín de novedades cuando se actualice BibliotecAPP</span></label>
        <p class="muted small-text">Ambas preferencias están activadas por defecto y puedes desactivarlas cuando quieras. Los mensajes internos se conservan aunque desactives los emails. El boletín contiene únicamente novedades del servicio, sin publicidad.</p>
        <button type="button" id="emailNoticeSave" class="button outline small">Guardar preferencia</button>
      </section>
      <section id="newsletterAdminSection" class="email-notice-section account-group" hidden>
        <h3>Enviar novedades de la versión (solo administración)</h3>
        <p class="muted small-text">Después de desplegar en tu servidor y verificar el funcionamiento, envía los correos en lotes. Cada destinatario recibirá como máximo uno por versión, aunque pulses varias veces. No utilizar para promociones.</p>
        <p id="newsletterDeployStatus" class="muted small-text">Consultando destinatarios…</p>
        <button type="button" class="button outline small" id="newsletterDeploySend">Enviar siguiente lote (máx. 2)</button>
      </section>
      <section class="account-delete-panel account-group" id="accountDeletePanel">
        <h3>Dar de baja la cuenta</h3>
        <p class="muted small-text">Esta acción es definitiva. Se eliminarán las bibliotecas exclusivas de esta cuenta y sus libros y préstamos. Sus ejemplares en otras bibliotecas dejarán de mostrarse; los datos históricos necesarios se conservarán sin nombre ni correo. Si alguna biblioteca conserva otros miembros o ejemplares ajenos, la baja quedará bloqueada hasta resolver esa situación.</p>
        <form id="accountDeleteForm" class="account-delete-form">
          <label id="accountConfirmEmailRow" hidden>Correo de la cuenta que vas a eliminar<input type="email" name="email_confirmado" autocomplete="off"></label>
          <label>Tu contraseña actual<input type="password" name="password" autocomplete="current-password" required></label>
          <label>Escribe ELIMINAR para confirmar<input name="confirmacion" required autocomplete="off" maxlength="20" placeholder="ELIMINAR"></label>
          <button class="button danger-outline" type="submit" id="accountDeleteSubmit">Eliminar cuenta definitivamente</button>
        </form>
      </section>
    </div>
  </dialog>
  <dialog id="avatarChooserDialog" class="modal compact avatar-picker-modal" aria-labelledby="avatarChooserTitle">
    <div class="modal-inner"><div class="modal-head"><h2 id="avatarChooserTitle">Cambiar foto de perfil</h2><button type="button" class="icon-button" id="avatarChooserClose" aria-label="Cerrar">×</button></div>
      <p class="muted small-text">El avatar será circular. Elige cómo quieres añadir la foto.</p>
      <div class="avatar-choice-buttons"><button type="button" id="avatarTakePhotoBtn" class="button dark">📷 Hacer foto</button><button type="button" id="avatarChooseFileBtn" class="button outline">Elegir imagen</button></div>
    </div>
  </dialog>
  <dialog id="avatarCameraDialog" class="modal compact avatar-camera-modal" aria-labelledby="avatarCameraTitle">
    <div class="modal-inner"><div class="modal-head"><h2 id="avatarCameraTitle">Tu foto de perfil</h2><button type="button" id="avatarCameraCancel" class="icon-button" aria-label="Cerrar cámara">×</button></div>
      <div class="avatar-camera-viewport"><video id="avatarCameraPreview" autoplay playsinline muted aria-label="Vista previa de la cámara"></video><div class="avatar-camera-overlay" aria-hidden="true"></div></div>
      <p id="avatarCameraNotice" class="muted small-text" role="status">Sitúa tu cara dentro del círculo.</p>
      <div class="avatar-choice-buttons"><button type="button" id="avatarCaptureBtn" class="button dark" disabled>Hacer foto</button><button type="button" class="button outline" id="avatarCameraCancel2">Cancelar</button></div>
    </div>
  </dialog>
  <dialog id="libraryDangerDialog" class="modal library-danger-dialog" aria-labelledby="libraryDangerTitle">
    <form id="libraryDangerForm" class="modal-inner" autocomplete="off">
      <div class="modal-head"><h2 id="libraryDangerTitle">Gestionar biblioteca</h2><button type="button" id="libraryDangerCancel" class="icon-button" aria-label="Cancelar">×</button></div>
      <p id="libraryDangerMessage" class="muted small-text"></p>
      <label>Confirmación<input id="libraryDangerConfirm" name="confirmacion" autocomplete="off" required></label>
      <label>Contraseña actual<input id="libraryDangerPassword" type="password" name="password" autocomplete="current-password" required></label>
      <div class="row"><button id="libraryDangerSubmit" type="submit" class="button danger-outline">Confirmar operación</button><button id="libraryDangerCancel2" type="button" class="button outline">Cancelar</button></div>
    </form>
  </dialog>
  <dialog id="loansPanel" class="app-primary-page modal loans-panel" aria-labelledby="loansPanelTitle">
    <div class="modal-inner">
      <div class="modal-head"><div><p class="eyebrow">BIBLIOTECAS</p><h2 id="loansPanelTitle">Mis préstamos</h2></div><button type="button" id="loansBack" class="icon-button" aria-label="Volver a mi cuenta">←</button></div>
      <p class="muted small-text loan-panel-intro">Préstamos de los ejemplares que gestionas en tus bibliotecas. Puedes registrar devoluciones desde aquí.</p>
      <div class="loans-summary" aria-label="Resumen de préstamos">
        <div><strong id="loansActiveCount">—</strong><span>Activos</span></div>
        <div><strong id="loansOverdueCount">—</strong><span>Vencidos</span></div>
        <div><strong id="loansHistoryCount">—</strong><span>Devueltos</span></div>
      </div>
      <div class="loans-filter" role="group" aria-label="Mostrar préstamos">
        <button type="button" class="loans-tab is-active" id="loansTabActive" aria-pressed="true">En préstamo</button>
        <button type="button" class="loans-tab" id="loansTabHistory" aria-pressed="false">Historial</button>
      </div>
      <div id="loansStatus" class="muted small-text" role="status" aria-live="polite"></div>
      <div id="loansList" class="loans-list" aria-live="polite"></div>
      <div class="loans-pagination"><button type="button" id="loansPrev" class="button outline small" hidden>← Anteriores</button><span id="loansPages" class="muted small-text"></span><button type="button" id="loansNext" class="button outline small" hidden>Siguientes →</button></div>
    </div>
  </dialog>
  <dialog id="appAdminInviteDialog" class="modal compact">
    <form id="appAdminInviteForm" class="modal-inner">
      <div class="modal-head"><div><p class="eyebrow">ADMINISTRACIÓN</p><h2>Invitar a BibliotecAPP</h2></div><button type="button" class="icon-button" data-close="appAdminInviteDialog">✕</button></div>
      <p class="muted small-text">Puedes enviar la invitación por correo o generar un enlace de un solo uso para compartir por WhatsApp. Solo sirve para crear una cuenta nueva; el invitado deberá verificar su correo.</p>
      <label>Correo electrónico del invitado<input type="email" name="email" autocomplete="off" maxlength="190" required placeholder="persona@example.org"></label>
      <div class="modal-footer"><button type="button" class="button outline" data-close="appAdminInviteDialog">Cerrar</button><button type="submit" class="button dark">Enviar por correo</button></div>
      <section class="whatsapp-invite-panel" aria-label="Invitación por WhatsApp">
        <div class="whatsapp-invite-separator">O bien, compartir por WhatsApp</div>
        <p class="muted small-text">No necesitas conocer el correo del destinatario. Cada enlace caduca a los 7 días y solo permite un alta.</p>
        <button id="appAdminInviteWhatsappButton" class="button outline" type="button">Generar enlace para WhatsApp</button>
        <div id="appAdminInviteWhatsappArea" class="whatsapp-invite-result" hidden>
          <label>Enlace de registro<input id="appAdminInviteWhatsappLink" type="text" readonly aria-label="Enlace de invitación por WhatsApp"></label>
          <div class="whatsapp-invite-actions"><a id="appAdminInviteWhatsappShare" class="button dark" target="_blank" rel="noopener noreferrer" href="#">Compartir por WhatsApp</a><button id="appAdminInviteWhatsappCopy" type="button" class="button outline">Copiar enlace</button></div>
        </div>
      </section>
    </form>
  </dialog>
  <dialog id="loanDialog" class="modal compact">
    <form id="loanForm" class="modal-inner"><div class="modal-head"><div><p class="eyebrow">PRÉSTAMO</p><h2 id="loanTitle">Prestar libro</h2></div><button type="button" class="icon-button" data-close="loanDialog">✕</button></div>
      <label>Ejemplar<select id="loanCopySelect" aria-label="Seleccionar ejemplar para préstamo"></select></label>
      <p id="loanCopyStatus" class="muted small-text"></p>
      <div id="loanStartFields">
        <label>¿A quién se lo prestas? <input name="prestado_a" maxlength="180" placeholder="Nombre de la persona"></label>
        <label>Fecha prevista de devolución <input name="fecha_prevista" type="date"></label>
      </div>
      <div class="modal-footer"><button type="button" class="button outline" data-close="loanDialog">Cancelar</button><button type="submit" id="loanSubmit" class="button dark">Registrar préstamo</button></div>
    </form>
  </dialog>
  <div id="floatingCatalogSearch" class="floating-catalog-search" hidden role="search" aria-label="Búsqueda rápida">
    <div class="searchbox"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg>
      <input id="floatingCatalogInput" type="search" placeholder="Título, autor o ISBN" autocomplete="off" aria-label="Buscar conservando los filtros activos">
    </div>
  </div>
</body></html>
