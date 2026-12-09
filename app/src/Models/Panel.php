<?php
declare(strict_types=1);

/** Indicadores del panel de inicio (siempre del taller de la sesión). */
final class Panel
{
    public static function admin(): array
    {
        $pdo = getConnection();
        $t = Auth::tallerId();
        $one = function (string $sql, array $p) use ($pdo) {
            $st = $pdo->prepare($sql);
            $st->execute($p);
            return $st->fetchColumn();
        };
        return [
            'abiertas' => (int) $one("SELECT COUNT(*) FROM ordenes_trabajo WHERE id_taller = :t AND estado <> 'Entregada'", [':t' => $t]),
            'listas' => (int) $one("SELECT COUNT(*) FROM ordenes_trabajo WHERE id_taller = :t AND estado = 'Lista para entrega'", [':t' => $t]),
            'criticos' => (int) $one('SELECT COUNT(*) FROM repuestos WHERE id_taller = :t AND stock_actual <= stock_minimo', [':t' => $t]),
            'solicitudes' => Solicitud::pendientes(),
            'ingresos_hoy' => (float) $one(
                "SELECT COALESCE(SUM(monto), 0) FROM movimientos_caja
                  WHERE id_taller = :t AND tipo = 'INGRESO' AND fecha >= :d AND fecha < :h",
                [':t' => $t, ':d' => date('Y-m-d') . ' 00:00:00', ':h' => date('Y-m-d', strtotime('+1 day')) . ' 00:00:00']
            ),
        ];
    }

    public static function mecanico(int $idMecanico): array
    {
        $r = Usuario::resumenOrdenes($idMecanico);
        $pdo = getConnection();
        $st = $pdo->prepare(
            "SELECT COUNT(*) FROM ordenes_trabajo WHERE id_taller = :t AND id_mecanico = :m AND estado = 'Lista para entrega'"
        );
        $st->execute([':t' => Auth::tallerId(), ':m' => $idMecanico]);
        return ['activas' => $r['activas'], 'total' => $r['total'], 'listas' => (int) $st->fetchColumn()];
    }
}
