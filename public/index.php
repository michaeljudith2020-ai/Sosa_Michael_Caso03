<?php
declare(strict_types=1);

require __DIR__ . '/../app/conexion.php';
require __DIR__ . '/../app/Almacen.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
header('Cache-Control: no-store');

function h(string|int|null $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function campo(array $datos, string $clave): string
{
    return is_string($datos[$clave] ?? null) ? trim($datos[$clave]) : '';
}

function idPedido(array $datos): int
{
    $id = filter_var(campo($datos, 'id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        throw new Rechazo('Selecciona un pedido válido.', 422);
    }
    return $id;
}

function requerirRol(?array $cuenta, string $rol): void
{
    if (($cuenta['rol'] ?? null) !== $rol) {
        throw new Rechazo('Esta opción está reservada para el rol ' . $rol . '.', 403);
    }
}

function token(): string
{
    return $_SESSION['token'] ??= bin2hex(random_bytes(32));
}

function ir(string $destino = 'index.php'): never
{
    header('Location: ' . $destino, true, 303);
    exit;
}

function guardarAviso(string $mensaje, string $destino): never
{
    $_SESSION['aviso'] = $mensaje;
    ir($destino);
}

function cantidadesPedido(array $catalogo, mixed $valores): array
{
    if (!is_array($valores)) {
        throw new Rechazo('Selecciona los insumos del pedido.', 422);
    }
    $codigos = array_column($catalogo, 'codigo', 'id');
    $cantidades = [];
    foreach ($valores as $id => $valor) {
        if (!isset($codigos[$id]) || !is_string($valor)) {
            throw new Rechazo('El pedido contiene un insumo inválido.', 422);
        }
        if (trim($valor) === '') {
            continue;
        }
        $cantidad = filter_var(trim($valor), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 2147483647],
        ]);
        if ($cantidad === false) {
            throw new Rechazo('La cantidad para ' . $codigos[$id] . ' debe ser un entero positivo.', 422);
        }
        $cantidades[(int) $id] = $cantidad;
    }
    return $cantidades;
}

$cuenta = null;
$error = null;
$volver = 'index.php';
$aviso = $_SESSION['aviso'] ?? null;
unset($_SESSION['aviso']);

try {
    $almacen = new Almacen(conectar());
    $cuenta = isset($_SESSION['id']) ? $almacen->cuenta((int) $_SESSION['id']) : null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals(token(), campo($_POST, 'token'))) {
            throw new Rechazo('El formulario venció. Vuelve a abrir la página.', 403);
        }
        switch (campo($_POST, 'accion')) {
            case 'ingresar':
                $usuario = campo($_POST, 'usuario');
                $clave = $_POST['clave'] ?? null;
                $id = preg_match('/^[a-z0-9_]{1,32}$/', $usuario) && is_string($clave) && strlen($clave) <= 72
                    ? $almacen->autenticar($usuario, $clave) : null;
                if ($id === null) {
                    throw new Rechazo('El usuario o la contraseña no coinciden.', 401);
                }
                session_regenerate_id(true);
                $_SESSION = ['id' => $id];
                ir();

            case 'salir':
                $_SESSION = [];
                session_regenerate_id(true);
                ir();

            case 'crear':
                requerirRol($cuenta, 'solicitante');
                $volver = 'index.php?vista=nuevo';
                $area = campo($_POST, 'area');
                if (!preg_match('/^.{2,80}$/u', $area)) {
                    throw new Rechazo('Escribe un área de 2 a 80 caracteres.', 422);
                }
                $id = $almacen->crear((int) $cuenta['id'], $area, cantidadesPedido(
                    $almacen->catalogo(), $_POST['cantidades'] ?? null
                ));
                guardarAviso('Pedido registrado y pendiente de confirmación.', 'index.php?vista=pedido&id=' . $id);

            case 'confirmar':
                requerirRol($cuenta, 'almacenero');
                $id = idPedido($_POST);
                $volver = 'index.php?vista=pedido&id=' . $id;
                $almacen->confirmar($id, (int) $cuenta['id']);
                guardarAviso('Salida confirmada. Se actualizaron todos los saldos y el kardex.', $volver);

            default:
                throw new Rechazo('La acción indicada no existe.', 400);
        }
    }

    $vista = campo($_GET, 'vista') ?: 'inicio';
    if ($cuenta) {
        switch ($vista) {
            case 'inicio':
                $pedidos = $almacen->pedidos($cuenta);
                break;
            case 'nuevo':
                requerirRol($cuenta, 'solicitante');
                $catalogo = $almacen->catalogo();
                break;
            case 'pedido':
                [$pedido, $detalle] = $almacen->pedido(idPedido($_GET), $cuenta);
                break;
            case 'stock':
            case 'kardex':
                requerirRol($cuenta, 'almacenero');
                $codigo = strtoupper(campo($_GET, 'codigo'));
                if ($codigo !== '' && !preg_match('/^[A-Z0-9-]{1,16}$/', $codigo)) {
                    throw new Rechazo('Escribe un código de insumo válido.', 422);
                }
                if ($vista === 'stock') {
                    $existencias = $almacen->existencias($codigo);
                } else {
                    $catalogo = $almacen->catalogo();
                    if ($codigo !== '' && !in_array($codigo, array_column($catalogo, 'codigo'), true)) {
                        throw new Rechazo('No existe un insumo con ese código.', 404);
                    }
                    $movimientos = $codigo === '' ? [] : $almacen->kardex($codigo);
                }
                break;
            default:
                throw new Rechazo('La página indicada no existe.', 404);
        }
    } elseif ($vista !== 'inicio') {
        throw new Rechazo('Inicia sesión para continuar.', 401);
    }
} catch (Rechazo $rechazo) {
    http_response_code($rechazo->http);
    $error = ['http' => $rechazo->http, 'mensaje' => $rechazo->getMessage()];
} catch (Throwable $fallo) {
    error_log((string) $fallo);
    http_response_code(500);
    $error = ['http' => 500, 'mensaje' => 'Revisa el servicio de MariaDB o MySQL y la configuración de conexión.'];
}

require __DIR__ . '/../app/vista.php';
