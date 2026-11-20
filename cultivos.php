<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;
use Balosoft\Empresa;
use Balosoft\Especie;
use Balosoft\Cultivo;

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
        redirect('cultivos.php?empresa_id=' . $empresaId);
    }

    $accion = (string) ($_POST['accion'] ?? '');

    if ($accion === 'eliminar') {
        Cultivo::eliminar($empresaId, (int) ($_POST['cultivo_id'] ?? 0));
        flash('ok', 'Cultivo eliminado.');
        redirect('cultivos.php?empresa_id=' . $empresaId);
    }

    if ($accion === 'crear') {
        $errores = Cultivo::crear($empresaId, $_POST);
        if ($errores === []) {
            flash('ok', 'Cultivo creado.');
            redirect('cultivos.php?empresa_id=' . $empresaId);
        }
    }
}

$especiesAgri = Especie::porFincaYTipo($empresaId, 'agricola');
$cultivos     = Cultivo::porFinca($empresaId);
$titulo       = 'Cultivos · ' . $finca['nombre'];
$activo       = 'empresas';

require __DIR__ . '/partials/header.php';
?>
    <div class="page-head">
        <a class="back-link" href="<?= e(url('finca.php?empresa_id=' . $empresaId)) ?>">&larr; <?= e($finca['nombre']) ?></a>
        <h1>Cultivos</h1>
    </div>

    <div class="grid-2">
        <section class="card">
            <h2>Nuevo cultivo</h2>
            <?php foreach ($errores as $error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endforeach; ?>

            <?php if ($especiesAgri === []): ?>
                <div class="alert alert-error">
                    Primero crea una especie de tipo <strong>Agrícola</strong> en la
                    <a href="<?= e(url('finca.php?empresa_id=' . $empresaId)) ?>">finca</a>.
                </div>
            <?php else: ?>
                <form method="post" action="<?= e(url('cultivos.php?empresa_id=' . $empresaId)) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="accion" value="crear">
                    <label class="field">
                        <span>Especie</span>
                        <select name="especie_id" required>
                            <option value="" disabled selected>Selecciona…</option>
                            <?php foreach ($especiesAgri as $esp): ?>
                                <option value="<?= (int) $esp['especie_id'] ?>"><?= e($esp['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Nombre / lote</span>
                        <input type="text" name="nombre" placeholder="Lote norte" required>
                    </label>
                    <label class="field">
                        <span>Fecha de siembra</span>
                        <input type="date" name="fecha_siembra" value="<?= e(date('Y-m-d')) ?>" required>
                    </label>
                    <label class="field">
                        <span>Área (hectáreas)</span>
                        <input type="number" name="area" step="0.01" min="0">
                    </label>
                    <label class="field">
                        <span>Notas</span>
                        <textarea name="notas" rows="2"></textarea>
                    </label>
                    <button type="submit" class="btn btn-primary">Crear cultivo</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2>Cultivos (<?= count($cultivos) ?>)</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>ID</th><th>Cultivo</th><th>Especie</th><th>Siembra</th><th>Área</th><th>Estado</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php if ($cultivos === []): ?>
                            <tr><td colspan="7" class="muted">Aún no hay cultivos.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($cultivos as $c): ?>
                            <tr>
                                <td><?= (int) $c['cultivo_id'] ?></td>
                                <td><a href="<?= e(url('cultivo.php?empresa_id=' . $empresaId . '&cultivo_id=' . $c['cultivo_id'])) ?>"><?= e($c['nombre']) ?></a></td>
                                <td><?= e($c['especie']) ?></td>
                                <td><?= e($c['fecha_siembra']) ?></td>
                                <td><?= $c['area'] !== null ? e(number_format((float) $c['area'], 2)) . ' ha' : '—' ?></td>
                                <td><span class="badge badge-estado-<?= $c['estado'] === 'activo' ? 'activo' : 'vendido' ?>"><?= e(Cultivo::ESTADOS[$c['estado']]) ?></span></td>
                                <td class="actions">
                                    <a class="btn btn-sm" href="<?= e(url('cultivo.php?empresa_id=' . $empresaId . '&cultivo_id=' . $c['cultivo_id'])) ?>">Abrir</a>
                                    <form method="post" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="cultivo_id" value="<?= (int) $c['cultivo_id'] ?>">
                                        <button class="btn btn-sm btn-danger"
                                                onclick="return confirm('¿Eliminar el cultivo y sus aplicaciones y ventas?');">Eliminar</button>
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
