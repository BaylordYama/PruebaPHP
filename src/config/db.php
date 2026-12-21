<?php

declare(strict_types=1);

function obtenerConexion(): PDO
{
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $db   = getenv('DB_NAME') ?: 'acme';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: '';

    $dsn = "mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4";

    $opciones = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $sslMode = strtolower((string) (getenv('DB_SSL') ?: 'false'));
    $sslCa   = getenv('DB_SSL_CA') ?: '/etc/ssl/certs/ca-certificates.crt';

    if (in_array($sslMode, ['1', 'true', 'required'], true) && is_file($sslCa)) {
        $opciones[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
    }

    return new PDO($dsn, $user, $pass, $opciones);
}
