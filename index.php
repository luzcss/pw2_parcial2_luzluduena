<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/auth.php';


$buscar      = trim($_GET['buscar'] ?? '');
$categoriaId = (int) ($_GET['categoria'] ?? 0);


$categorias = [];
$resCat = mysqli_query($conexion, "SELECT id, nombre FROM categorias WHERE activo = 1 ORDER BY nombre ASC");
while ($cat = mysqli_fetch_assoc($resCat)) {
    $categorias[] = $cat;
}


$sql    = "SELECT p.*, c.nombre AS categoria_nombre
           FROM productos p
           INNER JOIN categorias c ON p.categoria_id = c.id
           WHERE p.activo = 1";
$tipos  = "";
$params = [];

if ($buscar !== '') {
    $sql     .= " AND p.nombre LIKE ?";
    $tipos   .= "s";
    $params[] = "%" . $buscar . "%";
}

if ($categoriaId > 0) {
    $sql     .= " AND p.categoria_id = ?";
    $tipos   .= "i";
    $params[] = $categoriaId;
}

$sql .= " ORDER BY p.id DESC";

$stmt = mysqli_prepare($conexion, $sql);
if ($tipos !== "") {
    mysqli_stmt_bind_param($stmt, $tipos, ...$params);
}
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);

$productos = [];
while ($fila = mysqli_fetch_assoc($resultado)) {
    $productos[] = $fila;
}
mysqli_stmt_close($stmt);

$tituloPagina = 'CoolSwag - Últimos Ingresos';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>

<main style="max-width: 1200px; margin: 0 auto; padding: 20px;">
    <h2 style="text-align: center;">Últimos Ingresos</h2>
    <p style="text-align: center; color: #555; margin-bottom: 20px;">
        Descubre nuestra nueva colección de zapatillas.
    </p>


    <form method="GET" action="<?php echo BASE_URL; ?>/index.php" style="display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin-bottom: 30px;">
        <input type="text" name="buscar" placeholder="Buscar zapatilla..." value="<?php echo htmlspecialchars($buscar, ENT_QUOTES, 'UTF-8'); ?>" style="padding: 8px 12px; min-width: 220px;">

        <select name="categoria" style="padding: 8px 12px;">
            <option value="0">Todas las categorías</option>
            <?php foreach ($categorias as $cat): ?>
                <option value="<?php echo (int) $cat['id']; ?>" <?php echo $categoriaId === (int) $cat['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btnFormulario" style="width: auto; padding: 8px 18px;">Filtrar</button>

        <?php if ($buscar !== '' || $categoriaId > 0): ?>
            <a href="<?php echo BASE_URL; ?>/index.php" style="align-self: center; color: #555; text-decoration: underline;">Limpiar</a>
        <?php endif; ?>
    </form>

    <?php if (empty($productos)): ?>
        <p style="text-align: center; padding: 30px; color: #666;">No se encontraron zapatillas con esos filtros.</p>
    <?php else: ?>
        <div class="contenedorProdu">
            <?php foreach ($productos as $item): ?>
                <?php
                $imgPrincipal = $item['imagen'] ?: 'img/default.jpg';
                $imgHover     = !empty($item['imagen_hover']) ? $item['imagen_hover'] : $imgPrincipal;
                $stock        = (int) $item['stock'];
                ?>
                <div class="tarjetaProdu">
                    <div class="imagenWrapper">
                        <img class="img-principal" src="<?php echo BASE_URL . '/' . htmlspecialchars($imgPrincipal, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8'); ?>">
                        <img class="img-hover" src="<?php echo BASE_URL . '/' . htmlspecialchars($imgHover, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8'); ?> puesta">
                    </div>

                    <small style="color: #777;"><?php echo htmlspecialchars($item['categoria_nombre'], ENT_QUOTES, 'UTF-8'); ?></small>
                    <h3><?php echo htmlspecialchars($item['nombre'], ENT_QUOTES, 'UTF-8'); ?></h3>
                    <p class="desc"><?php echo htmlspecialchars($item['descripcion'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <p class="precio">$<?php echo number_format((float) $item['precio'], 2, ',', '.'); ?></p>
                    <p style="font-size: 0.85rem; color: <?php echo $stock > 0 ? '#2e7d32' : '#c62828'; ?>;">
                        <?php echo $stock > 0 ? "Stock disponible: {$stock}" : "Sin stock"; ?>
                    </p>

                    <?php if ($stock <= 0): ?>
                        <button disabled style="opacity: 0.5; cursor: not-allowed;">Agotado</button>
                    <?php elseif (isset($_SESSION['usuario_id'])): ?>
                        <form method="POST" action="<?php echo BASE_URL; ?>/carrito.php">
                            <input type="hidden" name="accion" value="agregar">
                            <input type="hidden" name="producto_id" value="<?php echo (int) $item['id']; ?>">
                            <button type="submit">Añadir al carrito</button>
                        </form>
                    <?php else: ?>
                        <a href="<?php echo BASE_URL; ?>/login.php" style="display: block; text-decoration: none;">
                            <button type="button">Iniciá sesión para comprar</button>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>