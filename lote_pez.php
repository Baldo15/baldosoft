<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;
use Balosoft\Empresa;
use Balosoft\LotePez;
use Balosoft\Venta;

Auth::requireLogin();

$empresaId = (int) ($_GET['empresa_id'] ?? 0);
Auth::requireFinca($empresaId);
$loteId    = (int) ($_GET['lote_id'] ?? 0);
$finca     = Empresa::encontrar($empresaId);

if ($finca === null || $finca['tipo'] !== 'rural') {
    flash('error', 'La finca indicada no existe o no es una empresa rural.');
    redirect('empresas.php');
}

$lote = LotePez::encontrar($empresaId, $loteId);
if ($lote === null) {
    flash('error', 'El lote no existe en esta finca.');
    redirect('pescados.php?empresa_id=' . $empresaId);
}

$volver = 'lote_pez.php?empresa_id=' . $empresaId . '&lote_id=' . $loteId;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('error', 'La sesión expiró. Vuelve a intentarlo.');
        redirect($volver);
    }

    switch ((string) ($_POST['accion'] ?? '')) {
        case 'estado':
            LotePez::cambiarEstado($empresaId, $loteId, (string) ($_POST['estado'] ?? ''));
            flash('ok', 'Estado actualizado.');
            break;

        case 'registro':
            $errs = LotePez::guardarRegistro($loteId, $_POST);
            flash($errs === [] ? 'ok' : 'error', $errs === [] ? 'Registro mensual guardado.' : $errs[0]);
            break;

        case 'venta':
            $ok = Venta::crear($empresaId, ['lote_id' => $loteId], $_POST);
            flash($ok ? 'ok' : 'error', $ok ? 'Venta registrada.' : 'Datos de venta inválidos.');
            break;

        case 'eliminar_venta':
            Venta::eliminar($empresaId, (int) ($_POST['venta_id'] ?? 0));
            flash('ok', 'Venta eliminada.');
            break;
    }
    redirect($volver);
}

$registros = LotePez::registros($loteId);
$ventas    = Venta::porLote($loteId);
$totales   = Venta::totalesLote($loteId);
$mesActual = date('Y-m');
$hoy       = date('Y-m-d');
$titulo    = 'Lote ' . $lote['nombre'];
$activo    = 'empresas';

require __DIR__ . '/partials/header.php';
?>
    <div class="page-head">
        <a class="back-link" href="<?= e(url('pescados.php?empresa_id=' . $empresaId)) ?>">&larr; Pescados</a>
        <h1><?= e($lote['nombre']) ?> <span class="chip chip-pez"><?= e($lote['especie']) ?></span></h1>
        <p class="muted">
            Siembra: <?= e($lote['fecha_siembra']) ?>
            · Cantidad inicial: <?= e($lote['cantidad_inicial'] ?? '—') ?>
            · Estado: <?= e(LotePez::ESTADOS[$lote['estado']]) ?>
        </p>
    </div>

    <div class="animal-top">
        <div class="card">
            <h2>Estado del lote</h2>
            <form method="post" class="inline-estado" action="<?= e(url($volver)) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="accion" value="estado">
                <select name="estado">
                    <?php foreach (LotePez::ESTADOS as $v => $etq): ?>
                        <option value="<?= e($v) ?>" <?= $lote['estado'] === $v ? 'selected' : '' ?>><?= e($etq) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-sm">Actualizar</button>
            </form>

            <div class="meta-list" style="margin-top:18px">
                <li style="display:flex;justify-content:space-between;padding:10px 14px;background:var(--bg);border-radius:9px">
                    <span>Kilos vendidos</span><strong><?= e(number_format($totales['kilos'], 2)) ?></strong>
                </li>
                <li style="display:flex;justify-content:space-between;padding:10px 14px;background:var(--bg);border-radius:9px;margin-top:10px">
                    <span>Ingresos</span><strong><?= e(moneda($totales['total'])) ?></strong>
                </li>
            </div>
        </div>

        <div class="animal-registros">
            <section class="card">
                <h2>Registro mensual</h2>
                <p class="muted">Comida dada y peso promedio por mes. Si repites el mes, se actualiza.</p>
                <form method="post" class="row-form" action="<?= e(url($volver)) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="accion" value="registro">
                    <input type="month" name="periodo" value="<?= e($mesActual) ?>" required>
                    <input type="number" name="comida_kg" step="0.01" min="0" placeholder="Comida (kg)">
                    <input type="number" name="peso_promedio" step="0.01" min="0" placeholder="Peso prom. (kg)">
                    <input type="text" name="observaciones" placeholder="Observaciones">
                    <button class="btn btn-sm btn-primary">Guardar</button>
                </form>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Mes</th><th>Comida (kg)</th><th>Peso prom. (kg)</th><th>Observaciones</th></tr></thead>
                        <tbody>
                            <?php if ($registros === []): ?><tr><td colspan="4" class="muted">Sin registros.</td></tr><?php endif; ?>
                            <?php foreach ($registros as $r): ?>
                                <tr>
                                    <td><?= e($r['periodo']) ?></td>
                                    <td><?= $r['comida_kg'] !== null ? e(number_format((float) $r['comida_kg'], 2)) : '—' ?></td>
                                    <td><?= $r['peso_promedio'] !== null ? e(number_format((float) $r['peso_promedio'], 2)) : '—' ?></td>
                                    <td><?= e($r['observaciones'] ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <h2>Ventas</h2>
                <form method="post" class="row-form" action="<?= e(url($volver)) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="accion" value="venta">
                    <input type="date" name="fecha" value="<?= e($hoy) ?>" required>
                    <input type="number" name="kilos" step="0.01" min="0" placeholder="Kilos" required>
                    <input type="number" name="valor_kilo" step="0.01" min="0" placeholder="Valor/kg" required>
                    <input type="text" name="comprador" placeholder="Comprador (opc.)">
                    <button class="btn btn-sm btn-primary">Registrar</button>
                </form>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Fecha</th><th>Kilos</th><th>Valor/kg</th><th>Total</th><th>Comprador</th><th></th></tr></thead>
                        <tbody>
                            <?php if ($ventas === []): ?><tr><td colspan="6" class="muted">Sin ventas.</td></tr><?php endif; ?>
                            <?php foreach ($ventas as $v): ?>
                                <tr>
                                    <td><?= e($v['fecha']) ?></td>
                                    <td><?= e(number_format((float) $v['kilos'], 2)) ?></td>
                                    <td><?= e(moneda($v['valor_kilo'])) ?></td>
                                    <td><?= e(moneda($v['total'])) ?></td>
                                    <td><?= e($v['comprador'] ?? '—') ?></td>
                                    <td class="actions">
                                        <form method="post" class="inline">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="accion" value="eliminar_venta">
                                            <input type="hidden" name="venta_id" value="<?= (int) $v['venta_id'] ?>">
                                            <button class="btn btn-sm btn-danger" onclick="return confirm('¿Eliminar venta?');">×</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
<?php require __DIR__ . '/partials/footer.php'; ?>
