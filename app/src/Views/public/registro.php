<div class="row justify-content-center">
  <div class="col-lg-7">
    <h1 class="h4 mb-1">Crear mi taller</h1>
    <p class="text-muted mb-3">Se creará su espacio propio con su usuario Administrador predeterminado, listo para empezar desde cero.</p>
    <form method="post" action="<?= u('registro.save') ?>" class="needs-validation card card-body" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

      <h2 class="h6 text-uppercase text-muted">1. Datos de su taller</h2>
      <div class="mb-3">
        <label class="form-label" for="nombre_taller">Nombre del taller</label>
        <input class="form-control <?= isset($errors['nombre_taller']) ? 'is-invalid' : '' ?>" id="nombre_taller" name="nombre_taller"
               required minlength="3" maxlength="100" placeholder="Ej.: Motos Rojas Tarija" value="<?= e($item['nombre_taller']) ?>" autofocus>
        <div class="invalid-feedback"><?= e($errors['nombre_taller'] ?? 'Ingrese el nombre de su taller (3 a 100 caracteres).') ?></div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="slug">Identificador único del enlace</label>
        <input class="form-control <?= isset($errors['slug']) ? 'is-invalid' : '' ?>" id="slug" name="slug"
               required pattern="[a-z0-9]+(-[a-z0-9]+)*" minlength="3" maxlength="40" value="<?= e($item['slug']) ?>">
        <div class="form-text">Su enlace privado será: <span class="slug-preview text-dark" id="slug-preview" data-base="<?= e(link_taller('')) ?>"></span></div>
        <div class="invalid-feedback"><?= e($errors['slug'] ?? 'Use solo minúsculas, números y guiones (3 a 40 caracteres).') ?></div>
      </div>

      <hr>
      <h2 class="h6 text-uppercase text-muted">2. Cuenta de Administrador inicial</h2>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label" for="admin_nombre">Su nombre completo</label>
          <input class="form-control <?= isset($errors['admin_nombre']) ? 'is-invalid' : '' ?>" id="admin_nombre" name="admin_nombre"
                 required minlength="3" maxlength="100" value="<?= e($item['admin_nombre']) ?>">
          <div class="invalid-feedback"><?= e($errors['admin_nombre'] ?? 'Ingrese su nombre (3 a 100 caracteres).') ?></div>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label" for="admin_username">Usuario (login)</label>
          <input class="form-control <?= isset($errors['admin_username']) ? 'is-invalid' : '' ?>" id="admin_username" name="admin_username"
                 required pattern="[A-Za-z0-9._\-]{3,50}" maxlength="50" value="<?= e($item['admin_username']) ?>">
          <div class="invalid-feedback"><?= e($errors['admin_username'] ?? 'Usuario inválido (3 a 50 caracteres).') ?></div>
        </div>
      </div>
      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label" for="password">Contraseña</label>
          <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" id="password" name="password"
                 required minlength="8" maxlength="72" autocomplete="new-password">
          <div class="invalid-feedback"><?= e($errors['password'] ?? 'Mínimo 8 caracteres.') ?></div>
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label" for="password2">Confirmar contraseña</label>
          <input type="password" class="form-control <?= isset($errors['password2']) ? 'is-invalid' : '' ?>" id="password2" name="password2"
                 required minlength="8" maxlength="72" autocomplete="new-password">
          <div class="invalid-feedback"><?= e($errors['password2'] ?? 'Las contraseñas deben coincidir.') ?></div>
        </div>
      </div>

      <div class="d-flex gap-2">
        <button class="btn btn-brand" type="submit">Crear taller y entrar</button>
        <a class="btn btn-secondary" href="<?= u('home') ?>">Cancelar</a>
      </div>
    </form>
  </div>
</div>
