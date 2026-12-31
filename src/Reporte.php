<?php
declare(strict_types=1);
namespace App;

abstract class Reporte
{
    protected const COLUMNAS = ['solicitud', 'boleto', 'estado', 'version', 'tramos', 'detalle', 'diferencias', 'gestion', 'total'];

    public function __construct(protected array $filas)
    {
    }

    protected function datos(): array
    {
        $datos = [];
        $suma = 0;
        foreach ($this->filas as $f) {
            if ($f['estado'] === 'confirmada') {
                $suma += $f['total'];
            }
            foreach (['diferencias', 'gestion', 'total'] as $c) {
                $f[$c] = number_format($f[$c] / 100, 2, '.', '');
            }
            $datos[] = array_map(fn ($c) => (string) $f[$c], self::COLUMNAS);
        }
        $datos[] = ['TOTAL CONFIRMADO', '', '', '', '', '', '', '', number_format($suma / 100, 2, '.', '')];
        return $datos;
    }

    abstract public function generar(): string;
}
