// ===== Taller Motos SaaS — comportamiento en el navegador =====

// Validación HTML5 con estilos Bootstrap
document.querySelectorAll('form.needs-validation').forEach(function (form) {
  form.addEventListener('submit', function (e) {
    if (!form.checkValidity()) {
      e.preventDefault();
      e.stopPropagation();
    }
    form.classList.add('was-validated');
  });
});

// Confirmación antes de eliminar
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
  form.addEventListener('submit', function (e) {
    if (!window.confirm(form.dataset.confirm)) {
      e.preventDefault();
    }
  });
});

// Mayúsculas automáticas (placa, código)
document.querySelectorAll('input[data-uppercase]').forEach(function (input) {
  input.addEventListener('input', function () {
    input.value = input.value.toUpperCase();
  });
});

// Foto: validar tamaño/tipo en el navegador y mostrar vista previa
document.querySelectorAll('input[type=file][data-max-bytes]').forEach(function (input) {
  input.addEventListener('change', function () {
    var file = input.files[0];
    var preview = document.getElementById('foto-preview');
    input.setCustomValidity('');
    if (preview) { preview.classList.add('d-none'); }
    if (!file) { return; }
    if (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) === -1) {
      input.setCustomValidity('Formato no permitido');
      input.classList.add('is-invalid');
      return;
    }
    if (file.size > parseInt(input.dataset.maxBytes, 10)) {
      input.setCustomValidity('Imagen demasiado grande');
      input.classList.add('is-invalid');
      return;
    }
    input.classList.remove('is-invalid');
    if (preview) {
      preview.src = URL.createObjectURL(file);
      preview.classList.remove('d-none');
    }
  });
});

// Cobro: campo de referencia solo para QR y texto de confirmación según el método
document.querySelectorAll('[data-cobro-form]').forEach(function (form) {
  var label = form.querySelector('[data-confirm-label]');
  var ref = form.querySelector('[data-ref-group]');
  var monto = form.dataset.monto;
  function update() {
    var qr = form.querySelector('input[name=metodo]:checked').value === 'QR';
    if (ref) { ref.classList.toggle('d-none', !qr); }
    if (label) {
      label.textContent = qr
        ? 'Confirmo que recibí el pago de Bs ' + monto + ' por QR en la cuenta del taller.'
        : 'Confirmo que recibí Bs ' + monto + ' en efectivo y los ingresé a la caja.';
    }
  }
  form.querySelectorAll('input[name=metodo]').forEach(function (r) { r.addEventListener('change', update); });
  update();
});

// ----- Hover zoom: vista ampliada flotante al pasar el mouse sobre cualquier foto (img.foto-zoom) -----
(function () {
  var pop = document.createElement('div');
  pop.className = 'foto-zoom-pop';
  pop.innerHTML = '<img alt="">';
  document.body.appendChild(pop);
  var big = pop.firstChild;

  function place(e) {
    var w = pop.offsetWidth || 332, h = pop.offsetHeight || 332;
    var x = e.clientX + 20, y = e.clientY + 20;
    if (x + w > window.innerWidth - 8) { x = e.clientX - w - 20; }
    if (y + h > window.innerHeight - 8) { y = window.innerHeight - h - 8; }
    pop.style.left = Math.max(8, x) + 'px';
    pop.style.top = Math.max(8, y) + 'px';
  }
  function target(e) {
    return e.target && e.target.closest ? e.target.closest('img.foto-zoom') : null;
  }
  document.addEventListener('mouseover', function (e) {
    var t = target(e);
    if (!t) { return; }
    big.src = t.dataset.full || t.src;
    pop.classList.add('show');
    place(e);
  });
  document.addEventListener('mousemove', function (e) {
    if (pop.classList.contains('show')) { place(e); }
  });
  document.addEventListener('mouseout', function (e) {
    if (target(e)) { pop.classList.remove('show'); }
  });
})();

// ----- Registro de taller: identificador (slug) automático, vista previa del enlace y contraseñas -----
(function () {
  var nombre = document.getElementById('nombre_taller');
  var slug = document.getElementById('slug');
  if (!nombre || !slug) { return; }
  var preview = document.getElementById('slug-preview');
  var dirty = slug.value.trim() !== '' && slug.value !== slugify(nombre.value);

  function slugify(t) {
    return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 40).replace(/-+$/g, '');
  }
  function refresh() {
    if (preview) { preview.textContent = preview.dataset.base + encodeURIComponent(slug.value || '...'); }
  }
  nombre.addEventListener('input', function () {
    if (!dirty) { slug.value = slugify(nombre.value); }
    refresh();
  });
  slug.addEventListener('input', function () {
    dirty = true;
    slug.value = slug.value.toLowerCase().replace(/[^a-z0-9-]/g, '').slice(0, 40);
    refresh();
  });
  refresh();

  var p1 = document.getElementById('password');
  var p2 = document.getElementById('password2');
  function check() {
    if (p1 && p2) { p2.setCustomValidity(p2.value !== p1.value ? 'Las contraseñas no coinciden' : ''); }
  }
  if (p1 && p2) { p1.addEventListener('input', check); p2.addEventListener('input', check); }
})();

// ----- Copiar al portapapeles (enlace del taller) -----
document.querySelectorAll('[data-copy]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var src = document.getElementById(btn.dataset.copy);
    if (!src) { return; }
    var text = src.value || src.textContent;
    var done = function () {
      var old = btn.textContent;
      btn.textContent = 'Copiado';
      setTimeout(function () { btn.textContent = old; }, 1500);
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text.trim()).then(done);
    } else {
      var ta = document.createElement('textarea');
      ta.value = text.trim();
      document.body.appendChild(ta);
      ta.select();
      try { document.execCommand('copy'); done(); } catch (err) { /* sin portapapeles */ }
      document.body.removeChild(ta);
    }
  });
});
