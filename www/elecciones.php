<?php
$config = include('../config/config.php');

// Función auxiliar para formatear rutas que apuntan a la raíz (img/ y sonido/) desde www/
function rutaRecurso($ruta, $predeterminado = '') {
    $r = !empty($ruta) ? $ruta : $predeterminado;
    if (empty($r)) return '';
    // Si la ruta no empieza ya con ../ o con /, le agregamos ../ para salir de www/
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
    
    <!-- favicon y recursos de imagen/sonido están en la raíz (subimos con ../) -->
    <link rel="shortcut icon" href="<?php echo htmlspecialchars(rutaRecurso($config['logo'] ?? 'img/default_logo.png')); ?>" type="image/x-icon">
    
    <!-- CSS se mantiene local dentro de www/ -->
    <link rel="stylesheet" href="css/elecciones.css">
    <link rel="stylesheet" href="css/cabecera_footer.css">
    <link rel="stylesheet" href="css/pantallas/pantallas_cabereca_footer.css">
    <link rel="stylesheet" href="css/pantallas/pantallas_elecciones.css">
</head>
<body>
    <div class="contenedor">
        <header>
            <img src="<?php echo htmlspecialchars(rutaRecurso($config['logo'] ?? 'img/default_logo.png')); ?>" alt="Escudo Institucional">
        </header>
                    
        <div class="titulo">
            <h1><?php echo htmlspecialchars($config['titulo_web']); ?></h1>
        </div>

        <form action="votar.php" method="POST" id="form-voto">
            <div class="partidos">
                <div class="espaciado">
                    <?php foreach ($config['partidos'] as $partido): ?>
                        <label class="tarjeta-partido" style="cursor: pointer; display: inline-block; text-align: center; margin: 10px;">
                            <input type="radio" name="voto" value="<?php echo $partido['id']; ?>" class="opcion-voto" required style="display: none;">
                            <img src="<?php echo htmlspecialchars(rutaRecurso($partido['logo'] ?? 'img/default_partido.png')); ?>" alt="<?php echo htmlspecialchars($partido['nombre']); ?>">
                            <span style="display: block; margin-top: 5px; font-weight: bold;"><?php echo htmlspecialchars($partido['nombre']); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div style="text-align: center; margin: 30px 0;">
                <button type="submit" style="background: #007BFF; color: white; border: none; padding: 12px 30px; font-size: 16px; border-radius: 5px; cursor: pointer; font-weight: bold;">Emitir Mi Voto</button>
            </div>
        </form>

        <footer>
            <h3>Esta web está en prueba</h3>
        </footer>
    </div>

    <!-- Reproductor de audio dinámico -->
    <script>
        const rutaAudio = '<?php echo htmlspecialchars(rutaRecurso($config['sonido_clic'] ?? 'sonido/voto.mp3')); ?>';
        const sonidoClick = new Audio(rutaAudio);

        const opciones = document.querySelectorAll('.opcion-voto');
        opciones.forEach(opcion => {
            opcion.addEventListener('change', () => {
                sonidoClick.currentTime = 0;
                sonidoClick.play().catch(e => console.log("Audio bloqueado por el navegador o archivo no encontrado", e));
                
                // Efecto visual de selección en las tarjetas
                document.querySelectorAll('.tarjeta-partido').forEach(t => t.style.opacity = '0.5');
                opcion.closest('.tarjeta-partido').style.opacity = '1';
            });
        });
    </script>
</body>
</html>