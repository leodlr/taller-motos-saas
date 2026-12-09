<?php
declare(strict_types=1);

/** Caja: ingresos (cobros) y egresos (compras/gastos), siempre confirmados por el ADMIN. */
final class CajaController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('ADMIN');
        $hoy = date('Y-m-d');
        $periodo = (string) ($_GET['periodo'] ?? 'hoy');
        $desde = $hasta = $hoy;
        $error = null;

        if ($periodo === 'semana') {
            $desde = date('Y-m-d', strtotime('monday this week'));
            $hasta = date('Y-m-d', strtotime('sunday this week'));
        } elseif ($periodo === 'mes') {
            $desde = date('Y-m-01');
            $hasta = date('Y-m-t');
        } elseif ($periodo === 'rango') {
            $d = parse_fecha((string) ($_GET['desde'] ?? ''));
            $h = parse_fecha((string) ($_GET['hasta'] ?? ''));
            if (!$d || !$h || $d > $h) {
                $error = 'Indique un rango de fechas válido (la fecha final no puede ser anterior a la inicial).';
                $periodo = 'hoy';
            } else {
                [$desde, $hasta] = [$d, $h];
            }
        } else {
            $periodo = 'hoy';
        }

        $rows = Caja::movimientos($desde, $hasta);
        $this->render('caja/index', [
            'title' => 'Caja', 'rows' => $rows, 'res' => Caja::resumen($rows),
            'periodo' => $periodo, 'desde' => $desde, 'hasta' => $hasta, 'error' => $error,
        ]);
    }

    public function save(): void
    {
        Auth::requireRole('ADMIN');
        $this->requirePost();
        $tipo = $this->post('tipo');
        $metodo = $this->post('metodo');
        $concepto = preg_replace('/\s+/u', ' ', $this->post('concepto'));
        $monto = str_replace(',', '.', $this->post('monto'));
        $len = mb_strlen($concepto);

        $error = null;
        if (!in_array($tipo, ['INGRESO', 'EGRESO'], true) || !in_array($metodo, ['EFECTIVO', 'QR'], true)) {
            $error = 'Tipo o método inválido.';
        } elseif ($len < 3 || $len > 150) {
            $error = 'El concepto debe tener entre 3 y 150 caracteres.';
        } elseif (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $monto) || (float) $monto <= 0) {
            $error = 'El monto debe ser un número mayor a 0 (máx. 2 decimales).';
        } elseif (empty($_POST['confirmo'])) {
            $error = 'Debe confirmar el movimiento marcando la casilla de verificación.';
        }
        if ($error) {
            $this->flash('danger', $error);
        } else {
            Caja::crear($tipo, $metodo, $concepto, number_format((float) $monto, 2, '.', ''), Auth::user()['id']);
            $this->flash('success', $tipo === 'EGRESO' ? 'Egreso registrado y confirmado.' : 'Ingreso registrado y confirmado.');
        }
        $this->redirect('caja');
    }
}
