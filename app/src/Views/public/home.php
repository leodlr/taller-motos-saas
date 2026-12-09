<section class="hero mb-4">
  <div class="row align-items-center g-4">
    <div class="col-lg-7">
      <span class="badge bg-warning text-dark mb-2">Plataforma Multi-Taller (SaaS)</span>
      <h1 class="display-6 mb-3">Gestiona tu taller de motos desde el primer día</h1>
      <p class="lead mb-4">
        Registra tu taller en segundos, personaliza su nombre y obtén tu propio espacio aislado con
        órdenes de trabajo, inventario de repuestos con fotos, fichas de mecánicos, cobros y caja diaria.
      </p>
      <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-brand btn-lg" href="<?= u('registro') ?>">Crear mi taller gratis</a>
        <?php if (!empty($demo)): ?>
          <a class="btn btn-outline-light btn-lg" href="<?= u('login', ['t' => $demo['slug']]) ?>">Probar taller Demo</a>
        <?php endif; ?>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card text-dark">
        <div class="card-body p-4">
          <h2 class="h5 mb-3">Ingresar a mi taller</h2>
          <form method="get" action="<?= u() ?>" class="needs-validation" novalidate>
            <input type="hidden" name="r" value="login">
            <div class="mb-3">
              <label class="form-label" for="t">Identificador del taller</label>
              <input class="form-control" id="t" name="t" required pattern="[a-z0-9]+(-[a-z0-9]+)*"
                     placeholder="ej. motos-rojas" value="<?= e((string) ($_COOKIE['taller_slug'] ?? '')) ?>">
              <div class="invalid-feedback">Ingrese un identificador válido (minúsculas, números y guiones).</div>
            </div>
            <button class="btn btn-dark w-100" type="submit">Ir al login del taller</button>
          </form>
          <?php if (!empty($demo)): ?>
            <div class="border-top mt-3 pt-3 small text-muted">
              <div class="fw-semibold text-dark mb-1">Acceso rápido — <?= e($demo['nombre']) ?> (<code><?= e($demo['slug']) ?></code>)</div>
              <div>Admin: <code>admin</code> / <code>admin123</code> · Mecánico: <code>mecanico1</code> / <code>mecanico123</code></div>
              <a class="d-inline-block mt-1" href="<?= u('login', ['t' => $demo['slug']]) ?>">Entrar al taller demo</a>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<div class="row g-3">
  <div class="col-md-6 col-lg-3">
    <div class="card feature-card h-100"><div class="card-body">
      <div class="feature-icon mb-2">1</div>
      <h2 class="h6">Tu propia instancia aislada</h2>
      <p class="small text-muted mb-0">Cada taller trabaja con sus propios clientes, motos, repuestos, correlativos, recibos y caja sin mezclarse con otros.</p>
    </div></div>
  </div>
  <div class="col-md-6 col-lg-3">
    <div class="card feature-card h-100"><div class="card-body">
      <div class="feature-icon mb-2">2</div>
      <h2 class="h6">Órdenes e inventario con fotos</h2>
      <p class="small text-muted mb-0">Correlativo <code>OT-AAAA-NNNN</code>, descuento transaccional de stock, alertas de stock crítico y fotos con vista ampliada al pasar el mouse.</p>
    </div></div>
  </div>
  <div class="col-md-6 col-lg-3">
    <div class="card feature-card h-100"><div class="card-body">
      <div class="feature-icon mb-2">3</div>
      <h2 class="h6">Equipo y solicitudes</h2>
      <p class="small text-muted mb-0">Ficha completa de cada mecánico (foto, CI, teléfono, dirección, edad, especialidad) y buzón de solicitudes de repuestos.</p>
    </div></div>
  </div>
  <div class="col-md-6 col-lg-3">
    <div class="card feature-card h-100"><div class="card-body">
      <div class="feature-icon mb-2">4</div>
      <h2 class="h6">Entrega, recibos y caja</h2>
      <p class="small text-muted mb-0">Solo el administrador entrega y confirma el cobro (Efectivo o QR), emite recibo imprimible y controla la caja diaria o semanal.</p>
    </div></div>
  </div>
</div>
