<?php
declare(strict_types=1);

final class Rechazo extends RuntimeException
{
    public function __construct(string $mensaje, public readonly int $http = 409)
    {
        parent::__construct($mensaje);
    }
}

final class Almacen
{
    public function __construct(private readonly PDO $db)
    {
    }

    private function consulta(string $sql, array $datos = []): PDOStatement
    {
        $consulta = $this->db->prepare($sql);
        $consulta->execute($datos);
        return $consulta;
    }

    private function transaccion(callable $operacion): mixed
    {
        for ($intento = 1; ; $intento++) {
            $this->db->beginTransaction();
            try {
                $resultado = $operacion();
                $this->db->commit();
                return $resultado;
            } catch (Throwable $error) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }

                // Un conflicto de bloqueos solo se reintenta desde una transacción nueva.
                $codigo = $error instanceof PDOException ? (int) ($error->errorInfo[1] ?? 0) : 0;
                if (!in_array($codigo, [1020, 1205, 1213], true)) {
                    throw $error;
                }
                if ($intento === 3) {
                    throw new Rechazo('El almacén está procesando otra operación. Vuelve a intentarlo.');
                }
                usleep(25000 * $intento);
            }
        }
    }

    public function autenticar(string $usuario, string $clave): ?int
    {
        $cuenta = $this->consulta('SELECT id, clave_hash FROM cuentas WHERE usuario = ?', [$usuario])->fetch();
        return $cuenta && password_verify($clave, $cuenta['clave_hash']) ? (int) $cuenta['id'] : null;
    }

    public function cuenta(int $id): ?array
    {
        return $this->consulta('SELECT id, nombre, rol FROM cuentas WHERE id = ?', [$id])->fetch() ?: null;
    }

    public function catalogo(): array
    {
        return $this->consulta('SELECT id, codigo, nombre FROM insumos ORDER BY codigo')->fetchAll();
    }

    public function existencias(string $codigo): array
    {
        if ($codigo === '') {
            return $this->consulta('SELECT * FROM insumos ORDER BY codigo')->fetchAll();
        }
        return $this->consulta('SELECT * FROM insumos WHERE codigo = ?', [$codigo])->fetchAll();
    }

    private function alcance(array $cuenta): ?int
    {
        return $cuenta['rol'] === 'solicitante' ? (int) $cuenta['id'] : null;
    }

    public function pedidos(array $cuenta): array
    {
        $id = $this->alcance($cuenta);
        $filtro = $id === null ? '' : 'WHERE p.solicitante_id = ?';
        return $this->consulta(
            "SELECT p.*, c.nombre FROM pedidos p JOIN cuentas c ON c.id = p.solicitante_id
              $filtro ORDER BY p.id DESC",
            $id === null ? [] : [$id]
        )->fetchAll();
    }

    public function pedido(int $id, array $cuenta): array
    {
        $pedido = $this->consulta(
            'SELECT p.*, c.nombre FROM pedidos p JOIN cuentas c ON c.id = p.solicitante_id WHERE p.id = ?',
            [$id]
        )->fetch();
        if (!$pedido) {
            throw new Rechazo('El pedido indicado no existe.', 404);
        }
        $dueño = $this->alcance($cuenta);
        if ($dueño !== null && $dueño !== (int) $pedido['solicitante_id']) {
            throw new Rechazo('Solo puedes consultar tus propios pedidos.', 403);
        }
        $detalle = $this->consulta(
            'SELECT i.codigo, i.nombre, d.cantidad FROM detalle_pedido d
               JOIN insumos i ON i.id = d.insumo_id WHERE d.pedido_id = ? ORDER BY i.codigo',
            [$id]
        )->fetchAll();
        return [$pedido, $detalle];
    }

    public function crear(int $solicitante, string $area, array $cantidades): int
    {
        if ($cantidades === []) {
            throw new Rechazo('Indica una cantidad entera positiva para al menos un insumo.', 422);
        }
        return $this->transaccion(function () use ($solicitante, $area, $cantidades): int {
            $this->consulta('INSERT INTO pedidos (solicitante_id, area) VALUES (?, ?)', [$solicitante, $area]);
            $id = (int) $this->db->lastInsertId();
            foreach ($cantidades as $insumo => $cantidad) {
                $this->consulta(
                    'INSERT INTO detalle_pedido (pedido_id, insumo_id, cantidad) VALUES (?, ?, ?)',
                    [$id, $insumo, $cantidad]
                );
            }
            return $id;
        });
    }

    public function confirmar(int $id, int $almacenero): void
    {
        $this->transaccion(function () use ($id, $almacenero): void {
            $pedido = $this->consulta('SELECT estado FROM pedidos WHERE id = ? FOR UPDATE', [$id])->fetch();
            if (!$pedido) {
                throw new Rechazo('El pedido indicado no existe.', 404);
            }
            if ($pedido['estado'] !== 'pendiente') {
                throw new Rechazo('Este pedido ya tiene una salida confirmada.');
            }
            $detalle = $this->consulta(
                'SELECT insumo_id, cantidad FROM detalle_pedido WHERE pedido_id = ? ORDER BY insumo_id',
                [$id]
            )->fetchAll();
            if ($detalle === []) {
                throw new Rechazo('El pedido no contiene insumos.');
            }

            // Todos los pedidos toman los bloqueos de sus insumos en el mismo orden.
            // Primero se validan todos los saldos. Solo entonces se empieza a descontar.
            $saldos = [];
            foreach ($detalle as $linea) {
                $insumo = $this->consulta(
                    'SELECT codigo, nombre, stock FROM insumos WHERE id = ? FOR UPDATE',
                    [$linea['insumo_id']]
                )->fetch();
                if (!$insumo || (int) $insumo['stock'] < (int) $linea['cantidad']) {
                    throw new Rechazo(sprintf(
                        'Stock insuficiente para %s (%s). Solicitado: %d. Disponible: %d. El pedido sigue pendiente y se conservaron todos los saldos.',
                        $insumo['nombre'] ?? 'el insumo',
                        $insumo['codigo'] ?? 'sin código',
                        $linea['cantidad'],
                        $insumo['stock'] ?? 0
                    ));
                }
                $saldos[$linea['insumo_id']] = (int) $insumo['stock'];
            }

            foreach ($detalle as $linea) {
                $insumo = (int) $linea['insumo_id'];
                $cantidad = (int) $linea['cantidad'];
                $antes = $saldos[$insumo];
                $despues = $antes - $cantidad;
                $this->consulta('UPDATE insumos SET stock = ? WHERE id = ?', [$despues, $insumo]);
                $this->consulta(
                    'INSERT INTO movimientos (insumo_id, pedido_id, cantidad, saldo_anterior, saldo_final)
                     VALUES (?, ?, ?, ?, ?)',
                    [$insumo, $id, $cantidad, $antes, $despues]
                );
            }
            $this->consulta(
                "UPDATE pedidos SET estado = 'confirmado', confirmado_en = NOW(), confirmado_por = ? WHERE id = ?",
                [$almacenero, $id]
            );
        });
    }

    public function kardex(string $codigo): array
    {
        return $this->consulta(
            'SELECT m.*, p.area FROM movimientos m
               JOIN insumos i ON i.id = m.insumo_id
               JOIN pedidos p ON p.id = m.pedido_id
              WHERE i.codigo = ? ORDER BY m.id DESC',
            [$codigo]
        )->fetchAll();
    }
}
