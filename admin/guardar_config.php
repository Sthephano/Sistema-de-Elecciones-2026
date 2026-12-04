<?php
session_start();

// 1. Validar sesión de administrador
if (!isset($_SESSION['admin_logueado']) || $_SESSION['admin_logueado'] !== true) {
    header('Location: login.php');
    exit;
}

$rutaVotos = __DIR__ . '/../config/votos.json';

// ====================================================
// ACCIONES RÁPIDAS (ACCESO VÍA GET Y POST)
// ====================================================

// --- ACCIÓN A: DESCARGAR RESULTADOS EN CSV / EXCEL ---
if (isset($_GET['accion']) && $_GET['accion'] === 'exportar_csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Resultados_Elecciones_' . date('Y-m-d_H-i') . '.csv');

    $output = fopen('php://output', 'w');
    // Inyectar BOM para soporte nativo de caracteres UTF-8 en Microsoft Excel
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($output, array('ID Lista / Opción', 'Nombre Lista', 'Total Votos'));

    $config_actual = include(__DIR__ . '/../config/config.php');
    $partidos_map = [];
    if (isset($config_actual['partidos']) && is_array($config_actual['partidos'])) {
        foreach ($config_actual['partidos'] as $p) {
            $partidos_map[$p['id']] = $p['nombre'];
        }
    }

    if (file_exists($rutaVotos)) {
        $votos = json_decode(file_get_contents($rutaVotos), true) ?? [];
        foreach ($votos as $id_lista => $cantidad) {
            $nombre_partido = $partidos_map[$id_lista] ?? 'Opción ' . $id_lista;
            fputcsv($output, array("Lista " . $id_lista, $nombre_partido, $cantidad));
        }
    }
    fclose($output);
    exit();
}

// --- ACCIÓN B: REINICIAR ELECCIÓN (Votos a cero) ---
if (isset($_POST['accion']) && $_POST['accion'] === 'resetear_votos') {
    if (file_exists($rutaVotos)) {
        // Crear una copia de respaldo automática con la fecha y hora antes de reiniciar
        copy($rutaVotos, __DIR__ . '/../config/votos_backup_' . date('Ymd_His') . '.json');
        
        // Poner el registro de votos a cero
        file_put_contents($rutaVotos, json_encode(new stdClass(), JSON_PRETTY_PRINT));
    }
    header("Location: panel.php?msg=reset_ok");
    exit();
}

// ====================================================
// PROCESAMIENTO NORMAL DEL FORMULARIO DE CONFIGURACIÓN
// ====================================================
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $config_actual = include('../config/config.php');

    $titulo_web = $_POST['titulo_web'] ?? ($config_actual['titulo_web'] ?? 'Elecciones Escolares');
    
    // Mantener la IP y URL base autodetectadas por el servidor/lanzador Python
    $ip_servidor = $config_actual['ip_servidor'] ?? '127.0.0.1';
    $url_base = $config_actual['url_base'] ?? 'http://127.0.0.1/Elecciones2/';

    $carpeta_img = __DIR__ . '/../img/';
    $carpeta_sonido = __DIR__ . '/../sonido/';

    // ----------------------------------------------------
    // 1. LOGO DEL COLEGIO
    // ----------------------------------------------------
    $ruta_logo_colegio = $config_actual['logo'] ?? 'img/default_logo.png';

    if (isset($_POST['restaurar_logo_default']) && $_POST['restaurar_logo_default'] == '1') {
        $ruta_logo_colegio = 'img/default_logo.png';
    } elseif (isset($_FILES['logo_colegio']) && $_FILES['logo_colegio']['error'] == UPLOAD_ERR_OK) {
        $nombre_archivo = 'colegio_' . time() . '_' . basename($_FILES['logo_colegio']['name']);
        if (move_uploaded_file($_FILES['logo_colegio']['tmp_name'], $carpeta_img . $nombre_archivo)) {
            // Eliminar logo anterior si no era el predeterminado
            $ruta_vieja = __DIR__ . '/../' . ($config_actual['logo'] ?? '');
            if (!empty($config_actual['logo']) && strpos($config_actual['logo'], 'default_') === false && file_exists($ruta_vieja)) {
                @unlink($ruta_vieja);
            }
            $ruta_logo_colegio = 'img/' . $nombre_archivo;
        }
    }

    // ----------------------------------------------------
    // 2. PERSONALIZACIÓN DE AUDIO (voto.mp3 / gracias.mp3)
    // ----------------------------------------------------
    
    // Sonido de Voto / Clic
    $sonido_clic = $config_actual['sonido_clic'] ?? 'sonido/voto.mp3';
    $opcion_sonido_clic = $_POST['opcion_sonido_clic'] ?? 'mantener';

    if ($opcion_sonido_clic === 'default') {
        $sonido_clic = 'sonido/voto.mp3';
    } elseif ($opcion_sonido_clic === 'ninguno') {
        $sonido_clic = ''; // Silenciado
    } elseif (isset($_FILES['sonido_clic']) && $_FILES['sonido_clic']['error'] == UPLOAD_ERR_OK) {
        $nombre_audio = 'voto_' . time() . '_' . basename($_FILES['sonido_clic']['name']);
        if (move_uploaded_file($_FILES['sonido_clic']['tmp_name'], $carpeta_sonido . $nombre_audio)) {
            $sonido_clic = 'sonido/' . $nombre_audio;
        }
    }

    // Sonido de Gracias
    $sonido_gracias = $config_actual['sonido_gracias'] ?? 'sonido/gracias.mp3';
    $opcion_sonido_gracias = $_POST['opcion_sonido_gracias'] ?? 'mantener';

    if ($opcion_sonido_gracias === 'default') {
        $sonido_gracias = 'sonido/gracias.mp3';
    } elseif ($opcion_sonido_gracias === 'ninguno') {
        $sonido_gracias = ''; // Silenciado
    } elseif (isset($_FILES['sonido_gracias']) && $_FILES['sonido_gracias']['error'] == UPLOAD_ERR_OK) {
        $nombre_audio = 'gracias_' . time() . '_' . basename($_FILES['sonido_gracias']['name']);
        if (move_uploaded_file($_FILES['sonido_gracias']['tmp_name'], $carpeta_sonido . $nombre_audio)) {
            $sonido_gracias = 'sonido/' . $nombre_audio;
        }
    }

    // ----------------------------------------------------
    // 3. PARTIDOS / LISTAS PARTICIPANTES
    // ----------------------------------------------------
    $partidos_procesados = [];
    if (isset($_POST['partidos']) && is_array($_POST['partidos'])) {
        $index_real = 0;
        foreach ($_POST['partidos'] as $original_index => $partido_data) {
            $id = $partido_data['id'] ?? ($index_real + 1);
            $nombre = $partido_data['nombre'];
            $logo_ruta = $partido_data['logo_viejo'] ?? 'img/default_partido.png';

            // Comprobar si se solicitó restaurar el logo predeterminado del partido
            if (isset($partido_data['usar_logo_default']) && $partido_data['usar_logo_default'] == '1') {
                $logo_ruta = 'img/default_partido.png';
            } else {
                $file_key = 'logo_partido_' . $original_index;
                if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] == UPLOAD_ERR_OK) {
                    $nombre_archivo = 'partido_' . $id . '_' . time() . '_' . basename($_FILES[$file_key]['name']);
                    if (move_uploaded_file($_FILES[$file_key]['tmp_name'], $carpeta_img . $nombre_archivo)) {
                        // Eliminar imagen anterior si no era la predeterminada
                        $ruta_vieja_partido = __DIR__ . '/../' . ($partido_data['logo_viejo'] ?? '');
                        if (!empty($partido_data['logo_viejo']) && strpos($partido_data['logo_viejo'], 'default_') === false && file_exists($ruta_vieja_partido)) {
                            @unlink($ruta_vieja_partido);
                        }
                        $logo_ruta = 'img/' . $nombre_archivo;
                    }
                }
            }

            $partidos_procesados[] = [
                'id' => (int)$id,
                'nombre' => $nombre,
                'logo' => $logo_ruta
            ];
            $index_real++;
        }
    }

    // ----------------------------------------------------
    // 4. GUARDAR EN CONFIG.PHP
    // ----------------------------------------------------
    $nuevo_config = [
        'titulo_web' => $titulo_web,
        'logo' => $ruta_logo_colegio,
        'ip_servidor' => $ip_servidor,
        'url_base' => $url_base,
        'sonido_clic' => $sonido_clic,
        'sonido_gracias' => $sonido_gracias,
        'partidos' => $partidos_procesados
    ];

    $contenido_php = "<?php\nreturn " . var_export($nuevo_config, true) . ";\n";
    file_put_contents('../config/config.php', $contenido_php);

    header('Location: panel.php?exito=1');
    exit;
}