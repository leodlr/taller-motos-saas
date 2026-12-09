<?php /* Pestañas del módulo Repuestos. Requiere $user, $route, $pendientes. */ ?>
<ul class="nav nav-tabs mb-3 d-print-none">
  <li class="nav-item">
    <a class="nav-link <?= $route === 'repuestos' ? 'active' : '' ?>" href="<?= u('repuestos') ?>">Inventario</a>
  </li>
  <?php if ($user['rol'] === 'ADMIN'): ?>
  <li class="nav-item">
    <a class="nav-link d-flex align-items-center gap-2 <?= $route === 'repuestos.buzon' ? 'active' : '' ?>" href="<?= u('repuestos.buzon') ?>">
      Buzón de solicitudes
      <?php if (($pendientes ?? 0) > 0): ?>
        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-danger text-white fw-bold"
              style="min-width:1.4rem;height:1.4rem;font-size:.75rem;padding:0 .3rem" aria-label="<?= (int) $pendientes ?> solicitudes pendientes"><?= $pendientes > 99 ? '99+' : (int) $pendientes ?></span>
      <?php endif; ?>
    </a>
  </li>
  <?php else: ?>
  <li class="nav-item">
    <a class="nav-link <?= str_starts_with($route, 'repuestos.solicit') ? 'active' : '' ?>" href="<?= u('repuestos.solicitar') ?>">Solicitar repuesto</a>
  </li>
  <?php endif; ?>
</ul>
