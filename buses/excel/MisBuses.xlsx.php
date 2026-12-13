<?php

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require_once __DIR__ . '/../modelo/acceso_buses.php';
[$pdo, $cuenta] = sesionBuses();
$buses = cargarBusesPropietario($pdo, $cuenta);
session_write_close();

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

$excel = new Spreadsheet();
$hoja = $excel->getActiveSheet();
$hoja->setTitle('Mis buses');
$hoja->fromArray([columnasBusesPropietario()]);
$hoja->getStyle('A1:G1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
$hoja->getStyle('A1:G1')->getFill()
    ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
    ->getStartColor()->setRGB('1E3858');
$hoja->freezePane('A2');
foreach (array_combine(range('A', 'G'), [12, 16, 20, 20, 23, 22, 22]) as $columna => $ancho) {
    $hoja->getColumnDimension($columna)->setWidth($ancho);
}

foreach ($buses as $indice => $bus) {
    $fila = $indice + 2;
    foreach (array_combine(range('A', 'G'), datosBusPropietario($bus)) as $columna => $valor) {
        $hoja->setCellValueExplicit($columna . $fila, $valor, DataType::TYPE_STRING);
    }
}
if (!$buses) {
    $hoja->setCellValue('A2', 'Actualmente no tienes buses asignados.');
} else {
    $hoja->setAutoFilter('A1:G' . (count($buses) + 1));
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="mis-buses.xlsx"');
header('Cache-Control: private, no-store');
(new Xlsx($excel))->save('php://output');
