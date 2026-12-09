<?php
declare(strict_types=1);

final class Usuario
{
    private const COLS = 'id_usuario, nombre, username, rol, activo, ci, telefono, direccion, fecha_nacimiento,
                          email, especialidad, fecha_contratacion, foto';

    public static function all(string $q = ''): array
    {
        $st = getConnection()->prepare(
            'SELECT ' . self::COLS . ' FROM usuarios
              WHERE id_taller = :t AND (nombre LIKE :a OR username LIKE :b OR ci LIKE :c)
              ORDER BY activo DESC, rol, nombre'
        );
        $like = '%' . $q . '%';
        $st->execute([':t' => Auth::tallerId(), ':a' => $like, ':b' => $like, ':c' => $like]);
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = getConnection()->prepare('SELECT ' . self::COLS . ' FROM usuarios WHERE id_usuario = :id AND id_taller = :t');
        $st->execute([':id' => $id, ':t' => Auth::tallerId()]);
        return $st->fetch() ?: null;
    }

    public static function usernameExists(string $username, int $excludeId = 0): bool
    {
        $st = getConnection()->prepare(
            'SELECT 1 FROM usuarios WHERE id_taller = :t AND username = :u AND id_usuario <> :id'
        );
        $st->execute([':t' => Auth::tallerId(), ':u' => $username, ':id' => $excludeId]);
        return (bool) $st->fetchColumn();
    }

    public static function ciExists(string $ci, int $excludeId = 0): bool
    {
        $st = getConnection()->prepare('SELECT 1 FROM usuarios WHERE id_taller = :t AND ci = :ci AND id_usuario <> :id');
        $st->execute([':t' => Auth::tallerId(), ':ci' => $ci, ':id' => $excludeId]);
        return (bool) $st->fetchColumn();
    }

    private static function datos(array $d): array
    {
        return [
            ':n' => $d['nombre'], ':u' => $d['username'], ':r' => $d['rol'], ':a' => $d['activo'],
            ':ci' => $d['ci'], ':tel' => $d['telefono'], ':dir' => $d['direccion'], ':nac' => $d['fecha_nacimiento'],
            ':em' => $d['email'], ':esp' => $d['especialidad'], ':con' => $d['fecha_contratacion'], ':f' => $d['foto'],
        ];
    }

    public static function create(array $d): void
    {
        getConnection()->prepare(
            'INSERT INTO usuarios (id_taller, nombre, username, password_hash, rol, activo, ci, telefono, direccion,
                                   fecha_nacimiento, email, especialidad, fecha_contratacion, foto)
             VALUES (:t, :n, :u, :p, :r, :a, :ci, :tel, :dir, :nac, :em, :esp, :con, :f)'
        )->execute(self::datos($d) + [':t' => Auth::tallerId(), ':p' => password_hash($d['password'], PASSWORD_BCRYPT)]);
    }

    /** Si $d['password'] está vacío se conserva la contraseña actual. */
    public static function update(int $id, array $d): void
    {
        $sql = 'UPDATE usuarios SET nombre = :n, username = :u, rol = :r, activo = :a, ci = :ci, telefono = :tel,
                       direccion = :dir, fecha_nacimiento = :nac, email = :em, especialidad = :esp,
                       fecha_contratacion = :con, foto = :f'
             . ($d['password'] !== '' ? ', password_hash = :p' : '') . ' WHERE id_usuario = :id AND id_taller = :t';
        $p = self::datos($d) + [':id' => $id, ':t' => Auth::tallerId()];
        if ($d['password'] !== '') {
            $p[':p'] = password_hash($d['password'], PASSWORD_BCRYPT);
        }
        getConnection()->prepare($sql)->execute($p);
    }

    public static function setActivo(int $id, int $activo): void
    {
        getConnection()->prepare('UPDATE usuarios SET activo = :a WHERE id_usuario = :id AND id_taller = :t')
            ->execute([':a' => $activo, ':id' => $id, ':t' => Auth::tallerId()]);
    }

    public static function mecanicos(): array
    {
        $st = getConnection()->prepare(
            "SELECT id_usuario, nombre FROM usuarios WHERE id_taller = :t AND rol = 'MECANICO' AND activo = 1 ORDER BY nombre"
        );
        $st->execute([':t' => Auth::tallerId()]);
        return $st->fetchAll();
    }

    public static function mecanicoExists(int $id): bool
    {
        $st = getConnection()->prepare(
            "SELECT 1 FROM usuarios WHERE id_usuario = :id AND id_taller = :t AND rol = 'MECANICO' AND activo = 1"
        );
        $st->execute([':id' => $id, ':t' => Auth::tallerId()]);
        return (bool) $st->fetchColumn();
    }

    /** Órdenes asignadas a un usuario: total y activas (no entregadas). */
    public static function resumenOrdenes(int $id): array
    {
        $st = getConnection()->prepare(
            "SELECT COUNT(*) AS total, COALESCE(SUM(estado <> 'Entregada'), 0) AS activas
               FROM ordenes_trabajo WHERE id_taller = :t AND id_mecanico = :id"
        );
        $st->execute([':t' => Auth::tallerId(), ':id' => $id]);
        $r = $st->fetch();
        return ['total' => (int) $r['total'], 'activas' => (int) $r['activas']];
    }
}
