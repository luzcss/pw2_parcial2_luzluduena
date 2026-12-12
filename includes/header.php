<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$tituloPagina = $tituloPagina ?? 'CoolSwag - Tienda de Zapatillas';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($tituloPagina, ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/general.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
</head>
<body>
<header>
    <a href="<?php echo BASE_URL; ?>/index.php">
        <img src="<?php echo BASE_URL; ?>/img/SWAG.png" height="60vh" alt="swag">
    </a>
</header>