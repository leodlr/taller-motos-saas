<?php
declare(strict_types=1);

final class RepuestoController extends Controller
{
    /** ADMIN y MECANICO pueden consultar stock; solo ADMIN modifica. */
    public function index(): void
    {
        Auth::requireRole('ADMIN', 'MECANICO');
        $q = trim((string) ($_GET['q'] ?? ''));
        $this->render('repuestos/index', ['title' => 'Repuestos', 'items' => Repuesto::all($q), 'q' => $q]);
    }

    public function form(): void
    {
        Auth::requireRole('ADMIN');
        $id = (int) ($_GET['id'] ?? 0);
        $item = ['codigo' => '', 'nombre' => '', 'precio_unitario' => '', 'stock_actual' => '0', 'stock_minimo' => '5', 'foto' => null];
        if ($id > 0 && !($item = Repuesto::find($id))) {
            $this->notFound();
        }
        $this->renderForm($item, [], $id);
    }

    public function save(): void
    {
        Auth::requireRole('ADMIN');
        $this->requirePost();
        $id = (int) ($_POST['id'] ?? 0);
        $actual = $id > 0 ? Repuesto::find($id) : null;
        if ($id > 0 && !$actual) {
            $this->notFound();
        }
        $d = [
            'codigo' => strtoupper($this->post('codigo')),
            'nombre' => $this->post('nombre'),
            'precio_unitario' => str_replace(',', '.', $this->post('precio_unitario')),
            'stock_actual' => $this->post('stock_actual'),
            'stock_minimo' => $this->post('stock_minimo'),
        ];
        $errors = $this->validate($d, $id);
        $foto = $actual['foto'] ?? null;
        $nuevo = null;
        if (!$errors) {
            [$foto, $nuevo, $errFoto] = Upload::procesar('repuestos', $foto);
            if ($errFoto) {
                $errors['foto'] = $errFoto;
            }
        }

        if (!$errors) {
            $d['foto'] = $foto;
            $d['precio_unitario'] = number_format((float) $d['precio_unitario'], 2, '.', '');
            $d['stock_actual'] = (int) $d['stock_actual'];
            $d['stock_minimo'] = (int) $d['stock_minimo'];
            try {
                $id ? Repuesto::update($id, $d) : Repuesto::create($d);
                if (!empty($actual['foto']) && $actual['foto'] !== $foto) {
                    Upload::delete($actual['foto']);
                }
                $this->flash('success', $id ? 'Repuesto actualizado.' : 'Repuesto registrado.');
                $this->redirect('repuestos');
            } catch (PDOException $ex) {
                if ($ex->getCode() !== '23000') {
                    throw $ex;
                }
                Upload::delete($nuevo);
                $errors['codigo'] = 'Ya existe un repuesto con ese código.';
            }
        }
        $d['foto'] = $actual['foto'] ?? null;
        $this->renderForm($d, $errors, $id);
    }

    public function delete(): void
    {
        Auth::requireRole('ADMIN');
        $this->requirePost();
        try {
            $id = (int) ($_POST['id'] ?? 0);
            $old = Repuesto::find($id)['foto'] ?? null;
            Repuesto::delete($id);
            Upload::delete($old);
            $this->flash('success', 'Repuesto eliminado.');
        } catch (PDOException $ex) {
            if ($ex->getCode() !== '23000') {
                throw $ex;
            }
            $this->flash('danger', 'No se puede eliminar: el repuesto fue usado en órdenes de trabajo.');
        }
        $this->redirect('repuestos');
    }

    private function renderForm(array $item, array $errors, int $id): void
    {
        $this->render('repuestos/form', ['title' => $id ? 'Editar repuesto' : 'Nuevo repuesto',
            'item' => $item, 'errors' => $errors, 'id' => $id]);
    }

    private function validate(array $d, int $id): array
    {
        $e = [];
        if (!preg_match('/^[A-Z0-9_-]{2,30}$/', $d['codigo'])) {
            $e['codigo'] = 'Código inválido (2 a 30 caracteres: letras, números, guion).';
        } elseif (Repuesto::codigoExists($d['codigo'], $id)) {
            $e['codigo'] = 'Ya existe un repuesto con ese código.';
        }
        $len = mb_strlen($d['nombre']);
        if ($len < 2 || $len > 120) {
            $e['nombre'] = 'El nombre debe tener entre 2 y 120 caracteres.';
        }
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $d['precio_unitario'])) {
            $e['precio_unitario'] = 'Precio inválido (número positivo, máx. 2 decimales).';
        }
        foreach (['stock_actual' => 'Stock actual', 'stock_minimo' => 'Stock mínimo'] as $f => $label) {
            if (!ctype_digit($d[$f]) || strlen($d[$f]) > 9) {
                $e[$f] = "$label debe ser un entero mayor o igual a 0.";
            }
        }
        return $e;
    }
}
