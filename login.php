<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['usuario_id'])) {
    header('Location: ' . BASE_URL . '/index.php');
    exit();
}

$errores         = [];
$correo_guardado = $_COOKIE['recordar_email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $recordar = isset($_POST['recordar']);
    $correo_guardado = $email;

    if (empty($email) || empty($password)) {
        $errores[] = "Todos los campos son obligatorios.";
    }

    if (empty($errores)) {
        $sql  = "SELECT id, nombre, email, password, rol, activo FROM usuarios WHERE email = ? LIMIT 1";
        $stmt = mysqli_prepare($conexion, $sql);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);
        $fila      = mysqli_fetch_assoc($resultado);
        mysqli_stmt_close($stmt);

        if ($fila && password_verify($password, $fila['password'])) {
            if ((int) $fila['activo'] !== 1) {
                $errores[] = "Tu cuenta se encuentra suspendida. Contactá al administrador.";
            } else {
                if ($recordar) {
                    setcookie("recordar_email", $email, time() + (86400 * 30), "/");
                } else {
                    setcookie("recordar_email", "", time() - 3600, "/");
                }

                session_regenerate_id(true);
                $_SESSION['usuario_id']     = (int) $fila['id'];
                $_SESSION['usuario_nombre'] = $fila['nombre'];
                $_SESSION['usuario_email']  = $fila['email'];
                $_SESSION['usuario_rol']    = $fila['rol'];

                setFlash("¡Bienvenido/a, " . $fila['nombre'] . "!", "exito");

                if ($fila['rol'] === 'admin') {
                    header("Location: " . BASE_URL . "/admin/producto.php");
                } else {
                    header("Location: " . BASE_URL . "/index.php");
                }
                exit();
            }
        } else {
            $errores[] = "Correo o contraseña incorrectos.";
        }
    }
}

$tituloPagina = 'Iniciar Sesión - CoolSwag';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>

<main class="main" style="display: flex; justify-content: center; padding: 40px 20px;">
    <div class="formularioConte">
        <h2>Iniciar Sesión</h2>

        <?php if (!empty($errores)): ?>
            <div class="alerta-error">
                <ul style="margin: 0; padding-left: 20px;">
                    <?php foreach ($errores as $error): ?>
                        <li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form action="<?php echo BASE_URL; ?>/login.php" method="POST" class="formuEstilo">
            <div class="grupo-input">
                <label for="email">Correo Electrónico:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($correo_guardado, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="grupo-input">
                <label for="password">Contraseña:</label>
                <input type="password" id="password" name="password" required>
            </div>

            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 20px; font-size: 0.9rem; color: #555;">
                <input type="checkbox" id="recordar" name="recordar" <?php echo !empty($correo_guardado) ? 'checked' : ''; ?> style="width: auto;">
                <label for="recordar" style="margin: 0; font-weight: normal; cursor: pointer;">Recordar mi correo</label>
            </div>

            <button type="submit" class="btnFormulario">Entrar</button>

            <p style="text-align: center; margin-top: 15px; font-size: 0.9rem;">
                ¿No tienes cuenta? <a href="<?php echo BASE_URL; ?>/registro.php" style="color: #82e0cf; font-weight: bold; text-decoration: none;">Regístrate</a>
            </p>
        </form>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>