<?php
session_start();

$error = '';
$usuarioValor = '';

// Si ya tienes tu lógica de autenticación o conexión, colócala aquí arriba
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuarioValor = trim($_POST['usuario'] ?? '');
    $passwordValor = $_POST['password'] ?? '';

    if ($usuarioValor === '' || $passwordValor === '') {
        $error = 'Por favor ingresa tu usuario y contraseña.';
    } else {
        // Aquí conectas tu validación real contra la base de datos o sesión
        $error = 'Credenciales no verificadas en entorno de prueba.';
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
                        <label for="usuario">Usuario</label>
                        <input type="text" id="usuario" name="usuario" value="<?= htmlspecialchars($usuarioValor) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" required>
                    </div>

                    <button type="submit" class="btn-login">Acceder al Sistema</button>
                </form>
            </div>
        </main>
    </div>
</body>
</html>