<?php
declare(strict_types=1);

final class Solicitud
{
    private const BASE = 'SELECT s.*, u.nombre AS mecanico, o.codigo_correlativo AS orden,
                                 r.codigo AS rep_codigo, r.stock_actual AS rep_stock
                            FROM solicitudes_repuestos s
                            JOIN usuarios u ON u.id_taller = s.id_taller AND u.id_usuario = s.id_mecanico
                            LEFT JOIN ordenes_trabajo o ON o.id_taller = s.id_taller AND o.id_orden = s.id_orden
                            LEFT JOIN repuestos r ON r.id_taller = s.id_taller AND r.id_repuesto = s.id_repuesto';

    public static function pendientes(): int
    {
        $st = getConnection()->prepare(
            "SELECT COUNT(*) FROM solicitudes_repuestos WHERE id_taller = :t AND estado = 'Pendiente'"
        );
        $st->execute([':t' => Auth::tallerId()]);
        return (int) $st->fetchColumn();
    }

    public static function all(string $estado = ''): array
    {
        $st = getConnection()->prepare(
            self::BASE . ' WHERE s.id_taller = :t AND (:e = \'\' OR s.estado = :e2)
              ORDER BY (s.estado = \'Pendiente\') DESC, s.fecha_solicitud DESC'
        );
        $st->execute([':t' => Auth::tallerId(), ':e' => $estado, ':e2' => $estado]);
        return $st->fetchAll();
    }

    public static function deMecanico(int $idMecanico): array
    {
        $st = getConnection()->prepare(
            self::BASE . ' WHERE s.id_taller = :t AND s.id_mecanico = :m ORDER BY s.fecha_solicitud DESC LIMIT 100'
        );
        $st->execute([':t' => Auth::tallerId(), ':m' => $idMecanico]);
        return $st->fetchAll();
    }

    public static function create(array $d): void
    {
        getConnection()->prepare(
            'INSERT INTO solicitudes_repuestos (id_taller, id_mecanico, id_orden, id_repuesto, descripcion, cantidad, nota)
             VALUES (:t, :m, :o, :r, :d, :c, :n)'
        )->execute([':t' => Auth::tallerId(), ':m' => $d['id_mecanico'], ':o' => $d['id_orden'], ':r' => $d['id_repuesto'],
                    ':d' => $d['descripcion'], ':c' => $d['cantidad'], ':n' => $d['nota']]);
    }

    /** Marca una solicitud pendiente como Atendida o Rechazada. */
    public static function resolver(int $id, string $estado, string $respuesta): bool
    {
        $st = getConnection()->prepare(
            "UPDATE solicitudes_repuestos SET estado = :e, respuesta = :r, fecha_respuesta = NOW()
              WHERE id_solicitud = :id AND id_taller = :t AND estado = 'Pendiente'"
        );
        $st->execute([':e' => $estado, ':r' => $respuesta === '' ? null : $respuesta, ':id' => $id, ':t' => Auth::tallerId()]);
        return $st->rowCount() > 0;
    }
}
