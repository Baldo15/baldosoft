<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;

Auth::requireLogin();

$user   = Auth::user();
$titulo = 'Inicio';
$activo = 'inicio';

require __DIR__ . '/partials/header.php';
?>
    <div class="card welcome">
        <h1>¡Bienvenido, <?= e($user['nombre']) ?>!</h1>
        <p>Panel de control financiero de <strong>Balosoft</strong>.</p>
        <div class="module-grid">
            <?php if (Auth::esAdmin()): ?>
                <a class="module-card" href="<?= e(url('empresas.php')) ?>">
                    <h2>Empresas</h2>
                    <p>Registra empresas rurales y urbanas.</p>
                </a>
                <a class="module-card" href="<?= e(url('usuarios.php')) ?>">
                    <h2>Usuarios</h2>
                    <p>Crea usuarios y asigna roles y fincas.</p>
                </a>
                <a class="module-card" href="<?= e(url('reportes.php')) ?>">
                    <h2>Reportes</h2>
                    <p>Resumen financiero y de producción por fechas.</p>
                </a>
            <?php elseif (Auth::empresaId() !== null): ?>
                <a class="module-card" href="<?= e(url('finca.php?empresa_id=' . Auth::empresaId())) ?>">
                    <h2>Mi finca</h2>
                    <p>Registra animales, gastos y producción.</p>
                </a>
            <?php else: ?>
                <p class="muted">Tu usuario aún no tiene una finca asignada. Contacta al administrador.</p>
            <?php endif; ?>
        </div>
    </div>
<?php require __DIR__ . '/partials/footer.php'; ?>
