<?php
declare(strict_types=1);
namespace App;

final class Tramo
{
    public function __construct(
        public readonly int $id,
        public readonly string $codigo,
        public readonly int $precio,
        public readonly ?int $cotizacionId,
        public readonly ?int $cotizado,
    ) {
    }
}
