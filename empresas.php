<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;
use Balosoft\Empresa;

Auth::requireAdmin();

$errores = [];
$form    = ['nombre' => '', 'nit' => '', 'tipo' => '', 'direccion' => '', 'telefono' => '', 'activo' => '1'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('error', 'La sesión expiró. Vuelve a intentarlo.');
        redirect('empresas.php');
    }

    $accion = (string) ($_POST['accion'] ?? '');

    if (in_array($accion, ['activar', 'desactivar', 'eliminar'], true)) {
        $id = (int) ($_POST['empresa_id'] ?? 0);
        match ($accion) {
            'activar'    => Empresa::cambiarEstado($id, true),
            'desactivar' => Empresa::cambiarEstado($id, false),
            'eliminar'   => Empresa::eliminar($id),
        };
        flash('ok', 'Operación realizada correctamente.');
        redirect('empresas.php');
    }

    if ($accion === 'crear') {
        $form = [
            'nombre'    => trim((string) ($_POST['nombre'] ?? '')),
            'nit'       => trim((string) ($_POST['nit'] ?? '')),
            'tipo'      => (string) ($_POST['tipo'] ?? ''),
            'direccion' => trim((string) ($_POST['direccion'] ?? '')),
            'telefono'  => trim((string) ($_POST['telefono'] ?? '')),
            'activo'    => isset($_POST['activo']) ? '1' : '0',
        ];

        $errores = Empresa::crear($form);

        if ($errores === []) {
            flash('ok', 'Empresa registrada correctamente.');
            redirect('empresas.php');
        }
    }
}

$empresas = Empresa::todas();
$titulo   = 'Empresas';
$activo   = 'empresas';

require __DIR__ . '/partials/header.php';
?>
    <div class="page-head">
        <h1>Empresas</h1>
    </div>

    <div class="grid-2">
        <section class="card">
            <h2>Nueva empresa</h2>

            <?php foreach ($errores as $error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="post" action="<?= e(url('empresas.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="accion" value="crear">

                <label class="field">
                    <span>Nombre</span>
                    <input type="text" name="nombre" value="<?= e($form['nombre']) ?>" required>
                </label>

                <label class="field">
                    <span>Tipo de empresa</span>
                    <select name="tipo" required>
                        <option value="" disabled <?= $form['tipo'] === '' ? 'selected' : '' ?>>Selecciona…</option>
                        <?php foreach (Empresa::TIPOS as $t): ?>
                            <option value="<?= e($t) ?>" <?= $form['tipo'] === $t ? 'selected' : '' ?>>
                                <?= e(ucfirst($t)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="field">
                    <span>NIT / Identificación</span>
                    <input type="text" name="nit" value="<?= e($form['nit']) ?>">
                </label>
                <label class="field">
                    <span>Dirección</span>
                    <input type="text" name="direccion" value="<?= e($form['direccion']) ?>">
                </label>
                <label class="field">
                    <span>Teléfono</span>
                    <input type="text" name="telefono" value="<?= e($form['telefono']) ?>">
                </label>
                <label class="check">
                    <input type="checkbox" name="activo" <?= $form['activo'] === '1' ? 'checked' : '' ?>>
                    <span>Activa</span>
                </label>

                <button type="submit" class="btn btn-primary">Registrar empresa</button>
            </form>
        </section>

        <section class="card">
            <h2>Listado (<?= count($empresas) ?>)</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Tipo</th>
                            <th>NIT</th>
                            <th>Teléfono</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($empresas === []): ?>
                            <tr><td colspan="7" class="muted">Aún no hay empresas registradas.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($empresas as $emp): ?>
                            <tr>
                                <td><?= (int) $emp['empresa_id'] ?></td>
                                <td><?= e($emp['nombre']) ?></td>
                                <td>
                                    <span class="chip chip-<?= e($emp['tipo']) ?>"><?= e(ucfirst($emp['tipo'])) ?></span>
                                </td>
                                <td><?= e($emp['nit'] ?? '—') ?></td>
                                <td><?= e($emp['telefono'] ?? '—') ?></td>
                                <td>
                                    <?php if ((int) $emp['activo'] === 1): ?>
                                        <span class="badge badge-ok">Activa</span>
                                    <?php else: ?>
                                        <span class="badge badge-off">Inactiva</span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <?php if ($emp['tipo'] === 'rural'): ?>
                                        <a class="btn btn-sm" href="<?= e(url('finca.php?empresa_id=' . $emp['empresa_id'])) ?>">Gestionar finca</a>
                                    <?php endif; ?>
                                    <form method="post" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="empresa_id" value="<?= (int) $emp['empresa_id'] ?>">
                                        <?php if ((int) $emp['activo'] === 1): ?>
                                            <button class="btn btn-sm" name="accion" value="desactivar">Desactivar</button>
                                        <?php else: ?>
                                            <button class="btn btn-sm" name="accion" value="activar">Activar</button>
                                        <?php endif; ?>
                                        <button
                                            class="btn btn-sm btn-danger"
                                            name="accion"
                                            value="eliminar"
                                            onclick="return confirm('¿Eliminar esta empresa? Esta acción no se puede deshacer.');">Eliminar</button>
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
