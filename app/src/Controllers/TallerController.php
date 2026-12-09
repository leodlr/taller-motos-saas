<?php
declare(strict_types=1);

/** "Mi taller": el ADMIN personaliza el nombre de su taller y obtiene el enlace de acceso. */
final class TallerController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('ADMIN');
        $id = Auth::tallerId();
        $taller = Taller::find($id);
        if (!$taller) {
            $this->notFound();
        }
        $this->render('taller/index', [
            'title' => 'Mi taller', 'taller' => $taller, 'stats' => Taller::estadisticas($id),
            'enlace' => link_taller($taller['slug']), 'errors' => [],
        ]);
    }

    public function save(): void
    {
        Auth::requireRole('ADMIN');
        $this->requirePost();
        $nombre = preg_replace('/\s+/u', ' ', $this->post('nombre'));
        $len = mb_strlen($nombre);
        if ($len < 3 || $len > 100) {
            $id = Auth::tallerId();
            $taller = Taller::find($id);
            $taller['nombre'] = $nombre;
            $this->render('taller/index', [
                'title' => 'Mi taller', 'taller' => $taller, 'stats' => Taller::estadisticas($id),
                'enlace' => link_taller($taller['slug']),
                'errors' => ['nombre' => 'El nombre debe tener entre 3 y 100 caracteres.'],
            ]);
            return;
        }
        Taller::renombrar(Auth::tallerId(), $nombre);
        Auth::setTallerNombre($nombre);
        $this->flash('success', 'Nombre del taller actualizado. Ya se refleja en todo el sistema y en los recibos.');
        $this->redirect('taller');
    }
}
