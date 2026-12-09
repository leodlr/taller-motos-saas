<?php
declare(strict_types=1);

final class AuthController extends Controller
{
    /** Login dentro de un taller concreto: index.php?r=login&t=<slug>. */
    public function login(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
        }
        $slug = strtolower(trim((string) ($_GET['t'] ?? '')));
        $taller = preg_match(SLUG_PATTERN, $slug) ? Taller::findBySlug($slug) : null;
        if (!$taller || (int) $taller['activo'] !== 1) {
            $this->flash('danger', 'No existe un taller con ese identificador. Verifique el enlace o cree su taller.');
            $this->redirect('home');
        }

        $error = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = trim((string) ($_POST['username'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            if (!Auth::verifyCsrf($_POST['csrf'] ?? null)) {
                $error = 'Solicitud inválida. Recargue la página.';
            } elseif ($username === '' || $password === '') {
                $error = 'Ingrese usuario y contraseña.';
            } elseif (Auth::attempt($slug, $username, $password)) {
                $this->redirect('dashboard');
            } else {
                $error = 'Usuario o contraseña incorrectos.';
            }
        }
        $this->renderPublic('auth/login', ['title' => 'Ingresar', 'taller' => $taller, 'error' => $error]);
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Auth::verifyCsrf($_POST['csrf'] ?? null)) {
            http_response_code(405);
            exit('Método no permitido.');
        }
        $destino = Auth::loginUrl();
        Auth::logout();
        header('Location: ' . $destino);
        exit;
    }

    public function dashboard(): void
    {
        Auth::requireRole('ADMIN', 'MECANICO');
        $user = Auth::user();
        $stats = $user['rol'] === 'ADMIN' ? Panel::admin() : Panel::mecanico($user['id']);
        $this->render('dashboard', ['title' => 'Panel', 'stats' => $stats]);
    }
}
