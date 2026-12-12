<?php


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


function setFlash(string $mensaje, string $tipo = 'exito'): void {
    $_SESSION['flash'] = [
        'mensaje' => $mensaje,
        'tipo'    => $tipo
    ];
}

function mostrarFlash(): void {
    if (!empty($_SESSION['flash'])) {
        $tipo    = htmlspecialchars($_SESSION['flash']['tipo'], ENT_QUOTES, 'UTF-8');
        $mensaje = htmlspecialchars($_SESSION['flash']['mensaje'], ENT_QUOTES, 'UTF-8');
        echo "<div class='alerta alerta-{$tipo}'>{$mensaje}</div>";
        unset($_SESSION['flash']);
    }
}

function requerirLogin(mysqli $conexion): void {
    if (empty($_SESSION['usuario_id'])) {
        setFlash('Debés iniciar sesión para acceder a esa sección.', 'error');
        header('Location: ' . BASE_URL . '/login.php');
        exit();
    }

    $id = (int) $_SESSION['usuario_id'];
    $stmt = mysqli_prepare($conexion, "SELECT nombre, email, rol, activo FROM usuarios WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    $usuario = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($stmt);

    if (!$usuario || (int) $usuario['activo'] !== 1) {
        $_SESSION = [];
        session_destroy();
        session_start();
        setFlash('Tu cuenta fue suspendida o ya no se encuentra activa.', 'error');
        header('Location: ' . BASE_URL . '/login.php');
        exit();
    }

 
    $_SESSION['usuario_nombre'] = $usuario['nombre'];
    $_SESSION['usuario_email']  = $usuario['email'];
    $_SESSION['usuario_rol']    = $usuario['rol'];
}


function requerirAdmin(mysqli $conexion): void {
    requerirLogin($conexion);

    if (($_SESSION['usuario_rol'] ?? '') !== 'admin') {
        setFlash('No tenés permisos de administrador para acceder a esa sección.', 'error');
        header('Location: ' . BASE_URL . '/index.php');
        exit();
    }
}

function contarItemsCarrito(): int {
    if (empty($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
        return 0;
    }
    return array_sum($_SESSION['carrito']);
}