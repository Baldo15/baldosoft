# Balosoft

Aplicativo web en **PHP 8.4**. Primer módulo: **inicio de sesión**.

## Requisitos
- XAMPP con PHP 8.4 (extensión `pdo_pgsql` habilitada en `php.ini`)
- PostgreSQL (probado con PostgreSQL 18) y pgAdmin4
- Proyecto ubicado en `C:\xampp\htdocs\balosoft`

## Instalación

1. **Crear la base de datos** (una vez), conectado a la base `postgres`:
   ```sql
   CREATE DATABASE balosoft WITH ENCODING 'UTF8' TEMPLATE template0;
   ```

2. **Importar la tabla.** En pgAdmin4 abre `sql/schema.sql` sobre la base
   `balosoft` y ejecútalo, o por consola:
   ```
   psql -U postgres -d balosoft -f sql/schema.sql
   ```

3. **Configurar la conexión** en [`app/config.php`](app/config.php): usuario,
   contraseña y puerto de tu PostgreSQL (`db.pass`).

4. **Reiniciar Apache** en el panel de XAMPP (para que cargue `pdo_pgsql`).

5. **Abrir la aplicación:** `http://localhost/balosoft/`

## Credenciales de prueba
- Usuario: `admin`
- Contraseña: `admin123`

> Cambia esta contraseña después del primer ingreso.

## Estructura
```
balosoft/
├─ app/              Lógica (config, BD, Auth, helpers) — acceso web bloqueado
│  ├─ config.php
│  ├─ Database.php   Conexión PDO (singleton)
│  ├─ Auth.php       Login, logout, protección de rutas
│  ├─ helpers.php    e(), url(), redirect(), CSRF, flash()
│  └─ bootstrap.php  Arranque común + sesión segura
├─ assets/css/style.css
├─ sql/schema.sql    Base de datos + usuario admin
├─ index.php         Redirección según sesión
├─ login.php         Formulario e inicio de sesión
├─ inicio.php        Página protegida (home)
└─ logout.php        Cierre de sesión
```

## Seguridad implementada
- Contraseñas con `password_hash()` (bcrypt) y `password_verify()`.
- Token **CSRF** en el formulario de login.
- `session_regenerate_id()` al iniciar sesión (anti fijación de sesión).
- Cookies de sesión `HttpOnly` y `SameSite=Lax`.
- Consultas preparadas (PDO) contra inyección SQL.
- Codificación UTF‑8 de extremo a extremo (`client_encoding=UTF8`) para tildes y ñ.
