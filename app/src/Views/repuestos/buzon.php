<?php require __DIR__ . '/_tabs.php'; $badge = ['Pendiente' => 'warning text-dark', 'Atendida' => 'success', 'Rechazada' => 'secondary']; ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 m-0">Buzón de solicitudes de repuestos</h1>
  <form method="get" action="<?= u() ?>" class="d-flex gap-2">
    <input type="hidden" name="r" value="repuestos.buzon">
    <select name="estado" class="form-select" aria-label="Estado" onchange="this.form.submit()">
      <?php foreach (['Pendiente' => 'Pendientes', 'Atendida' => 'Atendidas', 'Rechazada' => 'Rechazadas', '' => 'Todas'] as $v => $l): ?>
        <option value="<?= e($v) ?>" <?= $estado === $v ? 'selected' : '' ?>><?= e($l) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
</div>
<?php if (!$items): ?>
  <div class="alert alert-light border">No hay solicitudes en esta vista.</div>
<?php endif; ?>
<div class="row g-3">
<?php foreach ($items as $it): ?>
  <div class="col-lg-6">
    <div class="card h-100 <?= $it['estado'] === 'Pendiente' ? 'border-warning' : '' ?>">
      <div class="card-body">
        <div class="d-flex justify-content-between">
          <h2 class="h6 mb-1"><?= e($it['descripcion']) ?> <span class="text-muted">× <?= (int) $it['cantidad'] ?></span></h2>
          <span class="badge bg-<?= e($badge[$it['estado']]) ?> align-self-start"><?= e($it['estado']) ?></span>
        </div>
        <p class="small text-muted mb-2">
          <?= e($it['mecanico']) ?> · <?= e(fecha_hora($it['fecha_solicitud'])) ?>
          <?php if ($it['orden']): ?> · Orden <?= e($it['orden']) ?><?php endif; ?>
          <?php if ($it['id_repuesto'] !== null): ?> · Stock actual: <strong><?= (int) $it['rep_stock'] ?></strong><?php else: ?> · <em>No está en el catálogo</em><?php endif; ?>
        </p>
        <?php if ($it['nota']): ?><p class="mb-2"><?= nl2br(e($it['nota'])) ?></p><?php endif; ?>
        <?php if ($it['estado'] === 'Pendiente'): ?>
          <form method="post" action="<?= u('repuestos.solicitud.resolver') ?>" class="row g-2">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="id" value="<?= (int) $it['id_solicitud'] ?>">
            <div class="col-12"><input class="form-control form-control-sm" name="respuesta" maxlength="255" placeholder="Respuesta para el mecánico (opcional)"></div>
            <div class="col-12 d-flex gap-2">
              <button class="btn btn-sm btn-success" name="accion" value="atender">Marcar como atendida</button>
              <button class="btn btn-sm btn-outline-danger" name="accion" value="rechazar">Rechazar</button>
            </div>
          </form>
        <?php elseif ($it['respuesta']): ?>
          <p class="small mb-0"><strong>Respuesta:</strong> <?= e($it['respuesta']) ?></p>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>
