<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/auth.php';

requerirLogin($conexion);

if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion     = $_POST['accion'] ?? '';
    $productoId = (int) ($_POST['producto_id'] ?? 0);

    if ($accion === 'agregar' && $productoId > 0) {
        $stmt = mysqli_prepare($conexion, "SELECT id, nombre, stock FROM productos WHERE id = ? AND activo = 1 LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $productoId);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $prod = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if (!$prod || (int) $prod['stock'] <= 0) {
            setFlash('El producto no está disponible o no tiene stock.', 'error');
        } else {
            $actual = (int) ($_SESSION['carrito'][$productoId] ?? 0);
            if ($actual + 1 > (int) $prod['stock']) {
                setFlash('No podés agregar más unidades que el stock disponible.', 'error');
            } else {
                $_SESSION['carrito'][$productoId] = $actual + 1;
                setFlash('¡' . $prod['nombre'] . ' agregado al carrito!', 'exito');
            }
        }
        header('Location: ' . BASE_URL . '/carrito.php');
        exit();
    }

    if ($accion === 'eliminar' && $productoId > 0) {
        unset($_SESSION['carrito'][$productoId]);
        setFlash('Producto eliminado del carrito.', 'exito');
        header('Location: ' . BASE_URL . '/carrito.php');
        exit();
    }

    if ($accion === 'vaciar') {
        $_SESSION['carrito'] = [];
        setFlash('Carrito vaciado.', 'exito');
        header('Location: ' . BASE_URL . '/carrito.php');
        exit();
    }

    if ($accion === 'confirmar') {
        if (empty($_SESSION['carrito'])) {
            setFlash('Tu carrito está vacío.', 'error');
            header('Location: ' . BASE_URL . '/carrito.php');
            exit();
        }

   
        mysqli_begin_transaction($conexion);

        try {
            $itemsCompra = [];
            $totalCompra = 0.0;

            $stmtProd = mysqli_prepare($conexion, "SELECT id, nombre, precio, stock FROM productos WHERE id = ? AND activo = 1 FOR UPDATE");
            foreach ($_SESSION['carrito'] as $idProd => $cantidad) {
                $idProd   = (int) $idProd;
                $cantidad = (int) $cantidad;
                if ($cantidad <= 0) {
                    continue;
                }

                mysqli_stmt_bind_param($stmtProd, "i", $idProd);
                mysqli_stmt_execute($stmtProd);
                $res  = mysqli_stmt_get_result($stmtProd);
                $prod = mysqli_fetch_assoc($res);

                if (!$prod || (int) $prod['stock'] < $cantidad) {
                    throw new Exception('Stock insuficiente para: ' . ($prod['nombre'] ?? 'producto #' . $idProd));
                }

                $subtotal     = (float) $prod['precio'] * $cantidad;
                $totalCompra += $subtotal;
                $itemsCompra[] = [
                    'id'       => $idProd,
                    'cantidad' => $cantidad,
                    'precio'   => (float) $prod['precio']
                ];
            }
            mysqli_stmt_close($stmtProd);

            if (empty($itemsCompra)) {
                throw new Exception('No hay productos válidos en el carrito.');
            }

         
            $usuarioId  = (int) $_SESSION['usuario_id'];
            $stmtPedido = mysqli_prepare($conexion, "INSERT INTO pedidos (usuario_id, total, estado) VALUES (?, ?, 'Pendiente')");
            mysqli_stmt_bind_param($stmtPedido, "id", $usuarioId, $totalCompra);
            mysqli_stmt_execute($stmtPedido);
            $pedidoId = mysqli_insert_id($conexion);
            mysqli_stmt_close($stmtPedido);

        
            $stmtDet   = mysqli_prepare($conexion, "INSERT INTO detalle_pedido (pedido_id, producto_id, cantidad, precio_unitario) VALUES (?, ?, ?, ?)");
            $stmtStock = mysqli_prepare($conexion, "UPDATE productos SET stock = stock - ? WHERE id = ?");

            foreach ($itemsCompra as $it) {
                mysqli_stmt_bind_param($stmtDet, "iiid", $pedidoId, $it['id'], $it['cantidad'], $it['precio']);
                mysqli_stmt_execute($stmtDet);

                mysqli_stmt_bind_param($stmtStock, "ii", $it['cantidad'], $it['id']);
                mysqli_stmt_execute($stmtStock);
            }
            mysqli_stmt_close($stmtDet);
            mysqli_stmt_close($stmtStock);

            mysqli_commit($conexion);
            $_SESSION['carrito'] = [];

            setFlash("¡Compra confirmada! Tu pedido #{$pedidoId} fue registrado con éxito.", 'exito');
            header('Location: ' . BASE_URL . '/mis_pedidos.php');
            exit();
        } catch (Exception $e) {
            mysqli_rollback($conexion);
            setFlash('No se pudo completar la compra: ' . $e->getMessage(), 'error');
            header('Location: ' . BASE_URL . '/carrito.php');
            exit();
        }
    }
}

$itemsVista = [];
$totalVista = 0.0;

if (!empty($_SESSION['carrito'])) {
    $stmt = mysqli_prepare($conexion, "SELECT id, nombre, precio, stock, imagen FROM productos WHERE id = ? AND activo = 1 LIMIT 1");
    foreach ($_SESSION['carrito'] as $idProd => $cantidad) {
        $idProd   = (int) $idProd;
        $cantidad = (int) $cantidad;
        mysqli_stmt_bind_param($stmt, "i", $idProd);
        mysqli_stmt_execute($stmt);
        $res  = mysqli_stmt_get_result($stmt);
        $prod = mysqli_fetch_assoc($res);

        if ($prod) {
            $subtotal     = (float) $prod['precio'] * $cantidad;
            $totalVista  += $subtotal;
            $itemsVista[] = [
                'id'       => $idProd,
                'nombre'   => $prod['nombre'],
                'precio'   => (float) $prod['precio'],
                'cantidad' => $cantidad,
                'subtotal' => $subtotal
            ];
        }
    }
    mysqli_stmt_close($stmt);
}

$tituloPagina = 'Mi Carrito - CoolSwag';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>

<main style="max-width: 900px; margin: 0 auto; padding: 30px 20px;">
    <h2>Mi Carrito de Compras</h2>

    <?php if (empty($itemsVista)): ?>
        <p>Tu carrito está vacío. <a href="<?php echo BASE_URL; ?>/index.php">Volver a la tienda</a></p>
    <?php else: ?>
        <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Precio Unit.</th>
                    <th>Cantidad</th>
                    <th>Subtotal</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($itemsVista as $item): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                        <td>$<?php echo number_format($item['precio'], 2, ',', '.'); ?></td>
                        <td><?php echo (int) $item['cantidad']; ?></td>
                        <td>$<?php echo number_format($item['subtotal'], 2, ',', '.'); ?></td>
                        <td>
                            <form method="POST" action="<?php echo BASE_URL; ?>/carrito.php" style="display:inline;">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="producto_id" value="<?php echo (int) $item['id']; ?>">
                                <button type="submit">Quitar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" style="text-align: right;">Total:</th>
                    <th colspan="2">$<?php echo number_format($totalVista, 2, ',', '.'); ?></th>
                </tr>
            </tfoot>
        </table>

        <div style="display: flex; gap: 15px; align-items: center;">
            <form method="POST" action="<?php echo BASE_URL; ?>/carrito.php">
                <input type="hidden" name="accion" value="confirmar">
                <button type="submit" class="btnFormulario">Confirmar Compra</button>
            </form>

            <form method="POST" action="<?php echo BASE_URL; ?>/carrito.php">
                <input type="hidden" name="accion" value="vaciar">
                <button type="submit">Vaciar Carrito</button>
            </form>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>