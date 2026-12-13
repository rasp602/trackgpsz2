<?php
$escapar = static function ($valor): string {
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<style>
.mis-buses {padding: 24px 16px;color:#172033}
.mis-buses__card {background:#fff;border:1px solid #e0e7ef;border-radius:14px;box-shadow:0 3px 12px #1427460d}
.mis-buses__cabecera {padding:20px;display:flex;flex-wrap:wrap;justify-content:space-between;gap:16px;align-items:center}
.mis-buses__cabecera h1 {font-size:26px;margin:0 0 6px}
.mis-buses__resumen {color:#475569;margin:0}
.mis-buses__reportes {display:flex;flex-wrap:wrap;gap:8px}
.mis-buses__tabla {overflow-x:auto}
.mis-buses__tabla table {width:100%;margin:0}
.mis-buses__tabla th {background:#eef3f8;color:#1e3858;white-space:nowrap}
.mis-buses__tabla th,.mis-buses__tabla td {padding:12px 16px;vertical-align:middle;white-space:nowrap}
.mis-buses__estado {display:inline-block;padding:3px 10px;border-radius:999px;background:#e9edf2;color:#354155}
.mis-buses__estado--activo {background:#e7f5ec;color:#176437}
.mis-buses__vacio {margin:0;padding:22px 20px;border-top:1px solid #e0e7ef;color:#475569}
</style>

<main class="container-fluid mis-buses" aria-labelledby="titulo-mis-buses">
    <section class="mis-buses__card">
        <header class="mis-buses__cabecera">
            <div>
                <h1 id="titulo-mis-buses">Mis buses</h1>
                <p class="mis-buses__resumen"><?= count($buses) ?> <?= count($buses) === 1 ? 'bus asignado' : 'buses asignados' ?></p>
            </div>
            <div class="mis-buses__reportes">
                <a class="btn btn-default" href="buses/reportes_pdf/MisBuses.pdf.php">Descargar PDF</a>
                <a class="btn btn-primary" href="buses/excel/MisBuses.xlsx.php">Descargar Excel</a>
            </div>
        </header>

        <?php if (!$buses): ?>
            <p class="mis-buses__vacio"><?= $sinVinculo
                ? 'Tu cuenta aún no está vinculada a una ficha de propietario.'
                : 'Actualmente no tienes buses asignados.' ?></p>
        <?php else: ?>
            <div class="mis-buses__tabla" role="region" aria-label="Listado de mis buses" tabindex="0">
                <table class="table table-striped">
                    <thead><tr>
                        <?php foreach (columnasBusesPropietario() as $columna): ?>
                            <th scope="col"><?= $escapar($columna) ?></th>
                        <?php endforeach; ?>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($buses as $bus): ?>
                            <tr>
                                <?php foreach (datosBusPropietario($bus) as $indice => $valor): ?>
                                    <td>
                                        <?php if ($indice === 3): ?>
                                            <span class="mis-buses__estado<?= (int) $bus['estadoBus'] === 1 ? ' mis-buses__estado--activo' : '' ?>"><?= $escapar($valor) ?></span>
                                        <?php else: ?>
                                            <?= $escapar($valor === '' ? '—' : $valor) ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</main>
