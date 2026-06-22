<?php
require_once 'config.php';
redirigirSiNoAdmin();

$db = getDB();

// Acción: marcar como devuelto
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prestamo_id = (int)($_POST['prestamo_id'] ?? 0);
    if ($prestamo_id > 0) {
        // Obtener equipo_id antes de actualizar
        $res = $db->query("SELECT equipo_id FROM prestamos WHERE id=$prestamo_id AND estado='aprobado'");
        if ($row = $res->fetch()) {
            $eid = $row['equipo_id'];
            $db->query("UPDATE prestamos SET estado='devuelto', fecha_resolucion=NOW() WHERE id=$prestamo_id");
            $db->query("UPDATE equipos SET cantidad_disponible = cantidad_disponible + 1 WHERE id=$eid");
        }
    }
    header("Location: admin_equipos.php");
    exit();
}

// Préstamos aprobados (activos)
$prestamos = $db->query("
    SELECT p.id, p.fecha_solicitud, p.fecha_resolucion,
           u.nombre AS usuario_nombre, u.documento, u.correo,
           e.id AS equipo_id, e.referencia, e.descripcion
    FROM prestamos p
    JOIN usuarios u ON u.id = p.usuario_id
    JOIN equipos  e ON e.id = p.equipo_id
    WHERE p.estado = 'aprobado'
    ORDER BY e.referencia ASC, p.fecha_solicitud ASC
")->fetchAll();

// Resumen de equipos
$equipos = $db->query("
    SELECT e.*,
        (SELECT COUNT(*) FROM prestamos p WHERE p.equipo_id=e.id AND p.estado='aprobado') AS en_prestamo
    FROM equipos e
    ORDER BY e.referencia ASC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Equipos prestados — Admin</title>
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
    </style>
</head>
<body class="bg-grid min-h-screen px-4 py-8">

<div class="max-w-5xl mx-auto">

    <!-- Navbar -->
    <div class="flex items-center justify-between mb-8">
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
        <nav class="flex items-center gap-1">
            <a href="admin_solicitudes.php" class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Solicitudes</a>
            <span class="text-white bg-slate-800 text-sm px-3 py-2 rounded-lg font-medium">Equipos</span>
            <a href="admin_inventario.php"  class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Inventario</a>
            <a href="registro.php"          class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Usuarios</a>
            <a href="admin_matriz.php" class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Matriz</a>
            <span class="text-slate-700 mx-1">|</span>
            <a href="logout.php" class="text-red-400 hover:text-red-300 text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Salir</a>
        </nav>
    </div>

    <!-- Resumen de equipos -->
    <div class="mb-8">
        <h1 class="text-white text-2xl font-semibold mb-1">Estado de equipos</h1>
        <p class="text-slate-400 text-sm mb-5">Resumen general del inventario.</p>

        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
            <?php foreach ($equipos as $eq): ?>
            <div class="bg-slate-900 rounded-xl px-4 py-3" style="border:1px solid rgba(99,102,241,.12)">
                <p class="text-white text-sm font-medium truncate"><?= htmlspecialchars($eq['referencia']) ?></p>
                <div class="flex items-end justify-between mt-2">
                    <div>
                        <p class="mono text-emerald-400 text-lg font-medium leading-none"><?= $eq['cantidad_disponible'] ?></p>
                        <p class="text-slate-500 text-xs">disponibles</p>
                    </div>
                    <div class="text-right">
                        <p class="mono text-amber-400 text-lg font-medium leading-none"><?= $eq['en_prestamo'] ?></p>
                        <p class="text-slate-500 text-xs">prestados</p>
                    </div>
                </div>
                <div class="mt-2 h-1 rounded-full bg-slate-800 overflow-hidden">
                    <?php $pct = $eq['cantidad_total'] > 0 ? round(($eq['en_prestamo'] / $eq['cantidad_total']) * 100) : 0; ?>
                    <div class="h-full rounded-full bg-indigo-500" style="width:<?= $pct ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Préstamos activos -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-white text-lg font-semibold">Préstamos activos</h2>
            <?php if (!empty($prestamos)): ?>
            <span class="mono bg-indigo-900/40 text-indigo-300 text-sm px-3 py-1 rounded-xl border border-indigo-800/40">
                <?= count($prestamos) ?> activo<?= count($prestamos) !== 1 ? 's' : '' ?>
            </span>
            <?php endif; ?>
        </div>

        <?php if (empty($prestamos)): ?>
        <div class="bg-slate-900 rounded-2xl p-10 text-center" style="border:1px solid rgba(99,102,241,.15)">
            <svg class="w-10 h-10 text-slate-600 mx-auto mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-slate-400 font-medium">No hay préstamos activos</p>
            <p class="text-slate-600 text-sm mt-1">Todos los equipos están disponibles.</p>
        </div>
        <?php else: ?>
        <div class="bg-slate-900 rounded-2xl overflow-hidden" style="border:1px solid rgba(99,102,241,.15)">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-800">
                        <th class="text-left text-slate-400 font-medium px-5 py-3">Equipo</th>
                        <th class="text-left text-slate-400 font-medium px-5 py-3">Usuario</th>
                        <th class="text-left text-slate-400 font-medium px-5 py-3 hidden sm:table-cell">Desde</th>
                        <th class="text-right text-slate-400 font-medium px-5 py-3">Devolución</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($prestamos as $i => $p): ?>
                    <tr class="border-b border-slate-800/50 <?= $i % 2 === 1 ? 'bg-slate-800/20' : '' ?>">
                        <td class="px-5 py-3.5">
                            <p class="text-white font-medium"><?= htmlspecialchars($p['referencia']) ?></p>
                            <?php if ($p['descripcion']): ?>
                            <p class="text-slate-500 text-xs"><?= htmlspecialchars($p['descripcion']) ?></p>
                            <?php endif; ?>
                        </td>
                        <td class="px-5 py-3.5">
                            <p class="text-white"><?= htmlspecialchars($p['usuario_nombre']) ?></p>
                            <p class="mono text-slate-500 text-xs"><?= htmlspecialchars($p['documento']) ?></p>
                        </td>
                        <td class="px-5 py-3.5 hidden sm:table-cell mono text-slate-400 text-xs">
                            <?= date('d/m/Y H:i', strtotime($p['fecha_solicitud'])) ?>
                        </td>
                        <td class="px-5 py-3.5 text-right">
                            <form method="POST">
                                <input type="hidden" name="prestamo_id" value="<?= $p['id'] ?>">
                                <button type="submit"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium bg-slate-700 hover:bg-emerald-700 text-slate-300 hover:text-white border border-slate-600 hover:border-emerald-600 transition">
                                    ✓ Devuelto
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
</body>
</html>
