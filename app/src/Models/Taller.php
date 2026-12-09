<?php
declare(strict_types=1);

/** Taller = inquilino (tenant) de la plataforma. */
final class Taller
{
    public static function find(int $id): ?array
    {
        $st = getConnection()->prepare('SELECT * FROM talleres WHERE id_taller = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public static function findBySlug(string $slug): ?array
    {
        $st = getConnection()->prepare('SELECT * FROM talleres WHERE slug = :s');
        $st->execute([':s' => $slug]);
        return $st->fetch() ?: null;
    }

    public static function slugExists(string $slug): bool
    {
        $st = getConnection()->prepare('SELECT 1 FROM talleres WHERE slug = :s');
        $st->execute([':s' => $slug]);
        return (bool) $st->fetchColumn();
    }

    /**
     * Crea el taller y su usuario ADMIN en una sola transacción (el taller arranca limpio).
     * @return array{taller: array, user: array}
     */
    public static function registrar(string $nombre, string $slug, array $admin): array
    {
        $pdo = getConnection();
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO talleres (nombre, slug) VALUES (:n, :s)')
                ->execute([':n' => $nombre, ':s' => $slug]);
            $idTaller = (int) $pdo->lastInsertId();

            $pdo->prepare(
                "INSERT INTO usuarios (id_taller, nombre, username, password_hash, rol, activo)
                 VALUES (:t, :n, :u, :p, 'ADMIN', 1)"
            )->execute([
                ':t' => $idTaller, ':n' => $admin['nombre'], ':u' => $admin['username'],
                ':p' => password_hash($admin['password'], PASSWORD_BCRYPT),
            ]);
            $idUsuario = (int) $pdo->lastInsertId();
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return [
            'taller' => self::find($idTaller),
            'user' => ['id_usuario' => $idUsuario, 'id_taller' => $idTaller, 'nombre' => $admin['nombre'],
                       'username' => $admin['username'], 'rol' => 'ADMIN', 'foto' => null],
        ];
    }

    public static function renombrar(int $id, string $nombre): void
    {
        getConnection()->prepare('UPDATE talleres SET nombre = :n WHERE id_taller = :id')
            ->execute([':n' => $nombre, ':id' => $id]);
    }

    /** Conteos del taller para la pantalla "Mi taller". */
    public static function estadisticas(int $id): array
    {
        $st = getConnection()->prepare(
            'SELECT (SELECT COUNT(*) FROM usuarios WHERE id_taller = :a) AS usuarios,
                    (SELECT COUNT(*) FROM clientes WHERE id_taller = :b) AS clientes,
                    (SELECT COUNT(*) FROM motos WHERE id_taller = :c) AS motos,
                    (SELECT COUNT(*) FROM ordenes_trabajo WHERE id_taller = :d) AS ordenes'
        );
        $st->execute([':a' => $id, ':b' => $id, ':c' => $id, ':d' => $id]);
        return $st->fetch();
    }
}
