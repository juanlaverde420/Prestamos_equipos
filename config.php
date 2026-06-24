<?php
session_start();

// ── Credenciales desde Docker secrets o variables de entorno ──────────────
$secret_file = '/run/secrets/db_password';
$db_pass = file_exists($secret_file)
    ? trim(file_get_contents($secret_file))
    : (getenv('DB_PASS') ?: '');   // fallback para desarrollo local

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', $db_pass);
define('DB_NAME', getenv('DB_NAME') ?: 'gestion_equipos');

function getDB() {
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