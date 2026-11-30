<?php
declare(strict_types=1);

/** Íconos SVG en línea (estilo trazo, sin dependencias externas). */
function icon(string $nombre): string
{
    $paths = [
        'home' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
        'badge' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/><path d="m16 8 1.5 1.5L20 7"/>',
        'clipboard' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6M9 16h4"/>',
        'tag' => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.2"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'trash' => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6M10 11v6M14 11v6"/>',
        'eye' => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'power' => '<path d="M12 2v10"/><path d="M18.4 6.6a9 9 0 1 1-12.8 0"/>',
        'download' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
        'shield' => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21v-1a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v1"/>',
    ];
    return '<svg class="icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">' . ($paths[$nombre] ?? '') . '</svg>';
}

function html_head(string $titulo, string $bodyClass): void
{
    $app = (string) Config::get('app_name', 'ServiTech');
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · <?= e($app) ?></title>
<meta name="base-url" content="<?= e(base_url()) ?>">
<meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23155eef'/%3E%3Cpath d='M9 17l5 5 9-12' stroke='white' stroke-width='3' fill='none' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E">
<link rel="stylesheet" href="<?= e(url('assets/css/styles.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<?php
}

function nav_items(array $u): array
{
    return match ($u['rol']) {
        Auth::ADMIN => [
            ['dashboard', 'dashboard.php', 'Panel principal', 'home'],
            ['clientes', 'clientes.php', 'Clientes', 'users'],
            ['empleados', 'empleados.php', 'Empleados', 'badge'],
            ['solicitudes', 'solicitudes.php', 'Solicitudes', 'clipboard'],
            ['servicios', 'servicios.php', 'Servicios', 'tag'],
            ['reportes', 'reportes.php', 'Reportes', 'chart'],
        ],
        Auth::EMPLEADO => [
            ['dashboard', 'dashboard.php', 'Mi panel', 'home'],
            ['solicitudes', 'solicitudes.php', 'Mis solicitudes', 'clipboard'],
            ['clientes', 'clientes.php', 'Clientes', 'users'],
            ['perfil', 'empleado_ver.php?id=' . (int) $u['empleado_id'], 'Mi perfil', 'user'],
        ],
        default => [
            ['dashboard', 'dashboard.php', 'Inicio', 'home'],
            ['solicitudes', 'solicitudes.php', 'Mis solicitudes', 'clipboard'],
            ['nueva', 'solicitud_form.php', 'Nueva solicitud', 'plus'],
        ],
    };
}

/**
 * Abre una página privada (con menú lateral).
 * @param array{subtitle?:string,actions?:string} $op
 */
function page_start(string $titulo, string $activo = '', array $op = []): void
{
    $u = Auth::user();
    html_head($titulo, 'app-body');
    $app = (string) Config::get('app_name', 'ServiTech');
    ?>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<div class="app">
  <aside class="sidebar" id="sidebar" aria-label="Navegación principal">
    <a class="brand" href="<?= e(url('dashboard.php')) ?>"><span class="brand-mark"><?= icon('shield') ?></span><span><?= e($app) ?></span></a>
    <nav>
      <ul class="nav-list">
        <?php foreach (nav_items($u) as [$key, $href, $label, $ico]): ?>
          <li><a href="<?= e(url($href)) ?>" class="nav-link<?= $key === $activo ? ' is-active' : '' ?>"<?= $key === $activo ? ' aria-current="page"' : '' ?>><?= icon($ico) ?><span><?= e($label) ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    </nav>
    <div class="sidebar-foot">
      <div class="user-chip">
        <span class="avatar" aria-hidden="true"><?= e(iniciales($u['nombre'])) ?></span>
        <span class="user-meta"><strong><?= e($u['nombre']) ?></strong><small><?= e(rol_etiqueta($u['rol'])) ?></small></span>
      </div>
      <form method="post" action="<?= e(url('logout.php')) ?>">
        <?= Csrf::field() ?>
        <button type="submit" class="nav-link nav-logout"><?= icon('logout') ?><span>Cerrar sesión</span></button>
      </form>
    </div>
  </aside>
  <div class="scrim" id="scrim" hidden></div>
  <div class="main-col">
    <header class="topbar">
      <button type="button" class="icon-btn menu-toggle" id="menu-toggle" aria-controls="sidebar" aria-expanded="false" aria-label="Abrir menú"><?= icon('menu') ?></button>
      <span class="topbar-brand"><?= e($app) ?></span>
      <span class="topbar-user"><?= e($u['nombre']) ?></span>
    </header>
    <main id="contenido" tabindex="-1">
      <div class="page-head">
        <div>
          <h1><?= e($titulo) ?></h1>
          <?php if (!empty($op['subtitle'])): ?><p class="muted"><?= e($op['subtitle']) ?></p><?php endif; ?>
        </div>
        <?php if (!empty($op['actions'])): ?><div class="page-actions"><?= $op['actions'] ?></div><?php endif; ?>
      </div>
      <?php foreach (take_flashes() as [$tipo, $msg]): ?>
        <div class="alert alert-<?= e($tipo) ?>" role="<?= $tipo === 'error' ? 'alert' : 'status' ?>"><?= e($msg) ?></div>
      <?php endforeach; ?>
<?php
}

function page_end(array $scripts = []): void
{
    ?>
    </main>
    <footer class="app-footer">© <?= date('Y') ?> <?= e((string) Config::get('app_name')) ?> · Sistema de gestión de servicios tecnológicos</footer>
  </div>
</div>
<div class="toast-region" id="toasts" role="status" aria-live="polite"></div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php foreach ($scripts as $s): ?><script src="<?= e(url('assets/js/' . $s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}

/** Abre una página pública de autenticación (login, registro, recuperación). */
function auth_start(string $titulo, string $ancho = ''): void
{
    html_head($titulo, 'auth-body');
    $app = (string) Config::get('app_name', 'ServiTech');
    ?>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<div class="auth-shell">
  <aside class="auth-hero" aria-hidden="false">
    <div class="auth-hero-top">
      <span class="brand brand-light"><span class="brand-mark"><?= icon('shield') ?></span><span><?= e($app) ?></span></span>
      <h2>Todos tus servicios, <br>en un solo lugar.</h2>
      <p>Registra clientes, asigna técnicos y da seguimiento a cada solicitud desde una plataforma centralizada.</p>
    </div>
    <ul class="auth-points">
      <li><?= icon('clipboard') ?> Seguimiento de solicitudes en tiempo real</li>
      <li><?= icon('users') ?> Clientes y empleados organizados</li>
      <li><?= icon('chart') ?> Reportes y estadísticas al instante</li>
    </ul>
    <div class="auth-secure"><?= icon('shield') ?><span><strong>Plataforma protegida</strong><small>Contraseñas cifradas y acceso por roles</small></span></div>
  </aside>
  <main class="auth-panel" id="contenido" tabindex="-1">
    <div class="auth-card <?= e($ancho) ?>">
      <?php foreach (take_flashes() as [$tipo, $msg]): ?>
        <div class="alert alert-<?= e($tipo) ?>" role="<?= $tipo === 'error' ? 'alert' : 'status' ?>"><?= e($msg) ?></div>
      <?php endforeach; ?>
<?php
}

function auth_end(array $scripts = []): void
{
    ?>
    </div>
    <p class="auth-foot">© <?= date('Y') ?> <?= e((string) Config::get('app_name')) ?></p>
  </main>
</div>
<div class="toast-region" id="toasts" role="status" aria-live="polite"></div>
<script src="<?= e(url('assets/js/app.js')) ?>"></script>
<?php foreach ($scripts as $s): ?><script src="<?= e(url('assets/js/' . $s)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
<?php
}
