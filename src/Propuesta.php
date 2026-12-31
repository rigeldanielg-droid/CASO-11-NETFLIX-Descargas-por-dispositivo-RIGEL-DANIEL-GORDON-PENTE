<?php
declare(strict_types=1);
namespace App;

final class Propuesta
{
    private const GESTION = 2500; // céntimos
    private array $detalles = [];

    public static function crear(Boleto $boleto, array $tramoIds): self
    {
        if ($tramoIds === []) {
            throw new ErrorNegocio('elige al menos un tramo', 422);
        }
        $p = new self();
        foreach (array_unique($tramoIds) as $id) {
            $t = $boleto->tramo((int) $id);
            if ($t->cotizado === null) {
                throw new ErrorNegocio("cotización vencida en {$t->codigo}", 409);
            }
            $p->detalles[] = new Detalle($t->id, $t->cotizacionId, $t->precio, $t->cotizado);
        }
        return $p;
    }

    /** @return Detalle[] */
    public function detalles(): array
    {
        return $this->detalles;
    }

    public function diferencias(): int
    {
        return array_sum(array_map(fn (Detalle $d) => $d->diferencia(), $this->detalles));
    }

    // fuera del bucle: se cobra una sola vez
    public function cargo(): int
    {
        return $this->diferencias() > 0 ? self::GESTION : 0;
    }

    public function total(): int
    {
        return $this->diferencias() + $this->cargo();
    }
}
