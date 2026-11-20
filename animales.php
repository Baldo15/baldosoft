<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;
use Balosoft\Empresa;
use Balosoft\Especie;
use Balosoft\Animal;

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
        redirect('animales.php?empresa_id=' . $empresaId);
    }

    $accion = (string) ($_POST['accion'] ?? '');

    if (in_array($accion, ['estado', 'eliminar'], true)) {
        $id = (int) ($_POST['animal_id'] ?? 0);
        if ($accion === 'estado') {
            Animal::cambiarEstado($empresaId, $id, (string) ($_POST['estado'] ?? ''));
        } else {
            Animal::eliminar($empresaId, $id);
        }
        flash('ok', 'Operación realizada.');
        redirect('animales.php?empresa_id=' . $empresaId);
    }

    if ($accion === 'crear') {
        $errores = Animal::crear($empresaId, $_POST, $_FILES['foto'] ?? null);
        if ($errores === []) {
            flash('ok', 'Animal registrado.');
            redirect('animales.php?empresa_id=' . $empresaId);
        }
    }
}

$especiesGanado = Especie::porFincaYTipo($empresaId, 'ganado');
$hembras        = Animal::hembrasDeFinca($empresaId);
$animales       = Animal::porFinca($empresaId);
$titulo         = 'Ganado · ' . $finca['nombre'];
$activo         = 'empresas';

/** Calcula una edad legible a partir de la fecha de nacimiento. */
function edad_legible(?string $fecha): string
{
    if (empty($fecha)) {
        return '—';
    }
    $nac = date_create($fecha);
    if ($nac === false) {
        return '—';
    }
    $d = date_diff($nac, date_create('today'));
    if ($d->y > 0) {
        return $d->y . ' año' . ($d->y > 1 ? 's' : '') . ($d->m ? " {$d->m} m" : '');
    }
    if ($d->m > 0) {
        return $d->m . ' mes' . ($d->m > 1 ? 'es' : '');
    }
    return $d->days . ' día' . ($d->days === 1 ? '' : 's');
}

require __DIR__ . '/partials/header.php';
?>
    <div class="page-head">
        <a class="back-link" href="<?= e(url('finca.php?empresa_id=' . $empresaId)) ?>">&larr; <?= e($finca['nombre']) ?></a>
        <h1>Ganado</h1>
    </div>

    <div class="grid-2">
        <section class="card">
            <h2>Nuevo animal</h2>

            <?php foreach ($errores as $error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endforeach; ?>

            <?php if ($especiesGanado === []): ?>
                <div class="alert alert-error">
                    Primero crea una especie de tipo <strong>Ganado</strong> en la
                    <a href="<?= e(url('finca.php?empresa_id=' . $empresaId)) ?>">finca</a>.
                </div>
            <?php else: ?>
                <form method="post" action="<?= e(url('animales.php?empresa_id=' . $empresaId)) ?>" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="accion" value="crear">

                    <label class="field">
                        <span>Especie</span>
                        <select name="especie_id" required>
                            <option value="" disabled selected>Selecciona…</option>
                            <?php foreach ($especiesGanado as $esp): ?>
                                <option value="<?= (int) $esp['especie_id'] ?>"><?= e($esp['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Nombre / identificación</span>
                        <input type="text" name="nombre" required>
                    </label>
                    <label class="field">
                        <span>Sexo</span>
                        <select name="sexo" required>
                            <option value="" disabled selected>Selecciona…</option>
                            <?php foreach (Animal::SEXOS as $v => $etq): ?>
                                <option value="<?= e($v) ?>"><?= e($etq) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Fecha de nacimiento</span>
                        <input type="date" name="fecha_nacimiento">
                    </label>
                    <label class="field">
                        <span>Madre (hembra en el sistema)</span>
                        <select name="madre_id">
                            <option value="">— Sin registrar —</option>
                            <?php foreach ($hembras as $h): ?>
                                <option value="<?= (int) $h['animal_id'] ?>"><?= e($h['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Padre</span>
                        <input type="text" name="padre" placeholder="Nombre del padre">
                    </label>
                    <label class="field">
                        <span>Foto</span>
                        <input type="file" name="foto" accept="image/jpeg,image/png,image/webp">
                    </label>
                    <label class="field">
                        <span>Notas</span>
                        <textarea name="notas" rows="2"></textarea>
                    </label>

                    <button type="submit" class="btn btn-primary">Registrar animal</button>
                </form>
            <?php endif; ?>
        </section>

        <section class="card">
            <h2>Animales (<?= count($animales) ?>)</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>ID</th><th>Foto</th><th>Nombre</th><th>Especie</th><th>Sexo</th><th>Edad</th><th>Estado</th><th></th></tr>
                    </thead>
                    <tbody>
                        <?php if ($animales === []): ?>
                            <tr><td colspan="8" class="muted">Aún no hay animales.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($animales as $a): ?>
                            <tr>
                                <td><?= (int) $a['animal_id'] ?></td>
                                <td>
                                    <?php if (!empty($a['foto'])): ?>
                                        <img class="thumb" src="<?= e(url($a['foto'])) ?>" alt="">
                                    <?php else: ?>
                                        <span class="thumb thumb-empty">—</span>
                                    <?php endif; ?>
                                </td>
                                <td><a href="<?= e(url('animal.php?empresa_id=' . $empresaId . '&animal_id=' . $a['animal_id'])) ?>"><?= e($a['nombre']) ?></a></td>
                                <td><?= e($a['especie']) ?></td>
                                <td><span class="chip chip-sexo-<?= e($a['sexo']) ?>"><?= e(Animal::SEXOS[$a['sexo']]) ?></span></td>
                                <td><?= e(edad_legible($a['fecha_nacimiento'])) ?></td>
                                <td><span class="badge badge-estado-<?= e($a['estado']) ?>"><?= e(Animal::ESTADOS[$a['estado']]) ?></span></td>
                                <td class="actions">
                                    <a class="btn btn-sm" href="<?= e(url('animal.php?empresa_id=' . $empresaId . '&animal_id=' . $a['animal_id'])) ?>">Ficha</a>
                                    <form method="post" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="animal_id" value="<?= (int) $a['animal_id'] ?>">
                                        <button class="btn btn-sm btn-danger"
                                                onclick="return confirm('¿Eliminar este animal y todos sus registros?');">Eliminar</button>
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
