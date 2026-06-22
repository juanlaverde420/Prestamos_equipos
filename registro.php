<?php
require_once 'config.php';
redirigirSiNoAdmin();

$error = "";
$exito = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre     = trim($_POST['nombre'] ?? '');
    $correo     = trim($_POST['correo'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';
    $confirmar  = $_POST['confirmar'] ?? '';
    $documento  = trim($_POST['documento'] ?? '');
    $rol        = $_POST['rol'] ?? '';

    // Validaciones
    if (empty($nombre) || empty($correo) || empty($contrasena) || empty($confirmar) || empty($documento) || empty($rol)) {
        $error = "Todos los campos son obligatorios.";
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
        $error = "El correo no tiene un formato válido.";
    } elseif ($contrasena !== $confirmar) {
        $error = "Las contraseñas no coinciden.";
    } elseif (strlen($contrasena) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres.";
    } elseif (!in_array($rol, ['administrador', 'usuario'])) {
        $error = "El rol seleccionado no es válido.";
    } else {
        $db = getDB();

        // Verificar duplicados
        $check = $db->prepare("SELECT id FROM usuarios WHERE correo = ? OR documento = ?");
        $check->execute([$correo, $documento]);
        if ($check->fetch()) {
            $error = "El correo o documento ya está registrado.";
        } else {
            $hash = md5($contrasena);
            $stmt = $db->prepare("INSERT INTO usuarios (nombre, correo, contrasena, documento, rol) VALUES (?, ?, ?, ?, ?)");
            if ($stmt->execute([$nombre, $correo, $hash, $documento, $rol])) {
                $exito = "Usuario <strong>" . htmlspecialchars($nombre) . "</strong> registrado correctamente.";
                // Limpiar campos
                $_POST = [];
            } else {
                $error = "Error al registrar el usuario. Intenta de nuevo.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Usuario — Gestión de Equipos</title>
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
        select option { background: #1e293b; }
    </style>
</head>
<body class="bg-grid min-h-screen px-4 py-10">

    <div class="max-w-2xl mx-auto">

        <!-- Nav top -->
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
            <div class="flex items-center gap-2">
                <a href="admin_solicitudes.php" class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Solicitudes</a>
                <a href="admin_equipos.php" class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Equipos</a>
                <a href="admin_inventario.php" class="text-slate-400 hover:text-white text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Inventario</a>
                <span class="text-slate-600 mx-1">|</span>
                <a href="logout.php" class="text-red-400 hover:text-red-300 text-sm transition px-3 py-2 rounded-lg hover:bg-slate-800">Salir</a>
            </div>
        </div>

        <!-- Title -->
        <div class="mb-6">
            <h1 class="text-white text-2xl font-semibold">Registrar usuario</h1>
            <p class="text-slate-400 text-sm mt-1">Crea una nueva cuenta de acceso al sistema.</p>
        </div>

        <!-- Alerts -->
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

        <!-- Form card -->
        <div class="bg-slate-900 rounded-2xl p-8" style="box-shadow: 0 0 0 1px rgba(99,102,241,.15), 0 20px 60px rgba(0,0,0,.4)">
            <form method="POST" action="" class="space-y-5">

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

                    <!-- Nombre -->
                    <div class="sm:col-span-2">
                        <label class="block text-slate-300 text-sm font-medium mb-2">Nombre completo</label>
                        <input type="text" name="nombre" value="<?= htmlspecialchars($_POST['nombre'] ?? '') ?>"
                            placeholder="Ej: Juan Pérez"
                            class="w-full bg-slate-800 border border-slate-700 text-slate-100 placeholder-slate-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition" />
                    </div>

                    <!-- Correo -->
                    <div>
                        <label class="block text-slate-300 text-sm font-medium mb-2">Correo electrónico</label>
                        <input type="email" name="correo" value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>"
                            placeholder="correo@empresa.com"
                            class="w-full bg-slate-800 border border-slate-700 text-slate-100 placeholder-slate-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition" />
                    </div>

                    <!-- Documento -->
                    <div>
                        <label class="block text-slate-300 text-sm font-medium mb-2">Documento de identidad</label>
                        <input type="text" name="documento" value="<?= htmlspecialchars($_POST['documento'] ?? '') ?>"
                            placeholder="Ej: 1234567890"
                            class="w-full bg-slate-800 border border-slate-700 text-slate-100 placeholder-slate-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition" />
                    </div>

                    <!-- Contraseña -->
                    <div>
                        <label class="block text-slate-300 text-sm font-medium mb-2">Contraseña</label>
                        <input type="password" name="contrasena"
                            placeholder="Mínimo 6 caracteres"
                            class="w-full bg-slate-800 border border-slate-700 text-slate-100 placeholder-slate-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition" />
                    </div>

                    <!-- Confirmar contraseña -->
                    <div>
                        <label class="block text-slate-300 text-sm font-medium mb-2">Confirmar contraseña</label>
                        <input type="password" name="confirmar"
                            placeholder="Repite la contraseña"
                            class="w-full bg-slate-800 border border-slate-700 text-slate-100 placeholder-slate-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition" />
                    </div>

                    <!-- Rol -->
                    <div class="sm:col-span-2">
                        <label class="block text-slate-300 text-sm font-medium mb-2">Rol</label>
                        <select name="rol"
                            class="w-full bg-slate-800 border border-slate-700 text-slate-100 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition appearance-none cursor-pointer">
                            <option value="" class="text-slate-500">Selecciona un rol...</option>
                            <option value="usuario"        <?= (($_POST['rol'] ?? '') === 'usuario')        ? 'selected' : '' ?>>Usuario</option>
                            <option value="administrador"  <?= (($_POST['rol'] ?? '') === 'administrador')  ? 'selected' : '' ?>>Administrador</option>
                        </select>
                    </div>

                </div>

                <div class="pt-2 flex gap-3">
                    <button type="submit"
                        class="flex-1 bg-indigo-600 hover:bg-indigo-500 text-white font-medium py-3 rounded-xl text-sm transition-all duration-150 shadow-lg shadow-indigo-900/40 active:scale-[.98]">
                        Registrar usuario
                    </button>
                    <button type="reset"
                        class="px-6 bg-slate-800 hover:bg-slate-700 text-slate-300 font-medium py-3 rounded-xl text-sm transition-all duration-150 border border-slate-700">
                        Limpiar
                    </button>
                </div>

            </form>
        </div>

    </div>
</body>
</html>
