<?php require __DIR__ . '/_tabs.php'; $badge = ['Pendiente' => 'warning text-dark', 'Atendida' => 'success', 'Rechazada' => 'secondary']; ?>
<h1 class="h4 mb-3">Solicitar repuesto al administrador</h1>
<div class="row g-4">
  <div class="col-lg-5">
    <form method="post" action="<?= u('repuestos.solicitud.save') ?>" class="needs-validation card card-body" novalidate>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <div class="mb-3">
        <label class="form-label" for="id_repuesto">Repuesto</label>
        <select class="form-select <?= isset($errors['id_repuesto']) ? 'is-invalid' : '' ?>" id="id_repuesto" name="id_repuesto">
          <option value="0">Otro (no está en el catálogo)</option>
          <?php foreach ($repuestos as $r): ?>
            <option value="<?= (int) $r['id_repuesto'] ?>" <?= (int) $item['id_repuesto'] === (int) $r['id_repuesto'] ? 'selected' : '' ?>>
              <?= e($r['codigo']) ?> - <?= e($r['nombre']) ?> (stock: <?= (int) $r['stock_actual'] ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <div class="invalid-feedback"><?= e($errors['id_repuesto'] ?? '') ?></div>
      </div>
      <div class="mb-3" id="grupo-descripcion">
        <label class="form-label" for="descripcion">Descripción (si no está en el catálogo)</label>
        <input class="form-control <?= isset($errors['descripcion']) ? 'is-invalid' : '' ?>" id="descripcion" name="descripcion" maxlength="150" value="<?= e($item['descripcion']) ?>">
        <div class="invalid-feedback"><?= e($errors['descripcion'] ?? 'Describa el repuesto (3 a 150 caracteres).') ?></div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="cantidad">Cantidad</label>
        <input type="number" min="1" max="9999" step="1" class="form-control <?= isset($errors['cantidad']) ? 'is-invalid' : '' ?>" id="cantidad" name="cantidad" required value="<?= e($item['cantidad']) ?>">
        <div class="invalid-feedback"><?= e($errors['cantidad'] ?? 'Cantidad entre 1 y 9999.') ?></div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="id_orden">Orden relacionada (opcional)</label>
        <select class="form-select <?= isset($errors['id_orden']) ? 'is-invalid' : '' ?>" id="id_orden" name="id_orden">
          <option value="0">-- Ninguna --</option>
          <?php foreach ($ordenes as $o): ?>
            <option value="<?= (int) $o['id_orden'] ?>" <?= (int) $item['id_orden'] === (int) $o['id_orden'] ? 'selected' : '' ?>><?= e($o['codigo_correlativo']) ?> - <?= e($o['placa']) ?></option>
          <?php endforeach; ?>
        </select>
        <div class="invalid-feedback"><?= e($errors['id_orden'] ?? '') ?></div>
      </div>
      <div class="mb-3">
        <label class="form-label" for="nota">Nota (opcional)</label>
        <textarea class="form-control <?= isset($errors['nota']) ? 'is-invalid' : '' ?>" id="nota" name="nota" rows="2" maxlength="255"><?= e($item['nota']) ?></textarea>
        <div class="invalid-feedback"><?= e($errors['nota'] ?? '') ?></div>
      </div>
      <button class="btn btn-brand" type="submit">Enviar solicitud</button>
    </form>
  </div>
  <div class="col-lg-7">
    <h2 class="h6 text-uppercase text-muted">Mis solicitudes</h2>
    <div class="table-responsive">
    <table class="table table-sm bg-white align-middle">
      <thead><tr><th>Fecha</th><th>Repuesto</th><th class="text-end">Cant.</th><th>Estado</th><th>Respuesta</th></tr></thead>
      <tbody>
      <?php foreach ($mias as $m): ?>
        <tr>
          <td><?= e(fecha_hora($m['fecha_solicitud'])) ?></td>
          <td><?= e($m['descripcion']) ?></td>
          <td class="text-end"><?= (int) $m['cantidad'] ?></td>
          <td><span class="badge bg-<?= e($badge[$m['estado']]) ?>"><?= e($m['estado']) ?></span></td>
          <td><?= e($m['respuesta'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$mias): ?><tr><td colspan="5" class="text-center text-muted">Aún no ha enviado solicitudes.</td></tr><?php endif; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>
<script>
  (function () {
    var sel = document.getElementById('id_repuesto');
    var grp = document.getElementById('grupo-descripcion');
    var desc = document.getElementById('descripcion');
    function upd() {
      var otro = sel.value === '0';
      grp.classList.toggle('d-none', !otro);
      desc.required = otro;
      desc.minLength = otro ? 3 : 0;
    }
    sel.addEventListener('change', upd);
    upd();
  })();
</script>
