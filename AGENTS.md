# Contexto y Reglas del Proyecto — Plataforma SaaS Multi-Taller (v3)

## Resumen del Proyecto
Plataforma web **Multi-tenant (SaaS)** en **PHP 8 (MVC ligero, PDO) + MySQL/MariaDB (InnoDB, utf8mb4)** + **Bootstrap 5 (local)** para la gestión de múltiples talleres de motocicletas de forma aislada desde una sola aplicación y una sola base de datos (`taller_saas_db`), independiente de `app-taller.v1`.

## Arquitectura Multi-Tenant
- **Inquilino (`talleres`):** cada taller registrado cuenta con un identificador URL único (`slug`), su propio nombre comercial (reflejado en navbar, login y recibos) y datos 100% aislados mediante `id_taller`.
- **Fuente única de `id_taller`:** `Auth::tallerId()` lee el taller desde la sesión del servidor; nunca se confía en parámetros enviados por el cliente.
- **Integridad en BD (3FN):**
  1. `talleres`: `id_taller` (PK), `nombre`, `slug` (UNIQUE), `activo`, `fecha_registro`.
  2. `usuarios`: `id_usuario` (PK), `id_taller` (FK), `nombre`, `username`, `password_hash`, `rol` (`ENUM('ADMIN','MECANICO')`), `activo`, `ci`, `telefono`, `direccion`, `fecha_nacimiento`, `email`, `especialidad`, `fecha_contratacion`, `foto`. Únicos por taller: `(id_taller, username)` y `(id_taller, ci)`.
  3. `clientes`: `id_cliente` (PK), `id_taller` (FK), `ci`, `nombre_completo`, `telefono`, `fecha_registro`. Único por taller: `(id_taller, ci)`.
  4. `motos`: `id_moto` (PK), `id_taller` (FK), `id_cliente` (FK compuesta), `placa`, `marca`, `modelo`, `anio`, `color`, `foto`. Único por taller: `(id_taller, placa)`.
  5. `repuestos`: `id_repuesto` (PK), `id_taller` (FK), `codigo`, `nombre`, `precio_unitario`, `stock_actual`, `stock_minimo`, `foto`. Único por taller: `(id_taller, codigo)`.
  6. `ordenes_trabajo`: `id_orden` (PK), `id_taller` (FK), `codigo_correlativo`, `id_moto` (FK compuesta), `id_mecanico` (FK compuesta), `fecha_ingreso`, `fecha_entrega`, `falla_reportada`, `diagnostico`, `costo_mano_obra`, `total`, `estado`. Único por taller: `(id_taller, codigo_correlativo)`.
  7. `detalle_repuestos`: `id_detalle` (PK), `id_orden` (FK), `id_repuesto` (FK), `cantidad`, `precio_aplicado`.
  8. `solicitudes_repuestos`: `id_solicitud` (PK), `id_taller` (FK), `id_mecanico` (FK compuesta), `id_orden` (FK NULL), `id_repuesto` (FK NULL), `descripcion`, `cantidad`, `nota`, `estado`, `respuesta`, `fecha_solicitud`, `fecha_respuesta`.
  9. `cobros`: `id_cobro` (PK), `id_taller` (FK), `codigo_recibo` (`REC-YYYY-XXXX`), `id_orden` (FK compuesta, UNIQUE), `id_admin` (FK compuesta), `metodo` (`ENUM('EFECTIVO','QR')`), `referencia`, `monto`, `fecha_cobro`.
  10. `movimientos_caja`: `id_movimiento` (PK), `id_taller` (FK), `tipo` (`ENUM('INGRESO','EGRESO')`), `metodo` (`ENUM('EFECTIVO','QR')`), `concepto`, `monto`, `fecha`, `id_cobro` (FK NULL, UNIQUE), `id_usuario` (FK compuesta).

## Roles y Funcionalidades
- **Portal público:** presentación, registro inmediato de nuevos talleres (arrancan limpios solo con su cuenta `ADMIN`), acceso por enlace propio `?r=login&t=<slug>` y acceso rápido al taller `demo`.
- **ADMIN:** configura su taller (`Mi taller`), CRUD completo de personal (con ficha estética: foto, CI, teléfono, dirección, nacimiento/edad, correo, especialidad, contratación), clientes, motos (con foto), repuestos (con foto) + buzón de solicitudes (insignia roja de pendientes), órdenes, entrega con confirmación de cobro (Efectivo/QR) y recibo imprimible, módulo Caja (día/semana/mes/rango y movimientos manuales confirmados) y reportes (Historial e ingresos; Stock crítico).
- **MECANICO:** consulta sus órdenes asignadas (actualiza diagnóstico/estado sin poder marcar `Entregada`, agrega repuestos), consulta clientes/motos/stock (sin precios), solicita repuestos al buzón y consulta su propia ficha.

## Reglas de Seguridad y Calidad
- Consultas preparadas PDO en todo el proyecto; prohibido concatenar variables en SQL.
- Escape de salidas HTML con `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
- Contraseñas con `password_hash()` (bcrypt) y `password_verify()`, sesiones seguras (`HttpOnly`, `SameSite=Strict`, `use_strict_mode`), CSRF en todo POST.
- Imágenes (motos, repuestos, usuarios) validadas por contenido real (`getimagesize()`), máx. 2 MB (JPG/PNG/WebP), nombre aleatorio y `uploads/.htaccess` bloqueando ejecución de scripts. Efecto hover zoom (`img.foto-zoom` + popup en `app.js`).
- Fechas en formato latinoamericano `dd/mm/aaaa` y `dd/mm/aaaa HH:mm` (zona `America/La_Paz`).
- Dependencias frontend (`Bootstrap 5.3.3`) almacenadas localmente en `app/public/assets/vendor/` (sin dependencia de internet).
