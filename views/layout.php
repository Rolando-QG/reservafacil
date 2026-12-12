<?php
/**
 * Layout maestro de ReservaFácil.
 * Variables esperadas: $titulo, $contenido (salida de la vista hija).
 */
$usuario = Auth::user();
$flashes = pull_flashes();

$rutaActual = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$rutaActual = substr($rutaActual, strlen(BASE_PATH));
$rutaActual = preg_replace('#^/?index\.php(?=/|$)#', '', $rutaActual) ?? $rutaActual;
$esAdmin    = str_starts_with($rutaActual, '/admin');
$esAuth     = in_array($rutaActual, ['/login', '/registro'], true);
$esPortal   = !$esAdmin && !$esAuth;

$negocioSesion = Auth::negocio();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo ?? APP_NAME) ?> · <?= e(APP_NAME) ?></title>
<meta name="description" content="<?= e(APP_TAGLINE) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><rect width='100' height='100' rx='24' fill='%231D4ED8'/><text x='50' y='68' font-size='52' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>R</text></svg>">
</head>
<body class="<?= $esAdmin ? 'body-admin' : ($esAuth ? 'body-auth' : 'body-portal') ?>">

<?php if ($esAdmin): ?>
<div class="topbar">
    <a class="brand" href="<?= url('admin') ?>">
        <span class="brand-mark">R</span>
        <span class="brand-name">ReservaFácil</span>
    </a>
    <span class="topbar-sep">|</span>
    <span class="topbar-negocio"><?= e($negocioSesion['nombre'] ?? '') ?></span>
    <div class="topbar-user">
        <span class="avatar"><?= e(mb_strtoupper(mb_substr((string)($usuario['nombre'] ?? 'U'), 0, 1))) ?></span>
        <span class="topbar-nombre"><?= e($usuario['nombre'] ?? '') ?></span>
        <a class="btn btn-ghost btn-sm" href="<?= url('logout') ?>">Cerrar sesión</a>
    </div>
</div>
<div class="admin-shell">
    <aside class="sidebar">
        <nav class="side-nav">
            <a class="side-item <?= $rutaActual === '/admin' ? 'is-active' : '' ?>" href="<?= url('admin') ?>">Dashboard</a>
            <a class="side-item <?= str_starts_with($rutaActual, '/admin/servicios') ? 'is-active' : '' ?>" href="<?= url('admin/servicios') ?>">Servicios</a>
            <a class="side-item <?= str_starts_with($rutaActual, '/admin/disponibilidad') ? 'is-active' : '' ?>" href="<?= url('admin/disponibilidad') ?>">Disponibilidad</a>
            <a class="side-item <?= str_starts_with($rutaActual, '/admin/citas') ? 'is-active' : '' ?>" href="<?= url('admin/citas') ?>">Citas</a>
            <a class="side-item <?= str_starts_with($rutaActual, '/admin/reportes') ? 'is-active' : '' ?>" href="<?= url('admin/reportes') ?>">Reportes</a>
            <a class="side-item <?= str_starts_with($rutaActual, '/admin/usuarios') ? 'is-active' : '' ?>" href="<?= url('admin/usuarios') ?>">Usuarios</a>
            <a class="side-item <?= str_starts_with($rutaActual, '/admin/configuracion') ? 'is-active' : '' ?>" href="<?= url('admin/configuracion') ?>">Configuración</a>
        </nav>
        <div class="side-footer">
            <a class="side-link" href="<?= url('logout') ?>">Cambiar de usuario</a>
            <a class="side-link" target="_blank" rel="noopener" href="<?= url('negocio/' . e($negocioSesion['slug'] ?? '')) ?>">Ver portal del cliente ↗</a>
        </div>
    </aside>
    <main class="admin-main">
        <?= View::obtenerFlashes($flashes) ?>
        <?= $contenido ?>
    </main>
</div>

<?php elseif ($esAuth): ?>
<div class="auth-wrap">
    <?= View::obtenerFlashes($flashes) ?>
    <?= $contenido ?>
</div>

<?php else: ?>
<header class="portal-top">
    <div class="portal-top-inner">
        <div>
            <div class="portal-marca"><?= e((string)View::get('negocioPortal', $titulo ?? APP_NAME)) ?></div>
            <div class="portal-sub"><?= e((string)View::get('negocioInfo', '')) ?></div>
        </div>
        <nav class="portal-acciones">
            <a class="portal-acc" href="<?= url('login') ?>">Iniciar sesión</a>
            <a class="portal-cta" href="<?= url('registro') ?>">¿Tienes un negocio? Regístrate</a>
        </nav>
    </div>
</header>
<main class="portal-main">
    <?= View::obtenerFlashes($flashes) ?>
    <?= $contenido ?>
</main>
<footer class="portal-foot">
    <span><?= e(APP_NAME) ?> · <?= e(APP_TAGLINE) ?></span>
    <span>Proyecto académico · Universidad Continental · Ciclo V</span>
</footer>
<?php endif; ?>

<script>window.BASE_PATH = <?= json_encode(BASE_PATH, JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
