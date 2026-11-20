<?php

declare(strict_types=1);

/**
 * Cabecera común de las páginas internas.
 * Variables esperadas: $titulo (string), $activo (string: clave del menú).
 */

use Balosoft\Auth;

$titulo ??= 'Balosoft';
$activo  ??= '';
$usuario   = Auth::user();

if (Auth::esAdmin()) {
    $menu = [
        'inicio'   => ['label' => 'Inicio',    'href' => 'inicio.php'],
        'empresas' => ['label' => 'Empresas',  'href' => 'empresas.php'],
        'usuarios' => ['label' => 'Usuarios',  'href' => 'usuarios.php'],
        'reportes' => ['label' => 'Reportes',  'href' => 'reportes.php'],
    ];
} else {
    $menu = ['inicio' => ['label' => 'Inicio', 'href' => 'inicio.php']];
    if (Auth::empresaId() !== null) {
        $menu['empresas'] = ['label' => 'Mi finca', 'href' => 'finca.php?empresa_id=' . Auth::empresaId()];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titulo) ?> · <?= e(config()['app']['name']) ?></title>
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="app-body">
    <header class="topbar">
        <div class="topbar-brand">
            <div class="auth-logo auth-logo-sm">B</div>
            <span>Balosoft</span>
        </div>
        <nav class="topbar-nav">
            <?php foreach ($menu as $clave => $item): ?>
                <a
                    class="nav-link<?= $activo === $clave ? ' is-active' : '' ?>"
                    href="<?= e(url($item['href'])) ?>"><?= e($item['label']) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="topbar-user">
            <span><?= e($usuario['nombre']) ?></span>
            <a class="btn btn-ghost" href="<?= e(url('logout.php')) ?>">Cerrar sesión</a>
        </div>
    </header>
    <main class="app-main app-main-wide">
        <?php if ($ok = flash('ok')): ?>
            <div class="alert alert-ok"><?= e($ok) ?></div>
        <?php endif; ?>
        <?php if ($err = flash('error')): ?>
            <div class="alert alert-error"><?= e($err) ?></div>
        <?php endif; ?>
