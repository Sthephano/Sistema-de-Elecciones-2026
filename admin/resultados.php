<?php
session_start();
if (!isset($_SESSION['admin_logueado'])) {
    header("Location: login.php");
    exit();
}

$config = file_exists(__DIR__ . '/../config/config.php') ? include(__DIR__ . '/../config/config.php') : [];
$partidosConfig = $config['partidos'] ?? [];
$tituloWeb = $config['titulo_web'] ?? 'Elecciones Escolares';

$mapaPartidos = [];
foreach ($partidosConfig as $p) {
    $mapaPartidos[(string)$p['id']] = $p['nombre'];
}

$rutaVotos = __DIR__ . '/../config/votos.json';
$votosRaw = file_exists($rutaVotos) ? json_decode(file_get_contents($rutaVotos), true) : [];
if (!is_array($votosRaw)) { $votosRaw = []; }

$labels = [];
$valores = [];
$tablaDetalle = [];

$totalVotos = array_sum($votosRaw);
$votoMaximo = count($votosRaw) > 0 ? max($votosRaw) : 0;

foreach ($votosRaw as $idLista => $cantidad) {
    $nombre = $mapaPartidos[(string)$idLista] ?? "Lista " . $idLista;
    $porcentaje = $totalVotos > 0 ? round(($cantidad / $totalVotos) * 100, 1) : 0;
    $esLider = ($cantidad > 0 && $cantidad === $votoMaximo);

    $labels[] = $nombre;
    $valores[] = $cantidad;

    $tablaDetalle[] = [
        'nombre' => $nombre,
        'votos' => $cantidad,
        'porcentaje' => $porcentaje,
        'esLider' => $esLider
    ];
}

usort($tablaDetalle, function($a, $b) { return $b['votos'] <=> $a['votos']; });
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Resultados y Acta de Escrutinio</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f6f8; color: #333; margin: 0; padding: 20px; transition: background-color 0.2s, color 0.2s; }
        .container { max-width: 850px; margin: 0 auto; background: #ffffff; padding: 25px; border: 1px solid #dcdcdc; border-radius: 4px; transition: background-color 0.2s, border-color 0.2s; }
        .header-flex { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #ccc; padding-bottom: 12px; margin-bottom: 20px; }
        h1 { margin: 0; font-size: 20px; color: #1a252f; }
        .chart-box { position: relative; height: 280px; margin-bottom: 25px; }
        .tabla-resultados { width: 100%; border-collapse: collapse; margin-bottom: 20px; border: 1px solid #dcdcdc; }
        .tabla-resultados th { background: #f0f3f5; color: #1a252f; text-align: left; padding: 10px; font-size: 13px; border-bottom: 1px solid #dcdcdc; }
        .tabla-resultados td { padding: 10px; border-bottom: 1px solid #eee; font-size: 13px; }
        .tag-lider { background: #27ae60; color: #fff; padding: 2px 6px; border-radius: 2px; font-size: 10px; font-weight: bold; margin-left: 5px; }
        .stats { background: #f8f9fa; padding: 12px; border: 1px solid #dcdcdc; text-align: center; border-radius: 2px; margin-bottom: 20px; }
        .stats h3 { margin: 0; font-size: 24px; color: #2c3e50; }
        .stats p { margin: 2px 0 0 0; color: #666; font-size: 12px; }
        .btn { padding: 6px 12px; border: none; border-radius: 2px; font-weight: bold; font-size: 12px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-main { background: #2c3e50; color: #fff; }
        .btn-sec { background: #6c757d; color: #fff; }
        .btn-back { display: inline-block; margin-top: 15px; color: #2980b9; text-decoration: none; font-size: 13px; font-weight: bold; }

        body.dark-mode { background-color: #0f172a; color: #f8fafc; }
        body.dark-mode .container { background-color: #1e293b; border-color: #334155; }
        body.dark-mode .header-flex { border-bottom-color: #334155; }
        body.dark-mode h1 { color: #38bdf8; }
        body.dark-mode .tabla-resultados { border-color: #334155; }
        body.dark-mode .tabla-resultados th { background-color: #0f172a; color: #38bdf8; border-bottom-color: #334155; }
        body.dark-mode .tabla-resultados td { border-bottom-color: #334155; }
        body.dark-mode .stats { background-color: #0f172a; border-color: #334155; }
        body.dark-mode .stats h3 { color: #38bdf8; }
        body.dark-mode .stats p { color: #cbd5e1; }
        body.dark-mode .btn-back { color: #38bdf8; }

        /* --- REGLAS EXCLUSIVAS DE IMPRESIÓN (A4 / PDF) --- */
        @media print {
            body { background: #fff !important; color: #000 !important; padding: 0; }
            .container { max-width: 100%; border: none !important; box-shadow: none !important; padding: 0; }
            .no-imprimir, .chart-box, .tag-lider { display: none !important; }
            .tabla-resultados { border: 1px solid #000 !important; }
            .tabla-resultados th, .tabla-resultados td { border-bottom: 1px solid #000 !important; color: #000 !important; }
            .tabla-resultados th { background: #eee !important; }
            .stats { background: #fff !important; border: 1px solid #000 !important; }
            .stats h3, .stats p { color: #000 !important; }
        }
    </style>
</head>
<body>

<div class="container">
    <!-- ENCABEZADO -->
    <div class="header-flex">
        <div>
            <h1>Acta Oficial de Escrutinio</h1>
            <span style="font-size: 13px; color: #666;"><?= htmlspecialchars($tituloWeb) ?> — Fecha: <?= date('d/m/Y H:i') ?></span>
        </div>
        <div class="no-imprimir">
            <button type="button" class="btn btn-main" onclick="window.print()">Imprimir / Guardar PDF</button>
            <button type="button" id="btnTheme" class="btn btn-sec" onclick="toggleDarkMode()">Modo Oscuro</button>
        </div>
    </div>

    <!-- GRÁFICA (Solo visible en pantalla) -->
    <div class="chart-box no-imprimir">
        <canvas id="chartVotos"></canvas>
    </div>

    <!-- TABLA DE RESULTADOS -->
    <table class="tabla-resultados">
        <thead>
            <tr>
                <th>Lista / Partido Participante</th>
                <th style="text-align: center; width: 120px;">Votos Obtenidos</th>
                <th style="width: 140px;">Porcentaje</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($tablaDetalle) > 0): ?>
                <?php foreach ($tablaDetalle as $fila): ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($fila['nombre']) ?></strong>
                            <?php if ($fila['esLider']): ?>
                                <span class="tag-lider">MAYORÍA</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center; font-weight: bold;"><?= $fila['votos'] ?></td>
                        <td><?= $fila['porcentaje'] ?>%</td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="3" style="text-align: center; opacity: 0.7;">Sin registros de votos.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- TOTAL -->
    <div class="stats">
        <h3><?= $totalVotos ?></h3>
        <p>TOTAL VOTOS EMITIDOS</p>
    </div>

    <div class="no-imprimir">
        <a href="panel.php" class="btn-back">← Volver al Panel de Control</a>
    </div>
</div>

<script>
const esModoOscuro = localStorage.getItem('theme') === 'dark';
if (esModoOscuro) {
    document.body.classList.add('dark-mode');
}

const colorTexto = esModoOscuro ? '#f8fafc' : '#333333';
const colorRed = esModoOscuro ? '#334155' : '#e5e5e5';

const ctx = document.getElementById('chartVotos').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($labels) ?>,
        datasets: [{
            label: 'Votos',
            data: <?= json_encode($valores) ?>,
            backgroundColor: '#2980b9',
            borderRadius: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { 
                beginAtZero: true, 
                ticks: { stepSize: 1, color: colorTexto },
                grid: { color: colorRed }
            },
            x: { 
                ticks: { color: colorTexto },
                grid: { display: false } 
            }
        }
    }
});

function toggleDarkMode() {
    const isDark = document.body.classList.toggle('dark-mode');
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
    window.location.reload();
}

document.getElementById('btnTheme').textContent = esModoOscuro ? 'Modo Claro' : 'Modo Oscuro';

// Auto-refresco de datos cada 5 segundos
setTimeout(() => { window.location.reload(); }, 5000);
</script>

</body>
</html>