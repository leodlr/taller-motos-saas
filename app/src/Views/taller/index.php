<h1 class="h4 mb-3">Mi taller</h1>
<div class="row g-4">
  <div class="col-lg-6">
    <form method="post" action="<?= u('taller.save') ?>" class="needs-validation card card-body" novalidate>
      <h2 class="h6 text-uppercase text-muted">Identidad del taller</h2>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <div class="mb-3">
        <label class="form-label" for="nombre">Nombre comercial del taller</label>
        <input class="form-control <?= isset($errors['nombre']) ? 'is-invalid' : '' ?>" id="nombre" name="nombre"
               required minlength="3" maxlength="100" value="<?= e($taller['nombre']) ?>">
        <div class="form-text">Este nombre aparece en la barra superior, el login y todos los recibos impresos.</div>
        <div class="invalid-feedback"><?= e($errors['nombre'] ?? 'Ingrese un nombre (3 a 100 caracteres).') ?></div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="enlace-taller">Enlace de acceso del taller</label>
        <div class="input-group">
          <input class="form-control slug-preview" id="enlace-taller" readonly value="<?= e($enlace) ?>">
          <button class="btn btn-outline-secondary" type="button" data-copy="enlace-taller">Copiar</button>
        </div>
        <div class="form-text">Identificador: <code><?= e($taller['slug']) ?></code> · Creado el <?= e(fecha_hora($taller['fecha_registro'])) ?></div>
      </div>
      <button class="btn btn-brand" type="submit">Guardar nombre</button>
    </form>
  </div>

  <div class="col-lg-6">
    <div class="card card-body h-100">
      <h2 class="h6 text-uppercase text-muted mb-3">Resumen de tu espacio</h2>
      <div class="row g-3 text-center">
        <div class="col-6"><div class="p-3 bg-light rounded"><div class="fs-4 fw-bold"><?= (int) $stats['usuarios'] ?></div><div class="small text-muted">Personal</div></div></div>
        <div class="col-6"><div class="p-3 bg-light rounded"><div class="fs-4 fw-bold"><?= (int) $stats['clientes'] ?></div><div class="small text-muted">Clientes</div></div></div>
        <div class="col-6"><div class="p-3 bg-light rounded"><div class="fs-4 fw-bold"><?= (int) $stats['motos'] ?></div><div class="small text-muted">Motocicletas</div></div></div>
        <div class="col-6"><div class="p-3 bg-light rounded"><div class="fs-4 fw-bold"><?= (int) $stats['ordenes'] ?></div><div class="small text-muted">Órdenes</div></div></div>
      </div>
    </div>
  </div>
</div>
