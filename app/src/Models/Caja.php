<?php
declare(strict_types=1);

final class Caja
{
    /** Movimientos del taller entre dos fechas (inclusive), de más reciente a más antiguo. */
    public static function movimientos(string $desde, string $hasta): array
    {
        $st = getConnection()->prepare(
            'SELECT m.*, u.nombre AS usuario, c.codigo_recibo, c.id_orden, o.codigo_correlativo AS orden
               FROM movimientos_caja m
               JOIN usuarios u ON u.id_taller = m.id_taller AND u.id_usuario = m.id_usuario
               LEFT JOIN cobros c ON c.id_taller = m.id_taller AND c.id_cobro = m.id_cobro
               LEFT JOIN ordenes_trabajo o ON o.id_taller = c.id_taller AND o.id_orden = c.id_orden
              WHERE m.id_taller = :t AND m.fecha >= :d AND m.fecha < :h
              ORDER BY m.fecha DESC, m.id_movimiento DESC'
        );
        $st->execute([
            ':t' => Auth::tallerId(),
            ':d' => $desde . ' 00:00:00',
            ':h' => date('Y-m-d', strtotime($hasta . ' +1 day')) . ' 00:00:00',
        ]);
        return $st->fetchAll();
    }

    public static function resumen(array $rows): array
    {
        $r = ['ing_efectivo' => 0.0, 'ing_qr' => 0.0, 'egr_efectivo' => 0.0, 'egr_qr' => 0.0];
        foreach ($rows as $m) {
            $k = ($m['tipo'] === 'INGRESO' ? 'ing_' : 'egr_') . ($m['metodo'] === 'EFECTIVO' ? 'efectivo' : 'qr');
            $r[$k] += (float) $m['monto'];
        }
        $r['ingresos'] = $r['ing_efectivo'] + $r['ing_qr'];
        $r['egresos'] = $r['egr_efectivo'] + $r['egr_qr'];
        $r['neto'] = $r['ingresos'] - $r['egresos'];
        $r['caja_efectivo'] = $r['ing_efectivo'] - $r['egr_efectivo'];
        return $r;
    }

    /** Movimiento manual (compra/gasto o ingreso extra), confirmado por el ADMIN. */
    public static function crear(string $tipo, string $metodo, string $concepto, string $monto, int $idUsuario): void
    {
        getConnection()->prepare(
            'INSERT INTO movimientos_caja (id_taller, tipo, metodo, concepto, monto, id_usuario)
             VALUES (:t, :tipo, :m, :c, :monto, :u)'
        )->execute([':t' => Auth::tallerId(), ':tipo' => $tipo, ':m' => $metodo, ':c' => $concepto,
                    ':monto' => $monto, ':u' => $idUsuario]);
    }
}
