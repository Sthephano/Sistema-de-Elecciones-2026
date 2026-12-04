<?php
session_start();

// Si ya está logueado, redirigir directamente al panel
if (isset($_SESSION['admin_logueado']) && $_SESSION['admin_logueado'] === true) {
    header('Location: panel.php');
    exit;
}

$error = '';

// DEFINE AQUÍ TU CONTRASEÑA DESEADA (puedes cambiarla por la que prefieras)
$password_correcta = 'admin2026'; 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $password_ingresada = $_POST['password'] ?? '';

    // Validar contraseña 
    if ($password_ingresada === $password_correcta) {
        $_SESSION['admin_logueado'] = true;
        header('Location: panel.php');
        exit;
    } else {
        $error = 'Contraseña incorrecta. Inténtalo de nuevo.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Administrador - Elecciones</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-card { background: white; padding: 40px; border-radius: 8px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); width: 320px; text-align: center; }
        .login-card h2 { margin-bottom: 20px; color: #333; }
        .form-group { margin-bottom: 15px; text-align: left; }
        .form-group label { display: block; font-weight: bold; margin-bottom: 5px; font-size: 14px; }
        .form-group input { width: 100%; padding: 10px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        .btn-login { background: #007BFF; color: white; border: none; padding: 10px; width: 100%; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: bold; }
        .btn-login:hover { background: #0056b3; }
        .error { color: #dc3545; font-size: 13px; margin-bottom: 15px; background: #f8d7da; padding: 8px; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>Panel de Control</h2>
        <?php if (!empty($error)): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="form-group">
                <label>Contraseña de Administrador:</label>
                <input type="password" name="password" placeholder="Ingresa la clave" required autofocus>
            </div>
            <button type="submit" class="btn-login">Ingresar</button>
        </form>
    </div>
</body>
</html>