<?php
declare(strict_types=1);

/**
 * Órdenes de trabajo del taller de la sesión. Las reglas de negocio críticas (correlativo,
 * stock, cierre) se aplican aquí, dentro de transacciones, y lanzan DomainException si se violan.
 * Toda consulta filtra por id_taller (aislamiento multi-taller).
 */
final class Orden
{
    public const ESTADOS = ['Recibida', 'En diagnóstico', 'En reparación', 'Lista para entrega', 'Entregada'];

    private const BASE = 'SELECT o.*, m.placa, m.marca, m.modelo, m.foto AS moto_foto, c.nombre_completo AS cliente, c.ci,
                                 u.nombre AS mecanico
                            FROM ordenes_trabajo o
                            JOIN motos m ON m.id_taller = o.id_taller AND m.id_moto = o.id_moto
                            JOIN clientes c ON c.id_taller = m.id_taller AND c.id_cliente = m.id_cliente
                            JOIN usuarios u ON u.id_taller = o.id_taller AND u.id_usuario = o.id_mecanico';

    public static function all(string $estado = '', ?int $idMecanico = null, string $q = ''): array
    {
        $where = ['o.id_taller = :t'];
        $p = [':t' => Auth::tallerId()];
        if ($estado !== '') {
            $where[] = 'o.estado = :estado';
            $p[':estado'] = $estado;
        }
        if ($idMecanico !== null) {
            $where[] = 'o.id_mecanico = :mec';
            $p[':mec'] = $idMecanico;
        }
        if ($q !== '') {
            $where[] = '(o.codigo_correlativo LIKE :q1 OR m.placa LIKE :q2 OR c.nombre_completo LIKE :q3)';
            $p[':q1'] = $p[':q2'] = $p[':q3'] = '%' . $q . '%';
        }
        $sql = self::BASE . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY o.fecha_ingreso DESC, o.id_orden DESC';
        $st = getConnection()->prepare($sql);
        $st->execute($p);
        return $st->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $st = getConnection()->prepare(self::BASE . ' WHERE o.id_orden = :id AND o.id_taller = :t');
        $st->execute([':id' => $id, ':t' => Auth::tallerId()]);
        return $st->fetch() ?: null;
    }

    public static function detalle(int $id): array
    {
        $st = getConnection()->prepare(
            'SELECT d.*, r.codigo, r.nombre FROM detalle_repuestos d
               JOIN ordenes_trabajo o ON o.id_orden = d.id_orden
               JOIN repuestos r ON r.id_repuesto = d.id_repuesto
              WHERE d.id_orden = :id AND o.id_taller = :t ORDER BY d.id_detalle'
        );
        $st->execute([':id' => $id, ':t' => Auth::tallerId()]);
        return $st->fetchAll();
    }

    /** Crea la orden con correlativo OT-AAAA-NNNN propio del taller; reintenta ante colisión/deadlock. */
    public static function create(array $d): string
    {
        $pdo = getConnection();
        $t = Auth::tallerId();
        for ($i = 1; ; $i++) {
            try {
                $pdo->beginTransaction();
                $codigo = self::nextCodigo($pdo, $t);
                $pdo->prepare(
                    "INSERT INTO ordenes_trabajo (id_taller, codigo_correlativo, id_moto, id_mecanico, falla_reportada,
                            costo_mano_obra, total, estado)
                     VALUES (:t, :cod, :moto, :mec, :falla, :costo, :total, 'Recibida')"
                )->execute([
                    ':t' => $t, ':cod' => $codigo, ':moto' => $d['id_moto'], ':mec' => $d['id_mecanico'],
                    ':falla' => $d['falla_reportada'], ':costo' => $d['costo_mano_obra'], ':total' => $d['costo_mano_obra'],
                ]);
                $pdo->commit();
                return $codigo;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if (!in_array((string) $e->getCode(), ['23000', '40001'], true) || $i >= 3) {
                    throw $e;
                }
            }
        }
    }

    private static function nextCodigo(PDO $pdo, int $idTaller): string
    {
        $year = date('Y');
        $st = $pdo->prepare(
            'SELECT codigo_correlativo FROM ordenes_trabajo WHERE id_taller = :t AND codigo_correlativo LIKE :p
              ORDER BY codigo_correlativo DESC LIMIT 1 FOR UPDATE'
        );
        $st->execute([':t' => $idTaller, ':p' => "OT-$year-%"]);
        $last = $st->fetchColumn();
        $n = $last ? (int) substr((string) $last, -4) + 1 : 1;
        return sprintf('OT-%s-%04d', $year, $n);
    }

    /** Actualiza datos de cabecera y recalcula el total. */
    public static function updateHeader(int $id, array $d): void
    {
        self::transaction(function (PDO $pdo) use ($id, $d): void {
            self::lockOrden($pdo, $id);
            $pdo->prepare(
                'UPDATE ordenes_trabajo SET id_moto = :moto, id_mecanico = :mec, falla_reportada = :falla,
                        costo_mano_obra = :costo WHERE id_orden = :id AND id_taller = :t'
            )->execute([':moto' => $d['id_moto'], ':mec' => $d['id_mecanico'], ':falla' => $d['falla_reportada'],
                        ':costo' => $d['costo_mano_obra'], ':id' => $id, ':t' => Auth::tallerId()]);
            self::recalcularTotal($pdo, $id);
        });
    }

    /** Cambia estado/diagnóstico. "Entregada" solo se alcanza con Cobro::cobrar() (exclusivo del ADMIN). */
    public static function updateEstado(int $id, string $estado, string $diagnostico): void
    {
        if (!in_array($estado, self::ESTADOS, true)) {
            throw new DomainException('Estado inválido.');
        }
        if ($estado === 'Entregada') {
            throw new DomainException('La entrega la realiza únicamente el administrador, confirmando el cobro en "Entrega y cobro".');
        }
        $diagnostico = trim($diagnostico);
        self::transaction(function (PDO $pdo) use ($id, $estado, $diagnostico): void {
            $orden = self::lockOrden($pdo, $id);
            if ($orden['estado'] === 'Entregada') {
                throw new DomainException('La orden ya fue entregada y no admite cambios.');
            }
            $pdo->prepare(
                'UPDATE ordenes_trabajo SET estado = :e, diagnostico = :d, fecha_entrega = NULL
                  WHERE id_orden = :id AND id_taller = :t'
            )->execute([':e' => $estado, ':d' => $diagnostico === '' ? null : $diagnostico, ':id' => $id, ':t' => Auth::tallerId()]);
        });
    }

    /**
     * Agrega un repuesto a la orden: valida stock, descuenta stock_actual,
     * guarda precio_aplicado histórico y recalcula el total. Todo en una transacción.
     * Orden y repuesto deben pertenecer al taller de la sesión.
     */
    public static function addRepuesto(int $idOrden, int $idRepuesto, int $cantidad): void
    {
        if ($cantidad <= 0) {
            throw new DomainException('La cantidad debe ser mayor a 0.');
        }
        self::transaction(function (PDO $pdo) use ($idOrden, $idRepuesto, $cantidad): void {
            $t = Auth::tallerId();
            $orden = self::lockOrden($pdo, $idOrden);
            if ($orden['estado'] === 'Entregada') {
                throw new DomainException('No se pueden agregar repuestos a una orden ya entregada.');
            }
            $st = $pdo->prepare(
                'SELECT nombre, precio_unitario, stock_actual FROM repuestos
                  WHERE id_repuesto = :id AND id_taller = :t FOR UPDATE'
            );
            $st->execute([':id' => $idRepuesto, ':t' => $t]);
            $rep = $st->fetch();
            if (!$rep) {
                throw new DomainException('El repuesto no existe.');
            }
            if ($cantidad > (int) $rep['stock_actual']) {
                throw new DomainException(sprintf(
                    'Stock insuficiente de "%s": disponible %d, solicitado %d.',
                    $rep['nombre'], $rep['stock_actual'], $cantidad
                ));
            }
            $pdo->prepare('UPDATE repuestos SET stock_actual = stock_actual - :c WHERE id_repuesto = :id AND id_taller = :t')
                ->execute([':c' => $cantidad, ':id' => $idRepuesto, ':t' => $t]);
            $pdo->prepare(
                'INSERT INTO detalle_repuestos (id_orden, id_repuesto, cantidad, precio_aplicado)
                 VALUES (:o, :r, :c, :p)'
            )->execute([':o' => $idOrden, ':r' => $idRepuesto, ':c' => $cantidad, ':p' => $rep['precio_unitario']]);
            self::recalcularTotal($pdo, $idOrden);
        });
    }

    /** Solo se eliminan órdenes recién recibidas y sin repuestos (evita perder stock descontado). */
    public static function delete(int $id): void
    {
        self::transaction(function (PDO $pdo) use ($id): void {
            $orden = self::lockOrden($pdo, $id);
            $st = $pdo->prepare('SELECT COUNT(*) FROM detalle_repuestos WHERE id_orden = :id');
            $st->execute([':id' => $id]);
            if ($orden['estado'] !== 'Recibida' || (int) $st->fetchColumn() > 0) {
                throw new DomainException('Solo se pueden eliminar órdenes en estado Recibida y sin repuestos.');
            }
            $pdo->prepare('DELETE FROM ordenes_trabajo WHERE id_orden = :id AND id_taller = :t')
                ->execute([':id' => $id, ':t' => Auth::tallerId()]);
        });
    }

    private static function lockOrden(PDO $pdo, int $id): array
    {
        $st = $pdo->prepare('SELECT id_orden, estado FROM ordenes_trabajo WHERE id_orden = :id AND id_taller = :t FOR UPDATE');
        $st->execute([':id' => $id, ':t' => Auth::tallerId()]);
        $o = $st->fetch();
        if (!$o) {
            throw new DomainException('La orden no existe.');
        }
        return $o;
    }

    private static function recalcularTotal(PDO $pdo, int $id): void
    {
        $pdo->prepare(
            'UPDATE ordenes_trabajo SET total = costo_mano_obra + COALESCE(
                 (SELECT SUM(cantidad * precio_aplicado) FROM detalle_repuestos WHERE id_orden = :a), 0)
              WHERE id_orden = :b AND id_taller = :t'
        )->execute([':a' => $id, ':b' => $id, ':t' => Auth::tallerId()]);
    }

    /** beginTransaction / commit / rollBack alrededor de $fn. */
    private static function transaction(callable $fn): void
    {
        $pdo = getConnection();
        $pdo->beginTransaction();
        try {
            $fn($pdo);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
