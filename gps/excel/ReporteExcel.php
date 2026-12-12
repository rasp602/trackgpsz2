<?php
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

if (!isset($dispositivos)) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../../vendor/autoload.php';

$excel = new Spreadsheet();
$hoja = $excel->getActiveSheet();
$hoja->setTitle('Dispositivos GPS');
$hoja->fromArray(['IMEI', 'SIM Card', 'Marca', 'Modelo', 'Descripción', 'Bus', 'Placa'], null, 'A1');
$hoja->getStyle('A1:G1')->getFont()->setBold(true);
$hoja->freezePane('A2');
foreach (range('A', 'G') as $columna) {
    $hoja->getColumnDimension($columna)->setAutoSize(true);
}
$fila = 2;
foreach ($dispositivos as $gps) {
    $valores = [$gps->imei, $gps->simCard, $gps->marca, $gps->modelo,
        $gps->descripcion, $gps->numeroBus, $gps->placaBus];
    foreach (range('A', 'G') as $indice => $columna) {
        $hoja->setCellValueExplicit($columna . $fila, (string) ($valores[$indice] ?? ''), DataType::TYPE_STRING);
    }
    $fila++;
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="dispositivos_gps_' . date('Y-m-d') . '.xlsx"');
header('Cache-Control: no-store');
(new Xlsx($excel))->save('php://output');
