<?php 
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (!defined('APP_INIT')) { http_response_code(403); exit(); }
$usuario = $_SESSION['usuario'];

// Lógica Dinámica: Detectar rol para la barra lateral
$rol = strtolower($usuario['rol']);
$esAdmin = ($rol === 'admin');
$esTecnico = ($rol === 'admin' || $rol === 'developer');

$bgLogo = $esAdmin ? 'bg-rose-500' : 'bg-indigo-500';
$textLogo = $esAdmin ? 'text-rose-400' : 'text-indigo-400';
$badgeTexto = $esAdmin ? 'ADMIN' : 'PRO';
$tituloMenu = $esAdmin ? 'Gestión Global' : 'Operaciones';
$bgAvatar = $esAdmin ? 'bg-rose-900/50 text-rose-300 border-rose-500/30' : 'bg-indigo-900/50 text-indigo-300 border-indigo-500/30';
$textRol = $esAdmin ? 'text-rose-400' : 'text-slate-400';
$labelRol = $esAdmin ? 'Admin' : $usuario['correo'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nuevo Ticket | PosPerú PRO</title>
    <link rel="icon" type="image/jpeg" href="view/img/logo.jpg">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="view/css/developer.css">
</head>
<body class="flex min-h-dvh lg:h-dvh lg:overflow-hidden text-slate-800 antialiased bg-slate-50">

    <!-- SIDEBAR DINÁMICO  -->
    <aside id="sidebar" class="sidebar-bg w-64 flex-shrink-0 flex flex-col h-full text-slate-300 transition-transform duration-300 fixed inset-y-0 left-0 z-50 transform -translate-x-full lg:static lg:translate-x-0"> 
        <!-- Modificado: Se agregó justify-between para separar el logo del botón -->
        <div class="h-16 flex items-center px-6 border-b border-slate-700/50 justify-between">
            <div class="flex items-center gap-3 w-full">
                <!-- Modificado: Se agregó shrink-0 -->
                <img src="view/img/logo.jpg" alt="PosPerú" class="w-8 h-8 rounded-lg object-cover shrink-0">
                <span class="text-lg font-bold text-white tracking-wide truncate">PosPerú <span class="text-indigo-400 font-black text-sm">PRO</span></span>
            </div>
            
            <!-- NUEVO: Botón Cerrar (Solo visible en móviles) -->
            <button id="btnCerrarMenu" class="lg:hidden text-slate-400 hover:text-white p-1">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto py-4 px-3 space-y-6">
            <div>
                <p class="px-3 text-xs font-semibold text-slate-500 uppercase tracking-wider mb-2">Operaciones</p>
                <nav class="space-y-1">
                    <a href="index.php?action=dashboard" class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                        Panel Principal
                    </a>
                    <a href="index.php?action=proyectos" class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path></svg>
                        Proyectos
                    </a>
                    <a href="index.php?action=kanban" class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                        Kanban
                    </a>
                    <a href="index.php?action=mis_asignaciones" class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        Mis asignaciones
                    </a>
                </nav>
            </div>
        </div>

        <div class="p-4 border-t border-slate-700/50">
            <div class="flex items-center gap-2 bg-slate-800/50 p-2 rounded-lg border border-slate-700">
                <button type="button" data-open-cuenta class="flex items-center gap-3 flex-1 min-w-0 text-left rounded-md p-0.5 hover:bg-slate-700/50 transition" title="Mi Cuenta">
                    <div class="w-9 h-9 rounded bg-indigo-900/50 text-indigo-300 flex items-center justify-center font-bold text-sm border border-indigo-500/30 uppercase shrink-0">
                        <?= substr(htmlspecialchars($usuario['nombre']), 0, 2) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold text-white truncate"><?= htmlspecialchars(explode(' ', $usuario['nombre'])[0]) ?></p>
                        <p data-cuenta-correo class="text-[10px] text-slate-400 truncate"><?= htmlspecialchars($usuario['correo']) ?></p>
                    </div>
                </button>
                <a href="index.php?action=logout" class="text-slate-400 hover:text-rose-400 transition shrink-0 p-1" title="Cerrar sesión">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                </a>
            </div>
        </div>
    </aside>

    <!-- CONTENIDO PRINCIPAL (Formulario) -->
    <main class="flex-1 flex flex-col min-w-0 lg:h-full lg:overflow-hidden bg-slate-50 relative w-full">
        <!-- Top Navbar -->
        <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-3 sm:px-6 shrink-0 shadow-sm sticky top-0 z-20 lg:static gap-2 sm:gap-4">
            
            <!-- Botón Menú Hamburguesa (Solo Móvil) -->
            <button id="btnAbrirMenu" class="lg:hidden text-slate-500 hover:text-indigo-600 focus:outline-none p-1 shrink-0 -ml-1">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
            </button>
            <h1 class="text-base sm:text-lg font-black text-slate-800 tracking-tight truncate flex-1 min-w-0">Registrar Nuevo Ticket</h1>
            
            <a href="index.php?action=dashboard" class="text-xs sm:text-sm font-semibold text-slate-500 hover:text-indigo-600 transition flex items-center gap-1 shrink-0 whitespace-nowrap">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                <span class="hidden sm:inline">Volver al Panel</span>
                <span class="sm:hidden">Volver</span>
            </a>
        </header>

        <!-- Área del Formulario Scrollable -->
        <div class="lg:flex-1 overflow-x-hidden lg:overflow-y-auto p-3.5 pb-12 sm:p-6 flex justify-center custom-scrollbar">
            
            <div class="w-full max-w-2xl bg-white rounded-xl border border-slate-200 shadow-sm p-4 sm:p-8 mt-2 sm:mt-4 h-fit mb-6 sm:mb-10">
                <form action="index.php?action=guardar_ticket" method="POST" enctype="multipart/form-data" class="space-y-6">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        
                        <!-- Bloque de Proyecto (Solo para Admin y Developer) -->
                        <?php if ($esTecnico): ?>
                        <div class="md:col-span-2 mb-2">
                            <label class="block text-sm font-bold text-slate-700 mb-2">
                                Proyecto Asociado <span class="text-slate-400 font-normal text-xs normal-case">(Opcional)</span>
                            </label>
                            <div class="relative">
                                <select name="id_proyecto" class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm text-slate-700 focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 appearance-none transition">
                                    <option value="">-- Sin proyecto asignado (Ticket independiente) --</option>
                                    <?php foreach($proyectos ?? [] as $p): ?>
                                        <option value="<?= $p['id_proyecto'] ?? $p['id'] ?>">
                                            <?= htmlspecialchars($p['nombre_proyecto'] ?? $p['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <svg class="w-4 h-4 text-slate-400 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-bold text-slate-700 mb-2">Título del Requerimiento *</label>
                            <input type="text" name="titulo" required placeholder="Ej: Error al emitir boleta electrónica" 
                                   class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-bold text-slate-700 mb-2">Descripción Técnica *</label>
                            <textarea name="descripcion_tecnica" required rows="4" placeholder="Detalla el problema o requerimiento..." 
                                      class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition"></textarea>
                        </div>

                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Prioridad</label>
                            <select name="prioridad" class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition font-medium">
                                <option value="baja">Baja (Mantenimiento / UI)</option>
                                <option value="media" selected>Media (Funcionalidad no crítica)</option>
                                <option value="alta">Alta (Falla en módulo principal)</option>
                                <option value="critica">Crítica (Caída del sistema / Facturación)</option>
                            </select>
                        </div>

                        <!-- Selector de Desarrollador -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">Asignar a Desarrollador</label>
                            <select name="id_responsable" class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition font-medium">
                                <option value="">-- Dejar en bandeja Pendiente --</option>
                                <?php foreach ($tecnicos ?? [] as $tec): ?>
                                    <option value="<?= $tec['id_usuario'] ?>"><?= htmlspecialchars($tec['nombre']) ?> (<?= strtoupper($tec['rol']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="md:col-span-2">
                            <label class="block text-sm font-bold text-slate-700 mb-2">
                                Fecha de Entrega <span class="text-slate-400 font-normal text-xs">(Opcional)</span>
                            </label>
                            <input type="date" name="fecha_entrega"
                                   class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition font-medium text-slate-700">
                        </div>
                    </div>

                    <div class="border-t border-slate-200 pt-4">
                        <label class="block text-sm font-bold text-slate-700 mb-2">Subtareas Técnicas</label>
                        <div id="contenedor-subtareas" class="space-y-2 mb-2">
                            <div class="subtarea-row flex flex-col sm:flex-row gap-2">
                                <input type="text" name="subtareas[]" placeholder="Ej: Actualizar endpoint de facturación..." class="flex-1 px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm outline-none focus:border-indigo-500">
                                <select name="subtareas_responsable[]" class="sm:w-56 px-3 py-2 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-600 outline-none focus:border-indigo-500">
                                    <option value="">-- Responsable (opcional) --</option>
                                    <?php foreach ($tecnicos as $tec): ?>
                                        <option value="<?= (int)$tec['id_usuario'] ?>"><?= htmlspecialchars($tec['nombre']) ?> (<?= ucfirst($tec['rol']) ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <button type="button" onclick="agregarSubtarea()" class="text-xs font-bold text-indigo-600 hover:underline">+ Agregar otra subtarea</button>
                    </div>

                    <div class="border-t border-slate-200 pt-4">
                        <label class="block text-sm font-bold text-slate-700 mb-2">Evidencias (Imágenes)</label>
                        <p class="text-[10px] text-slate-500 mb-2">Puedes subir hasta un máximo de 3 imágenes (JPG, PNG, WEBP).</p>
                        <input type="file" name="evidencias[]" id="inputArchivos" multiple accept="image/jpeg, image/png, image/webp" onchange="validarLimite(this)"
                               class="w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition cursor-pointer">
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex justify-end gap-3">
                        <a href="index.php?action=dashboard" class="px-5 py-2.5 text-sm font-bold text-slate-600 hover:bg-slate-100 rounded-lg transition">Cancelar</a>
                        <button type="submit" class="px-5 py-2.5 text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition">Guardar Ticket</button>
                    </div>
                </form>

                <script>
                    function agregarSubtarea() {
                        const contenedor = document.getElementById('contenedor-subtareas');
                        const baseRow = contenedor.querySelector('.subtarea-row');
                        if (baseRow) {
                            const nuevaFila = baseRow.cloneNode(true);
                            const inp = nuevaFila.querySelector('input[name="subtareas[]"]');
                            const sel = nuevaFila.querySelector('select[name="subtareas_responsable[]"]');
                            if (inp) { inp.value = ''; inp.placeholder = 'Nueva subtarea...'; }
                            if (sel) { sel.value = ''; }
                            contenedor.appendChild(nuevaFila);
                            return;
                        }
                        const input = document.createElement('input');
                        input.type = 'text';
                        input.name = 'subtareas[]';
                        input.placeholder = 'Nueva subtarea...';
                        input.className = 'w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg text-sm outline-none focus:border-indigo-500 mt-2';
                        contenedor.appendChild(input);
                    }

                    function alertaImagenNuevoTicket(titulo, texto, icono) {
                        if (typeof Swal === 'undefined') {
                            alert(texto);
                            return;
                        }
                        Swal.fire({
                            title: titulo,
                            text: texto,
                            icon: icono || 'warning',
                            width: '24rem',
                            confirmButtonText: 'Entendido',
                            buttonsStyling: false,
                            heightAuto: false,
                            customClass: {
                                popup: 'rounded-2xl shadow-2xl border border-slate-100 bg-white p-4',
                                title: 'text-lg font-black text-slate-800 mt-2',
                                htmlContainer: 'text-sm text-slate-500 mt-2',
                                actions: 'mt-5 w-full flex justify-center',
                                confirmButton: 'bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-bold px-5 py-2.5 transition-colors shadow-sm'
                            }
                        });
                    }

                    function validarLimite(input) {
                        const files = Array.from(input.files || []);
                        if (files.length > 3) {
                            alertaImagenNuevoTicket('Límite de imágenes', 'Solo puedes subir un máximo de 3 imágenes por requerimiento.', 'warning');
                            input.value = ""; // Limpia la selección
                            return;
                        }
                        const mimesPermitidos = ['image/jpeg', 'image/png', 'image/webp'];
                        const extPermitidas = /\.(jpe?g|png|webp)$/i;
                        const maxBytes = 5 * 1024 * 1024;
                        for (const file of files) {
                            const mimeOk = file.type ? mimesPermitidos.includes(file.type.toLowerCase()) : true;
                            const extOk = extPermitidas.test(file.name || '');
                            if (!mimeOk || !extOk) {
                                alertaImagenNuevoTicket('Formato no permitido', 'El archivo "' + file.name + '" no es válido. Solo se aceptan imágenes PNG, JPG o WebP.', 'error');
                                input.value = "";
                                return;
                            }
                            if (file.size > maxBytes) {
                                alertaImagenNuevoTicket('Imagen demasiado pesada', 'La imagen "' + file.name + '" supera el límite de 5 MB.', 'warning');
                                input.value = "";
                                return;
                            }
                        }
                    }
                </script>
            </div>
            
        </div>
    </main>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            /*overlay */
                const sidebar = document.getElementById('sidebar');
                    const overlay = document.getElementById('sidebarOverlay');
                    const btnAbrir = document.getElementById('btnAbrirMenu');
                    const btnCerrar = document.getElementById('btnCerrarMenu');

                    function toggleMenu() {
                        if(!sidebar) return;
                        sidebar.classList.toggle('-translate-x-full');
                        if (overlay.classList.contains('hidden')) {
                            overlay.classList.remove('hidden', 'pointer-events-none');
                            setTimeout(() => overlay.classList.remove('opacity-0'), 10);
                        } else {
                            overlay.classList.add('opacity-0', 'pointer-events-none');
                            setTimeout(() => overlay.classList.add('hidden'), 300);
                        }
                    }

                    if (btnAbrir) btnAbrir.addEventListener('click', toggleMenu);
                    if (btnCerrar) btnCerrar.addEventListener('click', toggleMenu);
                    if (overlay) overlay.addEventListener('click', toggleMenu)});
    </script>
    <?php include __DIR__ . '/partials/modal_mi_cuenta.php'; ?>
</body>
</html>