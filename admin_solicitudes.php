<?php
require_once 'config.php';
redirigirSiNoAdmin();

$db = getDB();

// Acciones: aprobar o rechazar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $prestamo_id = (int)($_POST['prestamo_id'] ?? 0);
    $accion      = $_POST['accion'] ?? '';

    if ($prestamo_id > 0 && in_array($accion, ['aprobar', 'rechazar'])) {
        if ($accion === 'aprobar') {
            // Obtener equipo_id para descontar disponibilidad
            $res = $db->query("SELECT equipo_id FROM prestamos WHERE id=$prestamo_id AND estado='solicitado'");
            if ($row = $res->fetch()) {
                $eid = $row['equipo_id'];
                // Verificar que haya stock
                $stock = $db->query("SELECT cantidad_disponible FROM equipos WHERE id=$eid")->fetch();
                if ($stock && $stock['cantidad_disponible'] > 0) {
                    $db->query("UPDATE prestamos SET estado='aprobado', fecha_resolucion=NOW() WHERE id=$prestamo_id");
                    $db->query("UPDATE equipos SET cantidad_disponible = cantidad_disponible - 1 WHERE id=$eid");
                }
            }
        } else {
            $db->query("UPDATE prestamos SET estado='rechazado', fecha_resolucion=NOW() WHERE id=$prestamo_id");
        }
    }
    header("Location: admin_solicitudes.php");
    exit();
}

// Solicitudes pendientes
$solicitudes = $db->query("
    SELECT p.id, p.fecha_solicitud, p.estado,
           u.nombre AS usuario_nombre, u.documento, u.correo,
           e.referencia, e.descripcion, e.cantidad_disponible
    FROM prestamos p
    JOIN usuarios u ON u.id = p.usuario_id
    JOIN equipos e  ON e.id = p.equipo_id
    WHERE p.estado = 'solicitado'
    ORDER BY p.fecha_solicitud ASC
")->fetchAll();

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitudes — Admin</title>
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
            <span class="text-white bg-slate-800 text-sm px-3 py-2 rounded-lg font-medium">Solicitudes</span>
            <a href="admin_equipos.php"    class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Equipos</a>
            <a href="admin_inventario.php" class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Inventario</a>
            <a href="registro.php"         class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Usuarios</a>
            <a href="admin_matriz.php" class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Matriz</a>
            <span class="text-slate-700 mx-1">|</span>
            <a href="logout.php" class="text-red-400 hover:text-red-300 text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Salir</a>
        </nav>
    </div>

    <!-- Title -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-white text-2xl font-semibold">Solicitudes de préstamo</h1>
            <p class="text-slate-400 text-sm mt-1">Aprueba o rechaza las solicitudes pendientes.</p>
        </div>
        <?php if (!empty($solicitudes)): ?>
        <span class="mono bg-amber-900/40 text-amber-300 text-sm px-3 py-1.5 rounded-xl border border-amber-800/40">
            <?= count($solicitudes) ?> pendiente<?= count($solicitudes) !== 1 ? 's' : '' ?>
        </span>
        <?php endif; ?>
    </div>

    <!-- Tabla / Cards -->
    <?php if (empty($solicitudes)): ?>
    <div class="bg-slate-900 rounded-2xl p-10 text-center" style="border:1px solid rgba(99,102,241,.15)">
        <svg class="w-10 h-10 text-slate-600 mx-auto mb-3" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p class="text-slate-400 font-medium">No hay solicitudes pendientes</p>
        <p class="text-slate-600 text-sm mt-1">Todo al día.</p>
    </div>

    <?php else: ?>
    <div class="bg-slate-900 rounded-2xl overflow-hidden" style="border:1px solid rgba(99,102,241,.15)">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-slate-800">
                    <th class="text-left text-slate-400 font-medium px-5 py-3">Usuario</th>
                    <th class="text-left text-slate-400 font-medium px-5 py-3">Equipo</th>
                    <th class="text-left text-slate-400 font-medium px-5 py-3 hidden sm:table-cell">Fecha</th>
                    <th class="text-left text-slate-400 font-medium px-5 py-3 hidden md:table-cell">Stock</th>
                    <th class="text-right text-slate-400 font-medium px-5 py-3">Acción</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($solicitudes as $i => $s): ?>
                <tr class="border-b border-slate-800/50 <?= $i % 2 === 1 ? 'bg-slate-800/20' : '' ?>">
                    <td class="px-5 py-3.5">
                        <p class="text-white font-medium"><?= htmlspecialchars($s['usuario_nombre']) ?></p>
                        <p class="mono text-slate-500 text-xs"><?= htmlspecialchars($s['documento']) ?></p>
                    </td>
                    <td class="px-5 py-3.5">
                        <p class="text-white"><?= htmlspecialchars($s['referencia']) ?></p>
                        <?php if ($s['descripcion']): ?>
                        <p class="text-slate-500 text-xs"><?= htmlspecialchars($s['descripcion']) ?></p>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3.5 hidden sm:table-cell mono text-slate-400 text-xs">
                        <?= date('d/m/Y H:i', strtotime($s['fecha_solicitud'])) ?>
                    </td>
                    <td class="px-5 py-3.5 hidden md:table-cell">
                        <span class="mono text-xs <?= $s['cantidad_disponible'] > 0 ? 'text-emerald-400' : 'text-red-400' ?>">
                            <?= $s['cantidad_disponible'] ?> disp.
                        </span>
                    </td>
                    <td class="px-5 py-3.5 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <form method="POST">
                                <input type="hidden" name="prestamo_id" value="<?= $s['id'] ?>">
                                <input type="hidden" name="accion" value="aprobar">
                                <button type="submit" <?= $s['cantidad_disponible'] <= 0 ? 'disabled' : '' ?>
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium transition
                                    <?= $s['cantidad_disponible'] > 0
                                        ? 'bg-emerald-700 hover:bg-emerald-600 text-white'
                                        : 'bg-slate-800 text-slate-600 cursor-not-allowed border border-slate-700' ?>">
                                    Aprobar
                                </button>
                            </form>
                            <form method="POST">
                                <input type="hidden" name="prestamo_id" value="<?= $s['id'] ?>">
                                <input type="hidden" name="accion" value="rechazar">
                                <button type="submit"
                                    class="px-3 py-1.5 rounded-lg text-xs font-medium bg-red-900/50 hover:bg-red-900 text-red-300 border border-red-800/50 transition">
                                    Rechazar
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

</div>
</body>
</html>
