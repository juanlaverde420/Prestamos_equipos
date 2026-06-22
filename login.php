<?php
require_once 'config.php';

// Si ya está logueado, redirigir
if (estaLogueado()) {
    header("Location: " . (esAdmin() ? "admin_solicitudes.php" : "usuario.php"));
    exit();
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    if (empty($correo) || empty($contrasena)) {
        $error = "Por favor completa todos los campos.";
    } else {
        $db = getDB();
        $hash = md5($contrasena);
        $stmt = $db->prepare("SELECT id, nombre, rol FROM usuarios WHERE correo = ? AND contrasena = ?");
        $stmt->execute([$correo, $hash]);
        if ($row = $stmt->fetch()) {        
            $_SESSION['usuario_id'] = $row['id'];
            $_SESSION['nombre'] = $row['nombre'];
            $_SESSION['rol'] = $row['rol'];

            header("Location: " . ($row['rol'] === 'administrador' ? "admin_solicitudes.php" : "usuario.php"));
            exit();
        } else {
            $error = "Correo o contraseña incorrectos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión — Gestión de Equipos</title>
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
        .card-glow {
            box-shadow: 0 0 0 1px rgba(99,102,241,.2), 0 20px 60px rgba(0,0,0,.5);
        }
        input:-webkit-autofill {
            -webkit-box-shadow: 0 0 0 100px #1e293b inset !important;
            -webkit-text-fill-color: #e2e8f0 !important;
        }
    </style>
</head>
<body class="bg-grid min-h-screen flex items-center justify-center px-4">

    <div class="w-full max-w-sm">

        <!-- Logo / Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-indigo-600 mb-4 shadow-lg shadow-indigo-900/50">
                <svg class="w-7 h-7 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17.25v1.007a3 3 0 01-.879 2.122L7.5 21h9l-.621-.621A3 3 0 0115 18.257V17.25m6-12V15a2.25 2.25 0 01-2.25 2.25H5.25A2.25 2.25 0 013 15V5.25m18 0A2.25 2.25 0 0018.75 3H5.25A2.25 2.25 0 003 5.25m18 0H3" />
                </svg>
            </div>
            <h1 class="text-white text-2xl font-semibold tracking-tight">Gestión de Equipos</h1>
            <p class="text-slate-400 text-sm mt-1 mono">Sistema de préstamos</p>
        </div>

        <!-- Card -->
        <div class="bg-slate-900 rounded-2xl p-8 card-glow">

            <?php if ($error): ?>
            <div class="mb-5 flex items-start gap-3 bg-red-950/60 border border-red-800/50 rounded-xl px-4 py-3">
                <svg class="w-4 h-4 text-red-400 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
                </svg>
                <p class="text-red-300 text-sm"><?= htmlspecialchars($error) ?></p>
            </div>
            <?php endif; ?>

            <form method="POST" action="" class="space-y-5">

                <div>
                    <label class="block text-slate-300 text-sm font-medium mb-2">Correo electrónico</label>
                    <input
                        type="email"
                        name="correo"
                        value="<?= htmlspecialchars($_POST['correo'] ?? '') ?>"
                        placeholder="correo@empresa.com"
                        class="w-full bg-slate-800 border border-slate-700 text-slate-100 placeholder-slate-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition"
                    />
                </div>

                <div>
                    <label class="block text-slate-300 text-sm font-medium mb-2">Contraseña</label>
                    <input
                        type="password"
                        name="contrasena"
                        placeholder="••••••••"
                        class="w-full bg-slate-800 border border-slate-700 text-slate-100 placeholder-slate-500 rounded-xl px-4 py-3 text-sm focus:outline-none focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition"
                    />
                </div>

                <button
                    type="submit"
                    class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-medium py-3 rounded-xl text-sm transition-all duration-150 shadow-lg shadow-indigo-900/40 hover:shadow-indigo-800/50 active:scale-[.98]"
                >
                    Ingresar
                </button>

            </form>
        </div>

        <p class="text-center text-slate-600 text-xs mono mt-6">v1.0 · Solo personal autorizado</p>
    </div>

</body>
</html>
