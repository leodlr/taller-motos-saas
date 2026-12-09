<?php
declare(strict_types=1);

final class Moto
{
    public static function all(string $q = '', int $idCliente = 0): array
    {
        $st = getConnection()->prepare(
            'SELECT m.*, c.nombre_completo, c.ci
               FROM motos m JOIN clientes c ON c.id_taller = m.id_taller AND c.id_cliente = m.id_cliente
              WHERE m.id_taller = :t
                AND (m.placa LIKE :a OR m.marca LIKE :b OR m.modelo LIKE :c OR c.nombre_completo LIKE :d)
                AND (:cl = 0 OR m.id_cliente = :cl2)
              ORDER BY m.placa'
        );
        $like = '%' . $q . '%';
        $st->execute([':t' => Auth::tallerId(), ':a' => $like, ':b' => $like, ':c' => $like, ':d' => $like,
                      ':cl' => $idCliente, ':cl2' => $idCliente]);
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = getConnection()->prepare('SELECT * FROM motos WHERE id_moto = :id AND id_taller = :t');
        $st->execute([':id' => $id, ':t' => Auth::tallerId()]);
        return $st->fetch() ?: null;
    }

    public static function placaExists(string $placa, int $excludeId = 0): bool
    {
        $st = getConnection()->prepare('SELECT 1 FROM motos WHERE id_taller = :t AND placa = :p AND id_moto <> :id');
        $st->execute([':t' => Auth::tallerId(), ':p' => $placa, ':id' => $excludeId]);
        return (bool) $st->fetchColumn();
    }

    private static function params(array $d): array
    {
        return [
            ':c' => $d['id_cliente'], ':p' => $d['placa'], ':ma' => $d['marca'],
            ':mo' => $d['modelo'], ':a' => $d['anio'], ':co' => $d['color'], ':f' => $d['foto'] ?? null,
        ];
    }

    public static function create(array $d): void
    {
        getConnection()->prepare(
            'INSERT INTO motos (id_taller, id_cliente, placa, marca, modelo, anio, color, foto)
             VALUES (:t, :c, :p, :ma, :mo, :a, :co, :f)'
        )->execute(self::params($d) + [':t' => Auth::tallerId()]);
    }

    public static function update(int $id, array $d): void
    {
        getConnection()->prepare(
            'UPDATE motos SET id_cliente = :c, placa = :p, marca = :ma, modelo = :mo, anio = :a, color = :co, foto = :f
              WHERE id_moto = :id AND id_taller = :t'
        )->execute(self::params($d) + [':id' => $id, ':t' => Auth::tallerId()]);
    }

    public static function delete(int $id): void
    {
        getConnection()->prepare('DELETE FROM motos WHERE id_moto = :id AND id_taller = :t')
            ->execute([':id' => $id, ':t' => Auth::tallerId()]);
    }
}
