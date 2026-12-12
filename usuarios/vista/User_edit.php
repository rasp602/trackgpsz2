<?php
$perfil = $datos['perfil'];
$requiereClave = empty($perfil['id_user']);
$campos = [
    'documento' => ['Documento', 'text', true],
    'nombre' => ['Nombre', 'text', true],
    'apellido' => ['Apellido', 'text', true],
    'tipo' => ['Tipo de documento', 'text', false],
    'telefono' => ['Teléfono', 'tel', false],
    'edad' => ['Edad', 'number', false],
    'tipoT' => ['Tipo de trabajador', 'text', false],
    'email' => ['Correo o identificador de acceso', 'text', true]
];
?>
<div class="container-fluid">
    <h2><?= $datos['id'] ? 'Editar usuario' : 'Crear usuario' ?></h2>
    <?php if ($aviso): ?>
        <div class="alert alert-<?= $h($aviso['tipo']) ?>" role="alert"><?= $h($aviso['mensaje']) ?></div>
    <?php endif; ?>

    <form action="?c=usuarios&amp;a=Guardar" method="post" style="max-width: 720px">
        <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
        <input type="hidden" name="idUsuario" value="<?= (int) $datos['id'] ?>">

        <div class="row">
            <?php foreach ($campos as $campo => [$texto, $tipo, $obligatorio]): ?>
                <div class="col-sm-6 form-group">
                    <label for="usuario-<?= $h($campo) ?>"><?= $h($texto) ?></label>
                    <input id="usuario-<?= $h($campo) ?>" name="<?= $h($campo) ?>" type="<?= $h($tipo) ?>"
                           class="form-control" value="<?= $h($perfil[$campo] ?? '') ?>"
                           <?= $obligatorio ? 'required' : '' ?>
                           <?= $campo === 'edad' ? 'min="0" max="130"' : '' ?>>
                </div>
            <?php endforeach; ?>

            <div class="col-sm-6 form-group">
                <label for="usuario-genero">Género</label>
                <select id="usuario-genero" name="genero" class="form-control">
                    <option value="">Sin especificar</option>
                    <?php
                    $generos = ['F' => 'Femenino', 'M' => 'Masculino'];
                    $generoActual = $perfil['genero'] ?? '';
                    if ($generoActual !== '' && !isset($generos[$generoActual])) {
                        $generos[$generoActual] = $generoActual;
                    }
                    ?>
                    <?php foreach ($generos as $valor => $nombre): ?>
                        <option value="<?= $h($valor) ?>" <?= $generoActual === $valor ? 'selected' : '' ?>><?= $h($nombre) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-sm-6 form-group">
                <label for="usuario-nivel">Nivel</label>
                <select id="usuario-nivel" name="nivel" class="form-control" required>
                    <?php foreach ($niveles as $valor => $nombre): ?>
                        <option value="<?= $h($valor) ?>" <?= ($perfil['nivel'] ?? 'U') === $valor ? 'selected' : '' ?>><?= $h($nombre) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-sm-12 form-group">
                <label for="usuario-clave"><?= $requiereClave ? 'Contraseña' : 'Nueva contraseña' ?></label>
                <input type="password" id="usuario-clave" name="clave" class="form-control"
                       autocomplete="new-password" <?= $requiereClave ? 'required' : '' ?>>
                <?php if (!$requiereClave): ?>
                    <p class="help-block">Déjala vacía para conservar la contraseña actual.</p>
                <?php endif; ?>
            </div>
        </div>
        <button class="btn btn-primary" type="submit">Guardar</button>
        <a class="btn btn-default" href="?c=usuarios&amp;a=menuUsuario">Cancelar</a>
    </form>
</div>
</div>