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
    <title>¡Voto Emitido! - <?php echo htmlspecialchars($config['titulo_web']); ?></title>
    <link rel="shortcut icon" href="<?php echo htmlspecialchars(rutaRecurso($config['logo'] ?? 'img/default_logo.png')); ?>" type="image/x-icon">
    <link rel="stylesheet" href="css/gracias.css">
    <link rel="stylesheet" href="css/cabecera_footer.css">
    <link rel="stylesheet" href="css/pantallas/pantallas_cabereca_footer.css">
    <link rel="stylesheet" href="css/pantallas/pantallas_gracias.css">
    
    <!-- Redirección automática después de 5 segundos -->
    <meta http-equiv="refresh" content="5;url=index.php">
</head>
<body>
    <!-- Reproductor de audio personalizado e interpolado desde el panel -->
    <audio autoplay>
        <source src="<?php echo htmlspecialchars(rutaRecurso($config['sonido_gracias'] ?? 'sonido/gracias.mp3')); ?>" type="audio/mpeg">
        Tu navegador no soporta la reproducción de audio.
    </audio>

    <div class="contenedor">
        <header>
            <img src="<?php echo htmlspecialchars(rutaRecurso($config['logo'] ?? 'img/default_logo.png')); ?>" alt="Escudo Institucional">
        </header>

        <div class="titulo">
            <h1><?php echo htmlspecialchars($config['titulo_web']); ?></h1>
        </div>

        <div class="caja" style="text-align: center;">
            <p>¡GRACIAS POR VOTAR!</p>
            <p style="font-size: 14px; color: #555; margin-top: 15px;">
                Tu participación es muy importante para nuestra institución.<br>
                El sistema se reiniciará en <span id="contador">5</span> segundos...
            </p>
            <br>
            <a href="index.php" style="display: inline-block; background: #007BFF; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; font-weight: bold;">Finalizar Ahora</a>
        </div>

        <footer>
            <h3>Esta web está en prueba</h3>
        </footer>
    </div>

    <!-- Script para cuenta regresiva y redirección limpia -->
    <script>
        let segundos = 5;
        const contadorElemento = document.getElementById('contador');

        const intervalo = setInterval(() => {
            segundos--;
            if (contadorElemento) {
                contadorElemento.textContent = segundos;
            }
            if (segundos <= 0) {
                clearInterval(intervalo);
                window.location.href = 'index.php';
            }
        }, 1000);
    </script>
</body>
</html>