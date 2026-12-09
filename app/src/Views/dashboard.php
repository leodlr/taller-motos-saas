<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
  <div>
    <h1 class="h4 mb-0"><?= e($tallerNombre) ?></h1>
    <div class="text-muted small">Bienvenido, <?= e($user['nombre']) ?> · Rol: <?= e($user['rol']) ?></div>
  </div>
  <?php if ($user['rol'] === 'ADMIN'): ?>
    <div class="d-flex gap-2">
      <a class="btn btn-brand" href="<?= u('ordenes.form') ?>">Nueva orden</a>
      <a class="btn btn-outline-secondary" href="<?= u('taller') ?>">Configurar mi taller</a>
    </div>
  <?php endif; ?>
</div>

<?php if ($user['rol'] === 'ADMIN'): ?>
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3">
    <a class="card kpi h-100" href="<?= u('ordenes') ?>">
      <div class="kpi-bar bg-primary"></div>
      <div class="card-body"><div class="small text-muted">Órdenes abiertas</div><div class="kpi-value"><?= (int) $stats['abiertas'] ?></div></div>
    </a>
  </div>
  <div class="col-6 col-lg-3">
    <a class="card kpi h-100" href="<?= u('ordenes', ['estado' => 'Lista para entrega']) ?>">
      <div class="kpi-bar bg-info"></div>
      <div class="card-body"><div class="small text-muted">Listas para entregar</div><div class="kpi-value"><?= (int) $stats['listas'] ?></div></div>
    </a>
  </div>
  <div class="col-6 col-lg-3">
    <a class="card kpi h-100" href="<?= u('reportes.stock') ?>">
      <div class="kpi-bar bg-danger"></div>
      <div class="card-body"><div class="small text-muted">Stock crítico</div><div class="kpi-value text-danger"><?= (int) $stats['criticos'] ?></div></div>
    </a>
  </div>
  <div class="col-6 col-lg-3">
    <a class="card kpi h-100" href="<?= u('caja') ?>">
      <div class="kpi-bar bg-success"></div>
      <div class="card-body"><div class="small text-muted">Ingresos de hoy</div><div class="kpi-value fs-4 pt-1 text-success">Bs <?= e(money($stats['ingresos_hoy'])) ?></div></div>
    </a>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6 text-uppercase text-muted">Buzón de repuestos</h2>
      <p class="mb-2">Solicitudes pendientes de tus mecánicos: <strong><?= (int) $stats['solicitudes'] ?></strong></p>
      <a class="btn btn-sm btn-outline-primary" href="<?= u('repuestos.buzon') ?>">Ir al buzón</a>
    </div></div>
  </div>
  <div class="col-md-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6 text-uppercase text-muted">Enlace de acceso de tu taller</h2>
      <div class="input-group input-group-sm">
        <input class="form-control slug-preview" id="dash-link" readonly value="<?= e(link_taller($tallerSlug)) ?>">
        <button class="btn btn-outline-secondary" type="button" data-copy="dash-link">Copiar</button>
      </div>
      <div class="form-text">Comparte este enlace con tus mecánicos para que inicien sesión en <strong><?= e($tallerNombre) ?></strong>.</div>
    </div></div>
  </div>
</div>
<?php else: ?>
<div class="row g-3 mb-4">
  <div class="col-sm-4">
    <a class="card kpi h-100" href="<?= u('ordenes') ?>">
      <div class="kpi-bar bg-primary"></div>
      <div class="card-body"><div class="small text-muted">Mis órdenes activas</div><div class="kpi-value"><?= (int) $stats['activas'] ?></div></div>
    </a>
  </div>
  <div class="col-sm-4">
    <a class="card kpi h-100" href="<?= u('ordenes', ['estado' => 'Lista para entrega']) ?>">
      <div class="kpi-bar bg-info"></div>
      <div class="card-body"><div class="small text-muted">Listas para entrega</div><div class="kpi-value"><?= (int) $stats['listas'] ?></div></div>
    </a>
  </div>
  <div class="col-sm-4">
    <a class="card kpi h-100" href="<?= u('ordenes') ?>">
      <div class="kpi-bar bg-secondary"></div>
      <div class="card-body"><div class="small text-muted">Total asignadas</div><div class="kpi-value"><?= (int) $stats['total'] ?></div></div>
    </a>
  </div>
</div>
<div class="d-flex flex-wrap gap-2">
  <a class="btn btn-brand" href="<?= u('ordenes') ?>">Ver mis órdenes</a>
  <a class="btn btn-outline-dark" href="<?= u('repuestos.solicitar') ?>">Solicitar repuesto</a>
  <a class="btn btn-outline-secondary" href="<?= u('usuarios.ver') ?>">Ver mi ficha</a>
</div>
<?php endif; ?>
