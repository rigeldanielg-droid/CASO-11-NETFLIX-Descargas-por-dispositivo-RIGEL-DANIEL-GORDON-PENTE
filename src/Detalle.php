<?php
declare(strict_types=1);
namespace App;

final class Detalle
{
    public function __construct(
        public readonly int $tramoId,
        public readonly int $cotizacionId,
        public readonly int $anterior,
        public readonly int $nuevo,
    ) {
    }

    public function diferencia(): int
    {
        return max(0, $this->nuevo - $this->anterior);
    }
}
