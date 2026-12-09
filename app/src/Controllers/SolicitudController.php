<?php
declare(strict_types=1);

/** Solicitudes de repuestos: el MECANICO solicita, el ADMIN las atiende desde el buzón. */
final class SolicitudController extends Controller
{
    public function buzon(): void
    {
        Auth::requireRole('ADMIN');
        $estado = (string) ($_GET['estado'] ?? 'Pendiente');
        if (!in_array($estado, ['Pendiente', 'Atendida', 'Rechazada', ''], true)) {
            $estado = 'Pendiente';
        }
        $this->render('repuestos/buzon', ['title' => 'Buzón de solicitudes', 'items' => Solicitud::all($estado), 'estado' => $estado]);
    }

    public function resolver(): void
    {
        Auth::requireRole('ADMIN');
        $this->requirePost();
        $accion = $this->post('accion');
        if (!in_array($accion, ['atender', 'rechazar'], true)) {
            http_response_code(400);
            exit('Acción inválida.');
        }
        $respuesta = mb_substr($this->post('respuesta'), 0, 255);
        $ok = Solicitud::resolver((int) ($_POST['id'] ?? 0), $accion === 'atender' ? 'Atendida' : 'Rechazada', $respuesta);
        $this->flash($ok ? 'success' : 'danger', $ok ? 'Solicitud actualizada.' : 'La solicitud ya fue resuelta o no existe.');
        $this->redirect('repuestos.buzon');
    }

    public function solicitar(): void
    {
        Auth::requireRole('MECANICO');
        $this->renderForm(['id_repuesto' => 0, 'descripcion' => '', 'cantidad' => '1', 'id_orden' => 0, 'nota' => ''], []);
    }

    public function guardar(): void
    {
        Auth::requireRole('MECANICO');
        $this->requirePost();
        $user = Auth::user();
        $d = [
            'id_mecanico' => $user['id'],
            'id_repuesto' => (int) ($_POST['id_repuesto'] ?? 0),
            'descripcion' => preg_replace('/\s+/u', ' ', $this->post('descripcion')),
            'cantidad' => $this->post('cantidad'),
            'id_orden' => (int) ($_POST['id_orden'] ?? 0),
            'nota' => $this->post('nota'),
        ];
        $errors = [];
        if ($d['id_repuesto'] > 0) {
            $rep = Repuesto::find($d['id_repuesto']);
            if (!$rep) {
                $errors['id_repuesto'] = 'El repuesto seleccionado no existe.';
            } else {
                $d['descripcion'] = $rep['codigo'] . ' - ' . $rep['nombre'];
            }
        } else {
            $len = mb_strlen($d['descripcion']);
            if ($len < 3 || $len > 150) {
                $errors['descripcion'] = 'Describa el repuesto (3 a 150 caracteres).';
            }
        }
        if (!ctype_digit($d['cantidad']) || (int) $d['cantidad'] < 1 || (int) $d['cantidad'] > 9999) {
            $errors['cantidad'] = 'Cantidad entre 1 y 9999.';
        }
        if ($d['id_orden'] > 0) {
            $o = Orden::find($d['id_orden']);
            if (!$o || (int) $o['id_mecanico'] !== $user['id']) {
                $errors['id_orden'] = 'Seleccione una de sus órdenes.';
            }
        }
        if (mb_strlen($d['nota']) > 255) {
            $errors['nota'] = 'La nota no puede superar 255 caracteres.';
        }
        if ($errors) {
            $this->renderForm($d, $errors);
            return;
        }
        $d['cantidad'] = (int) $d['cantidad'];
        $d['id_repuesto'] = $d['id_repuesto'] > 0 ? $d['id_repuesto'] : null;
        $d['id_orden'] = $d['id_orden'] > 0 ? $d['id_orden'] : null;
        $d['nota'] = $d['nota'] === '' ? null : $d['nota'];
        Solicitud::create($d);
        $this->flash('success', 'Solicitud enviada al administrador.');
        $this->redirect('repuestos.solicitar');
    }

    private function renderForm(array $item, array $errors): void
    {
        $user = Auth::user();
        $ordenes = array_filter(Orden::all('', $user['id']), fn ($o) => $o['estado'] !== 'Entregada');
        $this->render('repuestos/solicitar', [
            'title' => 'Solicitar repuesto', 'item' => $item, 'errors' => $errors,
            'repuestos' => Repuesto::all(), 'ordenes' => $ordenes, 'mias' => Solicitud::deMecanico($user['id']),
        ]);
    }
}
