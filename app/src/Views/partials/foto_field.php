<?php $fotoActual = foto_url($item['foto'] ?? null); ?>
<div class="mb-3">
  <label class="form-label" for="foto">Foto <small class="text-muted">(opcional · JPG, PNG o WebP · máx. 2 MB)</small></label>
  <?php if ($fotoActual): ?>
    <div class="mb-2">
      <img src="<?= e($fotoActual) ?>" data-full="<?= e($fotoActual) ?>" alt="Foto actual" class="foto-zoom rounded border" style="max-height:120px">
      <div class="form-check mt-1">
        <input class="form-check-input" type="checkbox" name="quitar_foto" id="quitar_foto" value="1">
        <label class="form-check-label" for="quitar_foto">Quitar la foto actual</label>
      </div>
    </div>
  <?php endif; ?>
  <input type="file" class="form-control <?= isset($errors['foto']) ? 'is-invalid' : '' ?>" id="foto" name="foto"
         accept="image/jpeg,image/png,image/webp" data-max-bytes="2097152">
  <div class="invalid-feedback"><?= e($errors['foto'] ?? 'Imagen no válida (JPG, PNG o WebP, máx. 2 MB).') ?></div>
  <img id="foto-preview" class="mt-2 rounded border d-none" style="max-height:120px" alt="Vista previa">
</div>
