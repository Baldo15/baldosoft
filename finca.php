<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;
use Balosoft\Empresa;
use Balosoft\Especie;

Auth::requireLogin();

$empresaId = (int) ($_GET['empresa_id'] ?? 0);
Auth::requireFinca($empresaId);
$finca     = Empresa::encontrar($empresaId);

if ($finca === null || $finca['tipo'] !== 'rural') {
    flash('error', 'La finca indicada no existe o no es una empresa rural.');
    redirect('empresas.php');
}

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('error', 'La sesión expiró. Vuelve a intentarlo.');
        redirect('finca.php?empresa_id=' . $empresaId);
    }

    $accion = (string) ($_POST['accion'] ?? '');

    if ($accion === 'crear_especie') {
        $errores = Especie::crear($empresaId, [
            'nombre' => $_POST['nombre'] ?? '',
            'tipo'   => $_POST['tipo'] ?? '',
        ]);
        if ($errores === []) {
            flash('ok', 'Especie agregada.');
            redirect('finca.php?empresa_id=' . $empresaId);
        }
    }

    if ($accion === 'eliminar_especie') {
        $msg = Especie::eliminar($empresaId, (int) ($_POST['especie_id'] ?? 0));
        flash($msg === null ? 'ok' : 'error', $msg ?? 'Especie eliminada.');
        redirect('finca.php?empresa_id=' . $empresaId);
    }
}

$especies = Especie::porFinca($empresaId);
$titulo   = 'Finca ' . $finca['nombre'];
$activo   = 'empresas';

require __DIR__ . '/partials/header.php';
?>
    <div class="page-head">
        <a class="back-link" href="<?= e(url('empresas.php')) ?>">&larr; Empresas</a>
        <h1><?= e($finca['nombre']) ?> <span class="chip chip-rural">Rural</span></h1>
        <p class="muted">
            <?= e($finca['nit'] ?? 'Sin NIT') ?> · <?= e($finca['direccion'] ?? 'Sin dirección') ?>
        </p>
    </div>

    <div class="grid-2">
        <section class="card">
            <h2>Nueva especie</h2>
            <?php foreach ($errores as $error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="post" action="<?= e(url('finca.php?empresa_id=' . $empresaId)) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="accion" value="crear_especie">
                <label class="field">
                    <span>Nombre</span>
                    <input type="text" name="nombre" placeholder="Tilapia, Bovino, Maíz…" required>
                </label>
                <label class="field">
                    <span>Tipo</span>
                    <select name="tipo" required>
                        <option value="" disabled selected>Selecciona…</option>
                        <?php foreach (Especie::ETIQUETAS as $valor => $etq): ?>
                            <option value="<?= e($valor) ?>"><?= e($etq) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="btn btn-primary">Agregar especie</button>
            </form>

            <div class="module-grid" style="margin-top:22px">
                <a class="module-card" href="<?= e(url('animales.php?empresa_id=' . $empresaId)) ?>">
                    <h2>Ganado</h2>
                    <p>Animales, celo, leche e incidencias.</p>
                </a>
                <a class="module-card" href="<?= e(url('pescados.php?empresa_id=' . $empresaId)) ?>">
                    <h2>Pescados</h2>
                    <p>Lotes, registro mensual y ventas.</p>
                </a>
                <a class="module-card" href="<?= e(url('cultivos.php?empresa_id=' . $empresaId)) ?>">
                    <h2>Cultivos</h2>
                    <p>Siembras, abonos y ventas.</p>
                </a>
            </div>
        </section>

        <section class="card">
            <h2>Especies (<?= count($especies) ?>)</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>ID</th><th>Nombre</th><th>Tipo</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php if ($especies === []): ?>
                            <tr><td colspan="4" class="muted">Aún no hay especies.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($especies as $esp): ?>
                            <tr>
                                <td><?= (int) $esp['especie_id'] ?></td>
                                <td><?= e($esp['nombre']) ?></td>
                                <td><span class="chip chip-<?= e($esp['tipo']) ?>"><?= e(Especie::ETIQUETAS[$esp['tipo']]) ?></span></td>
                                <td class="actions">
                                    <form method="post" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="accion" value="eliminar_especie">
                                        <input type="hidden" name="especie_id" value="<?= (int) $esp['especie_id'] ?>">
                                        <button class="btn btn-sm btn-danger"
                                                onclick="return confirm('¿Eliminar la especie? Solo se puede si no tiene animales o cultivos asociados.');">Eliminar</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
<?php require __DIR__ . '/partials/footer.php'; ?>
