<?php
ini_set('session.cookie_lifetime', 0);
ini_set('session.gc_maxlifetime', 1800);
session_start();

if (!isset($_SESSION['admin_logueado']) || $_SESSION['admin_logueado'] !== true) {
    header('Location: login.php');
    exit;
}

$config = include(__DIR__ . '/../config/config.php');

function obtenerRutaRecurso($ruta, $predeterminado) {
    $r = !empty($ruta) ? $ruta : $predeterminado;
    return '../' . ltrim($r, './\\');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Configuración - Elecciones Escolares</title>
    
    <link rel="stylesheet" href="../css/elecciones.css">
    
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f6f8; color: #333; margin: 0; padding: 20px; transition: background-color 0.2s, color 0.2s; }
        .container { max-width: 850px; margin: 0 auto; background: #ffffff; padding: 25px; border: 1px solid #dcdcdc; border-radius: 4px; transition: background-color 0.2s, border-color 0.2s; }
        .header-flex { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #ccc; padding-bottom: 12px; margin-bottom: 20px; }
        .header-flex h2 { margin: 0; font-size: 20px; color: #1a252f; }
        
        .actions-bar { display: flex; gap: 10px; margin-bottom: 20px; background: #eef2f5; padding: 12px; border: 1px solid #d0d7de; border-radius: 2px; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { font-weight: bold; display: block; margin-bottom: 5px; font-size: 13px; color: #2c3e50; }
        .form-group input[type="text"], .form-group select { width: 100%; padding: 8px; box-sizing: border-box; background: #fff; border: 1px solid #ccc; border-radius: 2px; color: inherit; }
        
        .partido-card { background: #fafafa; padding: 15px; margin-bottom: 12px; border: 1px solid #dcdcdc; border-radius: 2px; position: relative; }
        .img-preview { width: 45px; height: 45px; object-fit: contain; background: #fff; border: 1px solid #ccc; vertical-align: middle; margin-right: 10px; border-radius: 2px; }
        
        .btn { padding: 8px 14px; border: none; border-radius: 2px; font-weight: bold; font-size: 13px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-main { background: #2c3e50; color: #fff; }
        .btn-sec { background: #6c757d; color: #fff; }
        .btn-danger { background: #c0392b; color: #fff; }
        .btn-add { background: #2980b9; color: #fff; border: none; padding: 8px 14px; border-radius: 2px; cursor: pointer; margin-bottom: 20px; font-weight: bold; }
        .btn-save { background: #27ae60; color: #fff; border: none; padding: 12px; border-radius: 2px; cursor: pointer; font-size: 15px; width: 100%; font-weight: bold; }
        .btn-remove { background: #c0392b; color: #fff; border: none; padding: 4px 8px; border-radius: 2px; cursor: pointer; float: right; font-size: 12px; }
        
        .audio-section { background: #fafafa; padding: 15px; border-radius: 2px; margin-bottom: 20px; border: 1px solid #dcdcdc; }
        .audio-section h4 { margin-top: 0; color: #1a252f; }

        /* --- ESTILOS MODO OSCURO --- */
        body.dark-mode { background-color: #0f172a; color: #f8fafc; }
        body.dark-mode .container { background-color: #1e293b; border-color: #334155; }
        body.dark-mode .header-flex { border-bottom-color: #334155; }
        body.dark-mode .header-flex h2, body.dark-mode h4 { color: #38bdf8; }
        body.dark-mode .actions-bar { background-color: #0f172a; border-color: #334155; }
        body.dark-mode .form-group label { color: #cbd5e1; }
        body.dark-mode .form-group input[type="text"], body.dark-mode .form-group select { background-color: #0f172a; border-color: #475569; color: #f8fafc; }
        body.dark-mode .partido-card, body.dark-mode .audio-section { background-color: #0f172a; border-color: #334155; }
        body.dark-mode .img-preview { background-color: #1e293b; border-color: #475569; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header-flex">
            <h2>Panel de Configuración</h2>
            <div>
                <button type="button" id="btnTheme" class="btn btn-sec" onclick="toggleDarkMode()">Modo Oscuro</button>
                <a href="resultados.php" class="btn btn-main" target="_blank">Resultados en Vivo</a>
                <a href="logout.php" class="btn btn-danger">Cerrar Sesión</a>
            </div>
        </div>

        <div class="actions-bar">
            <a href="guardar_config.php?accion=exportar_csv" class="btn btn-sec">Exportar CSV</a>
            <form action="guardar_config.php" method="POST" onsubmit="return confirm('¿Confirmar el reinicio de los votos a cero?');" style="margin: 0;">
                <input type="hidden" name="accion" value="resetear_votos">
                <button type="submit" class="btn btn-danger">Reiniciar Elección</button>
            </form>
        </div>
        
        <form action="guardar_config.php" method="POST" enctype="multipart/form-data">
            
            <div class="form-group">
                <label>Título de la Web:</label>
                <input type="text" name="titulo_web" value="<?php echo htmlspecialchars($config['titulo_web'] ?? ''); ?>" required>
            </div>

            <div class="form-group">
                <label>Logo Institucional:</label>
                <div style="margin-bottom: 8px;">
                    <img src="<?php echo htmlspecialchars(obtenerRutaRecurso($config['logo'] ?? '', 'img/default_logo.png')); ?>" class="img-preview" alt="Logo">
                    <span style="font-size: 12px; opacity: 0.8;"><?php echo htmlspecialchars($config['logo'] ?? 'img/default_logo.png'); ?></span>
                </div>
                <label style="font-size: 12px; font-weight: normal;">
                    <input type="checkbox" name="restaurar_logo_default" value="1"> Restaurar logo por defecto
                </label>
                <input type="file" name="logo_colegio" accept="image/*" style="display:block; margin-top:5px;">
            </div>

            <div class="audio-section">
                <h4>Configuración de Audio</h4>
                
                <div class="form-group">
                    <label>Sonido de Voto:</label>
                    <small style="display:block; opacity: 0.8; margin-bottom: 5px;">
                        Actual: <?php echo htmlspecialchars($config['sonido_clic'] ?? 'sonido/voto.mp3'); ?>
                    </small>
                    <select name="opcion_sonido_clic">
                        <option value="mantener">Mantener actual / Subir nuevo</option>
                        <option value="default">Restaurar por defecto</option>
                        <option value="ninguno">Sin sonido</option>
                    </select>
                    <input type="file" name="sonido_clic" accept="audio/*" style="margin-top: 5px;">
                </div>

                <div class="form-group" style="margin-bottom: 0;">
                    <label>Sonido de Finalización:</label>
                    <small style="display:block; opacity: 0.8; margin-bottom: 5px;">
                        Actual: <?php echo htmlspecialchars($config['sonido_gracias'] ?? 'sonido/gracias.mp3'); ?>
                    </small>
                    <select name="opcion_sonido_gracias">
                        <option value="mantener">Mantener actual / Subir nuevo</option>
                        <option value="default">Restaurar por defecto</option>
                        <option value="ninguno">Sin sonido</option>
                    </select>
                    <input type="file" name="sonido_gracias" accept="audio/*" style="margin-top: 5px;">
                </div>
            </div>

            <h4 style="border-bottom: 1px solid #ccc; padding-bottom: 5px;">Listas Participantes</h4>
            <div id="partidos-container">
                <?php 
                $partidos = $config['partidos'] ?? [];
                foreach ($partidos as $index => $partido): 
                ?>
                    <div class="partido-card">
                        <button type="button" class="btn-remove" onclick="eliminarPartido(this)">Eliminar</button>
                        
                        <label>Nombre de la Lista:</label>
                        <input type="text" name="partidos[<?php echo $index; ?>][nombre]" value="<?php echo htmlspecialchars($partido['nombre'] ?? ''); ?>" style="width: 75%; padding: 6px; margin-bottom: 8px;" required><br>
                        
                        <div style="margin-bottom: 8px;">
                            <img src="<?php echo htmlspecialchars(obtenerRutaRecurso($partido['logo'] ?? '', 'img/default_partido.png')); ?>" class="img-preview" alt="Logo Partido">
                            <span style="font-size: 11px; opacity: 0.8;"><?php echo htmlspecialchars($partido['logo'] ?? 'img/default_partido.png'); ?></span>
                        </div>

                        <label style="font-size: 12px; font-weight: normal;">
                            <input type="checkbox" name="partidos[<?php echo $index; ?>][usar_logo_default]" value="1"> Logo predeterminado
                        </label><br>

                        <input type="file" name="logo_partido_<?php echo $index; ?>" accept="image/*" style="margin-top: 5px;"><br>
                        
                        <input type="hidden" name="partidos[<?php echo $index; ?>][logo_viejo]" value="<?php echo htmlspecialchars($partido['logo'] ?? 'img/default_partido.png'); ?>">
                        <input type="hidden" name="partidos[<?php echo $index; ?>][id]" value="<?php echo htmlspecialchars($partido['id'] ?? ($index + 1)); ?>">
                    </div>
                <?php endforeach; ?>
            </div>

            <button type="button" class="btn-add" onclick="agregarPartido()">+ Agregar Lista</button>
            <button type="submit" class="btn-save">Guardar Configuración</button>
        </form>
    </div>

    <script>
        let contadorPartidos = <?php echo count($config['partidos'] ?? []); ?>;

        function agregarPartido() {
            const container = document.getElementById('partidos-container');
            const nuevoId = contadorPartidos + 10;
            
            const div = document.createElement('div');
            div.className = 'partido-card';
            div.innerHTML = `
                <button type="button" class="btn-remove" onclick="eliminarPartido(this)">Eliminar</button>
                <label>Nombre de la Lista:</label>
                <input type="text" name="partidos[${contadorPartidos}][nombre]" value="Lista ${nuevoId}" style="width: 75%; padding: 6px; margin-bottom: 8px;" required><br>
                
                <label style="font-size: 12px; font-weight: normal;">
                    <input type="checkbox" name="partidos[${contadorPartidos}][usar_logo_default]" value="1" checked> Logo predeterminado
                </label><br>

                <input type="file" name="logo_partido_${contadorPartidos}" accept="image/*" style="margin-top: 5px;"><br>
                
                <input type="hidden" name="partidos[${contadorPartidos}][logo_viejo]" value="img/default_partido.png">
                <input type="hidden" name="partidos[${contadorPartidos}][id]" value="${nuevoId}">
            `;
            
            container.appendChild(div);
            contadorPartidos++;
        }

        function eliminarPartido(btn) {
            if (document.querySelectorAll('.partido-card').length > 1) {
                btn.parentElement.remove();
            } else {
                alert('Debe existir al menos una lista.');
            }
        }

        // --- LÓGICA DE CAMBIO DE TEMA ---
        function toggleDarkMode() {
            const isDark = document.body.classList.toggle('dark-mode');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            document.getElementById('btnTheme').textContent = isDark ? 'Modo Claro' : 'Modo Oscuro';
        }

        // Cargar preferencia guardada al iniciar
        if (localStorage.getItem('theme') === 'dark') {
            document.body.classList.add('dark-mode');
            document.getElementById('btnTheme').textContent = 'Modo Claro';
        }
    </script>
</body>
</html>