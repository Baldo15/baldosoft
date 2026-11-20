<?php

declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';

use Balosoft\Auth;
use Balosoft\Usuario;
use Balosoft\Empresa;

Auth::requireAdmin();

$yoId     = (int) Auth::user()['id'];
$errores  = [];
$form     = ['nombre' => '', 'usuario' => '', 'email' => '', 'activo' => '1', 'rol' => 'operador', 'empresa_id' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        flash('error', 'La sesión expiró. Vuelve a intentarlo.');
        redirect('usuarios.php');
    }

    $accion = (string) ($_POST['accion'] ?? '');

    // --- Acciones sobre un usuario existente ---
    if (in_array($accion, ['activar', 'desactivar', 'eliminar'], true)) {
        $id = (int) ($_POST['usuario_id'] ?? 0);

        if ($id === $yoId) {
            flash('error', 'No puedes modificar tu propia cuenta desde aquí.');
        } else {
            match ($accion) {
                'activar'     => Usuario::cambiarEstado($id, true),
                'desactivar'  => Usuario::cambiarEstado($id, false),
                'eliminar'    => Usuario::eliminar($id),
            };
            flash('ok', 'Operación realizada correctamente.');
        }
        redirect('usuarios.php');
    }

    // --- Crear usuario ---
    if ($accion === 'crear') {
        $form = [
            'nombre'     => trim((string) ($_POST['nombre'] ?? '')),
            'usuario'    => trim((string) ($_POST['usuario'] ?? '')),
            'email'      => trim((string) ($_POST['email'] ?? '')),
            'activo'     => isset($_POST['activo']) ? '1' : '0',
            'rol'        => (string) ($_POST['rol'] ?? 'operador'),
            'empresa_id' => (string) ($_POST['empresa_id'] ?? ''),
        ];

        $errores = Usuario::crear($form + ['password' => (string) ($_POST['password'] ?? '')]);

        if ($errores === []) {
            flash('ok', 'Usuario creado correctamente.');
            redirect('usuarios.php');
        }
    }
}

$usuarios = Usuario::todos();
$empresas = Empresa::todas();
$titulo   = 'Usuarios';
$activo   = 'usuarios';

require __DIR__ . '/partials/header.php';
?>
    <div class="page-head">
        <h1>Usuarios</h1>
    </div>

    <div class="grid-2">
        <section class="card">
            <h2>Nuevo usuario</h2>

            <?php foreach ($errores as $error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endforeach; ?>

            <form method="post" action="<?= e(url('usuarios.php')) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="accion" value="crear">

                <label class="field">
                    <span>Nombre</span>
                    <input type="text" name="nombre" value="<?= e($form['nombre']) ?>" required>
                </label>
                <label class="field">
                    <span>Usuario</span>
                    <input type="text" name="usuario" value="<?= e($form['usuario']) ?>" required>
                </label>
                <label class="field">
                    <span>Correo</span>
                    <input type="email" name="email" value="<?= e($form['email']) ?>" required>
                </label>
                <label class="field">
                    <span>Contraseña</span>
                    <input type="password" name="password" minlength="6" required>
                </label>
                <label class="field">
                    <span>Rol</span>
                    <select name="rol" id="rol-select" onchange="document.getElementById('empresa-field').style.display = this.value === 'operador' ? 'block' : 'none';">
                        <?php foreach (Usuario::ROLES as $v => $etq): ?>
                            <option value="<?= e($v) ?>" <?= $form['rol'] === $v ? 'selected' : '' ?>><?= e($etq) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="field" id="empresa-field" style="<?= $form['rol'] === 'operador' ? '' : 'display:none' ?>">
                    <span>Empresa asignada</span>
                    <select name="empresa_id">
                        <option value="">Selecciona…</option>
                        <?php foreach ($empresas as $emp): ?>
                            <option value="<?= (int) $emp['empresa_id'] ?>" <?= (string) $form['empresa_id'] === (string) $emp['empresa_id'] ? 'selected' : '' ?>>
                                <?= e($emp['nombre']) ?> (<?= e(ucfirst($emp['tipo'])) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="check">
                    <input type="checkbox" name="activo" <?= $form['activo'] === '1' ? 'checked' : '' ?>>
                    <span>Activo</span>
                </label>

                <button type="submit" class="btn btn-primary">Crear usuario</button>
            </form>
        </section>

        <section class="card">
            <h2>Listado (<?= count($usuarios) ?>)</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Usuario</th>
                            <th>Rol</th>
                            <th>Finca</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $u): ?>
                            <?php $esYo = (int) $u['usuario_id'] === $yoId; ?>
                            <tr>
                                <td><?= (int) $u['usuario_id'] ?></td>
                                <td><?= e($u['nombre']) ?></td>
                                <td><?= e($u['usuario']) ?><?= $esYo ? ' <span class="tag">tú</span>' : '' ?></td>
                                <td><span class="chip chip-rol-<?= e($u['rol']) ?>"><?= e(Usuario::ROLES[$u['rol']] ?? $u['rol']) ?></span></td>
                                <td><?= e($u['empresa'] ?? '—') ?></td>
                                <td>
                                    <?php if ((int) $u['activo'] === 1): ?>
                                        <span class="badge badge-ok">Activo</span>
                                    <?php else: ?>
                                        <span class="badge badge-off">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td class="actions">
                                    <?php if ($esYo): ?>
                                        <span class="muted">—</span>
                                    <?php else: ?>
                                        <form method="post" class="inline">
                                            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                            <input type="hidden" name="usuario_id" value="<?= (int) $u['usuario_id'] ?>">
                                            <?php if ((int) $u['activo'] === 1): ?>
                                                <button class="btn btn-sm" name="accion" value="desactivar">Desactivar</button>
                                            <?php else: ?>
                                                <button class="btn btn-sm" name="accion" value="activar">Activar</button>
                                            <?php endif; ?>
                                            <button
                                                class="btn btn-sm btn-danger"
                                                name="accion"
                                                value="eliminar"
                                                onclick="return confirm('¿Eliminar este usuario? Esta acción no se puede deshacer.');">Eliminar</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
<?php require __DIR__ . '/partials/footer.php'; ?>
