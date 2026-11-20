<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;
use Balosoft\Empresa;
use Balosoft\Cultivo;
use Balosoft\Venta;

Auth::requireLogin();

$empresaId = (int) ($_GET['empresa_id'] ?? 0);
Auth::requireFinca($empresaId);
$cultivoId = (int) ($_GET['cultivo_id'] ?? 0);
$finca     = Empresa::encontrar($empresaId);

if ($finca === null || $finca['tipo'] !== 'rural') {
    flash('error', 'La finca indicada no existe o no es una empresa rural.');
    redirect('empresas.php');
}

$cultivo = Cultivo::encontrar($empresaId, $cultivoId);
if ($cultivo === null) {
    flash('error', 'El cultivo no existe en esta finca.');
    redirect('cultivos.php?empresa_id=' . $empresaId);
}

$volver = 'cultivo.php?empresa_id=' . $empresaId . '&cultivo_id=' . $cultivoId;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('error', 'La sesión expiró. Vuelve a intentarlo.');
        redirect($volver);
    }

    switch ((string) ($_POST['accion'] ?? '')) {
        case 'estado':
            Cultivo::cambiarEstado($empresaId, $cultivoId, (string) ($_POST['estado'] ?? ''));
            flash('ok', 'Estado actualizado.');
            break;

        case 'aplicacion':
            $ok = Cultivo::agregarAplicacion($cultivoId, $_POST);
            flash($ok ? 'ok' : 'error', $ok ? 'Aplicación registrada.' : 'Datos de aplicación inválidos.');
            break;

        case 'venta':
            $ok = Venta::crear($empresaId, ['cultivo_id' => $cultivoId], $_POST);
            flash($ok ? 'ok' : 'error', $ok ? 'Venta registrada.' : 'Datos de venta inválidos.');
            break;

        case 'eliminar_venta':
            Venta::eliminar($empresaId, (int) ($_POST['venta_id'] ?? 0));
            flash('ok', 'Venta eliminada.');
            break;
    }
    redirect($volver);
}

$aplicaciones = Cultivo::aplicaciones($cultivoId);
$ventas       = Venta::porCultivo($cultivoId);
$totales      = Venta::totalesCultivo($cultivoId);
$hoy          = date('Y-m-d');
$titulo       = 'Cultivo ' . $cultivo['nombre'];
$activo       = 'empresas';

$tiposApl = Cultivo::TIPOS_APLICACION;

require __DIR__ . '/partials/header.php';
?>
    <div class="page-head">
        <a class="back-link" href="<?= e(url('cultivos.php?empresa_id=' . $empresaId)) ?>">&larr; Cultivos</a>
        <h1><?= e($cultivo['nombre']) ?> <span class="chip chip-agricola"><?= e($cultivo['especie']) ?></span></h1>
        <p class="muted">
            Siembra: <?= e($cultivo['fecha_siembra']) ?>
            · Área: <?= $cultivo['area'] !== null ? e(number_format((float) $cultivo['area'], 2)) . ' ha' : '—' ?>
            · Estado: <?= e(Cultivo::ESTADOS[$cultivo['estado']]) ?>
        </p>
    </div>

    <div class="animal-top">
        <div class="card">
            <h2>Estado del cultivo</h2>
            <form method="post" class="inline-estado" action="<?= e(url($volver)) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="accion" value="estado">
                <select name="estado">
                    <?php foreach (Cultivo::ESTADOS as $v => $etq): ?>
                        <option value="<?= e($v) ?>" <?= $cultivo['estado'] === $v ? 'selected' : '' ?>><?= e($etq) ?></option>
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
                <h2>Aplicaciones (abonos, fumigaciones…)</h2>
                <form method="post" class="row-form" action="<?= e(url($volver)) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="accion" value="aplicacion">
                    <input type="date" name="fecha" value="<?= e($hoy) ?>" required>
                    <select name="tipo" required>
                        <?php foreach ($tiposApl as $v => $etq): ?>
                            <option value="<?= e($v) ?>"><?= e($etq) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="producto" placeholder="Producto" required>
                    <input type="text" name="cantidad" placeholder="Cantidad (ej. 50 kg)">
                    <input type="number" name="costo" step="0.01" min="0" placeholder="Costo (opc.)">
                    <button class="btn btn-sm btn-primary">Agregar</button>
                </form>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Fecha</th><th>Tipo</th><th>Producto</th><th>Cantidad</th><th>Costo</th></tr></thead>
                        <tbody>
                            <?php if ($aplicaciones === []): ?><tr><td colspan="5" class="muted">Sin aplicaciones.</td></tr><?php endif; ?>
                            <?php foreach ($aplicaciones as $a): ?>
                                <tr>
                                    <td><?= e($a['fecha']) ?></td>
                                    <td><?= e($tiposApl[$a['tipo']] ?? $a['tipo']) ?></td>
                                    <td><?= e($a['producto']) ?></td>
                                    <td><?= e($a['cantidad'] ?? '—') ?></td>
                                    <td><?= $a['costo'] !== null ? e(moneda($a['costo'])) : '—' ?></td>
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
