<div class="container-fluid">
    <h2>Crear usuario</h2>

    <?php if ($aviso): ?>
        <div class="alert alert-<?= $h($aviso['tipo']) ?>" role="alert"><?= $h($aviso['mensaje']) ?></div>
    <?php endif; ?>

    <?php if (!$datos['personas']): ?>
        <p role="status">No hay personas disponibles para asignarles una cuenta.</p>
        <a class="btn btn-default" href="?c=usuarios&amp;a=menuUsuario">Volver a usuarios</a>
    <?php else: ?>

        
        <form action="?c=usuarios&amp;a=Guardar" method="post" style="max-width: 640px">
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">

            <div class="form-group">
                <label for="usuario-persona">Persona</label>
                <select id="usuario-persona" name="idPersona" class="form-control" required>
                    <option value="">Selecciona una persona</option>
                    <?php foreach ($datos['personas'] as $persona): ?>
                        <?php
                        $correo = trim((string) $persona['emailPersona']);
                        $nombreCompleto = trim($persona['nombre1Persona'] . ' ' . $persona['apellido1Persona']);
                        $correoValido = filter_var($correo, FILTER_VALIDATE_EMAIL) !== false;
                        ?>
                        <option value="<?= (int) $persona['idPersona'] ?>" data-correo="<?= $h($correo) ?>"
                                <?= $correoValido ? '' : 'disabled' ?>>
                            <?= $h($nombreCompleto . ' · C.I. ' . $persona['cedulaPersona'] . ($correoValido ? '' : ' · Correo pendiente de corregir')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="usuario-correo">Correo electrónico</label>
                <input id="usuario-correo" type="email" class="form-control" readonly aria-describedby="usuario-correo-ayuda">
                <p id="usuario-correo-ayuda" class="help-block">Se toma de la ficha de la persona.</p>
            </div>

            <div class="form-group">
                <label for="usuario-nivel">Nivel</label>
                <select id="usuario-nivel" name="nivel" class="form-control" required>
                    <?php foreach ($niveles as $valor => $nombre): ?>
                        <option value="<?= $h($valor) ?>" <?= $valor === 'U' ? 'selected' : '' ?>><?= $h($nombre) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="usuario-clave">Contraseña</label>
                <input id="usuario-clave" name="clave" type="password" class="form-control" autocomplete="new-password" required>
            </div>

            <button class="btn btn-primary" type="submit">Crear usuario</button>
            <a class="btn btn-default" href="?c=usuarios&amp;a=menuUsuario">Cancelar</a>
        </form>

        <script>
        (() => {
            const personas = document.getElementById('usuario-persona');
            const correo = document.getElementById('usuario-correo');
            function mostrarCorreo() {
                const opcion = personas.options[personas.selectedIndex];
                correo.value = opcion ? opcion.dataset.correo || '' : '';
            }
            personas.addEventListener('change', mostrarCorreo);
            window.addEventListener('pageshow', mostrarCorreo);
            mostrarCorreo();
        })();
        </script>
    <?php endif; ?>
</div>
