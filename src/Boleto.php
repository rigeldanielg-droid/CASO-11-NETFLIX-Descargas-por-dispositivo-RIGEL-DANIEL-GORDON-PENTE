<?php
declare(strict_types=1);
namespace App;

final class Boleto
{
    /** @param Tramo[] $tramos */
    public function __construct(
        public readonly int $id,
        public readonly string $codigo,
        public readonly string $sede,
        public readonly array $tramos,
    ) {
    }

    public function tramo(int $id): Tramo
    {
        foreach ($this->tramos as $t) {
            if ($t->id === $id) {
                return $t;
            }
        }
        throw new ErrorNegocio('el tramo no pertenece al boleto', 409);
    }
}
