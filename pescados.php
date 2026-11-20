<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;
use Balosoft\Empresa;
use Balosoft\Especie;
use Balosoft\LotePez;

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
        redirect('pescados.php?empresa_id=' . $empresaId);
    }

    $accion = (string) ($_POST['accion'] ?? '');

    if ($accion === 'eliminar') {
        LotePez::eliminar($empresaId, (int) ($_POST['lote_id'] ?? 0));
        flash('ok', 'Lote eliminado.');
        redirect('pescados.php?empresa_id=' . $empresaId);
    }

    if ($accion === 'crear') {
        $errores = LotePez::crear($empresaId, $_POST);
        if ($errores === []) {
            flash('ok', 'Lote de pescado creado.');
            redirect('pescados.php?empresa_id=' . $empresaId);
        }
    }
}

$especiesPez = Especie::porFincaYTipo($empresaId, 'pez');
$lotes       = LotePez::porFinca($empresaId);
$titulo      = 'Pescados · ' . $finca['nombre'];
$activo      = 'empresas';

/** Antigüedad del lote en meses desde la siembra. */
function meses_desde(string $fecha): string
{
    $d = date_diff(date_create($fecha), date_create('today'));
    $m = $d->y * 12 + $d->m;
    return $m <= 0 ? ($d->days . ' días') : ($m . ' mes' . ($m > 1 ? 'es' : ''));
}

require __DIR__ . '/partials/header.php';
?>
    <div class="page-head">
        <a class="back-link" href="<?= e(url('finca.php?empresa_id=' . $empresaId)) ?>">&larr; <?= e($finca['nombre']) ?></a>
        <h1>Pescados</h1>
    </div>

    <div class="grid-2">
        <section class="card">
            <h2>Nuevo lote</h2>
            <?php foreach ($errores as $error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endforeach; ?>

            <?php if ($especiesPez === []): ?>
                <div class="alert alert-error">
                    Primero crea una especie de tipo <strong>Pez</strong> en la
                    <a href="<?= e(url('finca.php?empresa_id=' . $empresaId)) ?>">finca</a>.
                </div>
            <?php else: ?>
                <form method="post" action="<?= e(url('pescados.php?empresa_id=' . $empresaId)) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="accion" value="crear">
                    <label class="field">
                        <span>Especie</span>
                        <select name="especie_id" required>
                            <option value="" disabled selected>Selecciona…</option>
                            <?php foreach ($especiesPez as $esp): ?>
                                <option value="<?= (int) $esp['especie_id'] ?>"><?= e($esp['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Nombre del lote / estanque</span>
                        <input type="text" name="nombre" placeholder="Estanque 1" required>
                    </label>
                    <label class="field">
                        <span>Fecha de siembra</span>
                        <input type="date" name="fecha_siembra" value="<?= e(date('Y-m-d')) ?>" required>
                    </label>
                    <label class="field">
                        <span>Cantidad inicial (alevinos)</span>
                        <input type="number" name="cantidad_inicial" min="0" step="1">
                    </label>
                    <label class="field">
                        <span>Notas</span>
                        <textarea name="notas" rows="2"></textarea>
                    </label>
                    <button type="submit" class="btn btn-primary">Crear lote</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2>Lotes (<?= count($lotes) ?>)</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>ID</th><th>Lote</th><th>Especie</th><th>Siembra</th><th>Edad</th><th>Estado</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php if ($lotes === []): ?>
                            <tr><td colspan="7" class="muted">Aún no hay lotes.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($lotes as $l): ?>
                            <tr>
                                <td><?= (int) $l['lote_id'] ?></td>
                                <td><a href="<?= e(url('lote_pez.php?empresa_id=' . $empresaId . '&lote_id=' . $l['lote_id'])) ?>"><?= e($l['nombre']) ?></a></td>
                                <td><?= e($l['especie']) ?></td>
                                <td><?= e($l['fecha_siembra']) ?></td>
                                <td><?= e(meses_desde($l['fecha_siembra'])) ?></td>
                                <td><span class="badge badge-estado-<?= $l['estado'] === 'activo' ? 'activo' : 'vendido' ?>"><?= e(LotePez::ESTADOS[$l['estado']]) ?></span></td>
                                <td class="actions">
                                    <a class="btn btn-sm" href="<?= e(url('lote_pez.php?empresa_id=' . $empresaId . '&lote_id=' . $l['lote_id'])) ?>">Abrir</a>
                                    <form method="post" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="lote_id" value="<?= (int) $l['lote_id'] ?>">
                                        <button class="btn btn-sm btn-danger"
                                                onclick="return confirm('¿Eliminar el lote y todos sus registros y ventas?');">Eliminar</button>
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
