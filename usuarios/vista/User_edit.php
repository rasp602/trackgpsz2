<?php $perfil = $datos['perfil']; ?>
<div class="container-fluid">
    <h2>Editar usuario</h2>

    <?php if ($aviso): ?>
        <div class="alert alert-<?= $h($aviso['tipo']) ?>" role="alert"><?= $h($aviso['mensaje']) ?></div>
    <?php endif; ?>

    <form action="?c=usuarios&amp;a=Guardar" method="post" style="max-width: 640px">
        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
        <input type="hidden" name="idUsuario" value="<?= (int) $datos['id'] ?>">

        <div class="form-group">
            <label for="usuario-email">Correo o identificador de acceso</label>
            <input id="usuario-email" name="email" type="text" class="form-control"
                   autocomplete="username" value="<?= $h($perfil['email'] ?? '') ?>" required>
        </div>

        <div class="form-group">
            <label for="usuario-nivel">Nivel</label>
            <select id="usuario-nivel" name="nivel" class="form-control" required>
                <?php foreach ($niveles as $valor => $nombre): ?>
                    <option value="<?= $h($valor) ?>" <?= ($perfil['nivel'] ?? '') === $valor ? 'selected' : '' ?>>
                        <?= $h($nombre) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="usuario-clave">Nueva contraseña</label>
            <input id="usuario-clave" name="clave" type="password" class="form-control"
                   autocomplete="new-password" aria-describedby="usuario-clave-ayuda">
            <p id="usuario-clave-ayuda" class="help-block">Déjala vacía para conservar la contraseña actual.</p>
        </div>

        <button class="btn btn-primary" type="submit">Guardar cambios</button>
        <a class="btn btn-default" href="?c=usuarios&amp;a=menuUsuario">Cancelar</a>
    </form>
</div>
</div>