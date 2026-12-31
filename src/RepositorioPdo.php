<?php
declare(strict_types=1);
namespace App;

use PDO;

final class RepositorioPdo implements Repositorio
{
    public function __construct(private PDO $db, private bool $fallo = false)
    {
    }

    private function run(string $sql, array $p = []): \PDOStatement
    {
        $s = $this->db->prepare($sql);
        $s->execute($p);
        return $s;
    }

    public function transaccion(callable $fn): mixed
    {
        $this->db->beginTransaction();
        try {
            $r = $fn();
            $this->db->commit();
            return $r;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function solicitud(int $id, bool $bloquear = false): array
    {
        $sql = 'SELECT * FROM solicitud WHERE id = ?' . ($bloquear ? ' FOR UPDATE' : '');
        return $this->run($sql, [$id])->fetch() ?: throw new ErrorNegocio('solicitud no encontrada', 404);
    }

    public function boleto(int $id, bool $bloquear = false): Boleto
    {
        $fin = $bloquear ? ' FOR UPDATE' : '';
        $b = $this->run('SELECT * FROM boleto WHERE id = ?' . $fin, [$id])->fetch()
            ?: throw new ErrorNegocio('boleto no encontrado', 404);
        $tramos = [];
        foreach ($this->run('SELECT * FROM tramo WHERE boleto_id = ? ORDER BY id' . $fin, [$id])->fetchAll() as $t) {
            $c = $this->run(
                'SELECT id, precio FROM cotizacion WHERE tramo_id = ? AND vence > NOW() ORDER BY id DESC LIMIT 1' . $fin,
                [$t['id']]
            )->fetch();
            $tramos[] = new Tramo($t['id'], $t['codigo'], $t['precio'], $c['id'] ?? null, $c['precio'] ?? null);
        }
        return new Boleto($b['id'], $b['codigo'], $b['sede'], $tramos);
    }

    public function envio(int $cuenta, string $clave): ?array
    {
        return $this->run('SELECT * FROM envio WHERE cuenta_id = ? AND clave = ?', [$cuenta, $clave])->fetch() ?: null;
    }

    public function tramosDeVersion(int $sol, int $num): array
    {
        return $this->run('SELECT tramo_id FROM detalle WHERE solicitud_id = ? AND numero = ?', [$sol, $num])
            ->fetchAll(PDO::FETCH_COLUMN);
    }

    public function crearSolicitud(Boleto $b, int $autor): int
    {
        $this->run(
            "INSERT INTO solicitud (boleto_id, autor_id, sede, estado, version) VALUES (?, ?, ?, 'revision', 1)",
            [$b->id, $autor, $b->sede]
        );
        return (int) $this->db->lastInsertId();
    }

    // un entero copia el detalle de esa versión
    public function guardarVersion(int $sol, int $num, string $estado, Propuesta|int $p, int $usuario, string $motivo): void
    {
        $montos = $p instanceof Propuesta
            ? [$p->diferencias(), $p->cargo()]
            : $this->run(
                'SELECT diferencias, cargo FROM version_solicitud WHERE solicitud_id = ? AND numero = ?',
                [$sol, $p]
            )->fetch(PDO::FETCH_NUM);
        $this->run(
            'INSERT INTO version_solicitud (solicitud_id, numero, estado, diferencias, cargo, usuario_id, motivo)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$sol, $num, $estado, ...$montos, $usuario, $motivo]
        );
        if ($this->fallo) {
            throw new \RuntimeException('fallo provocado');
        }
        if ($p instanceof Propuesta) {
            foreach ($p->detalles() as $d) {
                $this->run(
                    'INSERT INTO detalle VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$sol, $num, $d->tramoId, $d->cotizacionId, $d->anterior, $d->nuevo, $d->diferencia()]
                );
            }
        } else {
            $this->run(
                'INSERT INTO detalle SELECT solicitud_id, ?, tramo_id, cotizacion_id, anterior, nuevo, diferencia
                 FROM detalle WHERE solicitud_id = ? AND numero = ?',
                [$num, $sol, $p]
            );
        }
        $this->run('UPDATE solicitud SET version = ?, estado = ?, actualizada = NOW() WHERE id = ?', [$num, $estado, $sol]);
    }

    public function aplicarPrecios(Propuesta $p): void
    {
        foreach ($p->detalles() as $d) {
            $this->run('UPDATE tramo SET precio = ? WHERE id = ?', [$d->nuevo, $d->tramoId]);
        }
    }

    public function guardarEnvio(int $cuenta, string $clave, int $sol, string $huella, string $comprobante): void
    {
        $this->run('INSERT INTO envio VALUES (?, ?, ?, ?, ?)', [$cuenta, $clave, $sol, $huella, $comprobante]);
    }
}
