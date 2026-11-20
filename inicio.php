<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;

Auth::requireLogin();

$user = Auth::user();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio · <?= e(config()['app']['name']) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="app-body">
    <header class="topbar">
        <div class="topbar-brand">
            <div class="auth-logo auth-logo-sm">B</div>
            <span>Balosoft</span>
        </div>
        <div class="topbar-user">
            <span><?= e($user['nombre']) ?></span>
            <a class="btn btn-ghost" href="<?= e(url('logout.php')) ?>">Cerrar sesión</a>
        </div>
    </header>

    <main class="app-main">
        <div class="card welcome">
            <h1>¡Bienvenido, <?= e($user['nombre']) ?>!</h1>
            <p>Has iniciado sesión en <strong>Balosoft</strong>.</p>
            <ul class="meta-list">
                <li><span>Usuario</span><strong><?= e($user['usuario']) ?></strong></li>
                <li><span>Correo</span><strong><?= e($user['email']) ?></strong></li>
            </ul>
            <p class="muted">Este es el módulo de inicio. Desde aquí se agregarán los demás módulos del sistema.</p>
        </div>
    </main>
</body>
</html>
