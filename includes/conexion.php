<?php


$esLocal = ($_SERVER['HTTP_HOST'] === 'localhost' || $_SERVER['HTTP_HOST'] === '127.0.0.1');

if ($esLocal) {
    if (!defined('BASE_URL')) {
        define('BASE_URL', '/pw2_parcial2_luz');
    }
    $servidor  = "127.0.0.1";
    $usuario   = "root";
    $password  = "";
    $baseDatos = "parcial_web";
} else {
    if (!defined('BASE_URL')) {
        define('BASE_URL', '');
    }
    
    $archivoProd = __DIR__ . '/config_prod.php';
    if (file_exists($archivoProd)) {
        require_once $archivoProd;
    } else {
        $servidor  = "sql101.infinityfree.com";
        $usuario   = "TU_USUARIO_INFINITYFREE";
        $password  = "TU_PASSWORD_INFINITYFREE";
        $baseDatos = "TU_BD_INFINITYFREE";
    }
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conexion = mysqli_connect($servidor, $usuario, $password, $baseDatos);
    mysqli_set_charset($conexion, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    
    error_log("Error de conexión BD: " . $e->getMessage());
    die("Error al conectar con el servidor. Por favor, intentá más tarde.");
}