<?php
declare(strict_types=1);

/** Subida segura de imágenes (fotos de motos, repuestos y personal). */
final class Upload
{
    public const MAX_BYTES = 2097152; // 2 MB
    private const EXT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const FOLDERS = ['motos', 'repuestos', 'usuarios'];

    /** @return array{0: ?string, 1: ?string} [ruta relativa guardada, mensaje de error] */
    public static function save(array $file, string $folder): array
    {
        if (!in_array($folder, self::FOLDERS, true)) {
            throw new InvalidArgumentException('Carpeta no permitida.');
        }
        $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            return [null, 'La imagen supera el tamaño máximo (2 MB).'];
        }
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            return [null, 'No se pudo subir la imagen.'];
        }
        if ((int) $file['size'] > self::MAX_BYTES) {
            return [null, 'La imagen supera el tamaño máximo (2 MB).'];
        }
        // El tipo se determina por el contenido real del archivo, nunca por su nombre.
        $info = @getimagesize((string) $file['tmp_name']);
        $mime = is_array($info) ? ($info['mime'] ?? '') : '';
        if (!isset(self::EXT[$mime])) {
            return [null, 'Formato no permitido (use JPG, PNG o WebP).'];
        }
        $dir = UPLOAD_DIR . '/' . $folder;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return [null, 'No se pudo preparar la carpeta de imágenes.'];
        }
        $name = bin2hex(random_bytes(16)) . '.' . self::EXT[$mime];
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) {
            return [null, 'No se pudo guardar la imagen.'];
        }
        return [$folder . '/' . $name, null];
    }

    /**
     * Resuelve el campo "foto" de un formulario (subir nueva, quitar o conservar).
     * @return array{0: ?string, 1: ?string, 2: ?string} [foto final, archivo nuevo subido, error]
     */
    public static function procesar(string $folder, ?string $actual): array
    {
        [$nuevo, $err] = self::save($_FILES['foto'] ?? [], $folder);
        if ($err) {
            return [$actual, null, $err];
        }
        if ($nuevo) {
            return [$nuevo, $nuevo, null];
        }
        if (!empty($_POST['quitar_foto'])) {
            return [null, null, null];
        }
        return [$actual, null, null];
    }

    public static function delete(?string $relative): void
    {
        if ($relative && preg_match('#^(motos|repuestos|usuarios)/[a-f0-9]{32}\.(jpg|png|webp)$#', $relative)) {
            $path = UPLOAD_DIR . '/' . $relative;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }
}
