<?php
$activo = (int) $persona['activo'] === 1;
$edadAnios = edad($persona['fecha_nacimiento'] ?? null);
$isAdmin = $user['rol'] === 'ADMIN';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 m-0">Ficha del personal</h1>
  <div class="d-flex gap-2">
    <?php if ($isAdmin): ?><a class="btn btn-primary" href="<?= u('usuarios.form', ['id' => (int) $persona['id_usuario']]) ?>">Editar datos</a><?php endif; ?>
    <a class="btn btn-secondary" href="<?= u($isAdmin ? 'usuarios' : 'dashboard') ?>">Volver</a>
  </div>
</div>

<div class="card mx-auto" style="max-width:860px">
  <div class="profile-cover"></div>
  <div class="card-body px-4 pb-4">
    <div class="d-flex flex-wrap align-items-end gap-3 mb-4">
      <div class="profile-avatar"><?= avatar($persona['nombre'], $persona['foto'], 120) ?></div>
      <div class="flex-grow-1">
        <h2 class="h4 mb-1"><?= e($persona['nombre']) ?></h2>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <span class="badge bg-<?= $persona['rol'] === 'ADMIN' ? 'dark' : 'info text-dark' ?>"><?= e($persona['rol']) ?></span>
          <span class="badge bg-<?= $activo ? 'success' : 'secondary' ?>"><?= $activo ? 'Activo' : 'Inactivo' ?></span>
          <?php if (!empty($persona['especialidad'])): ?>
            <span class="text-muted small">· <?= e($persona['especialidad']) ?></span>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($persona['rol'] === 'MECANICO' || $ordenes['total'] > 0): ?>
        <div class="text-end small">
          <div><span class="fw-bold fs-5"><?= (int) $ordenes['activas'] ?></span> órdenes activas</div>
          <div class="text-muted"><?= (int) $ordenes['total'] ?> atendidas en total</div>
        </div>
      <?php endif; ?>
    </div>

    <div class="row g-3 profile-dl">
      <div class="col-md-6">
        <dl class="mb-0">
          <dt>Usuario (login)</dt>
          <dd><code><?= e($persona['username']) ?></code></dd>
          <dt>Cédula de Identidad (CI)</dt>
          <dd><?= e($persona['ci'] ?? 'No registrado') ?></dd>
          <dt>Teléfono</dt>
          <dd><?= e($persona['telefono'] ?? 'No registrado') ?></dd>
          <dt>Correo electrónico</dt>
          <dd><?= e($persona['email'] ?? 'No registrado') ?></dd>
        </dl>
      </div>
      <div class="col-md-6">
        <dl class="mb-0">
          <dt>Dirección</dt>
          <dd><?= e($persona['direccion'] ?? 'No registrada') ?></dd>
          <dt>Fecha de nacimiento / Edad</dt>
          <dd>
            <?php if (!empty($persona['fecha_nacimiento'])): ?>
              <?= e(fecha($persona['fecha_nacimiento'])) ?>
              <?php if ($edadAnios !== null): ?><span class="text-muted">(<?= $edadAnios ?> años)</span><?php endif; ?>
            <?php else: ?>
              No registrada
            <?php endif; ?>
          </dd>
          <dt>Fecha de contratación</dt>
          <dd>
            <?php if (!empty($persona['fecha_contratacion'])): ?>
              <?= e(fecha($persona['fecha_contratacion'])) ?>
              <span class="text-muted">(<?= e(antiguedad($persona['fecha_contratacion'])) ?>)</span>
            <?php else: ?>
              No registrada
            <?php endif; ?>
          </dd>
        </dl>
      </div>
    </div>
  </div>
</div>
