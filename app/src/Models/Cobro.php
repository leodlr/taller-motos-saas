<?php
declare(strict_types=1);

/** Cobro confirmado por el ADMIN al entregar la moto. Genera el recibo y el ingreso en caja. */
final class Cobro
{
    public static function porOrden(int $idOrden): ?array
    {
        $st = getConnection()->prepare(
            'SELECT c.*, u.nombre AS admin FROM cobros c
               JOIN usuarios u ON u.id_taller = c.id_taller AND u.id_usuario = c.id_admin
              WHERE c.id_orden = :id AND c.id_taller = :t'
        );
        $st->execute([':id' => $idOrden, ':t' => Auth::tallerId()]);
        return $st->fetch() ?: null;
    }

    /**
     * Transacción atómica: valida cierre (diagnóstico + monto/repuesto), crea el cobro con
     * recibo REC-AAAA-NNNN del taller, registra el ingreso en caja y deja la orden como Entregada.
     * @return string código del recibo
     */
    public static function cobrar(int $idOrden, string $metodo, string $referencia, int $idAdmin): string
    {
        if (!in_array($metodo, ['EFECTIVO', 'QR'], true)) {
            throw new DomainException('Método de pago inválido.');
        }
        $pdo = getConnection();
        $t = Auth::tallerId();
        for ($i = 1; ; $i++) {
            try {
                $pdo->beginTransaction();
                $st = $pdo->prepare(
                    'SELECT o.codigo_correlativo, o.estado, o.diagnostico, o.costo_mano_obra, o.total,
                            (SELECT COUNT(*) FROM detalle_repuestos d WHERE d.id_orden = o.id_orden) AS n
                       FROM ordenes_trabajo o WHERE o.id_orden = :id AND o.id_taller = :t FOR UPDATE'
                );
                $st->execute([':id' => $idOrden, ':t' => $t]);
                $o = $st->fetch();
                if (!$o) {
                    throw new DomainException('La orden no existe.');
                }
                if ($o['estado'] === 'Entregada') {
                    throw new DomainException('La orden ya fue entregada y cobrada.');
                }
                if ($o['estado'] !== 'Lista para entrega') {
                    throw new DomainException('Para entregar, la orden debe estar en estado "Lista para entrega".');
                }
                if (trim((string) $o['diagnostico']) === '') {
                    throw new DomainException('No se puede entregar sin un diagnóstico técnico registrado.');
                }
                if ((float) $o['costo_mano_obra'] <= 0 && (int) $o['n'] === 0) {
                    throw new DomainException('No se puede entregar: registre mano de obra o al menos un repuesto.');
                }
                if ((float) $o['total'] <= 0) {
                    throw new DomainException('El total a cobrar debe ser mayor a 0.');
                }

                $recibo = self::nextRecibo($pdo, $t);
                $pdo->prepare(
                    'INSERT INTO cobros (id_taller, codigo_recibo, id_orden, id_admin, metodo, referencia, monto)
                     VALUES (:t, :r, :o, :a, :m, :ref, :monto)'
                )->execute([':t' => $t, ':r' => $recibo, ':o' => $idOrden, ':a' => $idAdmin, ':m' => $metodo,
                            ':ref' => ($metodo === 'QR' && $referencia !== '') ? $referencia : null, ':monto' => $o['total']]);
                $idCobro = (int) $pdo->lastInsertId();

                $pdo->prepare(
                    "INSERT INTO movimientos_caja (id_taller, tipo, metodo, concepto, monto, id_cobro, id_usuario)
                     VALUES (:t, 'INGRESO', :m, :c, :monto, :cobro, :u)"
                )->execute([':t' => $t, ':m' => $metodo, ':c' => 'Cobro ' . $o['codigo_correlativo'] . ' (' . $recibo . ')',
                            ':monto' => $o['total'], ':cobro' => $idCobro, ':u' => $idAdmin]);

                $pdo->prepare(
                    "UPDATE ordenes_trabajo SET estado = 'Entregada', fecha_entrega = NOW()
                      WHERE id_orden = :id AND id_taller = :t"
                )->execute([':id' => $idOrden, ':t' => $t]);

                $pdo->commit();
                return $recibo;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if (!in_array((string) $e->getCode(), ['23000', '40001'], true) || $i >= 3) {
                    throw $e;
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }
        }
    }

    private static function nextRecibo(PDO $pdo, int $idTaller): string
    {
        $year = date('Y');
        $st = $pdo->prepare(
            'SELECT codigo_recibo FROM cobros WHERE id_taller = :t AND codigo_recibo LIKE :p
              ORDER BY codigo_recibo DESC LIMIT 1 FOR UPDATE'
        );
        $st->execute([':t' => $idTaller, ':p' => "REC-$year-%"]);
        $last = $st->fetchColumn();
        return sprintf('REC-%s-%04d', $year, $last ? (int) substr((string) $last, -4) + 1 : 1);
    }
}
