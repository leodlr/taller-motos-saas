<div class="d-flex justify-content-between mb-3 d-print-none">
  <a class="btn btn-secondary" href="<?= u('ordenes.ver', ['id' => (int) $orden['id_orden']]) ?>">Volver a la orden</a>
  <button class="btn btn-brand" onclick="window.print()">Imprimir recibo</button>
</div>
<div class="card mx-auto" style="max-width:720px">
  <div class="card-body p-4">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-3">
      <div>
        <h1 class="h4 mb-0"><?= e($tallerNombre) ?></h1>
        <div class="text-muted small">Recibo de pago por servicio de mecánica</div>
      </div>
      <div class="text-end">
        <div class="fs-5 fw-bold"><?= e($cobro['codigo_recibo']) ?></div>
        <div class="small text-muted"><?= e(fecha_hora($cobro['fecha_cobro'])) ?></div>
      </div>
    </div>

    <div class="row mb-3 small">
      <div class="col-sm-6">
        <div><strong>Cliente:</strong> <?= e($orden['cliente']) ?></div>
        <div><strong>CI:</strong> <?= e($orden['ci']) ?></div>
      </div>
      <div class="col-sm-6">
        <div><strong>Moto:</strong> <?= e($orden['placa']) ?> - <?= e($orden['marca']) ?> <?= e($orden['modelo']) ?></div>
        <div><strong>Orden:</strong> <?= e($orden['codigo_correlativo']) ?> · <strong>Mecánico:</strong> <?= e($orden['mecanico']) ?></div>
      </div>
    </div>

    <table class="table table-sm">
      <thead><tr><th>Concepto</th><th class="text-end">Cant.</th><th class="text-end">P. unit.</th><th class="text-end">Subtotal</th></tr></thead>
      <tbody>
        <tr><td>Mano de obra</td><td class="text-end">1</td><td class="text-end"><?= e(money($orden['costo_mano_obra'])) ?></td><td class="text-end"><?= e(money($orden['costo_mano_obra'])) ?></td></tr>
        <?php foreach ($detalle as $d): ?>
          <tr>
            <td><?= e($d['nombre']) ?> <small class="text-muted">(<?= e($d['codigo']) ?>)</small></td>
            <td class="text-end"><?= (int) $d['cantidad'] ?></td>
            <td class="text-end"><?= e(money($d['precio_aplicado'])) ?></td>
            <td class="text-end"><?= e(money((int) $d['cantidad'] * (float) $d['precio_aplicado'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot><tr class="fw-bold fs-5"><td colspan="3" class="text-end">TOTAL (Bs)</td><td class="text-end"><?= e(money($cobro['monto'])) ?></td></tr></tfoot>
    </table>

    <p class="mb-1"><strong>Forma de pago:</strong> <?= $cobro['metodo'] === 'QR' ? 'QR' : 'Efectivo' ?>
      <?php if ($cobro['referencia']): ?> · Ref. <?= e($cobro['referencia']) ?><?php endif; ?></p>
    <p class="small text-muted">Diagnóstico: <?= e($orden['diagnostico'] ?? '') ?></p>

    <div class="row mt-5 text-center small">
      <div class="col-6"><div class="border-top pt-1">Recibí conforme</div></div>
      <div class="col-6"><div class="border-top pt-1">Cobrado por: <?= e($cobro['admin']) ?></div></div>
    </div>
    <p class="text-center text-muted small mt-4 mb-0">Documento interno de cobro. No reemplaza una factura fiscal.</p>
  </div>
</div>
