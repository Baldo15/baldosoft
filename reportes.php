<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;
use Balosoft\Empresa;
use Balosoft\Reporte;

Auth::requireAdmin();

$empresas = Empresa::todas();

// Rango por defecto: lo que va del mes actual.
$desde     = (string) ($_GET['desde'] ?? date('Y-m-01'));
$hasta     = (string) ($_GET['hasta'] ?? date('Y-m-d'));
$empresaId = (int) ($_GET['empresa_id'] ?? 0);

$errorRango = null;
if (!fecha_valida($desde) || !fecha_valida($hasta)) {
    $errorRango = 'Selecciona un rango de fechas válido.';
    $desde = date('Y-m-01');
    $hasta = date('Y-m-d');
} elseif ($desde > $hasta) {
    $errorRango = 'La fecha inicial no puede ser mayor que la final.';
    [$desde, $hasta] = [$hasta, $desde];
}

$r = Reporte::resumen($empresaId, $desde, $hasta);

$nombreFinca = 'Todas las fincas';
foreach ($empresas as $emp) {
    if ((int) $emp['empresa_id'] === $empresaId) {
        $nombreFinca = $emp['nombre'];
    }
}

$titulo = 'Reportes';
$activo = 'reportes';

require __DIR__ . '/partials/header.php';
?>
    <div class="page-head">
        <h1>Reportes</h1>
        <p class="muted">Resumen financiero y de producción por rango de fechas.</p>
    </div>

    <?php if ($errorRango): ?>
        <div class="alert alert-error"><?= e($errorRango) ?></div>
    <?php endif; ?>

    <section class="card">
        <form method="get" action="<?= e(url('reportes.php')) ?>" class="row-form">
            <label class="field" style="margin:0">
                <span>Desde</span>
                <input type="date" name="desde" value="<?= e($desde) ?>" required>
            </label>
            <label class="field" style="margin:0">
                <span>Hasta</span>
                <input type="date" name="hasta" value="<?= e($hasta) ?>" required>
            </label>
            <label class="field" style="margin:0">
                <span>Finca</span>
                <select name="empresa_id">
                    <option value="0">Todas las fincas</option>
                    <?php foreach ($empresas as $emp): ?>
                        <?php if ($emp['tipo'] !== 'rural') { continue; } ?>
                        <option value="<?= (int) $emp['empresa_id'] ?>" <?= $empresaId === (int) $emp['empresa_id'] ? 'selected' : '' ?>>
                            <?= e($emp['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <button type="submit" class="btn btn-primary" style="align-self:end">Generar</button>
        </form>
    </section>

    <p class="muted" style="margin:16px 0 8px">
        <strong><?= e($nombreFinca) ?></strong> · <?= e($desde) ?> a <?= e($hasta) ?>
    </p>

    <div class="stat-grid">
        <div class="stat-card stat-ingreso">
            <span>Ingresos (ventas)</span>
            <strong><?= e(moneda($r['ingresos']['total'])) ?></strong>
        </div>
        <div class="stat-card stat-gasto">
            <span>Gastos</span>
            <strong><?= e(moneda($r['gastos']['total'])) ?></strong>
        </div>
        <div class="stat-card <?= $r['balance'] >= 0 ? 'stat-ingreso' : 'stat-gasto' ?>">
            <span>Balance</span>
            <strong><?= e(moneda($r['balance'])) ?></strong>
        </div>
    </div>

    <div class="grid-2" style="margin-top:20px">
        <section class="card">
            <h2>Ingresos por ventas</h2>
            <ul class="meta-list">
                <li><span>Cultivos</span><strong><?= e(moneda($r['ingresos']['cultivos'])) ?></strong></li>
                <li><span>Pescados</span><strong><?= e(moneda($r['ingresos']['pescados'])) ?></strong></li>
                <li><span>Total kilos vendidos</span><strong><?= e(number_format($r['ingresos']['kilos'], 2)) ?> kg</strong></li>
            </ul>
        </section>

        <section class="card">
            <h2>Gastos</h2>
            <ul class="meta-list">
                <li><span>Incidencias (animales)</span><strong><?= e(moneda($r['gastos']['incidencias'])) ?></strong></li>
                <li><span>Aplicaciones (cultivos)</span><strong><?= e(moneda($r['gastos']['aplicaciones'])) ?></strong></li>
            </ul>
        </section>

        <section class="card">
            <h2>Producción del periodo</h2>
            <ul class="meta-list">
                <li><span>Leche</span><strong><?= e(number_format($r['produccion']['leche_litros'], 2)) ?> L</strong></li>
                <li><span>Kilos vendidos</span><strong><?= e(number_format($r['produccion']['kilos_vendidos'], 2)) ?> kg</strong></li>
                <li><span>Comida de peces</span><strong><?= e(number_format($r['produccion']['comida_peces'], 2)) ?> kg</strong></li>
            </ul>
        </section>
    </div>
<?php require __DIR__ . '/partials/footer.php'; ?>
