<?php
declare(strict_types=1);
namespace App;

final class ReporteCsv extends Reporte
{
    public function generar(): string
    {
        $f = fopen('php://temp', 'r+');
        foreach ([self::COLUMNAS, ...$this->datos()] as $fila) {
            fputcsv($f, $fila, ',', '"', '');
        }
        rewind($f);
        return stream_get_contents($f);
    }
}
