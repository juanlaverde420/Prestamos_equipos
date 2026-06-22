<?php
session_start();

// Configuración de base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'gestion_equipos');

function getDB() {// Conexión usando PDO
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8";
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    return $pdo;
}

function estaLogueado() {
    return isset($_SESSION['usuario_id']);
}

function esAdmin() {
    return isset($_SESSION['rol']) && $_SESSION['rol'] === 'administrador';
}

function redirigirSiNoLogueado() {
    if (!estaLogueado()) {
        header("Location: login.php");
        exit();
    }
}

function redirigirSiNoAdmin() {
    redirigirSiNoLogueado();
    if (!esAdmin()) {
        header("Location: usuario.php");
        exit();
    }
}
?>
