<?php
declare(strict_types=1);
namespace App;

final class Servicio
{
    public function __construct(private Repositorio $repo)
    {
    }

    public function registrar(array $u, int $boletoId, array $tramos): int
    {
        $this->exigir($u['rol'] === 'operador');
        return $this->repo->transaccion(function () use ($u, $boletoId, $tramos) {
            $b = $this->repo->boleto($boletoId, true);
            $this->exigir($b->sede === $u['sede']);
            $p = Propuesta::crear($b, $tramos);
            $id = $this->repo->crearSolicitud($b, $u['id']);
            $this->repo->guardarVersion($id, 1, 'revision', $p, $u['id'], '');
            return $id;
        });
    }

    public function operar(array $u, int $id, string $accion, int $version, string $clave, array $tramos, string $motivo): string
    {
        $previa = $this->repo->solicitud($id);
        $this->exigir($u['sede'] === $previa['sede'] && match ($accion) {
            'confirmar', 'devolver' => $u['rol'] === 'supervisor' && $u['id'] !== $previa['autor_id'],
            'reenviar' => $u['id'] === $previa['autor_id'],
            default => false,
        });
        if ($clave === '' || ($accion === 'devolver' && $motivo === '')) {
            throw new ErrorNegocio('falta la clave o el motivo', 422);
        }
        $tramos = array_map('intval', $tramos);
        sort($tramos);
        $huella = hash('sha256', json_encode([$id, $accion, $version, $tramos, $motivo]));

        return $this->repo->transaccion(function () use ($u, $id, $accion, $version, $clave, $tramos, $motivo, $huella) {
            $s = $this->repo->solicitud($id, true);
            // el reenvío se compara antes de revisar la versión
            if ($envio = $this->repo->envio($u['id'], $clave)) {
                return $envio['huella'] === $huella
                    ? $envio['comprobante']
                    : throw new ErrorNegocio('la clave ya se usó con otros datos', 409);
            }
            $esperado = $accion === 'reenviar' ? 'devuelta' : 'revision';
            if ($s['version'] !== $version || $s['estado'] !== $esperado) {
                throw new ErrorNegocio('la versión o el estado cambió', 409);
            }
            $nueva = $version + 1;
            if ($accion === 'devolver') {
                $this->repo->guardarVersion($id, $nueva, 'devuelta', $version, $u['id'], $motivo);
            } else {
                $b = $this->repo->boleto($s['boleto_id'], true);
                $confirma = $accion === 'confirmar';
                $p = Propuesta::crear($b, $confirma ? $this->repo->tramosDeVersion($id, $version) : $tramos);
                $this->repo->guardarVersion($id, $nueva, $confirma ? 'confirmada' : 'revision', $p, $u['id'], $motivo);
                if ($confirma) {
                    $this->repo->aplicarPrecios($p);
                }
            }
            $comprobante = sprintf('S%d-V%d', $id, $nueva);
            $this->repo->guardarEnvio($u['id'], $clave, $id, $huella, $comprobante);
            return $comprobante;
        });
    }

    private function exigir(bool $ok): void
    {
        if (!$ok) {
            throw new ErrorNegocio('acceso denegado', 403);
        }
    }
}
