<?php
declare(strict_types=1);

final class Repuesto
{
    public static function all(string $q = ''): array
    {
        $st = getConnection()->prepare(
            'SELECT * FROM repuestos WHERE id_taller = :t AND (codigo LIKE :a OR nombre LIKE :b) ORDER BY nombre'
        );
        $like = '%' . $q . '%';
        $st->execute([':t' => Auth::tallerId(), ':a' => $like, ':b' => $like]);
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = getConnection()->prepare('SELECT * FROM repuestos WHERE id_repuesto = :id AND id_taller = :t');
        $st->execute([':id' => $id, ':t' => Auth::tallerId()]);
        return $st->fetch() ?: null;
    }

    public static function codigoExists(string $codigo, int $excludeId = 0): bool
    {
        $st = getConnection()->prepare(
            'SELECT 1 FROM repuestos WHERE id_taller = :t AND codigo = :c AND id_repuesto <> :id'
        );
        $st->execute([':t' => Auth::tallerId(), ':c' => $codigo, ':id' => $excludeId]);
        return (bool) $st->fetchColumn();
    }

    private static function params(array $d): array
    {
        return [
            ':c' => $d['codigo'], ':n' => $d['nombre'], ':p' => $d['precio_unitario'],
            ':sa' => $d['stock_actual'], ':sm' => $d['stock_minimo'], ':f' => $d['foto'] ?? null,
        ];
    }

    public static function create(array $d): void
    {
        getConnection()->prepare(
            'INSERT INTO repuestos (id_taller, codigo, nombre, precio_unitario, stock_actual, stock_minimo, foto)
             VALUES (:t, :c, :n, :p, :sa, :sm, :f)'
        )->execute(self::params($d) + [':t' => Auth::tallerId()]);
    }

    public static function update(int $id, array $d): void
    {
        getConnection()->prepare(
            'UPDATE repuestos SET codigo = :c, nombre = :n, precio_unitario = :p,
                    stock_actual = :sa, stock_minimo = :sm, foto = :f WHERE id_repuesto = :id AND id_taller = :t'
        )->execute(self::params($d) + [':id' => $id, ':t' => Auth::tallerId()]);
    }

    public static function delete(int $id): void
    {
        getConnection()->prepare('DELETE FROM repuestos WHERE id_repuesto = :id AND id_taller = :t')
            ->execute([':id' => $id, ':t' => Auth::tallerId()]);
    }
}
