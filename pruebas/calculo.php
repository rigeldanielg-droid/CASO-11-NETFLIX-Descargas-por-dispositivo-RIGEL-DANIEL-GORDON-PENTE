<?php
declare(strict_types=1);
require __DIR__ . '/../vendor/autoload.php';

use App\{Boleto, Propuesta, Tramo};

foreach (['P01' => [12000, 11500, 5500], 'P02' => [9000, 13000, 0]] as $caso => [$a, $b, $esperado]) {
    $boleto = new Boleto(1, 'B4', 'Centro', [new Tramo(1, 'T1', 9000, 1, $a), new Tramo(2, 'T2', 14000, 2, $b)]);
    $total = Propuesta::crear($boleto, [1, 2])->total();
    echo $caso, ' total=', $total / 100, $total === $esperado ? ' OK' : ' FALLA', PHP_EOL;
}
