<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;
use Balosoft\Empresa;
use Balosoft\Animal;

Auth::requireLogin();

$empresaId = (int) ($_GET['empresa_id'] ?? 0);
Auth::requireFinca($empresaId);
$animalId  = (int) ($_GET['animal_id'] ?? 0);
$finca     = Empresa::encontrar($empresaId);

if ($finca === null || $finca['tipo'] !== 'rural') {
    flash('error', 'La finca indicada no existe o no es una empresa rural.');
    redirect('empresas.php');
}

$animal = Animal::encontrar($empresaId, $animalId);
if ($animal === null) {
    flash('error', 'El animal no existe en esta finca.');
    redirect('animales.php?empresa_id=' . $empresaId);
}

$volver = 'animal.php?empresa_id=' . $empresaId . '&animal_id=' . $animalId;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('error', 'La sesión expiró. Vuelve a intentarlo.');
        redirect($volver);
    }

    $accion   = (string) ($_POST['accion'] ?? '');
    $esHembra = $animal['sexo'] === 'H';

    switch ($accion) {
        case 'estado':
            Animal::cambiarEstado($empresaId, $animalId, (string) ($_POST['estado'] ?? ''));
            flash('ok', 'Estado actualizado.');
            break;

        case 'celo':
            if (!$esHembra) {
                flash('error', 'El celo solo aplica a hembras.');
            } else {
                $ok = Animal::agregarCelo($animalId, (string) ($_POST['fecha'] ?? ''), trim((string) ($_POST['observaciones'] ?? '')));
                flash($ok ? 'ok' : 'error', $ok ? 'Celo registrado.' : 'Datos de celo inválidos.');
            }
            break;

        case 'leche':
            if (!$esHembra) {
                flash('error', 'La leche solo aplica a hembras.');
            } else {
                $ok = Animal::agregarLeche($animalId, (string) ($_POST['fecha'] ?? ''), (string) ($_POST['litros'] ?? ''));
                flash($ok ? 'ok' : 'error', $ok ? 'Producción registrada.' : 'Datos de leche inválidos.');
            }
            break;

        case 'incidencia':
            $ok = Animal::agregarIncidencia($animalId, $_POST);
            flash($ok ? 'ok' : 'error', $ok ? 'Incidencia registrada.' : 'Datos de incidencia inválidos.');
            break;
    }

    redirect($volver);
}

$esHembra     = $animal['sexo'] === 'H';
$celos        = $esHembra ? Animal::listarCelo($animalId) : [];
$leches       = $esHembra ? Animal::listarLeche($animalId) : [];
$incidencias  = Animal::listarIncidencias($animalId);
$hoy          = date('Y-m-d');
$titulo       = 'Ficha · ' . $animal['nombre'];
$activo       = 'empresas';

$tiposIncidencia = ['vacuna' => 'Vacuna', 'alimento' => 'Alimento', 'salud' => 'Salud', 'otro' => 'Otro'];

require __DIR__ . '/partials/header.php';
?>
    <div class="page-head">
        <a class="back-link" href="<?= e(url('animales.php?empresa_id=' . $empresaId)) ?>">&larr; Ganado</a>
        <h1><?= e($animal['nombre']) ?></h1>
    </div>

    <div class="animal-top">
        <div class="card animal-ficha">
            <?php if (!empty($animal['foto'])): ?>
                <img class="animal-foto" src="<?= e(url($animal['foto'])) ?>" alt="Foto de <?= e($animal['nombre']) ?>">
            <?php else: ?>
                <div class="animal-foto animal-foto-empty">Sin foto</div>
            <?php endif; ?>

            <ul class="meta-list">
                <li><span>Especie</span><strong><?= e($animal['especie']) ?></strong></li>
                <li><span>Sexo</span><strong><?= e(Animal::SEXOS[$animal['sexo']]) ?></strong></li>
                <li><span>Nacimiento</span><strong><?= e($animal['fecha_nacimiento'] ?? '—') ?></strong></li>
                <li><span>Madre</span><strong><?= e($animal['madre_nombre'] ?? '—') ?></strong></li>
                <li><span>Padre</span><strong><?= e($animal['padre'] ?? '—') ?></strong></li>
                <li><span>Estado</span><strong><?= e(Animal::ESTADOS[$animal['estado']]) ?></strong></li>
            </ul>

            <?php if (!empty($animal['notas'])): ?>
                <p class="muted"><?= e($animal['notas']) ?></p>
            <?php endif; ?>

            <form method="post" class="inline-estado" action="<?= e(url($volver)) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="accion" value="estado">
                <select name="estado">
                    <?php foreach (Animal::ESTADOS as $v => $etq): ?>
                        <option value="<?= e($v) ?>" <?= $animal['estado'] === $v ? 'selected' : '' ?>><?= e($etq) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-sm">Actualizar estado</button>
            </form>
        </div>

        <div class="animal-registros">
            <?php if ($esHembra): ?>
            <section class="card">
                <h2>Ciclo de celo</h2>
                <form method="post" class="row-form" action="<?= e(url($volver)) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="accion" value="celo">
                    <input type="date" name="fecha" value="<?= e($hoy) ?>" required>
                    <input type="text" name="observaciones" placeholder="Observaciones">
                    <button class="btn btn-sm btn-primary">Agregar</button>
                </form>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Fecha</th><th>Observaciones</th></tr></thead>
                        <tbody>
                            <?php if ($celos === []): ?><tr><td colspan="2" class="muted">Sin registros.</td></tr><?php endif; ?>
                            <?php foreach ($celos as $c): ?>
                                <tr><td><?= e($c['fecha']) ?></td><td><?= e($c['observaciones'] ?? '—') ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card">
                <h2>Producción de leche</h2>
                <form method="post" class="row-form" action="<?= e(url($volver)) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="accion" value="leche">
                    <input type="date" name="fecha" value="<?= e($hoy) ?>" required>
                    <input type="number" name="litros" step="0.01" min="0" placeholder="Litros" required>
                    <button class="btn btn-sm btn-primary">Agregar</button>
                </form>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Fecha</th><th>Litros</th></tr></thead>
                        <tbody>
                            <?php if ($leches === []): ?><tr><td colspan="2" class="muted">Sin registros.</td></tr><?php endif; ?>
                            <?php foreach ($leches as $l): ?>
                                <tr><td><?= e($l['fecha']) ?></td><td><?= e(number_format((float) $l['litros'], 2)) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <?php endif; ?>

            <section class="card">
                <h2>Incidencias</h2>
                <p class="muted">Vacunas, comida comprada, atención de salud y otros movimientos.</p>
                <form method="post" class="row-form" action="<?= e(url($volver)) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="accion" value="incidencia">
                    <input type="date" name="fecha" value="<?= e($hoy) ?>" required>
                    <select name="tipo" required>
                        <?php foreach ($tiposIncidencia as $v => $etq): ?>
                            <option value="<?= e($v) ?>"><?= e($etq) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <input type="text" name="descripcion" placeholder="Descripción" required>
                    <input type="number" name="costo" step="0.01" min="0" placeholder="Costo (opc.)">
                    <button class="btn btn-sm btn-primary">Agregar</button>
                </form>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Fecha</th><th>Tipo</th><th>Descripción</th><th>Costo</th></tr></thead>
                        <tbody>
                            <?php if ($incidencias === []): ?><tr><td colspan="4" class="muted">Sin registros.</td></tr><?php endif; ?>
                            <?php foreach ($incidencias as $i): ?>
                                <tr>
                                    <td><?= e($i['fecha']) ?></td>
                                    <td><?= e($tiposIncidencia[$i['tipo']] ?? $i['tipo']) ?></td>
                                    <td><?= e($i['descripcion']) ?></td>
                                    <td><?= $i['costo'] !== null ? '$' . e(number_format((float) $i['costo'], 2)) : '—' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
<?php require __DIR__ . '/partials/footer.php'; ?>
