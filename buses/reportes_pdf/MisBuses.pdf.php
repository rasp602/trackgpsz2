<?php

require_once __DIR__ . '/../modelo/acceso_buses.php';
[$pdo, $cuenta] = sesionBuses();
$buses = cargarBusesPropietario($pdo, $cuenta);
session_write_close();

require_once dirname(__DIR__, 2) . '/fpdf/fpdf.php';

class MisBusesPDF extends FPDF
{
    private $anchos = [24, 34, 43, 38, 53, 41, 44];

    public function texto(string $valor): string
    {
        return iconv('UTF-8', 'Windows-1252//TRANSLIT', $valor) ?: '';
    }

    public function Header()
    {
        $this->SetFont('Arial', 'B', 17);
        $this->SetTextColor(23, 32, 51);
        $this->Cell(0, 12, 'Mis buses', 0, 1);
        $this->Ln(3);
        $this->SetFont('Arial', 'B', 9);
        $this->SetFillColor(30, 56, 88);
        $this->SetTextColor(255, 255, 255);
        $this->fila(columnasBusesPropietario());
        $this->SetTextColor(23, 32, 51);
        $this->SetFont('Arial', '', 9);
    }

    public function fila(array $valores): void
    {
        foreach ($valores as $i => $valor) {
            $texto = $this->texto($valor);
            $limite = $this->anchos[$i] - 4;
            if ($this->GetStringWidth($texto) > $limite) {
                while ($this->GetStringWidth($texto . '...') > $limite) {
                    $texto = substr($texto, 0, -1);
                }
                $texto .= '...';
            }
            $this->Cell($this->anchos[$i], 8, $texto, 0, 0, 'L', true);
        }
        $this->Ln();
    }

    public function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 10, $this->texto('Página ' . $this->PageNo()), 0, 0, 'R');
    }
}

$pdf = new MisBusesPDF('L', 'mm', 'A4');
$pdf->SetMargins(10, 10, 10);
$pdf->AddPage();
if (!$buses) {
    $pdf->Cell(0, 10, 'Actualmente no tienes buses asignados.', 0, 1);
}

foreach ($buses as $i => $bus) {
    $tono = $i % 2 ? 241 : 255;
    $pdf->SetFillColor($tono, $tono, 255);
    $pdf->fila(datosBusPropietario($bus));
}

$bytes = $pdf->Output('S');
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="mis-buses.pdf"');
header('Cache-Control: private, no-store');
echo $bytes;
