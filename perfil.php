<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/auth.php';

requerirLogin($conexion);

$usuarioId = (int) $_SESSION['usuario_id'];
$nombre    = $_SESSION['usuario_nombre'];
$email     = $_SESSION['usuario_email'];
$errores   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'datos') {
        $nombre = trim($_POST['nombre'] ?? '');
        $email  = trim($_POST['email'] ?? '');

        if (empty($nombre) || strlen($nombre) < 3) {
            $errores[] = 'El nombre debe tener al menos 3 caracteres.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Ingresá un correo electrónico válido.';
        }

        if (empty($errores)) {
            $stmt = mysqli_prepare($conexion, "SELECT id FROM usuarios WHERE email = ? AND id != ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "si", $email, $usuarioId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if (mysqli_fetch_assoc($res)) {
                $errores[] = 'Ese correo ya está en uso por otra cuenta.';
            }
            mysqli_stmt_close($stmt);
        }

        if (empty($errores)) {
            $stmt = mysqli_prepare($conexion, "UPDATE usuarios SET nombre = ?, email = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "ssi", $nombre, $email, $usuarioId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['usuario_nombre'] = $nombre;
            $_SESSION['usuario_email']  = $email;

            setFlash('Datos de perfil actualizados correctamente.', 'exito');
            header('Location: ' . BASE_URL . '/perfil.php');
            exit();
        }
    } elseif ($accion === 'password') {
        $actual = $_POST['password_actual'] ?? '';
        $nueva  = $_POST['password_nueva'] ?? '';
        $nueva2 = $_POST['password_nueva2'] ?? '';

        if (empty($actual) || empty($nueva) || empty($nueva2)) {
            $errores[] = 'Completá todos los campos de contraseña.';
        } elseif (strlen($nueva) < 6) {
            $errores[] = 'La nueva contraseña debe tener al menos 6 caracteres.';
        } elseif ($nueva !== $nueva2) {
            $errores[] = 'Las contraseñas nuevas no coinciden.';
        } else {
            $stmt = mysqli_prepare($conexion, "SELECT password FROM usuarios WHERE id = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "i", $usuarioId);
            mysqli_stmt_execute($stmt);
            $res  = mysqli_stmt_get_result($stmt);
            $fila = mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);

            if (!$fila || !password_verify($actual, $fila['password'])) {
                $errores[] = 'La contraseña actual es incorrecta.';
            } else {
                $hash = password_hash($nueva, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conexion, "UPDATE usuarios SET password = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "si", $hash, $usuarioId);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                setFlash('Contraseña actualizada correctamente.', 'exito');
                header('Location: ' . BASE_URL . '/perfil.php');
                exit();
            }
        }
    }
}

$tituloPagina = 'Mi Perfil - CoolSwag';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>

<main class="main mainPerfil">
    <section class="formularioConte cajaPerfil">
        <h2>Mi Perfil</h2>

        <p class="rolPerfil">
            Rol actual:
            <span class="etiquetaRol"><?php echo htmlspecialchars($_SESSION['usuario_rol'] ?? 'usuario', ENT_QUOTES, 'UTF-8'); ?></span>
        </p>

        <?php if (!empty($errores)): ?>
            <div class="alertaError">
                <ul>
                    <?php foreach ($errores as $err): ?>
                        <li><?php echo htmlspecialchars($err, ENT_QUOTES, 'UTF-8'); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <h3 class="tituloPerfil">Datos Personales</h3>
        <form method="POST" action="<?php echo BASE_URL; ?>/perfil.php" class="formuEstilo">
            <input type="hidden" name="accion" value="datos">

            <div class="grupoInput">
                <label for="nombre">Nombre completo</label>
                <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <div class="grupoInput">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>" required>
            </div>

            <button type="submit" class="btnFormulario">Guardar Cambios</button>
        </form>

        <hr class="lineaPerfil">

        <h3 class="tituloPerfil">Cambiar Contraseña</h3>
        <form method="POST" action="<?php echo BASE_URL; ?>/perfil.php" class="formuEstilo">
            <input type="hidden" name="accion" value="password">

            <div class="grupoInput">
                <label for="password_actual">Contraseña actual</label>
                <input type="password" id="password_actual" name="password_actual" required>
            </div>

            <div class="grupoInput">
                <label for="password_nueva">Nueva contraseña</label>
                <input type="password" id="password_nueva" name="password_nueva" required>
            </div>

            <div class="grupoInput">
                <label for="password_nueva2">Repetir nueva contraseña</label>
                <input type="password" id="password_nueva2" name="password_nueva2" required>
            </div>

            <button type="submit" class="btnFormulario">Actualizar Contraseña</button>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>