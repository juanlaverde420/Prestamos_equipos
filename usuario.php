<?php
require_once 'config.php';
redirigirSiNoLogueado();

// Si es admin, redirigir a su panel
if (esAdmin()) {
    header("Location: admin_solicitudes.php");
    exit();
}

$db = getDB();
$uid = $_SESSION['usuario_id'];

// Acción: solicitar o cancelar préstamo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion    = $_POST['accion'] ?? '';
    $equipo_id = (int)($_POST['equipo_id'] ?? 0);

    if ($accion === 'solicitar' && $equipo_id > 0) {
        // Verificar que no tenga ya solicitud activa para ese equipo
        $chk = $db->prepare("SELECT id FROM prestamos WHERE usuario_id=? AND equipo_id=? AND estado IN ('solicitado','aprobado')");
        $chk->execute([$uid, $equipo_id]);
        if (!$chk->fetch()) {
            $ins = $db->prepare("INSERT INTO prestamos (usuario_id, equipo_id, estado) VALUES (?, ?, 'solicitado')");
            $ins->execute([$uid, $equipo_id]);
            }
    } elseif ($accion === 'cancelar' && $equipo_id > 0) {
        // Solo cancelar si está en estado 'solicitado' (no aprobado)
        $del = $db->prepare("DELETE FROM prestamos WHERE usuario_id=? AND equipo_id=? AND estado='solicitado'");
        $del->execute([$uid, $equipo_id]);
    }
    header("Location: usuario.php");
    exit();
}

// Obtener todos los equipos con estado de solicitud del usuario
$equipos = $db->query("
    SELECT e.*,
        (SELECT estado FROM prestamos WHERE usuario_id=$uid AND equipo_id=e.id AND estado IN ('solicitado','aprobado') LIMIT 1) AS mi_estado
    FROM equipos e
    ORDER BY e.referencia ASC
")->fetchAll();

// Préstamos activos del usuario
$prestamos = $db->query("
    SELECT p.*, e.referencia, e.descripcion, p.estado, p.fecha_solicitud
    FROM prestamos p
    JOIN equipos e ON e.id = p.equipo_id
    WHERE p.usuario_id = $uid AND p.estado IN ('solicitado','aprobado')
    ORDER BY p.fecha_solicitud DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Equipos — Gestión de Préstamos</title>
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
                <p class="text-slate-500 text-xs mono"><?= htmlspecialchars($_SESSION['nombre']) ?></p>
            </div>
        </div>
        <a href="logout.php" class="text-red-400 hover:text-red-300 text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Cerrar sesión</a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        <!-- ── COLUMNA IZQUIERDA: Equipos disponibles ── -->
        <div>
            <h2 class="text-white text-lg font-semibold mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-indigo-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0H3" />
                </svg>
                Equipos disponibles
            </h2>

            <div class="space-y-3">
                <?php if (empty($equipos)): ?>
                <div class="bg-slate-900 rounded-2xl p-6 text-center text-slate-500 text-sm" style="border:1px solid rgba(99,102,241,.15)">
                    No hay equipos registrados aún.
                </div>
                <?php endif; ?>

                <?php foreach ($equipos as $eq): ?>
                <?php
                    $disponible = $eq['cantidad_disponible'] > 0;
                    $miEstado   = $eq['mi_estado']; // null | 'solicitado' | 'aprobado'
                ?>
                <div class="bg-slate-900 rounded-2xl px-5 py-4 flex items-center justify-between gap-4" style="border:1px solid rgba(99,102,241,.12)">
                    <div class="min-w-0">
                        <p class="text-white font-medium text-sm truncate"><?= htmlspecialchars($eq['referencia']) ?></p>
                        <?php if ($eq['descripcion']): ?>
                        <p class="text-slate-400 text-xs mt-0.5 truncate"><?= htmlspecialchars($eq['descripcion']) ?></p>
                        <?php endif; ?>
                        <p class="mono text-xs mt-1 <?= $disponible ? 'text-emerald-400' : 'text-slate-500' ?>">
                            <?= $eq['cantidad_disponible'] ?> disponible<?= $eq['cantidad_disponible'] !== 1 ? 's' : '' ?> de <?= $eq['cantidad_total'] ?>
                        </p>
                    </div>

                    <form method="POST" action="" class="shrink-0">
                        <input type="hidden" name="equipo_id" value="<?= $eq['id'] ?>">

                        <?php if ($miEstado === 'aprobado'): ?>
                            <!-- Préstamo aprobado, no puede cancelar -->
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-900/40 text-emerald-300 text-xs font-medium border border-emerald-800/40">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Aprobado
                            </span>

                        <?php elseif ($miEstado === 'solicitado'): ?>
                            <!-- Cancelar solicitud -->
                            <input type="hidden" name="accion" value="cancelar">
                            <button type="submit"
                                class="px-3 py-1.5 rounded-lg bg-amber-900/40 hover:bg-amber-900/70 text-amber-300 text-xs font-medium border border-amber-800/40 transition">
                                Cancelar solicitud
                            </button>

                        <?php elseif ($disponible): ?>
                            <!-- Solicitar -->
                            <input type="hidden" name="accion" value="solicitar">
                            <button type="submit"
                                class="px-3 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-medium transition shadow-md shadow-indigo-900/40">
                                Solicitar préstamo
                            </button>

                        <?php else: ?>
                            <span class="inline-block px-3 py-1.5 rounded-lg bg-slate-800 text-slate-500 text-xs font-medium border border-slate-700">
                                Sin stock
                            </span>
                        <?php endif; ?>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ── COLUMNA DERECHA: Mis préstamos ── -->
        <div>
            <h2 class="text-white text-lg font-semibold mb-4 flex items-center gap-2">
                <svg class="w-5 h-5 text-indigo-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 01-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 00-3.213-9.193 2.056 2.056 0 00-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 00-10.026 0 1.106 1.106 0 00-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12" />
                </svg>
                Mis préstamos activos
            </h2>

            <div class="space-y-3">
                <?php if (empty($prestamos)): ?>
                <div class="bg-slate-900 rounded-2xl p-6 text-center text-slate-500 text-sm" style="border:1px solid rgba(99,102,241,.15)">
                    No tienes préstamos activos.
                </div>
                <?php else: ?>
                <?php foreach ($prestamos as $p): ?>
                <?php
                    $badgeClass = $p['estado'] === 'aprobado'
                        ? 'bg-emerald-900/40 text-emerald-300 border-emerald-800/40'
                        : 'bg-amber-900/40 text-amber-300 border-amber-800/40';
                    $badgeLabel = $p['estado'] === 'aprobado' ? 'Aprobado' : 'Pendiente';
                ?>
                <div class="bg-slate-900 rounded-2xl px-5 py-4" style="border:1px solid rgba(99,102,241,.12)">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-white font-medium text-sm"><?= htmlspecialchars($p['referencia']) ?></p>
                            <?php if ($p['descripcion']): ?>
                            <p class="text-slate-400 text-xs mt-0.5"><?= htmlspecialchars($p['descripcion']) ?></p>
                            <?php endif; ?>
                            <p class="mono text-slate-500 text-xs mt-1.5">
                                <?= date('d/m/Y H:i', strtotime($p['fecha_solicitud'])) ?>
                            </p>
                        </div>
                        <span class="inline-block shrink-0 px-2.5 py-1 rounded-lg text-xs font-medium border <?= $badgeClass ?>">
                            <?= $badgeLabel ?>
                        </span>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

</body>
</html>
