<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../src/Core/helpers.php';

spl_autoload_register(function (string $class): void {
    foreach (['Core', 'Controllers', 'Models'] as $dir) {
        $file = __DIR__ . "/../src/$dir/$class.php";
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

Auth::startSession();

/**
 * Tabla de rutas: 'ruta' => [Controlador, método].
 * Públicas: home, registro, registro.save, login, logout. El resto exige sesión y rol (lo aplica cada método)
 * y trabaja SIEMPRE sobre el taller de la sesión (aislamiento multi-taller).
 */
$routes = [
    // Portal público
    'home'             => [PortalController::class, 'home'],
    'registro'         => [PortalController::class, 'registro'],
    'registro.save'    => [PortalController::class, 'registrar'],
    // Acceso por taller
    'login'            => [AuthController::class, 'login'],
    'logout'           => [AuthController::class, 'logout'],
    'dashboard'        => [AuthController::class, 'dashboard'],
    // Mi taller
    'taller'           => [TallerController::class, 'index'],
    'taller.save'      => [TallerController::class, 'save'],
    // Usuarios y fichas del personal
    'usuarios'         => [UsuarioController::class, 'index'],
    'usuarios.ver'     => [UsuarioController::class, 'ver'],
    'usuarios.form'    => [UsuarioController::class, 'form'],
    'usuarios.save'    => [UsuarioController::class, 'save'],
    'usuarios.toggle'  => [UsuarioController::class, 'toggle'],
    // Clientes
    'clientes'         => [ClienteController::class, 'index'],
    'clientes.form'    => [ClienteController::class, 'form'],
    'clientes.save'    => [ClienteController::class, 'save'],
    'clientes.delete'  => [ClienteController::class, 'delete'],
    // Motos
    'motos'            => [MotoController::class, 'index'],
    'motos.form'       => [MotoController::class, 'form'],
    'motos.save'       => [MotoController::class, 'save'],
    'motos.delete'     => [MotoController::class, 'delete'],
    // Repuestos y solicitudes
    'repuestos'        => [RepuestoController::class, 'index'],
    'repuestos.form'   => [RepuestoController::class, 'form'],
    'repuestos.save'   => [RepuestoController::class, 'save'],
    'repuestos.delete' => [RepuestoController::class, 'delete'],
    'repuestos.buzon'  => [SolicitudController::class, 'buzon'],
    'repuestos.solicitar' => [SolicitudController::class, 'solicitar'],
    'repuestos.solicitud.save' => [SolicitudController::class, 'guardar'],
    'repuestos.solicitud.resolver' => [SolicitudController::class, 'resolver'],
    // Órdenes de trabajo, cobro y recibo
    'ordenes'          => [OrdenController::class, 'index'],
    'ordenes.form'     => [OrdenController::class, 'form'],
    'ordenes.save'     => [OrdenController::class, 'save'],
    'ordenes.ver'      => [OrdenController::class, 'ver'],
    'ordenes.update'   => [OrdenController::class, 'update'],
    'ordenes.addrep'   => [OrdenController::class, 'addrep'],
    'ordenes.delete'   => [OrdenController::class, 'delete'],
    'ordenes.cobrar'   => [OrdenController::class, 'cobrar'],
    'ordenes.recibo'   => [OrdenController::class, 'recibo'],
    // Caja
    'caja'             => [CajaController::class, 'index'],
    'caja.save'        => [CajaController::class, 'save'],
    // Reportes
    'reportes.historial' => [ReporteController::class, 'historial'],
    'reportes.stock'   => [ReporteController::class, 'stock'],
];

$route = (string) ($_GET['r'] ?? (Auth::check() ? 'dashboard' : 'home'));

if (!isset($routes[$route])) {
    http_response_code(404);
    exit('404 - Página no encontrada.');
}
[$class, $method] = $routes[$route];
(new $class())->$method();
