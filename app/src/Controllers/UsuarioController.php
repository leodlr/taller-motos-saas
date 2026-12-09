<?php
declare(strict_types=1);

/** Gestión de usuarios del taller con ficha de datos del personal (solo ADMIN; el mecánico ve su propia ficha). */
final class UsuarioController extends Controller
{
    public function index(): void
    {
        Auth::requireRole('ADMIN');
        $q = trim((string) ($_GET['q'] ?? ''));
        $this->render('usuarios/index', ['title' => 'Usuarios', 'items' => Usuario::all($q), 'q' => $q]);
    }

    /** Ficha del empleado: ADMIN ve cualquiera de su taller; MECANICO solo la propia. */
    public function ver(): void
    {
        Auth::requireRole('ADMIN', 'MECANICO');
        $yo = Auth::user();
        $id = (int) ($_GET['id'] ?? $yo['id']);
        if ($yo['rol'] !== 'ADMIN' && $id !== $yo['id']) {
            http_response_code(403);
            exit('403 - Solo puede consultar su propia ficha.');
        }
        $persona = Usuario::find($id);
        if (!$persona) {
            $this->notFound();
        }
        $this->render('usuarios/ver', [
            'title' => 'Ficha de ' . $persona['nombre'], 'persona' => $persona,
            'ordenes' => Usuario::resumenOrdenes($id),
        ]);
    }

    public function form(): void
    {
        Auth::requireRole('ADMIN');
        $id = (int) ($_GET['id'] ?? 0);
        $item = ['nombre' => '', 'username' => '', 'rol' => 'MECANICO', 'activo' => 1, 'ci' => '', 'telefono' => '',
                 'direccion' => '', 'fecha_nacimiento' => '', 'email' => '', 'especialidad' => '',
                 'fecha_contratacion' => date('Y-m-d'), 'foto' => null];
        if ($id > 0 && !($item = Usuario::find($id))) {
            $this->notFound();
        }
        $this->renderForm($item, [], $id);
    }

    public function save(): void
    {
        Auth::requireRole('ADMIN');
        $this->requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $actual = $id > 0 ? Usuario::find($id) : null;
        if ($id > 0 && !$actual) {
            $this->notFound();
        }
        $self = $id > 0 && $id === Auth::user()['id'];
        $d = [
            'nombre' => preg_replace('/\s+/u', ' ', $this->post('nombre')),
            'username' => $this->post('username'),
            'password' => (string) ($_POST['password'] ?? ''),
            'rol' => $this->post('rol'),
            'activo' => isset($_POST['activo']) ? 1 : 0,
            'ci' => $this->post('ci'),
            'telefono' => $this->post('telefono'),
            'direccion' => $this->post('direccion'),
            'fecha_nacimiento' => $this->post('fecha_nacimiento'),
            'email' => $this->post('email'),
            'especialidad' => $this->post('especialidad'),
            'fecha_contratacion' => $this->post('fecha_contratacion'),
        ];
        if ($self) { // el administrador no puede quitarse a sí mismo el rol ni el acceso
            $d['rol'] = $actual['rol'];
            $d['activo'] = 1;
        }
        $errors = $this->validate($d, $id);
        $foto = $actual['foto'] ?? null;
        $nuevo = null;
        if (!$errors) {
            [$foto, $nuevo, $errFoto] = Upload::procesar('usuarios', $foto);
            if ($errFoto) {
                $errors['foto'] = $errFoto;
            }
        }

        if (!$errors) {
            foreach (['ci', 'telefono', 'direccion', 'email', 'especialidad'] as $campo) {
                $d[$campo] = $d[$campo] === '' ? null : $d[$campo];
            }
            $d['fecha_nacimiento'] = $d['fecha_nacimiento'] === '' ? null : parse_fecha($d['fecha_nacimiento']);
            $d['fecha_contratacion'] = $d['fecha_contratacion'] === '' ? null : parse_fecha($d['fecha_contratacion']);
            $d['foto'] = $foto;
            try {
                $id ? Usuario::update($id, $d) : Usuario::create($d);
                if (!empty($actual['foto']) && $actual['foto'] !== $foto) {
                    Upload::delete($actual['foto']);
                }
                if ($self) {
                    Auth::refreshUser($d['nombre'], $foto);
                }
                $this->flash('success', $id ? 'Usuario actualizado.' : 'Usuario creado.');
                $this->redirect('usuarios');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') {
                    throw $ex;
                }
                Upload::delete($nuevo);
                $errors['username'] = 'Ya existe un usuario con ese username (o con ese CI) en su taller.';
            }
        }
        unset($d['password']);
        $d['foto'] = $actual['foto'] ?? null;
        $this->renderForm($d, $errors, $id);
    }

    /** Activa/desactiva la cuenta (baja lógica). */
    public function toggle(): void
    {
        Auth::requireRole('ADMIN');
        $this->requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $u = Usuario::find($id);
        if (!$u) {
            $this->notFound();
        }
        if ($id === Auth::user()['id']) {
            $this->flash('danger', 'No puede desactivar su propia cuenta.');
        } else {
            Usuario::setActivo($id, (int) $u['activo'] === 1 ? 0 : 1);
            $this->flash('success', (int) $u['activo'] === 1 ? 'Usuario desactivado.' : 'Usuario activado.');
        }
        $this->redirect('usuarios');
    }

    private function renderForm(array $item, array $errors, int $id): void
    {
        $this->render('usuarios/form', ['title' => $id ? 'Editar usuario' : 'Nuevo usuario',
            'item' => $item, 'errors' => $errors, 'id' => $id, 'esPropio' => $id > 0 && $id === Auth::user()['id']]);
    }

    private function validate(array $d, int $id): array
    {
        $e = [];
        $len = mb_strlen($d['nombre']);
        if ($len < 3 || $len > 100) {
            $e['nombre'] = 'El nombre debe tener entre 3 y 100 caracteres.';
        }
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $d['username'])) {
            $e['username'] = 'Username inválido (3 a 50 caracteres: letras, números, . _ -).';
        } elseif (Usuario::usernameExists($d['username'], $id)) {
            $e['username'] = 'Ya existe un usuario con ese username en su taller.';
        }
        if (!in_array($d['rol'], ['ADMIN', 'MECANICO'], true)) {
            $e['rol'] = 'Seleccione un rol válido.';
        }
        $pl = strlen($d['password']);
        if (($id === 0 && $pl < 8) || ($pl > 0 && $pl < 8) || $pl > 72) {
            $e['password'] = $id === 0 ? 'La contraseña es obligatoria (8 a 72 caracteres).'
                                       : 'Deje vacío para conservarla o ingrese 8 a 72 caracteres.';
        }

        // Datos personales (todos opcionales)
        if ($d['ci'] !== '') {
            if (!preg_match('/^[A-Za-z0-9-]{5,20}$/', $d['ci'])) {
                $e['ci'] = 'CI inválido (5 a 20 caracteres alfanuméricos).';
            } elseif (Usuario::ciExists($d['ci'], $id)) {
                $e['ci'] = 'Ya existe una persona con ese CI en su taller.';
            }
        }
        if ($d['telefono'] !== '' && !preg_match('/^[0-9+\-\s]{7,25}$/', $d['telefono'])) {
            $e['telefono'] = 'Teléfono inválido (7 a 25 dígitos, puede incluir + y -).';
        }
        if (mb_strlen($d['direccion']) > 200) {
            $e['direccion'] = 'La dirección no puede superar 200 caracteres.';
        }
        if ($d['email'] !== '' && (mb_strlen($d['email']) > 100 || !filter_var($d['email'], FILTER_VALIDATE_EMAIL))) {
            $e['email'] = 'Correo electrónico inválido.';
        }
        if (mb_strlen($d['especialidad']) > 80) {
            $e['especialidad'] = 'La especialidad no puede superar 80 caracteres.';
        }
        if ($d['fecha_nacimiento'] !== '') {
            $nac = parse_fecha($d['fecha_nacimiento']);
            $edad = $nac ? edad($nac) : null;
            if ($nac === null || $edad === null || $edad < 16 || $edad > 90) {
                $e['fecha_nacimiento'] = 'Fecha de nacimiento inválida (edad entre 16 y 90 años).';
            }
        }
        if ($d['fecha_contratacion'] !== '') {
            $con = parse_fecha($d['fecha_contratacion']);
            if ($con === null || $con > date('Y-m-d')) {
                $e['fecha_contratacion'] = 'Fecha de contratación inválida (no puede ser futura).';
            }
        }
        return $e;
    }
}
