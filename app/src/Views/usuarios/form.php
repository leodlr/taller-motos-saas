<h1 class="h4 mb-3"><?= e($title) ?></h1>
<form method="post" action="<?= u('usuarios.save') ?>" enctype="multipart/form-data" class="needs-validation card card-body" novalidate style="max-width:780px" autocomplete="off">
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <input type="hidden" name="id" value="<?= (int) $id ?>">

  <h2 class="h6 text-uppercase text-muted">Datos de acceso</h2>
  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label" for="nombre">Nombre completo</label>
      <input class="form-control <?= isset($errors['nombre']) ? 'is-invalid' : '' ?>" id="nombre" name="nombre" required minlength="3" maxlength="100" value="<?= e($item['nombre']) ?>">
      <div class="invalid-feedback"><?= e($errors['nombre'] ?? 'Ingrese el nombre (3 a 100 caracteres).') ?></div>
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label" for="username">Username</label>
      <input class="form-control <?= isset($errors['username']) ? 'is-invalid' : '' ?>" id="username" name="username" required pattern="[A-Za-z0-9._\-]{3,50}" maxlength="50" value="<?= e($item['username']) ?>">
      <div class="invalid-feedback"><?= e($errors['username'] ?? 'Username inválido (3 a 50: letras, números, . _ -).') ?></div>
    </div>
  </div>
  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label" for="password">Contraseña <?= $id ? '<small class="text-muted">(vacío = conservar la actual)</small>' : '' ?></label>
      <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" <?= $id ? '' : 'required' ?>>
      <div class="invalid-feedback"><?= e($errors['password'] ?? 'La contraseña debe tener entre 8 y 72 caracteres.') ?></div>
    </div>
    <div class="col-md-6 mb-3">
      <label class="form-label" for="rol">Rol</label>
      <select class="form-select <?= isset($errors['rol']) ? 'is-invalid' : '' ?>" id="rol" name="rol" required <?= $esPropio ? 'disabled' : '' ?>>
        <?php foreach (['ADMIN' => 'Administrador', 'MECANICO' => 'Mecánico'] as $v => $l): ?>
          <option value="<?= e($v) ?>" <?= $item['rol'] === $v ? 'selected' : '' ?>><?= e($l) ?></option>
        <?php endforeach; ?>
      </select>
      <div class="invalid-feedback"><?= e($errors['rol'] ?? 'Seleccione un rol.') ?></div>
    </div>
  </div>
  <div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" id="activo" name="activo" value="1" <?= (int) $item['activo'] === 1 ? 'checked' : '' ?> <?= $esPropio ? 'disabled' : '' ?>>
    <label class="form-check-label" for="activo">Cuenta activa</label>
  </div>
  <?php if ($esPropio): ?><p class="text-muted small">No puede cambiar su propio rol ni desactivar su propia cuenta.</p><?php endif; ?>

  <hr>
  <h2 class="h6 text-uppercase text-muted">Ficha del personal (opcional)</h2>
  <div class="row">
    <div class="col-md-4 mb-3">
      <label class="form-label" for="ci">CI</label>
      <input class="form-control <?= isset($errors['ci']) ? 'is-invalid' : '' ?>" id="ci" name="ci" pattern="[A-Za-z0-9\-]{5,20}" maxlength="20" value="<?= e($item['ci'] ?? '') ?>">
      <div class="invalid-feedback"><?= e($errors['ci'] ?? 'CI inválido (5 a 20 caracteres).') ?></div>
    </div>
    <div class="col-md-4 mb-3">
      <label class="form-label" for="telefono">Teléfono</label>
      <input class="form-control <?= isset($errors['telefono']) ? 'is-invalid' : '' ?>" id="telefono" name="telefono" pattern="[0-9+\-\s]{7,25}" maxlength="25" value="<?= e($item['telefono'] ?? '') ?>">
      <div class="invalid-feedback"><?= e($errors['telefono'] ?? 'Teléfono inválido.') ?></div>
    </div>
    <div class="col-md-4 mb-3">
      <label class="form-label" for="email">Correo electrónico</label>
      <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" id="email" name="email" maxlength="100" value="<?= e($item['email'] ?? '') ?>">
      <div class="invalid-feedback"><?= e($errors['email'] ?? 'Correo inválido.') ?></div>
    </div>
  </div>
  <div class="row">
    <div class="col-md-6 mb-3">
      <label class="form-label" for="especialidad">Especialidad</label>
      <input class="form-control <?= isset($errors['especialidad']) ? 'is-invalid' : '' ?>" id="especialidad" name="especialidad" maxlength="80" placeholder="Ej.: Motores y transmisión" value="<?= e($item['especialidad'] ?? '') ?>">
      <div class="invalid-feedback"><?= e($errors['especialidad'] ?? '') ?></div>
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label" for="fecha_nacimiento">Fecha de nacimiento</label>
      <input type="date" class="form-control <?= isset($errors['fecha_nacimiento']) ? 'is-invalid' : '' ?>" id="fecha_nacimiento" name="fecha_nacimiento" value="<?= e($item['fecha_nacimiento'] ?? '') ?>">
      <div class="invalid-feedback"><?= e($errors['fecha_nacimiento'] ?? 'Edad entre 16 y 90 años.') ?></div>
    </div>
    <div class="col-md-3 mb-3">
      <label class="form-label" for="fecha_contratacion">Contratación</label>
      <input type="date" class="form-control <?= isset($errors['fecha_contratacion']) ? 'is-invalid' : '' ?>" id="fecha_contratacion" name="fecha_contratacion" value="<?= e($item['fecha_contratacion'] ?? '') ?>">
      <div class="invalid-feedback"><?= e($errors['fecha_contratacion'] ?? 'Fecha inválida.') ?></div>
    </div>
  </div>
  <div class="mb-3">
    <label class="form-label" for="direccion">Dirección</label>
    <input class="form-control <?= isset($errors['direccion']) ? 'is-invalid' : '' ?>" id="direccion" name="direccion" maxlength="200" value="<?= e($item['direccion'] ?? '') ?>">
    <div class="invalid-feedback"><?= e($errors['direccion'] ?? '') ?></div>
  </div>

  <?php require __DIR__ . '/../partials/foto_field.php'; ?>

  <div class="d-flex gap-2">
    <button class="btn btn-brand" type="submit">Guardar</button>
    <a class="btn btn-secondary" href="<?= u('usuarios') ?>">Cancelar</a>
  </div>
</form>
