<?php
/** Navbar dinámico según rol del usuario dentro de su taller. */
$isAdmin = $user && $user['rol'] === 'ADMIN';
$menu = [];
if ($isAdmin) {
    $menu = [
        'ordenes'   => 'Órdenes',
        'clientes'  => 'Clientes',
        'motos'     => 'Motos',
        'repuestos' => 'Repuestos',
        'caja'      => 'Caja',
        'usuarios'  => 'Usuarios',
        'taller'    => 'Mi taller',
    ];
} elseif ($user && $user['rol'] === 'MECANICO') {
    $menu = [
        'ordenes'      => 'Mis órdenes',
        'clientes'     => 'Clientes',
        'motos'        => 'Motos',
        'repuestos'    => 'Repuestos',
        'usuarios.ver' => 'Mi ficha',
    ];
}
$reportes = $isAdmin ? ['reportes.historial' => 'Historial e ingresos', 'reportes.stock' => 'Stock crítico'] : [];
$badges = ['repuestos' => (int) ($pendientes ?? 0)];
?><!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Panel') ?> - <?= e($tallerNombre) ?></title>
  <link href="<?= asset('vendor/bootstrap.min.css') ?>" rel="stylesheet">
  <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark d-print-none">
  <div class="container-fluid">
    <a class="navbar-brand" href="<?= u('dashboard') ?>"><?= e($tallerNombre) ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"
            aria-controls="nav" aria-expanded="false" aria-label="Menú">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <?php foreach ($menu as $key => $label):
            $target = ($key === 'repuestos' && ($badges['repuestos'] ?? 0) > 0) ? 'repuestos.buzon' : $key;
            $active = ($key === 'usuarios.ver') ? ($route === 'usuarios.ver') : str_starts_with($route, $key);
        ?>
          <li class="nav-item">
            <a class="nav-link d-flex align-items-center gap-1 <?= $active ? 'active' : '' ?>"
               href="<?= u($target) ?>"><?= e($label) ?>
              <?php if (($badges[$key] ?? 0) > 0): ?>
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger text-white fw-bold"
                      style="min-width:1.4rem;height:1.4rem;font-size:.75rem;padding:0 .3rem"
                      aria-label="<?= (int) $badges[$key] ?> pendientes"><?= $badges[$key] > 99 ? '99+' : (int) $badges[$key] ?></span>
              <?php endif; ?>
            </a>
          </li>
        <?php endforeach; ?>
        <?php if ($reportes): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle <?= str_starts_with($route, 'reportes') ? 'active' : '' ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">Reportes</a>
            <ul class="dropdown-menu">
              <?php foreach ($reportes as $key => $label): ?>
                <li><a class="dropdown-item" href="<?= u($key) ?>"><?= e($label) ?></a></li>
              <?php endforeach; ?>
            </ul>
          </li>
        <?php endif; ?>
      </ul>
      <form method="post" action="<?= u('logout') ?>" class="d-flex align-items-center gap-2 m-0">
        <a href="<?= u('usuarios.ver', ['id' => $user['id']]) ?>" class="d-flex align-items-center gap-2 text-light text-decoration-none small me-1" title="Ver mi ficha">
          <?= avatar($user['nombre'], $user['foto'] ?? null, 30) ?>
          <span><?= e($user['nombre']) ?></span>
        </a>
        <span class="badge bg-secondary"><?= e($user['rol']) ?></span>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <button class="btn btn-outline-light btn-sm ms-1" type="submit">Cerrar sesión</button>
      </form>
    </div>
  </div>
</nav>
<main class="container py-4">
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show d-print-none" role="alert">
    <?= e($flash['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
  </div>
<?php endif; ?>
