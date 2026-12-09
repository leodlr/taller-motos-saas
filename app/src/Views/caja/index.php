<?php
$periodos = ['hoy' => 'Hoy', 'semana' => 'Esta semana', 'mes' => 'Este mes'];
?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
  <h1 class="h4 m-0">Caja</h1>
  <button class="btn btn-outline-secondary d-print-none" onclick="window.print()">Imprimir</button>
</div>

<?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

<div class="d-flex flex-wrap align-items-end gap-2 mb-3 d-print-none">
  <div class="btn-group" role="group" aria-label="Periodo">
    <?php foreach ($periodos as $k => $l): ?>
      <a class="btn btn-<?= $periodo === $k ? 'dark' : 'outline-dark' ?>" href="<?= u('caja', ['periodo' => $k]) ?>"><?= e($l) ?></a>
    <?php endforeach; ?>
  </div>
  <form method="get" action="<?= u() ?>" class="d-flex flex-wrap align-items-end gap-2">
    <input type="hidden" name="r" value="caja">
    <input type="hidden" name="periodo" value="rango">
    <div><label class="form-label small mb-0" for="desde">Desde</label><input type="date" class="form-control" id="desde" name="desde" required value="<?= e($desde) ?>"></div>
    <div><label class="form-label small mb-0" for="hasta">Hasta</label><input type="date" class="form-control" id="hasta" name="hasta" required value="<?= e($hasta) ?>"></div>
    <button class="btn btn-<?= $periodo === 'rango' ? 'dark' : 'outline-dark' ?>">Ver rango</button>
  </form>
</div>
<p class="text-muted">Periodo: <strong><?= e(fecha($desde)) ?><?= $desde !== $hasta ? ' al ' . e(fecha($hasta)) : '' ?></strong></p>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="card border-success h-100"><div class="card-body py-2"><div class="small text-muted">Ingresos en efectivo</div><div class="fs-5 text-success">Bs <?= e(money($res['ing_efectivo'])) ?></div></div></div></div>
  <div class="col-6 col-lg-3"><div class="card border-success h-100"><div class="card-body py-2"><div class="small text-muted">Ingresos por QR</div><div class="fs-5 text-success">Bs <?= e(money($res['ing_qr'])) ?></div></div></div></div>
  <div class="col-6 col-lg-3"><div class="card border-danger h-100"><div class="card-body py-2"><div class="small text-muted">Egresos en efectivo</div><div class="fs-5 text-danger">Bs <?= e(money($res['egr_efectivo'])) ?></div></div></div></div>
  <div class="col-6 col-lg-3"><div class="card border-danger h-100"><div class="card-body py-2"><div class="small text-muted">Egresos por QR</div><div class="fs-5 text-danger">Bs <?= e(money($res['egr_qr'])) ?></div></div></div></div>
  <div class="col-md-6"><div class="card bg-dark text-white h-100"><div class="card-body py-2"><div class="small">Ganancia neta (ingresos − egresos)</div><div class="fs-4 <?= $res['neto'] < 0 ? 'text-danger' : '' ?>">Bs <?= e(money($res['neto'])) ?></div><div class="small">Ingresos Bs <?= e(money($res['ingresos'])) ?> · Egresos Bs <?= e(money($res['egresos'])) ?></div></div></div></div>
  <div class="col-md-6"><div class="card h-100"><div class="card-body py-2"><div class="small text-muted">Efectivo en caja registradora (en el periodo)</div><div class="fs-4">Bs <?= e(money($res['caja_efectivo'])) ?></div><div class="small text-muted">Ingresos − egresos en efectivo. El QR se verifica en la cuenta del taller.</div></div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-8">
    <h2 class="h6 text-uppercase text-muted">Movimientos (<?= count($rows) ?>)</h2>
    <div class="table-responsive">
    <table class="table table-sm table-striped bg-white align-middle">
      <thead class="table-dark"><tr><th>Fecha</th><th>Concepto</th><th>Método</th><th class="text-end">Monto (Bs)</th><th>Confirmó</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $m): $ing = $m['tipo'] === 'INGRESO'; ?>
        <tr>
          <td class="text-nowrap"><?= e(fecha_hora($m['fecha'])) ?></td>
          <td>
            <?= e($m['concepto']) ?>
            <?php if ($m['codigo_recibo']): ?>
              <a class="small d-print-none" href="<?= u('ordenes.recibo', ['id' => (int) $m['id_orden']]) ?>">ver recibo</a>
            <?php endif; ?>
          </td>
          <td><span class="badge bg-<?= $m['metodo'] === 'QR' ? 'primary' : 'secondary' ?>"><?= e($m['metodo']) ?></span></td>
          <td class="text-end fw-bold <?= $ing ? 'text-success' : 'text-danger' ?>"><?= $ing ? '+' : '−' ?> <?= e(money($m['monto'])) ?></td>
          <td class="small"><?= e($m['usuario']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted">Sin movimientos en este periodo.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>

  <div class="col-lg-4 d-print-none">
    <form method="post" action="<?= u('caja.save') ?>" class="needs-validation card card-body" novalidate>
      <h2 class="h6 text-uppercase text-muted">Registrar movimiento manual</h2>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <div class="mb-2">
        <label class="form-label" for="tipo">Tipo</label>
        <select class="form-select" id="tipo" name="tipo" required>
          <option value="EGRESO">Egreso (compra / gasto)</option>
          <option value="INGRESO">Ingreso (venta / otro)</option>
        </select>
      </div>
      <div class="mb-2">
        <label class="form-label" for="metodo">Salió / entró por</label>
        <select class="form-select" id="metodo" name="metodo" required>
          <option value="EFECTIVO">Caja registradora (efectivo)</option>
          <option value="QR">QR (cuenta del taller)</option>
        </select>
      </div>
      <div class="mb-2">
        <label class="form-label" for="concepto">Concepto</label>
        <input class="form-control" id="concepto" name="concepto" required minlength="3" maxlength="150" placeholder="Ej.: Compra de aceite 20W50">
        <div class="invalid-feedback">Ingrese un concepto (3 a 150 caracteres).</div>
      </div>
      <div class="mb-2">
        <label class="form-label" for="monto">Monto (Bs)</label>
        <input type="number" class="form-control" id="monto" name="monto" required min="0.01" step="0.01" max="99999999.99">
        <div class="invalid-feedback">Monto mayor a 0.</div>
      </div>
      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" id="confirmo" name="confirmo" value="1" required>
        <label class="form-check-label" for="confirmo">Confirmo que verifiqué este movimiento manualmente (caja o cuenta QR).</label>
        <div class="invalid-feedback">Debe confirmar el movimiento.</div>
      </div>
      <button class="btn btn-brand" type="submit">Registrar</button>
    </form>
  </div>
</div>
