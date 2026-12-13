<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/auth.php';

requerirLogin($conexion);

$usuarioId = (int) $_SESSION['usuario_id'];

$stmt = mysqli_prepare($conexion, "SELECT id, total, estado, fecha_pedido FROM pedidos WHERE usuario_id = ? ORDER BY fecha_pedido DESC");
mysqli_stmt_bind_param($stmt, "i", $usuarioId);
mysqli_stmt_execute($stmt);
$resPedidos = mysqli_stmt_get_result($stmt);

$pedidos = [];
while ($p = mysqli_fetch_assoc($resPedidos)) {
    $pedidos[] = $p;
}
mysqli_stmt_close($stmt);

$tituloPagina = 'Mis Pedidos - CoolSwag';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>

<main class="main mainPedidos">
    <section class="contenedorPedidos">
        <h2 class="tituloSeccion">Mis Pedidos</h2>

        <?php if (empty($pedidos)): ?>
            <div class="pedidosVacio">
                <p>Todavía no realizaste ninguna compra.</p>
                <a href="<?php echo BASE_URL; ?>/index.php" class="botonTienda">Explorar zapatillas</a>
            </div>
        <?php else: ?>
            <?php
            $stmtDet = mysqli_prepare(
                $conexion,
                "SELECT d.cantidad, d.precio_unitario, p.nombre
                 FROM detalle_pedido d
                 INNER JOIN productos p ON d.producto_id = p.id
                 WHERE d.pedido_id = ?"
            );
            ?>
            <?php foreach ($pedidos as $pedido): ?>
                <?php
                $estadoLimpio = ucfirst(strtolower(preg_replace('/[^a-zA-Z]/', '', $pedido['estado'])));
                $claseEstado  = 'estado' . $estadoLimpio;
                ?>
                <article class="tarjetaPedido">
                    <div class="cabeceraPedido">
                        <div class="infoPedido">
                            <strong class="numeroPedido">Pedido #<?php echo (int) $pedido['id']; ?></strong>
                            <span class="fechaPedido"><?php echo date('d/m/Y H:i', strtotime($pedido['fecha_pedido'])); ?></span>
                        </div>
                        <span class="estadoPedido <?php echo $claseEstado; ?>">
                            <?php echo htmlspecialchars($pedido['estado'], ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>

                    <ul class="listaItemsPedido">
                        <?php
                        $pid = (int) $pedido['id'];
                        mysqli_stmt_bind_param($stmtDet, "i", $pid);
                        mysqli_stmt_execute($stmtDet);
                        $resDet = mysqli_stmt_get_result($stmtDet);
                        while ($det = mysqli_fetch_assoc($resDet)):
                        ?>
                            <li class="itemPedido">
                                <span class="nombreZapa">
                                    <?php echo htmlspecialchars($det['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                                    <small class="cantidadZapa">x<?php echo (int) $det['cantidad']; ?></small>
                                </span>
                                <span class="precioUnitario">
                                    $<?php echo number_format((float) $det['precio_unitario'], 2, ',', '.'); ?> c/u
                                </span>
                            </li>
                        <?php endwhile; ?>
                    </ul>

                    <div class="piePedido">
                        <span class="textoTotal">Total abonado</span>
                        <strong class="montoTotal">$<?php echo number_format((float) $pedido['total'], 2, ',', '.'); ?></strong>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php mysqli_stmt_close($stmtDet); ?>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>