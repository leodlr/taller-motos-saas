<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Inicio') ?> - <?= e(PLATAFORMA_NOMBRE) ?></title>
  <link href="<?= asset('vendor/bootstrap.min.css') ?>" rel="stylesheet">
  <link href="<?= asset('css/app.css') ?>" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container">
    <a class="navbar-brand" href="<?= u('home') ?>"><?= e(PLATAFORMA_NOMBRE) ?></a>
    <div class="d-flex gap-2">
      <a class="btn btn-outline-light btn-sm" href="<?= u('home') ?>">Inicio</a>
      <a class="btn btn-brand btn-sm" href="<?= u('registro') ?>">Crear mi taller</a>
    </div>
  </div>
</nav>
<main class="container py-4">
<?php if (!empty($flash)): ?>
  <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show" role="alert">
    <?= e($flash['msg']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
  </div>
<?php endif; ?>
