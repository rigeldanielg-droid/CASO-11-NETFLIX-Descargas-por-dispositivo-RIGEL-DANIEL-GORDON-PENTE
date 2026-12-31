<?php
declare(strict_types=1);
namespace App;

final class ReporteHtml extends Reporte
{
    public function generar(): string
    {
        $fila = fn (array $f) => '<tr><td>' . implode('</td><td>', array_map('htmlspecialchars', $f)) . '</td></tr>';
        return '<table>' . $fila(self::COLUMNAS) . implode('', array_map($fila, $this->datos())) . '</table>';
    }
}
