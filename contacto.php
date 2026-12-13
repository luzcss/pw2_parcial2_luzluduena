<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/auth.php';

$errores = [];
$enviado = false;
$nombre  = $_SESSION['usuario_nombre'] ?? '';
$email   = $_SESSION['usuario_email'] ?? '';
$motivo  = '';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre  = trim($_POST['nombre'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $motivo  = trim($_POST['motivo'] ?? '');
    $mensaje = trim($_POST['mensaje'] ?? '');

    if (empty($nombre) || strlen($nombre) < 3) {
        $errores[] = 'Ingresá tu nombre (mínimo 3 caracteres).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = 'Ingresá un correo electrónico válido.';
    }
    if (empty($motivo)) {
        $errores[] = 'Seleccioná un motivo de contacto.';
    }
    if (empty($mensaje) || strlen($mensaje) < 10) {
        $errores[] = 'El mensaje debe tener al menos 10 caracteres.';
    }

    if (empty($errores)) {
        $enviado = true;
    }
}

$tituloPagina = 'Contacto - CoolSwag';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>

<main class="main" style="display: flex; justify-content: center; padding: 40px 20px;">
    <section class="formularioConte" style="max-width: 520px; height: 90vh;">
        <h2>Contacto</h2>

        <?php if ($enviado): ?>
            <div class="alerta alerta-exito">
                <h3 style="margin-bottom: 10px;">¡Gracias por escribirnos, <?php echo htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8'); ?>!</h3>
                <p>Recibimos tu consulta y te responderemos a <strong><?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?></strong>.</p>
                <p><strong>Motivo:</strong> <?php echo htmlspecialchars($motivo, ENT_QUOTES, 'UTF-8'); ?></p>
                <p><strong>Mensaje:</strong> <?php echo nl2br(htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8')); ?></p>
            </div>
            <p style="text-align: center; margin-top: 15px;">
                <a href="<?php echo BASE_URL; ?>/contacto.php">Enviar otra consulta</a>
            </p>
        <?php else: ?>
            <?php if (!empty($errores)): ?>
                <div class="alerta alerta-error">
                    <ul style="margin: 0; padding-left: 20px;">
                        <?php foreach ($errores as $err): ?>
                            <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo BASE_URL; ?>/contacto.php" class="formuEstilo">
                <div class="grupo-input">
                    <label for="nombre">Nombre y Apellido</label>
                    <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>

                <div class="grupo-input">
                    <label for="email">Correo electrónico</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>
                </div>

                <div class="grupo-input">
                    <label for="motivo">Motivo</label>
                    <select id="motivo" name="motivo" required>
                        <option value="">-- Seleccionar --</option>
                        <option value="Consulta de producto" <?php echo $motivo === 'Consulta de producto' ? 'selected' : ''; ?>>Consulta de producto</option>
                        <option value="Estado de pedido" <?php echo $motivo === 'Estado de pedido' ? 'selected' : ''; ?>>Estado de pedido</option>
                        <option value="Cambios y devoluciones" <?php echo $motivo === 'Cambios y devoluciones' ? 'selected' : ''; ?>>Cambios y devoluciones</option>
                        <option value="Otro" <?php echo $motivo === 'Otro' ? 'selected' : ''; ?>>Otro</option>
                    </select>
                </div>

                <div class="grupo-input">
                    <label for="mensaje">Mensaje</label>
                    <textarea id="mensaje" name="mensaje" rows="5" required><?php echo htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>

                <button type="submit" class="btnFormulario">Enviar Consulta</button>
            </form>
        <?php endif; ?>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>