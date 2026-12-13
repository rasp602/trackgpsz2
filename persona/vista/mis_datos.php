<?php
$escapar = static function ($valor): string {
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<style>
.mis-datos {padding:24px 16px;color:#172033}
.mis-datos__card {max-width:1040px;background:#fff;border:1px solid #e0e7ef;border-radius:14px;box-shadow:0 3px 12px #1427460d}
.mis-datos__cabecera {padding:20px;border-bottom:1px solid #e0e7ef}
.mis-datos__cabecera h1 {font-size:26px;margin:0 0 6px}
.mis-datos__cabecera p {color:#475569;margin:0}
.mis-datos__cuerpo {padding:20px}
.mis-datos__cuerpo h2 {font-size:17px;margin:0 0 14px;color:#1e3858}
.mis-datos__grilla {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 18px}
.mis-datos__grilla .form-group {margin:0}
.mis-datos__ancho {grid-column:1/-1}
.mis-datos__acciones {margin-top:18px}
.mis-datos__registro {padding:16px;background:#eef3f8;border-radius:10px;margin-top:22px}
.mis-datos__registro dl {margin:0}
.mis-datos__registro dt {font-size:13px;color:#475569}
.mis-datos__registro dd {margin:3px 0 0;overflow-wrap:anywhere}
@media(max-width:600px) {.mis-datos__grilla {grid-template-columns:minmax(0,1fr)}}
</style>

<main class="container-fluid mis-datos" aria-labelledby="titulo-mis-datos">
    <section class="mis-datos__card">
        <header class="mis-datos__cabecera">
            <h1 id="titulo-mis-datos">Mis datos personales</h1>
            <p>Consulta tu ficha y actualiza tus nombres y datos de contacto.</p>
        </header>
        <div class="mis-datos__cuerpo">
            <?php if ($aviso): ?>
                <div class="alert <?= $aviso['exito'] ? 'alert-success' : 'alert-warning' ?>" role="status"><?= $escapar($aviso['mensaje']) ?></div>
            <?php endif; ?>

            <?php if (!$perfil): ?>
                <p>Tu cuenta aún no está vinculada a una ficha personal. Contacta al administrador.</p>
            <?php else: ?>
                <form method="post" action="?c=persona&amp;a=guardarMisDatos">
                    <input type="hidden" name="csrf" value="<?= $escapar($token) ?>">
                    <h2>Datos editables</h2>
                    <div class="mis-datos__grilla">
                        <?php foreach ([
                            ['nombre1Persona', 'Primer nombre', 'given-name', true],
                            ['nombre2Persona', 'Segundo nombre', 'additional-name', false],
                            ['apellido1Persona', 'Primer apellido', 'family-name', true],
                            ['apellido2Persona', 'Segundo apellido', 'off', false],
                            ['nTelefonoPersona', 'Teléfono', 'tel', false],
                            ['direccionPersona', 'Dirección', 'street-address', false],
                        ] as [$campo, $etiqueta, $autocomplete, $requerido]): ?>
                            <div class="form-group<?= $campo === 'direccionPersona' ? ' mis-datos__ancho' : '' ?>">
                                <label for="<?= $campo ?>"><?= $etiqueta ?></label>
                                <input id="<?= $campo ?>" name="<?= $campo ?>" class="form-control"
                                       type="<?= $campo === 'nTelefonoPersona' ? 'tel' : 'text' ?>"
                                       autocomplete="<?= $autocomplete ?>"
                                       value="<?= $escapar($perfil[$campo]) ?>" <?= $requerido ? 'required' : '' ?>>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="mis-datos__acciones">
                        <button type="submit" class="btn btn-primary">Guardar cambios</button>
                    </div>
                </form>

                <section class="mis-datos__registro" aria-labelledby="titulo-datos-registro">
                    <h2 id="titulo-datos-registro">Datos del registro</h2>
                    <dl class="mis-datos__grilla">
                        <?php
                        $estado = ['A' => 'Activo', 'I' => 'Inactivo'];
                        foreach ([
                            'Número de persona' => $perfil['numeroPersona'],
                            'Cédula' => $perfil['cedulaPersona'],
                            'Correo electrónico' => $perfil['emailPersona'],
                            'Fecha de ingreso' => $perfil['fechaIngreso'],
                            'Estado' => $estado[$perfil['estadoPersona']] ?? $perfil['estadoPersona'],
                            'Rol' => $perfil['rol'],
                        ] as $etiqueta => $valor): ?>
                            <div>
                                <dt><?= $escapar($etiqueta) ?></dt>
                                <dd><?= $escapar((string) $valor === '' ? '—' : $valor) ?></dd>
                            </div>
                        <?php endforeach; ?>
                    </dl>
                </section>
            <?php endif; ?>
        </div>
    </section>
</main>
