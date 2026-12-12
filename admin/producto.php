<?php
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/auth.php';

requerirAdmin($conexion);

$errores    = [];
$editando   = null;


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar') {
        $id           = (int) ($_POST['id'] ?? 0);
        $categoriaId  = (int) ($_POST['categoria_id'] ?? 0);
        $nombre       = trim($_POST['nombre'] ?? '');
        $descripcion  = trim($_POST['descripcion'] ?? '');
        $precio       = (float) ($_POST['precio'] ?? 0);
        $stock        = (int) ($_POST['stock'] ?? 0);
        $imagen       = trim($_POST['imagen'] ?? '');
        $imagenHover  = trim($_POST['imagen_hover'] ?? '');

        if (empty($nombre) || strlen($nombre) < 3) {
            $errores[] = 'El nombre del producto debe tener al menos 3 caracteres.';
        }
        if ($categoriaId <= 0) {
            $errores[] = 'Seleccioná una categoría válida.';
        }
        if (empty($descripcion)) {
            $errores[] = 'Ingresá una descripción.';
        }
        if ($precio <= 0) {
            $errores[] = 'El precio debe ser mayor a 0.';
        }
        if ($stock < 0) {
            $errores[] = 'El stock no puede ser negativo.';
        }
        if (empty($imagen)) {
            $imagen = 'img/default.jpg';
        }
        $imagenHoverVal = $imagenHover !== '' ? $imagenHover : null;

        if (empty($errores)) {
            if ($id > 0) {
                
                $stmt = mysqli_prepare(
                    $conexion,
                    "UPDATE productos
                     SET categoria_id = ?, nombre = ?, descripcion = ?, precio = ?, stock = ?, imagen = ?, imagen_hover = ?
                     WHERE id = ?"
                );
                mysqli_stmt_bind_param($stmt, "issdissi", $categoriaId, $nombre, $descripcion, $precio, $stock, $imagen, $imagenHoverVal, $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                setFlash('Producto actualizado correctamente.', 'exito');
            } else {
               
                $stmt = mysqli_prepare(
                    $conexion,
                    "INSERT INTO productos (categoria_id, nombre, descripcion, precio, stock, imagen, imagen_hover, activo)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 1)"
                );
                mysqli_stmt_bind_param($stmt, "issdiss", $categoriaId, $nombre, $descripcion, $precio, $stock, $imagen, $imagenHoverVal);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                setFlash('Producto creado correctamente.', 'exito');
            }
            header('Location: ' . BASE_URL . '/admin/producto.php');
            exit();
        }
    } elseif ($accion === 'cambiar_estado') {
        $id          = (int) ($_POST['id'] ?? 0);
        $nuevoEstado = (int) ($_POST['activo'] ?? 0) === 1 ? 1 : 0;

        if ($id > 0) {
            $stmt = mysqli_prepare($conexion, "UPDATE productos SET activo = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ii", $nuevoEstado, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            setFlash($nuevoEstado === 1 ? 'Producto reactivado.' : 'Producto dado de baja lógicamente.', 'exito');
        }
        header('Location: ' . BASE_URL . '/admin/producto.php');
        exit();
    }
}

if (isset($_GET['editar'])) {
    $idEditar = (int) $_GET['editar'];
    if ($idEditar > 0) {
        $stmt = mysqli_prepare($conexion, "SELECT * FROM productos WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "i", $idEditar);
        mysqli_stmt_execute($stmt);
        $res      = mysqli_stmt_get_result($stmt);
        $editando = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);
    }
}


$categorias = [];
$resCat = mysqli_query($conexion, "SELECT id, nombre FROM categorias WHERE activo = 1 ORDER BY nombre ASC");
while ($c = mysqli_fetch_assoc($resCat)) {
    $categorias[] = $c;
}

$productos = [];
$resProd = mysqli_query(
    $conexion,
    "SELECT p.*, c.nombre AS categoria_nombre
     FROM productos p
     INNER JOIN categorias c ON p.categoria_id = c.id
     ORDER BY p.id DESC"
);
while ($p = mysqli_fetch_assoc($resProd)) {
    $productos[] = $p;
}

$tituloPagina = 'Admin - Productos';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>

<main style="max-width: 1100px; margin: 0 auto; padding: 25px 20px;">
    <h2>Panel de Administración</h2>

    
    <div style="display: flex; gap: 15px; margin-bottom: 25px; flex-wrap: wrap;">
        <a href="<?php echo BASE_URL; ?>/admin/producto.php" style="font-weight: bold;">Gestión de Productos</a> |
        <a href="<?php echo BASE_URL; ?>/admin/usuarios.php">Gestión de Usuarios</a> |
        <a href="<?php echo BASE_URL; ?>/admin/pedidos.php">Gestión de Pedidos</a>
    </div>


    <div class="formularioConte" style="max-width: 100%; margin-bottom: 35px;">
        <h3><?php echo $editando ? 'Editar Producto #' . (int) $editando['id'] : 'Agregar Nuevo Producto'; ?></h3>

        <?php if (!empty($errores)): ?>
            <div class="alerta-error">
                <ul style="margin: 0; padding-left: 20px;">
                    <?php foreach ($errores as $err): ?>
                        <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?php echo BASE_URL; ?>/admin/producto.php" class="formuEstilo">
            <input type="hidden" name="accion" value="guardar">
            <input type="hidden" name="id" value="<?php echo (int) ($editando['id'] ?? 0); ?>">

            <div class="grupo-input">
                <label for="nombre">Nombre:</label>
                <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($editando['nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="grupo-input">
                <label for="categoria_id">Categoría:</label>
                <select id="categoria_id" name="categoria_id" required>
                    <option value="">-- Seleccionar --</option>
                    <?php foreach ($categorias as $cat): ?>
                        <option value="<?php echo (int) $cat['id']; ?>" <?php echo ((int) ($editando['categoria_id'] ?? 0) === (int) $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grupo-input">
                <label for="descripcion">Descripción:</label>
                <textarea id="descripcion" name="descripcion" rows="3" required><?php echo htmlspecialchars($editando['descripcion'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <div class="grupo-input">
                <label for="precio">Precio ($):</label>
                <input type="number" step="0.01" min="1" id="precio" name="precio" value="<?php echo htmlspecialchars($editando['precio'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="grupo-input">
                <label for="stock">Stock:</label>
                <input type="number" min="0" id="stock" name="stock" value="<?php echo htmlspecialchars($editando['stock'] ?? 0, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="grupo-input">
                <label for="imagen">Ruta Imagen Principal (ej: img/descarga (7).jpg):</label>
                <input type="text" id="imagen" name="imagen" value="<?php echo htmlspecialchars($editando['imagen'] ?? 'img/default.jpg', ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="grupo-input">
                <label for="imagen_hover">Ruta Imagen Hover (opcional):</label>
                <input type="text" id="imagen_hover" name="imagen_hover" value="<?php echo htmlspecialchars($editando['imagen_hover'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            </div>

            <button type="submit" class="btnFormulario">
                <?php echo $editando ? 'Guardar Cambios' : 'Crear Producto'; ?>
            </button>

            <?php if ($editando): ?>
                <p style="margin-top: 10px;"><a href="<?php echo BASE_URL; ?>/admin/producto.php">Cancelar edición</a></p>
            <?php endif; ?>
        </form>
    </div>

    
    <h3>Listado de Productos</h3>
    <table border="1" cellpadding="8" cellspacing="0" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Categoría</th>
                <th>Precio</th>
                <th>Stock</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($productos as $prod): ?>
                <tr>
                    <td><?php echo (int) $prod['id']; ?></td>
                    <td><?php echo htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($prod['categoria_nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td>$<?php echo number_format((float) $prod['precio'], 2, ',', '.'); ?></td>
                    <td><?php echo (int) $prod['stock']; ?></td>
                    <td><?php echo (int) $prod['activo'] === 1 ? 'Activo' : 'Inactivo'; ?></td>
                    <td>
                        <a href="<?php echo BASE_URL; ?>/admin/producto.php?editar=<?php echo (int) $prod['id']; ?>">Editar</a>

                        <form method="POST" action="<?php echo BASE_URL; ?>/admin/producto.php" style="display:inline; margin-left: 8px;">
                            <input type="hidden" name="accion" value="cambiar_estado">
                            <input type="hidden" name="id" value="<?php echo (int) $prod['id']; ?>">
                            <input type="hidden" name="activo" value="<?php echo (int) $prod['activo'] === 1 ? 0 : 1; ?>">
                            <button type="submit">
                                <?php echo (int) $prod['activo'] === 1 ? 'Dar de baja' : 'Reactivar'; ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>