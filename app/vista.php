<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Salidas de almacén</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
<header class="barra">
    <div class="contenedor cabecera">
        <a href="index.php" class="marca">Salidas de almacén</a>
        <?php if ($cuenta): ?>
            <div class="sesion">
                <span><?= h($cuenta['nombre']) ?> · <?= h(ucfirst($cuenta['rol'])) ?></span>
                <form method="post" action="index.php">
                    <input type="hidden" name="token" value="<?= h(token()) ?>">
                    <button name="accion" value="salir" class="secundario">Cerrar sesión</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</header>
<main class="contenedor">
    <?php if ($cuenta): ?>
        <nav class="navegacion" aria-label="Menú principal">
            <a href="index.php">Pedidos</a>
            <?php if ($cuenta['rol'] === 'almacenero'): ?>
                <a href="index.php?vista=stock">Existencias</a>
                <a href="index.php?vista=kardex">Kardex</a>
            <?php else: ?>
                <a href="index.php?vista=nuevo">Nuevo pedido</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

    <?php if ($error): ?>
        <section class="panel error">
            <h1><?= $error['http'] === 403 ? 'Acceso denegado' : 'Operación rechazada' ?></h1>
            <p role="alert">HTTP <?= h($error['http']) ?> · <?= h($error['mensaje']) ?></p>
            <a class="boton secundario" href="<?= h($volver) ?>"><?= $volver === 'index.php' ? 'Volver al inicio' : 'Volver al pedido o formulario' ?></a>
        </section>
    <?php elseif (!$cuenta): ?>
        <section class="panel estrecho">
            <h1>Iniciar sesión</h1>
            <form class="campos" method="post" action="index.php">
                <input type="hidden" name="token" value="<?= h(token()) ?>">
                <label>Usuario <input name="usuario" autocomplete="username" maxlength="32" required></label>
                <label>Contraseña <input name="clave" type="password" autocomplete="current-password" maxlength="72" required></label>
                <button name="accion" value="ingresar">Ingresar</button>
            </form>
        </section>
    <?php else: ?>
        <?php if ($aviso): ?><p class="aviso" role="status"><?= h($aviso) ?></p><?php endif; ?>

        <?php if ($vista === 'inicio'): ?>
            <div class="encabezado">
                <h1><?= $cuenta['rol'] === 'solicitante' ? 'Mis pedidos' : 'Pedidos de almacén' ?></h1>
                <?php if ($cuenta['rol'] === 'solicitante'): ?>
                    <a class="boton" href="index.php?vista=nuevo">Nuevo pedido</a>
                <?php endif; ?>
            </div>
            <section class="panel">
                <?php if (!$pedidos): ?><p>Aún no hay pedidos registrados.</p><?php else: ?>
                    <div class="desborde"><table>
                        <thead><tr><th>Pedido</th><th>Área</th><th>Solicitante</th><th>Estado</th><th>Registro</th></tr></thead>
                        <tbody>
                        <?php foreach ($pedidos as $fila): ?>
                            <tr>
                                <td><a href="index.php?vista=pedido&amp;id=<?= h($fila['id']) ?>">Ver pedido #<?= h($fila['id']) ?></a></td>
                                <td><?= h($fila['area']) ?></td><td><?= h($fila['nombre']) ?></td>
                                <td><span class="estado <?= h($fila['estado']) ?>"><?= h(ucfirst($fila['estado'])) ?></span></td>
                                <td><?= h($fila['creado_en']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                <?php endif; ?>
            </section>
        <?php elseif ($vista === 'nuevo'): ?>
            <section class="panel estrecho">
                <h1>Nuevo pedido</h1>
                <p>Ingresa una cantidad entera positiva en cada insumo que quieras pedir.</p>
                <form class="campos" method="post" action="index.php">
                    <input type="hidden" name="token" value="<?= h(token()) ?>">
                    <label>Área <input name="area" maxlength="80" minlength="2" required></label>
                    <?php foreach ($catalogo as $insumo): ?>
                        <label><?= h($insumo['codigo']) ?> · <?= h($insumo['nombre']) ?>
                            <input name="cantidades[<?= h($insumo['id']) ?>]" type="number" min="1" max="2147483647" step="1">
                        </label>
                    <?php endforeach; ?>
                    <button name="accion" value="crear">Crear pedido</button>
                </form>
            </section>
        <?php elseif ($vista === 'pedido'): ?>
            <section class="panel">
                <div class="encabezado">
                    <h1>Pedido #<?= h($pedido['id']) ?></h1>
                    <span class="estado <?= h($pedido['estado']) ?>"><?= h(ucfirst($pedido['estado'])) ?></span>
                </div>
                <p>Área <strong><?= h($pedido['area']) ?></strong> · Solicitante <?= h($pedido['nombre']) ?></p>
                <?php if ($pedido['estado'] === 'confirmado'): ?>
                    <p>Salida confirmada el <?= h($pedido['confirmado_en']) ?>.</p>
                <?php endif; ?>
                <div class="desborde"><table>
                    <thead><tr><th>Código</th><th>Insumo</th><th>Cantidad solicitada</th></tr></thead>
                    <tbody>
                    <?php foreach ($detalle as $linea): ?>
                        <tr><td><?= h($linea['codigo']) ?></td><td><?= h($linea['nombre']) ?></td><td><?= h($linea['cantidad']) ?></td></tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
                <?php if ($cuenta['rol'] === 'almacenero' && $pedido['estado'] === 'pendiente'): ?>
                    <form class="acciones" method="post" action="index.php">
                        <input type="hidden" name="token" value="<?= h(token()) ?>">
                        <input type="hidden" name="id" value="<?= h($pedido['id']) ?>">
                        <button name="accion" value="confirmar">Confirmar salida</button>
                    </form>
                <?php endif; ?>
            </section>
        <?php elseif ($vista === 'stock'): ?>
            <section class="panel">
                <h1>Existencias</h1>
                <form class="busqueda" method="get" action="index.php">
                    <input type="hidden" name="vista" value="stock">
                    <label>Código de insumo <input name="codigo" maxlength="16" value="<?= h($codigo) ?>" placeholder="C-01"></label>
                    <button>Buscar</button>
                    <a class="boton secundario" href="index.php?vista=stock">Ver todos</a>
                </form>
                <?php if (!$existencias): ?><p>No se encontró ese código.</p><?php else: ?>
                    <div class="desborde"><table>
                        <thead><tr><th>Código</th><th>Insumo</th><th>Stock</th><th>Movimientos</th></tr></thead>
                        <tbody>
                        <?php foreach ($existencias as $insumo): ?>
                            <tr><td><?= h($insumo['codigo']) ?></td><td><?= h($insumo['nombre']) ?></td>
                            <td><strong><?= h($insumo['stock']) ?></strong></td>
                            <td><a href="index.php?vista=kardex&amp;codigo=<?= h($insumo['codigo']) ?>">Ver kardex de <?= h($insumo['codigo']) ?></a></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table></div>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <section class="panel">
                <h1>Kardex por insumo</h1>
                <form class="busqueda" method="get" action="index.php">
                    <input type="hidden" name="vista" value="kardex">
                    <label>Insumo
                        <select name="codigo" required>
                            <option value="">Seleccionar</option>
                            <?php foreach ($catalogo as $insumo): ?>
                                <option value="<?= h($insumo['codigo']) ?>" <?= $codigo === $insumo['codigo'] ? 'selected' : '' ?>><?= h($insumo['codigo']) ?> · <?= h($insumo['nombre']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <button>Consultar</button>
                </form>
                <?php if ($codigo !== ''): ?>
                    <?php if (!$movimientos): ?><p>Este insumo aún no tiene salidas.</p><?php else: ?>
                        <div class="desborde"><table>
                            <thead><tr><th>Salida relacionada</th><th>Área</th><th>Cantidad de salida</th><th>Antes</th><th>Saldo final</th><th>Registro</th></tr></thead>
                            <tbody>
                            <?php foreach ($movimientos as $movimiento): ?>
                                <tr>
                                    <td><a href="index.php?vista=pedido&amp;id=<?= h($movimiento['pedido_id']) ?>">Salida #<?= h($movimiento['pedido_id']) ?></a></td>
                                    <td><?= h($movimiento['area']) ?></td>
                                    <td><?= h($movimiento['cantidad']) ?></td>
                                    <td><?= h($movimiento['saldo_anterior']) ?></td>
                                    <td><?= h($movimiento['saldo_final']) ?></td>
                                    <td><?= h($movimiento['registrado_en']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table></div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>
</body>
</html>
