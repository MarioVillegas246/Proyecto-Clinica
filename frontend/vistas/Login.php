<?php
// Activar errores temporalmente para depuración local
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/../../backend/config/conexionposgres.php';

$error = '';
$usuarioValor = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuarioValor = trim($_POST['usuario'] ?? '');
    $passwordValor = $_POST['password'] ?? '';

    if ($usuarioValor === '' || $passwordValor === '') {
        $error = 'Por favor ingresa tu usuario y contraseña.';
    } else {
        try {
            // Buscamos al usuario por su correo electrónico
            $sql = "SELECT id, nombre, correo, password, rol FROM public.usuarios WHERE correo = :correo";
            $stmt = $conexion->prepare($sql);
            $stmt->execute(['correo' => $usuarioValor]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Verificamos si existe el usuario y si la contraseña coincide con el hash
            if ($user && password_verify($passwordValor, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['nombre'] = $user['nombre'];
                $_SESSION['rol'] = $user['rol'];
                
                // Redirigir al panel principal
                header('Location: principal.index.php');
                exit;
            } else {
                $error = 'Correo o contraseña incorrectos.';
            }
        } catch (PDOException $e) {
            $error = 'Error en el sistema de autenticación: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Clínica Emanuel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/estilos/login.css">
    <style>
      
    </style>
</head>
<body>
    <div class="login-layout">
        <section class="login-brand-panel">
            <div class="brand-hero-center">
                <div class="brand-hero-logo-wrap">
                    <img src="../assets/img/logo.jpeg" alt="Logo Clínica Emanuel" class="brand-hero-logo">
                </div>
                <span class="brand-tag">CLINICWEB</span>
                <h2 class="brand-hero-title">Gestión eficiente de inventarios y almacén</h2>
            </div>
        </section>

        <main class="login-form-panel">
            <div class="login-card">
                <h1>Bienvenido</h1>

                <?php if ($error !== ''): ?>
                    <div class="alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <label for="usuario">Correo</label>
                        <input type="text" id="usuario" name="usuario" value="<?= htmlspecialchars($usuarioValor) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <div class="password-container">
                            <input type="password" id="password" name="password" required>
                            <button type="button" id="togglePassword" class="btn-toggle-password" title="Mostrar contraseña">
                                👁️
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn-login">Acceder al Sistema</button>
                </form>
            </div>
        </main>
    </div>

    <script>
        // Script para alternar la visibilidad de la contraseña
        const passwordInput = document.getElementById('password');
        const togglePasswordBtn = document.getElementById('togglePassword');

        togglePasswordBtn.addEventListener('click', () => {
            // Cambiar el tipo de input entre 'password' y 'text'
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);

            // Cambiar el ícono según el estado
            togglePasswordBtn.textContent = type === 'password' ? '👁️' : '👁️‍🗨️';
        });
    </script>
</body>
</html>