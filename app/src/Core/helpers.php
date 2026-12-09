<?php
declare(strict_types=1);

/** Escapa una salida HTML (prevención de XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** URL interna de la aplicación (respeta la subcarpeta de despliegue). Sin escapar. */
function url(string $route = '', array $params = []): string
{
    $q = $route !== '' ? ['r' => $route] : [];
    $q = array_merge($q, $params);
    return BASE_PATH . '/index.php' . ($q ? '?' . http_build_query($q) : '');
}

/** URL interna ya escapada, lista para href/action. */
function u(string $route = '', array $params = []): string
{
    return e(url($route, $params));
}

/** Ruta escapada de un recurso estático dentro de public/assets. */
function asset(string $path): string
{
    return e(BASE_PATH . '/assets/' . ltrim($path, '/'));
}

/** Enlace absoluto de acceso de un taller (para compartir con su personal). */
function link_taller(string $slug): string
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    return ($https ? 'https' : 'http') . '://' . $host . url('login', ['t' => $slug]);
}

/** Convierte un nombre en identificador URL (minúsculas, sin tildes, con guiones). */
function slugify(string $texto): string
{
    $texto = mb_strtolower(trim($texto), 'UTF-8');
    $texto = strtr($texto, [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i', 'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u', 'ñ' => 'n', 'ç' => 'c',
    ]);
    $texto = (string) preg_replace('/[^a-z0-9]+/', '-', $texto);
    return trim(substr(trim($texto, '-'), 0, 40), '-');
}

/** URL pública de una foto guardada ('' si no hay o la ruta no es válida). */
function foto_url(?string $relative): string
{
    return ($relative && preg_match('#^(motos|repuestos|usuarios)/[a-f0-9]{32}\.(jpg|png|webp)$#', $relative))
        ? UPLOAD_URL . '/' . $relative : '';
}

/** Miniatura clicable con efecto zoom al pasar el mouse (o guion si no hay foto). */
function foto_thumb(?string $relative, string $alt, int $size = 48): string
{
    $url = foto_url($relative);
    if ($url === '') {
        return '<span class="text-muted">-</span>';
    }
    return '<a href="' . e($url) . '" target="_blank" rel="noopener"><img src="' . e($url) . '" data-full="' . e($url)
        . '" alt="' . e($alt) . '" class="foto-zoom rounded border" style="width:' . $size . 'px;height:' . $size
        . 'px;object-fit:cover"></a>';
}

/** Iniciales de un nombre (máx. 2 letras). */
function iniciales(string $nombre): string
{
    $partes = preg_split('/\s+/u', trim($nombre)) ?: [];
    $ini = '';
    foreach (array_slice($partes, 0, 2) as $p) {
        $ini .= mb_strtoupper(mb_substr($p, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return $ini !== '' ? $ini : '?';
}

/** Avatar redondo: foto con zoom o círculo de color con las iniciales. */
function avatar(?string $nombre, ?string $foto, int $size = 40): string
{
    $nombre = (string) $nombre;
    $url = foto_url($foto);
    $style = 'width:' . $size . 'px;height:' . $size . 'px;';
    if ($url !== '') {
        return '<img src="' . e($url) . '" data-full="' . e($url) . '" alt="' . e($nombre)
            . '" class="foto-zoom rounded-circle border" style="' . $style . 'object-fit:cover">';
    }
    $hue = crc32($nombre) % 360;
    return '<span class="avatar-initials rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-semibold" style="'
        . $style . 'font-size:' . max(11, (int) ($size * 0.38)) . 'px;background:hsl(' . $hue . ',45%,42%)">'
        . e(iniciales($nombre)) . '</span>';
}

function money(float|int|string $v): string
{
    return number_format((float) $v, 2);
}

/** Formatea una fecha a formato latinoamericano dd/mm/aaaa. */
function fecha(?string $value, string $empty = '-'): string
{
    if ($value === null || trim($value) === '') {
        return $empty;
    }
    $ts = strtotime($value);
    return $ts !== false ? date('d/m/Y', $ts) : $value;
}

/** Formatea fecha y hora a formato latinoamericano dd/mm/aaaa HH:mm. */
function fecha_hora(?string $value, string $empty = '-'): string
{
    if ($value === null || trim($value) === '') {
        return $empty;
    }
    $ts = strtotime($value);
    return $ts !== false ? date('d/m/Y H:i', $ts) : $value;
}

/** Acepta Y-m-d o d/m/Y y devuelve Y-m-d válido para SQL, o null si es inválida. */
function parse_fecha(string $value): ?string
{
    $v = trim($value);
    foreach (['Y-m-d', 'd/m/Y'] as $fmt) {
        $d = DateTime::createFromFormat('!' . $fmt, $v);
        if ($d && $d->format($fmt) === $v) {
            return $d->format('Y-m-d');
        }
    }
    return null;
}

/** Edad en años cumplidos a partir de la fecha de nacimiento (null si no hay dato). */
function edad(?string $nacimiento): ?int
{
    if ($nacimiento === null || trim($nacimiento) === '') {
        return null;
    }
    try {
        return (new DateTime($nacimiento))->diff(new DateTime('today'))->y;
    } catch (Exception) {
        return null;
    }
}

/** Antigüedad legible (ej. "2 años y 3 meses") desde una fecha de contratación. */
function antiguedad(?string $desde): string
{
    if ($desde === null || trim($desde) === '') {
        return '-';
    }
    try {
        $d = (new DateTime($desde))->diff(new DateTime('today'));
    } catch (Exception) {
        return '-';
    }
    if ($d->invert) {
        return '-';
    }
    $partes = [];
    if ($d->y > 0) {
        $partes[] = $d->y . ($d->y === 1 ? ' año' : ' años');
    }
    if ($d->m > 0) {
        $partes[] = $d->m . ($d->m === 1 ? ' mes' : ' meses');
    }
    return $partes ? implode(' y ', $partes) : 'menos de un mes';
}
