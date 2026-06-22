<?php
require_once 'config.php';
redirigirSiNoAdmin();

$db = getDB();

// Acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'agregar') {
        $riesgo        = trim($_POST['riesgo'] ?? '');
        $probabilidad  = (int)($_POST['probabilidad'] ?? 0);
        $impacto       = (int)($_POST['impacto'] ?? 0);
        $justificacion = trim($_POST['justificacion'] ?? '');

        if ($riesgo && $probabilidad >= 1 && $probabilidad <= 3 && $impacto >= 1 && $impacto <= 3) {
            $nivel = $probabilidad * $impacto;
            $stmt  = $db->prepare("INSERT INTO matriz_riesgos (riesgo, probabilidad, impacto, nivel, justificacion, usuario_id) VALUES (?, ?, ?, ?, ?, ?)");
            $uid   = $_SESSION['usuario_id'];
            $stmt->execute([$riesgo, $probabilidad, $impacto, $nivel, $justificacion, $uid]);
        }
    }

    if ($accion === 'eliminar') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $db->prepare("DELETE FROM matriz_riesgos WHERE id = ?")->execute([$id]);
        }
    }

    header("Location: admin_matriz.php");
    exit();
}

// Obtener registros
$registros = $db->query("
    SELECT m.*, u.nombre AS autor
    FROM matriz_riesgos m
    JOIN usuarios u ON u.id = m.usuario_id
    ORDER BY m.created_at DESC
")->fetchAll();
// Helpers
function labelProbabilidad($v) {
    return ['', 'Bajo', 'Medio', 'Alto'][$v] ?? '?';
}
function labelImpacto($v) {
    return ['', 'Bajo', 'Medio', 'Alto'][$v] ?? '?';
}
function labelNivel($n) {
    if ($n <= 2) return ['texto' => 'Bajo',       'clase' => 'emerald'];
    if ($n <= 4) return ['texto' => 'Medio Bajo',  'clase' => 'lime'];
    if ($n <= 6) return ['texto' => 'Medio',       'clase' => 'amber'];
    if ($n <= 8) return ['texto' => 'Medio Alto',  'clase' => 'orange'];
    return              ['texto' => 'Alto',        'clase' => 'red'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Matriz de Riesgos — Admin</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'DM Sans', sans-serif; }
        .mono { font-family: 'DM Mono', monospace; }
        .bg-grid {
            background-color: #0f172a;
            background-image: linear-gradient(rgba(99,102,241,.07) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(99,102,241,.07) 1px, transparent 1px);
            background-size: 40px 40px;
        }
        select option { background: #1e293b; }
        textarea { resize: vertical; }
    </style>
</head>
<body class="bg-grid min-h-screen px-4 py-8">

<div class="max-w-6xl mx-auto">

    <!-- Navbar -->
    <div class="flex items-center justify-between mb-8 flex-wrap gap-3">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-indigo-600 flex items-center justify-center shadow-lg shadow-indigo-900/40">
                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0H3" />
                </svg>
            </div>
            <div>
                <span class="text-white font-semibold text-sm">Gestión de Equipos</span>
                <p class="text-slate-500 text-xs mono">Panel Administrador</p>
            </div>
        </div>
        <nav class="flex items-center gap-1 flex-wrap">
            <a href="admin_solicitudes.php" class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Solicitudes</a>
            <a href="admin_equipos.php"     class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Equipos</a>
            <a href="admin_inventario.php"  class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Inventario</a>
            <a href="registro.php"          class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Usuarios</a>
            <span class="text-white bg-slate-800 text-sm px-3 py-2 rounded-lg font-medium">Matriz</span>
            <span class="text-slate-700 mx-1">|</span>
            <a href="logout.php" class="text-red-400 hover:text-red-300 text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Salir</a>
        </nav>
    </div>

    <!-- Título -->
    <div class="mb-7">
        <h1 class="text-white text-2xl font-semibold">Matriz de valoración de riesgos</h1>
        <p class="text-slate-400 text-sm mt-1">Registra y evalúa los riesgos identificados en el sistema.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-10">

        <!-- ── Formulario ── -->
        <div class="lg:col-span-1">
            <div class="bg-slate-900 rounded-2xl p-6" style="border:1px solid rgba(99,102,241,.15)">
                <h2 class="text-white font-semibold mb-5 flex items-center gap-2">
                    <svg class="w-4 h-4 text-indigo-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                    Nueva valoración
                </h2>

                <form method="POST" class="space-y-4" id="formMatriz">
                    <input type="hidden" name="accion" value="agregar">

                    <!-- Riesgo -->
                    <div>
                        <label class="block text-slate-300 text-sm font-medium mb-2">Riesgo</label>
                        <select name="riesgo" required
                            class="w-full bg-slate-800 border border-slate-700 text-slate-100 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition appearance-none cursor-pointer">
                            <option value="">Selecciona un riesgo...</option>
                            <option value="Fallo de conexión a la base de datos">Fallo de conexión a la base de datos</option>
                            <option value="Pérdida de información">Pérdida de información</option>
                            <option value="Contraseñas almacenadas sin cifrado">Contraseñas almacenadas sin cifrado</option>
                            <option value="Configuración incorrecta del servidor">Configuración incorrecta del servidor</option>
                            <option value="Problemas en las relaciones de tablas">Problemas en las relaciones de tablas</option>
                            <option value="Acceso no autorizado al sistema">Acceso no autorizado al sistema</option>
                        </select>
                    </div>

                    <!-- Probabilidad -->
                    <div>
                        <label class="block text-slate-300 text-sm font-medium mb-2">Probabilidad de ocurrencia</label>
                        <select name="probabilidad" id="selProb" required onchange="calcularNivel()"
                            class="w-full bg-slate-800 border border-slate-700 text-slate-100 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition appearance-none cursor-pointer">
                            <option value="">Selecciona...</option>
                            <option value="1">1 — Bajo</option>
                            <option value="2">2 — Medio</option>
                            <option value="3">3 — Alto</option>
                        </select>
                    </div>

                    <!-- Impacto -->
                    <div>
                        <label class="block text-slate-300 text-sm font-medium mb-2">Impacto generado</label>
                        <select name="impacto" id="selImp" required onchange="calcularNivel()"
                            class="w-full bg-slate-800 border border-slate-700 text-slate-100 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition appearance-none cursor-pointer">
                            <option value="">Selecciona...</option>
                            <option value="1">1 — Bajo</option>
                            <option value="2">2 — Medio</option>
                            <option value="3">3 — Alto</option>
                        </select>
                    </div>

                    <!-- Nivel calculado (preview) -->
                    <div id="nivelPreview" class="hidden">
                        <label class="block text-slate-300 text-sm font-medium mb-2">Nivel de riesgo calculado</label>
                        <div id="nivelBox" class="rounded-xl px-4 py-2.5 text-sm font-medium mono text-center border"></div>
                    </div>

                    <!-- Justificación -->
                    <div>
                        <label class="block text-slate-300 text-sm font-medium mb-2">Justificación</label>
                        <textarea name="justificacion" rows="4" placeholder="Describe la valoración asignada..."
                            class="w-full bg-slate-800 border border-slate-700 text-slate-100 placeholder-slate-500 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition"></textarea>
                    </div>

                    <button type="submit"
                        class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-medium py-2.5 rounded-xl text-sm transition shadow-lg shadow-indigo-900/40 active:scale-[.98]">
                        Registrar valoración
                    </button>
                </form>
            </div>
        </div>

        <!-- ── Tabla de referencia visual ── -->
        <div class="lg:col-span-2">
            <div class="bg-slate-900 rounded-2xl p-6 h-full" style="border:1px solid rgba(99,102,241,.15)">
                <h2 class="text-white font-semibold mb-5">Tabla de referencia — Probabilidad × Impacto</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-center">
                        <thead>
                            <tr>
                                <th class="text-slate-400 font-medium px-3 py-2 text-left">P × I</th>
                                <th class="text-slate-300 font-medium px-3 py-2">Impacto 1<br><span class="text-slate-500 font-normal text-xs">Bajo</span></th>
                                <th class="text-slate-300 font-medium px-3 py-2">Impacto 2<br><span class="text-slate-500 font-normal text-xs">Medio</span></th>
                                <th class="text-slate-300 font-medium px-3 py-2">Impacto 3<br><span class="text-slate-500 font-normal text-xs">Alto</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $celdas = [
                                [1,1,'1','Bajo','emerald'],
                                [1,2,'2','Bajo','emerald'],
                                [1,3,'3','Medio Bajo','lime'],
                                [2,1,'2','Bajo','emerald'],
                                [2,2,'4','Medio Bajo','lime'],
                                [2,3,'6','Medio','amber'],
                                [3,1,'3','Medio Bajo','lime'],
                                [3,2,'6','Medio','amber'],
                                [3,3,'9','Alto','red'],
                            ];
                            $colores = [
                                'emerald' => 'bg-emerald-900/40 text-emerald-300 border border-emerald-800/30',
                                'lime'    => 'bg-lime-900/40 text-lime-300 border border-lime-800/30',
                                'amber'   => 'bg-amber-900/40 text-amber-300 border border-amber-800/30',
                                'orange'  => 'bg-orange-900/40 text-orange-300 border border-orange-800/30',
                                'red'     => 'bg-red-900/40 text-red-300 border border-red-800/30',
                            ];
                            $labels = ['1 — Bajo','2 — Medio','3 — Alto'];
                            for ($p = 1; $p <= 3; $p++):
                            ?>
                            <tr>
                                <td class="text-slate-400 font-medium px-3 py-2 text-left">Prob. <?= $p ?><br><span class="text-slate-600 text-xs font-normal"><?= $labels[$p-1] ?></span></td>
                                <?php for ($i = 1; $i <= 3; $i++):
                                    $n = $p * $i;
                                    $info = labelNivel($n);
                                    $cls  = $colores[$info['clase']];
                                ?>
                                <td class="px-3 py-2">
                                    <span class="inline-block rounded-lg px-3 py-1.5 mono text-xs font-medium <?= $cls ?>">
                                        <?= $n ?> — <?= $info['texto'] ?>
                                    </span>
                                </td>
                                <?php endfor; ?>
                            </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Leyenda -->
                <div class="mt-5 flex flex-wrap gap-2">
                    <?php foreach ([
                        ['emerald','Bajo (1–2)'],
                        ['lime','Medio Bajo (3–4)'],
                        ['amber','Medio (5–6)'],
                        ['red','Alto (7–9)'],
                    ] as [$c, $l]): ?>
                    <span class="inline-flex items-center gap-1.5 text-xs px-3 py-1 rounded-lg <?= $colores[$c] ?>">
                        <?= $l ?>
                    </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- ── Resumen de valoraciones registradas ── -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-white text-lg font-semibold">Resumen de valoraciones</h2>
            <span class="mono text-slate-500 text-xs"><?= count($registros) ?> registro<?= count($registros) !== 1 ? 's' : '' ?></span>
        </div>

        <?php if (empty($registros)): ?>
        <div class="bg-slate-900 rounded-2xl p-10 text-center" style="border:1px solid rgba(99,102,241,.15)">
            <svg class="w-10 h-10 text-slate-600 mx-auto mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/>
            </svg>
            <p class="text-slate-400 font-medium">Sin valoraciones registradas</p>
            <p class="text-slate-600 text-sm mt-1">Agrega la primera usando el formulario.</p>
        </div>

        <?php else: ?>
        <div class="bg-slate-900 rounded-2xl overflow-hidden" style="border:1px solid rgba(99,102,241,.15)">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-800">
                        <th class="text-left text-slate-400 font-medium px-5 py-3">Riesgo</th>
                        <th class="text-center text-slate-400 font-medium px-3 py-3">Prob.</th>
                        <th class="text-center text-slate-400 font-medium px-3 py-3">Impacto</th>
                        <th class="text-center text-slate-400 font-medium px-3 py-3">Nivel</th>
                        <th class="text-left text-slate-400 font-medium px-5 py-3 hidden md:table-cell">Justificación</th>
                        <th class="text-center text-slate-400 font-medium px-3 py-3 hidden lg:table-cell">Fecha</th>
                        <th class="px-3 py-3"></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registros as $i => $r):
                        $nInfo = labelNivel($r['nivel']);
                        $colores2 = [
                            'emerald' => 'bg-emerald-900/40 text-emerald-300 border-emerald-800/30',
                            'lime'    => 'bg-lime-900/40 text-lime-300 border-lime-800/30',
                            'amber'   => 'bg-amber-900/40 text-amber-300 border-amber-800/30',
                            'orange'  => 'bg-orange-900/40 text-orange-300 border-orange-800/30',
                            'red'     => 'bg-red-900/40 text-red-300 border-red-800/30',
                        ];
                        $cls = $colores2[$nInfo['clase']];
                    ?>
                    <tr class="border-b border-slate-800/50 <?= $i % 2 === 1 ? 'bg-slate-800/20' : '' ?>">
                        <td class="px-5 py-3.5">
                            <p class="text-white font-medium"><?= htmlspecialchars($r['riesgo']) ?></p>
                            <p class="text-slate-500 text-xs mono mt-0.5">Por: <?= htmlspecialchars($r['autor']) ?></p>
                        </td>
                        <td class="px-3 py-3.5 text-center">
                            <span class="mono text-slate-300 text-sm font-medium"><?= $r['probabilidad'] ?></span>
                            <p class="text-slate-500 text-xs"><?= labelProbabilidad($r['probabilidad']) ?></p>
                        </td>
                        <td class="px-3 py-3.5 text-center">
                            <span class="mono text-slate-300 text-sm font-medium"><?= $r['impacto'] ?></span>
                            <p class="text-slate-500 text-xs"><?= labelImpacto($r['impacto']) ?></p>
                        </td>
                        <td class="px-3 py-3.5 text-center">
                            <span class="inline-block px-2.5 py-1 rounded-lg text-xs font-medium mono border <?= $cls ?>">
                                <?= $r['nivel'] ?> — <?= $nInfo['texto'] ?>
                            </span>
                        </td>
                        <td class="px-5 py-3.5 hidden md:table-cell">
                            <p class="text-slate-300 text-xs leading-relaxed max-w-xs"><?= htmlspecialchars($r['justificacion']) ?></p>
                        </td>
                        <td class="px-3 py-3.5 text-center mono text-slate-500 text-xs hidden lg:table-cell">
                            <?= date('d/m/Y', strtotime($r['created_at'])) ?>
                        </td>
                        <td class="px-3 py-3.5 text-center">
                            <form method="POST" onsubmit="return confirm('¿Eliminar esta valoración?')">
                                <input type="hidden" name="accion" value="eliminar">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <button type="submit" class="text-slate-600 hover:text-red-400 transition" title="Eliminar">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                                    </svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

</div>

<script>
const niveles = {
    1: {texto: 'Bajo',       color: 'bg-emerald-900/60 text-emerald-300 border-emerald-700'},
    2: {texto: 'Bajo',       color: 'bg-emerald-900/60 text-emerald-300 border-emerald-700'},
    3: {texto: 'Medio Bajo', color: 'bg-lime-900/60 text-lime-300 border-lime-700'},
    4: {texto: 'Medio Bajo', color: 'bg-lime-900/60 text-lime-300 border-lime-700'},
    6: {texto: 'Medio',      color: 'bg-amber-900/60 text-amber-300 border-amber-700'},
    9: {texto: 'Alto',       color: 'bg-red-900/60 text-red-300 border-red-700'},
};

function calcularNivel() {
    const p = parseInt(document.getElementById('selProb').value);
    const i = parseInt(document.getElementById('selImp').value);
    const preview = document.getElementById('nivelPreview');
    const box     = document.getElementById('nivelBox');

    if (p && i) {
        const n    = p * i;
        const info = niveles[n] || {texto: 'Medio Alto', color: 'bg-orange-900/60 text-orange-300 border-orange-700'};
        box.className = `rounded-xl px-4 py-2.5 text-sm font-medium mono text-center border ${info.color}`;
        box.textContent = `${n} — ${info.texto}`;
        preview.classList.remove('hidden');
    } else {
        preview.classList.add('hidden');
    }
}
</script>

</body>
</html>
