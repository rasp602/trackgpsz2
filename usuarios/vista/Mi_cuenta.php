<style>
.mi-cuenta {padding:24px 16px;color:#172033}
.mi-cuenta__card {max-width:1040px;background:#fff;border:1px solid #e0e7ef;border-radius:14px;box-shadow:0 3px 12px #1427460d}
.mi-cuenta__cabecera {padding:20px;border-bottom:1px solid #e0e7ef}
.mi-cuenta__cabecera h1 {font-size:26px;margin:0}
.mi-cuenta__cuerpo {padding:20px}
.mi-cuenta__registro {margin:0 0 22px;padding:16px;background:#eef3f8;border-radius:10px;display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:14px}
.mi-cuenta__registro dt {font-size:13px;color:#475569}
.mi-cuenta__registro dd {margin:4px 0 0;overflow-wrap:anywhere}
.mi-cuenta__ayuda {margin:6px 0 0;color:#475569;font-size:13px}
.mi-cuenta__form {max-width:560px}
.mi-cuenta__form h2 {font-size:17px;margin:0 0 14px;color:#1e3858}
@media(max-width:600px) {.mi-cuenta__registro {grid-template-columns:minmax(0,1fr)}}
</style>

<main class="container-fluid mi-cuenta" aria-labelledby="titulo-mi-cuenta">
    <section class="mi-cuenta__card">
        <header class="mi-cuenta__cabecera">
            <h1 id="titulo-mi-cuenta">Mi cuenta</h1>
        </header>

        <div class="mi-cuenta__cuerpo">
            <?php if ($aviso): ?>
                <div class="alert alert-<?= $h($aviso['tipo']) ?>" role="status"><?= $h($aviso['mensaje']) ?></div>
            <?php endif; ?>

            <dl class="mi-cuenta__registro">
                <div>
                    <dt>Correo asociado</dt>
                    <dd>
                        <?= $h($datos['cuenta']['email']) ?>
                        <p class="mi-cuenta__ayuda">Para actualizar el correo, contacta a la administración.</p>
                    </dd>
                </div>
                <div>
                    <dt>Nivel</dt>
                    <dd><?= $h($niveles[$datos['cuenta']['nivel']]) ?></dd>
                </div>
            </dl>

            <form class="mi-cuenta__form" method="post" action="?c=usuarios&amp;a=CambiarMiClave">
                <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
                <h2>Cambiar contraseña</h2>

                <div class="form-group">
                    <label for="cuenta-clave-actual">Contraseña actual</label>
                    <input type="password" id="cuenta-clave-actual" name="clave_actual" class="form-control"
                           autocomplete="current-password" required>
                </div>
                <div class="form-group">
                    <label for="cuenta-clave-nueva">Nueva contraseña</label>
                    <input type="password" id="cuenta-clave-nueva" name="clave_nueva" class="form-control"
                           autocomplete="new-password" required>
                </div>
                <div class="form-group">
                    <label for="cuenta-clave-confirmacion">Confirmar nueva contraseña</label>
                    <input type="password" id="cuenta-clave-confirmacion" name="clave_confirmacion" class="form-control"
                           autocomplete="new-password" required>
                </div>

                <button type="submit" class="btn btn-primary">Guardar contraseña</button>
            </form>
        </div>
    </section>
</main>
