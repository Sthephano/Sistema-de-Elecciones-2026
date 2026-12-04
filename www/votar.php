<?php
// cargar la configuración
$config = include('../config/config.php');
$archivo_votos = '../config/votos.json';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['voto'])) {
    $voto_id = (int)$_POST['voto'];

    // Leer votos actuales o inicializar el array si no existe el archivo
    if (file_exists($archivo_votos)) {
        $conteo = json_decode(file_get_contents($archivo_votos), true);
    } else {
        $conteo = [];
    }

    // Incrementar el voto para el candidato seleccionado
    if (!isset($conteo[$voto_id])) {
        $conteo[$voto_id] = 1;
    } else {
        $conteo[$voto_id]++;
    }

    // Guardar el conteo actualizado en el archivo JSON
    file_put_contents($archivo_votos, json_encode($conteo));

    // Redireccionar a la pantalla de agradecimiento
    header('Location: gracias.php');
    exit;
} else {
    header('Location: elecciones.php');
    exit;
}