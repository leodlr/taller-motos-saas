# Plataforma SaaS Multi-Taller — Control de Órdenes e Inventario de Motos (v3)

Versión **Multi-tenant (SaaS)** del sistema de gestión para talleres de motocicletas (UAJMS — Ingeniería Informática). Independiente de la versión anterior ([taller-motos-uajms](https://github.com/leodlr/taller-motos-uajms)): utiliza su propia base de datos (`taller_saas_db`), soporte offline con Bootstrap local y aislamiento completo por taller.

## Qué aporta esta versión SaaS
- **Página base y registro inmediato:** cualquier dueño de taller puede registrarse, elegir el nombre de su taller y su enlace único (`?r=login&t=mi-taller`), y comenzar a operar al instante con su usuario `ADMIN` inicial desde cero.
- **Personalización del taller (`Mi taller`):** el administrador puede cambiar el nombre comercial del taller en cualquier momento (se actualiza en barra superior, login y recibos) y copiar el enlace de acceso para sus mecánicos.
- **Aislamiento multi-taller en BD (3FN):** una sola base de datos con `id_taller`, claves `UNIQUE` compuestas por taller (`username`, `ci`, `placa`, `codigo`, `OT-AAAA-NNNN`, `REC-AAAA-NNNN`) y llaves foráneas compuestas.
- **Ficha completa del personal:** el administrador registra datos extra para mecánicos y administradores (foto, CI, teléfono, dirección, fecha de nacimiento/edad, correo, especialidad y fecha de contratación).
- **Efecto hover zoom en imágenes:** al pasar el mouse sobre las fotos de motos, repuestos o personal, se muestra una vista ampliada flotante sin salir de la tabla o ficha.
- **Funcionamiento sin internet:** Bootstrap 5 (`bootstrap.min.css` y `bootstrap.bundle.min.js`) incluido localmente en `app/public/assets/vendor/`.
- **Formato latinoamericano:** todas las fechas se muestran como `dd/mm/aaaa` y `dd/mm/aaaa HH:mm` (`America/La_Paz`).

## Credenciales del taller Demo

En la página principal hay acceso directo al taller de demostración (**`demo`**):

| Rol | Usuario | Contraseña |
|---|---|---|
| ADMIN | `admin` | `admin123` |
| MECANICO | `mecanico1` / `mecanico2` | `mecanico123` |

## Puesta en marcha

### Opción A — XAMPP (servidor PHP embebido, recomendado)
1. Inicie **MySQL** desde el panel de XAMPP.
2. Importe la base de datos:
   ```powershell
   d:\programas\xampp\mysql\bin\mysql.exe -uroot --default-character-set=utf8mb4 < database.sql
   ```
   *(En instalaciones con XAMPP por defecto, reemplace la ruta por `C:\xampp\mysql\bin\mysql.exe` o importe `database.sql` desde phpMyAdmin).*
3. Inicie el servidor PHP desde la carpeta `app-taller-SaaS`:
   ```powershell
   d:\programas\xampp\php\php.exe -d extension=pdo_mysql -S localhost:8080 -t app\public
   ```
4. Abra http://localhost:8080.

### Opción B — Apache de XAMPP (`htdocs`)
Copie la carpeta `app-taller-SaaS` dentro de `C:\xampp\htdocs\`, importe `database.sql` y abra `http://localhost/app-taller-SaaS/`. Las rutas internas se adaptan automáticamente mediante `BASE_PATH`.

### Opción C — Docker Compose
```powershell
docker compose up -d --build
```
- App web: http://localhost:8080
- MySQL 8.0: puerto `3308` (`database.sql` se carga automáticamente al crear el volumen).

## Estructura

```text
app-taller-SaaS/
├── index.php                     # Redirección a app/public/ para despliegue en Apache/htdocs
├── database.sql                  # Esquema multi-tenant (10 tablas, 3FN) + taller demo
├── Dockerfile                    # PHP 8.2-Apache + pdo_mysql + rewrite
├── docker-compose.yml            # Servicios app (8080) + db (3308)
└── app/
    ├── config/                   # app.php (BASE_PATH, zona horaria) y db.php (PDO)
    ├── public/
    │   ├── index.php             # Front controller y rutas
    │   ├── assets/               # Bootstrap local (vendor/), app.css y app.js
    │   └── uploads/              # Fotos subidas (motos/, repuestos/, usuarios/)
    └── src/
        ├── Core/                 # Auth (multi-taller, CSRF, roles), Controller, Upload, helpers
        ├── Controllers/          # Portal, Auth, Taller, Usuario, Cliente, Moto, Repuesto, Solicitud, Orden, Caja, Reporte
        ├── Models/               # Consultas preparadas filtradas por id_taller
        └── Views/                # Plantillas Bootstrap 5 (públicas y del taller)
```
