<?php
declare(strict_types=1);

final class Cliente
{
    public static function all(string $q = ''): array
    {
        $st = getConnection()->prepare(
            'SELECT * FROM clientes WHERE id_taller = :t AND (ci LIKE :a OR nombre_completo LIKE :b) ORDER BY nombre_completo'
        );
        $like = '%' . $q . '%';
        $st->execute([':t' => Auth::tallerId(), ':a' => $like, ':b' => $like]);
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = getConnection()->prepare('SELECT * FROM clientes WHERE id_cliente = :id AND id_taller = :t');
        $st->execute([':id' => $id, ':t' => Auth::tallerId()]);
        return $st->fetch() ?: null;
    }

    public static function ciExists(string $ci, int $excludeId = 0): bool
    {
        $st = getConnection()->prepare('SELECT 1 FROM clientes WHERE id_taller = :t AND ci = :ci AND id_cliente <> :id');
        $st->execute([':t' => Auth::tallerId(), ':ci' => $ci, ':id' => $excludeId]);
        return (bool) $st->fetchColumn();
    }

    public static function create(array $d): void
    {
        getConnection()->prepare(
            'INSERT INTO clientes (id_taller, ci, nombre_completo, telefono) VALUES (:t, :ci, :n, :tel)'
        )->execute([':t' => Auth::tallerId(), ':ci' => $d['ci'], ':n' => $d['nombre_completo'], ':tel' => $d['telefono']]);
    }

    public static function update(int $id, array $d): void
    {
        getConnection()->prepare(
            'UPDATE clientes SET ci = :ci, nombre_completo = :n, telefono = :tel WHERE id_cliente = :id AND id_taller = :t'
        )->execute([':ci' => $d['ci'], ':n' => $d['nombre_completo'], ':tel' => $d['telefono'], ':id' => $id, ':t' => Auth::tallerId()]);
    }

    public static function delete(int $id): void
    {
        getConnection()->prepare('DELETE FROM clientes WHERE id_cliente = :id AND id_taller = :t')
            ->execute([':id' => $id, ':t' => Auth::tallerId()]);
    }
}
