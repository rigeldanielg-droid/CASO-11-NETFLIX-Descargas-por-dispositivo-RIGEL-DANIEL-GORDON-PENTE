<?php
declare(strict_types=1);
namespace App;

interface Repositorio
{
    public function transaccion(callable $fn): mixed;
    public function solicitud(int $id, bool $bloquear = false): array;
    public function boleto(int $id, bool $bloquear = false): Boleto;
    public function envio(int $cuenta, string $clave): ?array;
    public function tramosDeVersion(int $sol, int $num): array;
    public function crearSolicitud(Boleto $b, int $autor): int;
    public function guardarVersion(int $sol, int $num, string $estado, Propuesta|int $p, int $usuario, string $motivo): void;
    public function aplicarPrecios(Propuesta $p): void;
    public function guardarEnvio(int $cuenta, string $clave, int $sol, string $huella, string $comprobante): void;
}
