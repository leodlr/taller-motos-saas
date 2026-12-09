<div class="row justify-content-center py-4">
  <div class="col-sm-8 col-md-5 col-lg-4">
    <div class="card">
      <div class="card-body p-4">
        <div class="text-center mb-3">
          <div class="small text-muted text-uppercase">Acceso al taller</div>
          <h1 class="h4 mb-0"><?= e($taller['nombre']) ?></h1>
          <div class="small text-muted"><code><?= e($taller['slug']) ?></code></div>
        </div>
        <?php if ($error): ?>
          <div class="alert alert-danger py-2"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= u('login', ['t' => $taller['slug']]) ?>" novalidate class="needs-validation">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <div class="mb-3">
            <label for="username" class="form-label">Usuario</label>
            <input type="text" class="form-control" id="username" name="username" maxlength="50" required autofocus
                   value="<?= e((string) ($_POST['username'] ?? '')) ?>">
            <div class="invalid-feedback">Ingrese su usuario.</div>
          </div>
          <div class="mb-3">
            <label for="password" class="form-label">Contraseña</label>
            <input type="password" class="form-control" id="password" name="password" maxlength="72" required>
            <div class="invalid-feedback">Ingrese su contraseña.</div>
          </div>
          <button class="btn btn-brand w-100" type="submit">Ingresar</button>
        </form>
        <div class="text-center mt-3 small">
          <a href="<?= u('home') ?>">Volver al portal principal</a>
        </div>
      </div>
    </div>
  </div>
</div>
