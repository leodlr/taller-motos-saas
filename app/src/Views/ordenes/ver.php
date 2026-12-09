<?php
$badge = ['Recibida' => 'secondary', 'En diagnóstico' => 'info', 'En reparación' => 'warning', 'Lista para entrega' => 'primary', 'Entregada' => 'success'];
$cerrada = $orden['estado'] === 'Entregada';
$isAdmin = $user['rol'] === 'ADMIN';
$subRep = 0.0;
foreach ($detalle as $d) {
    $subRep += (int) $d['cantidad'] * (float) $d['precio_aplicado'];
}
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h4 m-0"><?= e($orden['codigo_correlativo']) ?>
    <span class="badge bg-<?= e($badge[$orden['estado']] ?? 'secondary') ?> align-middle"><?= e($orden['estado']) ?></span></h1>
  <div class="d-flex gap-2">
    <?php if ($isAdmin && !$cerrada): ?><a class="btn btn-outline-secondary" href="<?= u('ordenes.form', ['id' => (int) $orden['id_orden']]) ?>">Editar datos</a><?php endif; ?>
    <a class="btn btn-secondary" href="<?= u('ordenes') ?>">Volver</a>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card h-100"><div class="card-body">
      <h2 class="h6 text-uppercase text-muted">Datos de la orden</h2>
      <div class="d-flex gap-3">
        <?php if (foto_url($orden['moto_foto'] ?? null)): ?>
          <div><?= foto_thumb($orden['moto_foto'], 'Foto de la moto ' . $orden['placa'], 96) ?></div>
        <?php endif; ?>
        <dl class="row mb-0 flex-grow-1">
          <dt class="col-sm-4">Moto</dt><dd class="col-sm-8"><?= e($orden['placa']) ?> - <?= e($orden['marca']) ?> <?= e($orden['modelo']) ?></dd>
          <dt class="col-sm-4">Cliente</dt><dd class="col-sm-8"><?= e($orden['cliente']) ?> (<?= e($orden['ci']) ?>)</dd>
          <dt class="col-sm-4">Mecánico</dt><dd class="col-sm-8"><?= e($orden['mecanico']) ?></dd>
          <dt class="col-sm-4">Ingreso</dt><dd class="col-sm-8"><?= e(fecha_hora($orden['fecha_ingreso'])) ?></dd>
          <dt class="col-sm-4">Entrega</dt><dd class="col-sm-8"><?= e(fecha_hora($orden['fecha_entrega'] ?? null)) ?></dd>
          <dt class="col-sm-4">Falla</dt><dd class="col-sm-8"><?= nl2br(e($orden['falla_reportada'])) ?></dd>
        </dl>
      </div>
    </div></div>
  </div>

  <div class="col-lg-6">
    <?php if ($cerrada): ?>
      <div class="card h-100"><div class="card-body">
        <h2 class="h6 text-uppercase text-muted">Diagnóstico técnico</h2>
        <p class="mb-2"><?= nl2br(e($orden['diagnostico'] ?? '')) ?></p>
        <div class="alert alert-success mb-0">Orden entregada: ya no admite cambios de estado.</div>
      </div></div>
    <?php else: ?>
    <form method="post" action="<?= u('ordenes.update') ?>" id="form-estado" class="card h-100" novalidate>
      <div class="card-body">
        <h2 class="h6 text-uppercase text-muted">Estado y diagnóstico</h2>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="id" value="<?= (int) $orden['id_orden'] ?>">
        <div class="mb-3">
          <label class="form-label" for="estado">Estado</label>
          <select class="form-select" id="estado" name="estado" required>
            <?php foreach (Orden::ESTADOS as $s): if ($s === 'Entregada') { continue; } ?>
              <option value="<?= e($s) ?>" <?= $orden['estado'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">La entrega la confirma únicamente el administrador al cobrar.</div>
        </div>
        <div class="mb-3">
          <label class="form-label" for="diagnostico">Diagnóstico técnico</label>
          <textarea class="form-control" id="diagnostico" name="diagnostico" rows="4" maxlength="2000"><?= e($orden['diagnostico'] ?? '') ?></textarea>
        </div>
        <button class="btn btn-brand" type="submit">Guardar estado</button>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>

<div class="card mt-3"><div class="card-body">
  <h2 class="h6 text-uppercase text-muted">Repuestos utilizados</h2>
  <div class="table-responsive">
  <table class="table table-sm align-middle">
    <thead><tr><th>Código</th><th>Repuesto</th><th class="text-end">Cant.</th><th class="text-end">Precio aplicado</th><th class="text-end">Subtotal</th></tr></thead>
    <tbody>
    <?php foreach ($detalle as $d): ?>
      <tr>
        <td><?= e($d['codigo']) ?></td><td><?= e($d['nombre']) ?></td>
        <td class="text-end"><?= (int) $d['cantidad'] ?></td>
        <td class="text-end"><?= e(money($d['precio_aplicado'])) ?></td>
        <td class="text-end"><?= e(money((int) $d['cantidad'] * (float) $d['precio_aplicado'])) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$detalle): ?><tr><td colspan="5" class="text-center text-muted">Sin repuestos registrados.</td></tr><?php endif; ?>
    </tbody>
    <tfoot>
      <tr><td colspan="4" class="text-end">Repuestos</td><td class="text-end"><?= e(money($subRep)) ?></td></tr>
      <tr><td colspan="4" class="text-end">Mano de obra</td><td class="text-end"><?= e(money($orden['costo_mano_obra'])) ?></td></tr>
      <tr class="fw-bold"><td colspan="4" class="text-end">TOTAL (Bs)</td><td class="text-end"><?= e(money($orden['total'])) ?></td></tr>
    </tfoot>
  </table>
  </div>

  <?php if ($cerrada): ?>
    <div class="alert alert-secondary mb-0">La orden está entregada: no admite más repuestos.</div>
  <?php else: ?>
  <form method="post" action="<?= u('ordenes.addrep') ?>" class="needs-validation row g-2 align-items-end" novalidate>
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <input type="hidden" name="id" value="<?= (int) $orden['id_orden'] ?>">
    <div class="col-md-6">
      <label class="form-label" for="id_repuesto">Agregar repuesto</label>
      <select class="form-select" id="id_repuesto" name="id_repuesto" required>
        <option value="">-- Seleccione --</option>
        <?php foreach ($repuestos as $r): ?>
          <option value="<?= (int) $r['id_repuesto'] ?>" data-stock="<?= (int) $r['stock_actual'] ?>">
            <?= e($r['codigo']) ?> - <?= e($r['nombre']) ?> (stock: <?= (int) $r['stock_actual'] ?>)
          </option>
        <?php endforeach; ?>
      </select>
      <div class="invalid-feedback">Seleccione un repuesto.</div>
    </div>
    <div class="col-md-3">
      <label class="form-label" for="cantidad">Cantidad</label>
      <input type="number" class="form-control" id="cantidad" name="cantidad" min="1" step="1" value="1" required>
      <div class="invalid-feedback">Cantidad entre 1 y el stock disponible.</div>
    </div>
    <div class="col-md-3"><button class="btn btn-success w-100" type="submit">Agregar</button></div>
  </form>
  <?php if (!$isAdmin): ?>
    <p class="small text-muted mt-2 mb-0">¿Falta un repuesto? <a href="<?= u('repuestos.solicitar') ?>">Solicítelo al administrador</a>.</p>
  <?php endif; ?>
  <?php endif; ?>
</div></div>

<?php if ($isAdmin): ?>
<div class="card mt-3 border-success"><div class="card-body">
  <h2 class="h6 text-uppercase text-muted">Entrega y cobro</h2>
  <?php if ($cobro): ?>
    <p class="mb-1"><strong>Recibo <?= e($cobro['codigo_recibo']) ?></strong> · Bs <?= e(money($cobro['monto'])) ?>
      · <span class="badge bg-<?= $cobro['metodo'] === 'QR' ? 'primary' : 'secondary' ?>"><?= e($cobro['metodo']) ?></span></p>
    <p class="small text-muted mb-2">Cobrado el <?= e(fecha_hora($cobro['fecha_cobro'])) ?> · Confirmó: <?= e($cobro['admin']) ?>
      <?php if ($cobro['referencia']): ?> · Ref. <?= e($cobro['referencia']) ?><?php endif; ?></p>
    <a class="btn btn-success" href="<?= u('ordenes.recibo', ['id' => (int) $orden['id_orden']]) ?>">Ver / imprimir recibo</a>
  <?php elseif ($cerrada): ?>
    <div class="alert alert-secondary mb-0">Esta orden fue entregada sin cobro registrado: no tiene recibo.</div>
  <?php elseif ($orden['estado'] === 'Lista para entrega'): ?>
    <form method="post" action="<?= u('ordenes.cobrar') ?>" class="needs-validation" novalidate
          data-cobro-form data-monto="<?= e(money($orden['total'])) ?>">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="id" value="<?= (int) $orden['id_orden'] ?>">
      <p class="fs-5 mb-2">Total a cobrar: <strong>Bs <?= e(money($orden['total'])) ?></strong></p>
      <div class="mb-2">
        <div class="form-check form-check-inline">
          <input class="form-check-input" type="radio" name="metodo" id="m-efectivo" value="EFECTIVO" checked>
          <label class="form-check-label" for="m-efectivo">Efectivo</label>
        </div>
        <div class="form-check form-check-inline">
          <input class="form-check-input" type="radio" name="metodo" id="m-qr" value="QR">
          <label class="form-check-label" for="m-qr">QR</label>
        </div>
      </div>
      <div class="mb-2 d-none" data-ref-group>
        <label class="form-label" for="referencia">N.º de transacción / comprobante (opcional)</label>
        <input class="form-control" id="referencia" name="referencia" maxlength="100">
      </div>
      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" id="confirmo" name="confirmo" value="1" required>
        <label class="form-check-label" for="confirmo" data-confirm-label>Confirmo que recibí el pago.</label>
        <div class="invalid-feedback">Debe confirmar el cobro para entregar la moto.</div>
      </div>
      <button class="btn btn-success" type="submit">Confirmar cobro y entregar moto</button>
    </form>
  <?php else: ?>
    <div class="alert alert-light border mb-0">Para entregar y cobrar, la orden debe estar en estado <strong>Lista para entrega</strong> (con diagnóstico y mano de obra o repuestos).</div>
  <?php endif; ?>
</div></div>
<?php endif; ?>

<script>
  // Cantidad máxima = stock del repuesto elegido
  (function () {
    var sel = document.getElementById('id_repuesto');
    var qty = document.getElementById('cantidad');
    if (!sel) { return; }
    sel.addEventListener('change', function () {
      var opt = sel.options[sel.selectedIndex];
      if (opt && opt.dataset.stock) { qty.max = opt.dataset.stock; } else { qty.removeAttribute('max'); }
    });
  })();
</script>
