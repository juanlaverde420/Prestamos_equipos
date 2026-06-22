<?php
require_once 'config.php';
redirigirSiNoAdmin();

$db     = getDB();
$error  = "";
$exito  = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';

    // ── Agregar nuevo equipo ──
    if ($accion === 'agregar') {
        $referencia  = trim($_POST['referencia'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $cantidad    = (int)($_POST['cantidad'] ?? 0);

        if (empty($referencia) || $cantidad < 1) {
            $error = "La referencia y una cantidad mayor a 0 son obligatorias.";
        } else {
            $chk = $db->prepare("SELECT id FROM equipos WHERE referencia = ?");
            $chk->execute([$referencia]);

            if ($chk->fetch()) {
                $error = "Ya existe un equipo con esa referencia.";
            } else {
                $stmt = $db->prepare("INSERT INTO equipos (referencia, descripcion, cantidad_total, cantidad_disponible) VALUES (?, ?, ?, ?)");
                if ($stmt->execute([$referencia, $descripcion, $cantidad, $cantidad])) {
                    $exito = "Equipo <strong>" . htmlspecialchars($referencia) . "</strong> agregado con $cantidad unidad(es).";
                    $_POST = [];
                } else {
                    $error = "Error al guardar el equipo.";
                }
            }
        }
    }

    // ── Ajustar cantidad de equipo existente ──
    if ($accion === 'ajustar') {
        $equipo_id = (int)($_POST['equipo_id'] ?? 0);
        $delta     = (int)($_POST['delta'] ?? 0); // positivo = aumentar, negativo = disminuir

        if ($equipo_id > 0 && $delta !== 0) {
            $eq = $db->query("SELECT cantidad_total, cantidad_disponible FROM equipos WHERE id=$equipo_id")->fetch();
            if ($eq) {
                $nueva_total = $eq['cantidad_total'] + $delta;
                $nueva_disp  = $eq['cantidad_disponible'] + $delta;

                // No bajar de 0 en ninguno de los dos
                if ($nueva_total < 0 || $nueva_disp < 0) {
                    $error = "No se puede reducir más: la cantidad disponible llegaría a negativo.";
                } else {
                    $db->query("UPDATE equipos SET cantidad_total=$nueva_total, cantidad_disponible=$nueva_disp WHERE id=$equipo_id");
                    $exito = "Cantidad actualizada correctamente.";
                }
            }
        }
    }

    // Recargar para evitar reenvío del form
    if (empty($error)) {
        header("Location: admin_inventario.php" . ($exito ? "?ok=1" : ""));
        exit();
    }
}

// Mensaje de éxito por GET redirect
if (isset($_GET['ok'])) {
    $exito = "Cambios guardados correctamente.";
}

// Listado de equipos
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
    <title>Inventario — Admin</title>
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
        input:-webkit-autofill {
            -webkit-box-shadow: 0 0 0 100px #1e293b inset !important;
            -webkit-text-fill-color: #e2e8f0 !important;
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
            <a href="admin_equipos.php"     class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Equipos</a>
            <span class="text-white bg-slate-800 text-sm px-3 py-2 rounded-lg font-medium">Inventario</span>
            <a href="registro.php"          class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Usuarios</a>
            <a href="admin_matriz.php" class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Matriz</a>
            <span class="text-slate-700 mx-1">|</span>
            <a href="logout.php" class="text-red-400 hover:text-red-300 text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Salir</a>
        </nav>
    </div>

    <!-- Alertas -->
    <?php if ($error): ?>
    <div class="mb-5 flex items-start gap-3 bg-red-950/60 border border-red-800/50 rounded-xl px-4 py-3">
        <svg class="w-4 h-4 text-red-400 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <p class="text-red-300 text-sm"><?= $error ?></p>
    </div>
    <?php endif; ?>

    <?php if ($exito): ?>
    <div class="mb-5 flex items-start gap-3 bg-emerald-950/60 border border-emerald-800/50 rounded-xl px-4 py-3">
        <svg class="w-4 h-4 text-emerald-400 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
        <p class="text-emerald-300 text-sm"><?= $exito ?></p>
    </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- ── Formulario agregar equipo ── -->
        <div class="lg:col-span-1">
            <h2 class="text-white text-lg font-semibold mb-4">Agregar equipo</h2>
            <div class="bg-slate-900 rounded-2xl p-6" style="border:1px solid rgba(99,102,241,.15)">
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="accion" value="agregar">

                    <div>
                        <label class="block text-slate-300 text-sm font-medium mb-2">Referencia *</label>
                        <input type="text" name="referencia" value="<?= htmlspecialchars($_POST['referencia'] ?? '') ?>"
                            placeholder="Ej: Lenovo ThinkPad E15"
                            class="w-full bg-slate-800 border border-slate-700 text-slate-100 placeholder-slate-500 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition" />
                    </div>

                    <div>
                        <label class="block text-slate-300 text-sm font-medium mb-2">Descripción</label>
                        <input type="text" name="descripcion" value="<?= htmlspecialchars($_POST['descripcion'] ?? '') ?>"
                            placeholder="Detalle adicional (opcional)"
                            class="w-full bg-slate-800 border border-slate-700 text-slate-100 placeholder-slate-500 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition" />
                    </div>

                    <div>
                        <label class="block text-slate-300 text-sm font-medium mb-2">Cantidad inicial *</label>
                        <input type="number" name="cantidad" min="1" value="<?= htmlspecialchars($_POST['cantidad'] ?? '1') ?>"
                            class="w-full bg-slate-800 border border-slate-700 text-slate-100 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition mono" />
                    </div>

                    <button type="submit"
                        class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-medium py-2.5 rounded-xl text-sm transition shadow-lg shadow-indigo-900/40 active:scale-[.98]">
                        Agregar equipo
                    </button>
                </form>
            </div>
        </div>

        <!-- ── Tabla equipos registrados ── -->
        <div class="lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-white text-lg font-semibold">Equipos registrados</h2>
                <span class="mono text-slate-500 text-xs"><?= count($equipos) ?> referencia<?= count($equipos) !== 1 ? 's' : '' ?></span>
            </div>

            <?php if (empty($equipos)): ?>
            <div class="bg-slate-900 rounded-2xl p-8 text-center" style="border:1px solid rgba(99,102,241,.15)">
                <p class="text-slate-500 text-sm">Aún no hay equipos registrados.</p>
            </div>

            <?php else: ?>
            <div class="bg-slate-900 rounded-2xl overflow-hidden" style="border:1px solid rgba(99,102,241,.15)">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-800">
                            <th class="text-left text-slate-400 font-medium px-5 py-3">Referencia</th>
                            <th class="text-center text-slate-400 font-medium px-3 py-3">Total</th>
                            <th class="text-center text-slate-400 font-medium px-3 py-3">Disp.</th>
                            <th class="text-center text-slate-400 font-medium px-3 py-3">Prest.</th>
                            <th class="text-right text-slate-400 font-medium px-5 py-3">Ajustar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($equipos as $i => $eq): ?>
                        <tr class="border-b border-slate-800/50 <?= $i % 2 === 1 ? 'bg-slate-800/20' : '' ?>">
                            <td class="px-5 py-3.5">
                                <p class="text-white font-medium"><?= htmlspecialchars($eq['referencia']) ?></p>
                                <?php if ($eq['descripcion']): ?>
                                <p class="text-slate-500 text-xs"><?= htmlspecialchars($eq['descripcion']) ?></p>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-3.5 text-center mono text-slate-300"><?= $eq['cantidad_total'] ?></td>
                            <td class="px-3 py-3.5 text-center mono <?= $eq['cantidad_disponible'] > 0 ? 'text-emerald-400' : 'text-slate-500' ?>"><?= $eq['cantidad_disponible'] ?></td>
                            <td class="px-3 py-3.5 text-center mono <?= $eq['en_prestamo'] > 0 ? 'text-amber-400' : 'text-slate-600' ?>"><?= $eq['en_prestamo'] ?></td>
                            <td class="px-5 py-3.5 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <!-- Disminuir -->
                                    <form method="POST">
                                        <input type="hidden" name="accion"    value="ajustar">
                                        <input type="hidden" name="equipo_id" value="<?= $eq['id'] ?>">
                                        <input type="hidden" name="delta"     value="-1">
                                        <button type="submit"
                                            <?= $eq['cantidad_disponible'] <= 0 ? 'disabled' : '' ?>
                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-lg font-bold transition
                                            <?= $eq['cantidad_disponible'] > 0
                                                ? 'bg-slate-800 hover:bg-red-900/60 text-slate-300 hover:text-red-300 border border-slate-700'
                                                : 'bg-slate-900 text-slate-700 cursor-not-allowed border border-slate-800' ?>">
                                            −
                                        </button>
                                    </form>

                                    <!-- Aumentar -->
                                    <form method="POST">
                                        <input type="hidden" name="accion"    value="ajustar">
                                        <input type="hidden" name="equipo_id" value="<?= $eq['id'] ?>">
                                        <input type="hidden" name="delta"     value="1">
                                        <button type="submit"
                                            class="w-8 h-8 flex items-center justify-center rounded-lg text-lg font-bold bg-slate-800 hover:bg-emerald-900/60 text-slate-300 hover:text-emerald-300 border border-slate-700 transition">
                                            +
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

    </div>
</div>

</body>
</html>
