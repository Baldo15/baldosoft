# Balosoft

Aplicativo web en **PHP 8.4**. Primer módulo: **inicio de sesión**.

## Requisitos
- XAMPP con PHP 8.4 y MySQL/MariaDB
- Proyecto ubicado en `C:\xampp\htdocs\balosoft`

## Instalación

1. **Crear la base de datos.** Abre phpMyAdmin (`http://localhost/phpmyadmin`) →
   pestaña *Importar* → selecciona `sql/schema.sql` → *Continuar*.
   (O por consola: `mysql -u root -p < sql/schema.sql`.)

2. **Configurar la conexión.** Si tu usuario `root` de MySQL tiene contraseña,
   edítala en [`app/config.php`](app/config.php) en `db.pass`.

3. **Abrir la aplicación:** `http://localhost/balosoft/`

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
