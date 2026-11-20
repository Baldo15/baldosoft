<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;

// Si ya hay sesión, no mostramos el login.
if (Auth::check()) {
    redirect('inicio.php');
}

$errores    = [];
$identifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password   = (string) ($_POST['password'] ?? '');

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errores[] = 'La sesión expiró. Vuelve a intentarlo.';
    } elseif ($identifier === '' || $password === '') {
        $errores[] = 'Ingresa tu usuario y contraseña.';
    } elseif (Auth::attempt($identifier, $password)) {
        redirect('inicio.php');
    } else {
        $errores[] = 'Credenciales incorrectas o cuenta inactiva.';
    }
}

$flashError = flash('error');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión · <?= e(config()['app']['name']) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="auth-body">
    <main class="auth-card">
        <div class="auth-brand">
            <div class="auth-logo">B</div>
            <h1>Balosoft</h1>
            <p>Inicia sesión para continuar</p>
        </div>

        <?php if ($flashError): ?>
            <div class="alert alert-error"><?= e($flashError) ?></div>
        <?php endif; ?>

        <?php foreach ($errores as $error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endforeach; ?>

        <form method="post" action="<?= e(url('login.php')) ?>" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

            <label class="field">
                <span>Usuario o correo</span>
                <input
                    type="text"
                    name="identifier"
                    value="<?= e($identifier) ?>"
                    autocomplete="username"
                    autofocus
                    required>
            </label>

            <label class="field">
                <span>Contraseña</span>
                <input
                    type="password"
                    name="password"
                    autocomplete="current-password"
                    required>
            </label>

            <button type="submit" class="btn btn-primary">Ingresar</button>
        </form>

        <p class="auth-hint">Usuario de prueba: <strong>admin</strong> / <strong>admin123</strong></p>
    </main>
</body>
</html>
