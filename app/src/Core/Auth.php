<?php
declare(strict_types=1);

/** Sesiones seguras, login/logout por taller, CSRF y control de roles. */
final class Auth
{
    private const TIMEOUT = 1800; // 30 min de inactividad
    private const DUMMY_HASH = '$2y$10$usesomesillystringforsaleeIHxpYpNkq5vGzR2m5s7nqE2Hkq3W';

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        // Nombre propio: no choca con la sesión de la versión 1 si ambas corren en localhost.
        session_name('TALLERSAASID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => self::https(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();

        if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > self::TIMEOUT) {
            self::logout();
            session_start();
        }
        $_SESSION['last_activity'] = time();
    }

    private static function https(): bool
    {
        return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    }

    /** Valida credenciales dentro de UN taller concreto (identificado por su slug). */
    public static function attempt(string $slug, string $username, string $password): bool
    {
        $taller = Taller::findBySlug($slug);
        $user = false;
        if ($taller && (int) $taller['activo'] === 1) {
            $st = getConnection()->prepare(
                'SELECT id_usuario, id_taller, nombre, username, password_hash, rol, foto
                   FROM usuarios WHERE id_taller = :t AND username = :u AND activo = 1 LIMIT 1'
            );
            $st->execute([':t' => $taller['id_taller'], ':u' => $username]);
            $user = $st->fetch();
        }

        // Verificación con hash ficticio si no existe el usuario (mitiga timing attacks)
        $hash = $user['password_hash'] ?? self::DUMMY_HASH;
        if (!password_verify($password, $hash) || !$user) {
            return false;
        }
        self::loginAs($user, $taller);
        return true;
    }

    /** Abre la sesión de un usuario ya validado (login o registro de un taller nuevo). */
    public static function loginAs(array $user, array $taller): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'       => (int) $user['id_usuario'],
            'nombre'   => $user['nombre'],
            'username' => $user['username'],
            'rol'      => $user['rol'],
            'foto'     => $user['foto'] ?? null,
        ];
        $_SESSION['taller'] = [
            'id'     => (int) $taller['id_taller'],
            'nombre' => $taller['nombre'],
            'slug'   => $taller['slug'],
        ];
        // Recuerda el último taller para redirigir al login correcto si expira la sesión.
        setcookie('taller_slug', (string) $taller['slug'], [
            'expires'  => time() + 60 * 60 * 24 * 30,
            'path'     => '/',
            'secure'   => self::https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $c = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $c['path'], $c['domain'], $c['secure'], $c['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null && isset($_SESSION['taller']);
    }

    /** Taller de la sesión. Es la ÚNICA fuente válida de id_taller: nunca se toma de la petición. */
    public static function tallerId(): int
    {
        $id = (int) ($_SESSION['taller']['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(403);
            exit('403 - Sesión de taller no válida.');
        }
        return $id;
    }

    public static function tallerNombre(): string
    {
        return (string) ($_SESSION['taller']['nombre'] ?? PLATAFORMA_NOMBRE);
    }

    public static function tallerSlug(): string
    {
        return (string) ($_SESSION['taller']['slug'] ?? '');
    }

    public static function setTallerNombre(string $nombre): void
    {
        if (isset($_SESSION['taller'])) {
            $_SESSION['taller']['nombre'] = $nombre;
        }
    }

    /** Refresca nombre/foto del usuario en sesión tras editar su propio perfil. */
    public static function refreshUser(string $nombre, ?string $foto): void
    {
        if (isset($_SESSION['user'])) {
            $_SESSION['user']['nombre'] = $nombre;
            $_SESSION['user']['foto'] = $foto;
        }
    }

    /** URL de login del último taller usado (o del portal si no se conoce). */
    public static function loginUrl(): string
    {
        $slug = self::tallerSlug() ?: (string) ($_COOKIE['taller_slug'] ?? '');
        return preg_match(SLUG_PATTERN, $slug) ? url('login', ['t' => $slug]) : url('home');
    }

    /** Middleware: exige sesión y, opcionalmente, uno de los roles dados. */
    public static function requireRole(string ...$roles): void
    {
        $user = self::user();
        if ($user === null || !isset($_SESSION['taller'])) {
            header('Location: ' . self::loginUrl());
            exit;
        }
        // Una cuenta (o un taller) desactivado pierde el acceso aunque tenga la sesión abierta.
        $st = getConnection()->prepare(
            'SELECT 1 FROM usuarios u JOIN talleres t ON t.id_taller = u.id_taller
              WHERE u.id_usuario = :id AND u.id_taller = :t AND u.activo = 1 AND t.activo = 1'
        );
        $st->execute([':id' => $user['id'], ':t' => self::tallerId()]);
        if (!$st->fetchColumn()) {
            $destino = self::loginUrl();
            self::logout();
            header('Location: ' . $destino);
            exit;
        }
        if ($roles && !in_array($user['rol'], $roles, true)) {
            http_response_code(403);
            exit('403 - Acceso denegado: no tiene permisos para esta sección.');
        }
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }
}
