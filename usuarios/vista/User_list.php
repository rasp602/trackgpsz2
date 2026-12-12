<div class="container-fluid">
    <h2>Usuarios</h2>

    <?php if ($aviso): ?>
        <div class="alert alert-<?= $h($aviso['tipo']) ?>" role="alert"><?= $h($aviso['mensaje']) ?></div>
    <?php endif; ?>

    <form action="handler.php" method="get" class="form-inline" style="margin: 16px 0">
        <input type="hidden" name="c" value="usuarios">
        <input type="hidden" name="a" value="menuUsuario">
        <label for="buscar-usuario">Buscar usuario</label>
        <input id="buscar-usuario" class="form-control" name="buscar" type="search"
               value="<?= $h($datos['buscar']) ?>" placeholder="Nombre, documento o correo">
        <button class="btn btn-default" type="submit">Buscar</button>
        <?php if ($datos['buscar'] !== ''): ?>
            <a class="btn btn-default" href="?c=usuarios&amp;a=menuUsuario">Limpiar</a>
        <?php endif; ?>
        <?php if ($puedeGestionar): ?>
            <a class="btn btn-primary" href="?c=usuarios&amp;a=Crud">Crear usuario</a>
        <?php endif; ?>
    </form>

    <?php if (isset($datos['error'])): ?>
        <div class="alert alert-danger" role="alert"><?= $h($datos['error']) ?></div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover">
                <thead class="bg-primary">
                    <tr>
                        <th scope="col">Documento</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Correo</th>
                        <th scope="col">Nivel</th>
                        <?php if ($puedeGestionar): ?><th scope="col">Acciones</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($datos['filas'] as $fila): ?>
                        <tr>
                            <td><?= $h($fila['documento']) ?></td>
                            <td><?= $h(trim($fila['nombre'] . ' ' . $fila['apellido'])) ?></td>
                            <td><?= $h($fila['email'] ?? 'Sin cuenta') ?></td>
                            <td><?= $h($niveles[$fila['nivel'] ?? ''] ?? ($fila['nivel'] ?? '—')) ?></td>
                            <?php if ($puedeGestionar): ?>
                            <td>
                                <a class="btn btn-default btn-sm" href="?c=usuarios&amp;a=Crud&amp;idUsuario=<?= (int) $fila['idUsuario'] ?>">Editar</a>
                                <form action="?c=usuarios&amp;a=Eliminar" method="post" style="display:inline"
                                      onsubmit="return confirm('¿Eliminar este usuario?');">
                                    <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                                    <input type="hidden" name="idUsuario" value="<?= (int) $fila['idUsuario'] ?>">
                                    <button class="btn btn-danger btn-sm" type="submit">Eliminar</button>
                                </form>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$datos['filas']): ?>
                        <tr><td colspan="<?= $puedeGestionar ? 5 : 4 ?>">No se encontraron usuarios.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <p><?= (int) $datos['total'] ?> resultados · Página <?= (int) $datos['pagina'] ?> de <?= (int) $datos['paginas'] ?></p>
        <?php if ($datos['paginas'] > 1): ?>
            <?php $urlPagina = static fn ($p) => '?' . http_build_query(['c' => 'usuarios', 'a' => 'menuUsuario', 'buscar' => $datos['buscar'], 'pagina' => $p]); ?>
            <nav aria-label="Páginas de usuarios">
                <?php if ($datos['pagina'] > 1): ?>
                    <a class="btn btn-default" href="<?= $h($urlPagina($datos['pagina'] - 1)) ?>">Anterior</a>
                <?php endif; ?>
                <?php if ($datos['pagina'] < $datos['paginas']): ?>
                    <a class="btn btn-default" href="<?= $h($urlPagina($datos['pagina'] + 1)) ?>">Siguiente</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
</div>