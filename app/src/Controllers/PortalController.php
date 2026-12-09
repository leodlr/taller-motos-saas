<?php
declare(strict_types=1);

/** Portal público: página base de la plataforma y registro de nuevos talleres. */
final class PortalController extends Controller
{
    public function home(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
        }
        $this->renderPublic('public/home', ['title' => 'Inicio', 'demo' => Taller::findBySlug(SLUG_DEMO)]);
    }

    public function registro(): void
    {
        if (Auth::check()) {
            $this->redirect('dashboard');
        }
        $this->renderForm(['nombre_taller' => '', 'slug' => '', 'admin_nombre' => '', 'admin_username' => 'admin'], []);
    }

    /** Crea el taller (inquilino) con su ADMIN y entra directo a su panel. */
    public function registrar(): void
    {
        $this->requirePost();
        if (Auth::check()) {
            $this->redirect('dashboard');
        }
        $d = [
            'nombre_taller' => preg_replace('/\s+/u', ' ', $this->post('nombre_taller')),
            'slug' => strtolower($this->post('slug')),
            'admin_nombre' => preg_replace('/\s+/u', ' ', $this->post('admin_nombre')),
            'admin_username' => $this->post('admin_username'),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $password2 = (string) ($_POST['password2'] ?? '');
        $d['slug'] = slugify($d['slug'] !== '' ? $d['slug'] : $d['nombre_taller']);

        $errors = [];
        $len = mb_strlen($d['nombre_taller']);
        if ($len < 3 || $len > 100) {
            $errors['nombre_taller'] = 'El nombre del taller debe tener entre 3 y 100 caracteres.';
        }
        if (strlen($d['slug']) < 3 || !preg_match(SLUG_PATTERN, $d['slug'])) {
            $errors['slug'] = 'Identificador inválido (3 a 40 caracteres: letras minúsculas, números y guiones).';
        } elseif (Taller::slugExists($d['slug'])) {
            $errors['slug'] = 'Ese identificador ya está en uso. Elija otro.';
        }
        $len = mb_strlen($d['admin_nombre']);
        if ($len < 3 || $len > 100) {
            $errors['admin_nombre'] = 'Su nombre debe tener entre 3 y 100 caracteres.';
        }
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $d['admin_username'])) {
            $errors['admin_username'] = 'Usuario inválido (3 a 50 caracteres: letras, números, . _ -).';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors['password'] = 'La contraseña debe tener entre 8 y 72 caracteres.';
        } elseif ($password !== $password2) {
            $errors['password2'] = 'Las contraseñas no coinciden.';
        }

        if (!$errors) {
            try {
                $r = Taller::registrar($d['nombre_taller'], $d['slug'], [
                    'nombre' => $d['admin_nombre'], 'username' => $d['admin_username'], 'password' => $password,
                ]);
                Auth::loginAs($r['user'], $r['taller']);
                $this->flash('success', 'Su taller "' . $r['taller']['nombre'] . '" fue creado. Ya puede empezar a usar la aplicación.');
                $this->redirect('dashboard');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') {
                    throw $ex;
                }
                $errors['slug'] = 'Ese identificador ya está en uso. Elija otro.';
            }
        }
        $this->renderForm($d, $errors);
    }

    private function renderForm(array $item, array $errors): void
    {
        $this->renderPublic('public/registro', ['title' => 'Crear mi taller', 'item' => $item, 'errors' => $errors]);
    }
}
