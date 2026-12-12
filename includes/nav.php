<?php
$cantidadCarrito = function_exists('contarItemsCarrito') ? contarItemsCarrito() : 0;
?>
<nav>
    <a href="<?php echo BASE_URL; ?>/index.php">Inicio</a>
    <a href="<?php echo BASE_URL; ?>/contacto.php">Contacto</a>

    <?php if (isset($_SESSION['usuario_id'])): ?>
        <a href="<?php echo BASE_URL; ?>/carrito.php">
            Carrito<?php echo $cantidadCarrito > 0 ? " ({$cantidadCarrito})" : ''; ?>
        </a>
        <a href="<?php echo BASE_URL; ?>/mis_pedidos.php">Mis Pedidos</a>
        <a href="<?php echo BASE_URL; ?>/perfil.php">Mi Perfil</a>

        <?php if (($_SESSION['usuario_rol'] ?? '') === 'admin'): ?>
            <a href="<?php echo BASE_URL; ?>/admin/producto.php">Panel Admin</a>
        <?php endif; ?>

        <a href="<?php echo BASE_URL; ?>/logout.php">
            Cerrar Sesión (<?php echo htmlspecialchars($_SESSION['usuario_nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>)
        </a>
    <?php else: ?>
        <a href="<?php echo BASE_URL; ?>/login.php">Iniciar Sesión</a>
        <a href="<?php echo BASE_URL; ?>/registro.php">Registrarse</a>
    <?php endif; ?>
</nav>

<main class="contenedor">
<?php
if (function_exists('mostrarFlash')) {
    mostrarFlash();
}
?>