<?php
$config = include('../config/config.php');

// Función auxiliar para apuntar correctamente a la raíz desde la carpeta www/
function rutaRecurso($ruta, $predeterminado = '') {
    $r = !empty($ruta) ? $ruta : $predeterminado;
    if (empty($r)) return '';
    // Si la ruta no empieza con ../ o /, le agregamos ../ para salir de la carpeta www/
    if (strpos($r, '../') !== 0 && strpos($r, '/') !== 0) {
        return '../' . $r;
    }
    return $r;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($config['titulo_web']); ?></title>
    <link rel="shortcut icon" href="<?php echo htmlspecialchars(rutaRecurso($config['logo'] ?? 'img/default_logo.png')); ?>" type="image/x-icon">
    <link rel="stylesheet" href="css/inicio.css">
    <link rel="stylesheet" href="css/pantallas/pantallas_inicio.css">
</head>
<body>
    <header>
        <p><?php echo htmlspecialchars($config['titulo_web']); ?></p>
    </header>

    <div class="escudo">
        <img src="<?php echo htmlspecialchars(rutaRecurso($config['logo'] ?? 'img/default_logo.png')); ?>" alt="Escudo Institucional">
    </div>

    <footer>
        <a href="elecciones.php" id="boton-entrar">ENTRAR</a>
    </footer>

    <!-- Audio dinámico o por defecto para el botón de entrada -->
    <audio id="sonido-entrar" src="<?php echo htmlspecialchars(rutaRecurso($config['sonido_clic'] ?? 'sonido/FX [GLITCH] IRAD BEATS (2).wav')); ?>" preload="auto"></audio>
    
    <script src="js/sonido-entrar.js"></script>
</body>
</html>