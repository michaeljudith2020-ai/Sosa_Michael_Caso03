<?php
declare(strict_types=1);

function conectar(): PDO
{
    $ruta = __DIR__ . '/conexion.local.php';
    $config = is_file($ruta) ? require $ruta : [];
    $config += require __DIR__ . '/conexion.ejemplo.php';
    $db = new PDO(
        "mysql:host={$config['host']};port={$config['puerto']};dbname={$config['base']};charset=utf8mb4",
        $config['usuario'],
        $config['clave'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
    $db->exec("SET time_zone = '-05:00'");
    $db->exec("SET SESSION TRANSACTION ISOLATION LEVEL READ COMMITTED");
    return $db;
}
