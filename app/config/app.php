<?php
declare(strict_types=1);

/** Configuración de la plataforma (se puede sobreescribir con variables de entorno). */
date_default_timezone_set(getenv('APP_TZ') ?: 'America/La_Paz');

define('PLATAFORMA_NOMBRE', getenv('PLATAFORMA_NOMBRE') ?: 'Taller Motos SaaS');

// Ruta base de despliegue: '' si la app está en la raíz del dominio (php -S, Docker) o
// '/carpeta/app/public' si está bajo Apache/XAMPP en una subcarpeta de htdocs.
$__script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$__base = rtrim(str_replace('\\', '/', dirname($__script)), '/');
define('BASE_PATH', $__base === '.' ? '' : $__base);
unset($__script, $__base);

define('UPLOAD_DIR', __DIR__ . '/../public/uploads');
define('UPLOAD_URL', BASE_PATH . '/uploads');

define('SLUG_PATTERN', '/^[a-z0-9]+(?:-[a-z0-9]+)*$/');
define('SLUG_DEMO', 'demo');
