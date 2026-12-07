<?php 
if (!defined('APP_INIT')) { http_response_code(403); exit(); }
$usuario = $_SESSION['usuario']; 
if (!isset($estadisticas)) $estadisticas = ['total' => 0, 'pendientes' => 0, 'en_proceso' => 0, 'terminados' => 0];
if (!isset($requerimientos)) $requerimientos = [];
$rol = strtolower($usuario['rol']);
$esAdmin = ($rol === 'admin');
$labelRol = $esAdmin ? 'Admin' : 'Developer';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Desarrollo | PosPerú</title>
    <link rel="icon" type="image/jpeg" href="view/img/logo.jpg">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="view/css/developer.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="flex min-h-dvh lg:h-dvh lg:overflow-hidden text-slate-800 antialiased">

    <!-- SIDEBAR -->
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
                    <a href="index.php?action=dashboard" class="sidebar-item-active flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path></svg>
                        Panel Principal
                    </a>
                    <a href="index.php?action=proyectos" class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path></svg>
                        Proyectos
                    </a>
                    <a href="index.php?action=kanban" class="sidebar-item flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                        Tablero Kanban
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
                        <p class="text-[10px] text-slate-400 font-bold uppercase tracking-wider truncate"><?= htmlspecialchars($labelRol) ?> · Mi cuenta</p>
                    </div>
                </button>
                <a href="index.php?action=logout" class="text-slate-400 hover:text-rose-400 transition shrink-0 p-1" title="Cerrar sesión">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                </a>
            </div>
        </div>
    </aside>

    <!-- CONTENIDO PRINCIPAL -->
    <main class="flex-1 flex flex-col min-w-0 lg:h-full lg:overflow-hidden bg-slate-50 relative w-full">
        <!-- Top Navbar -->
        <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-3 sm:px-6 shrink-0 shadow-sm sticky top-0 z-20 lg:static gap-2 sm:gap-4">
            
            <!-- Botón Menú Hamburguesa (Solo Móvil) -->
            <button id="btnAbrirMenu" class="lg:hidden text-slate-500 hover:text-indigo-600 focus:outline-none p-1 shrink-0 -ml-1">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path></svg>
            </button>  
             <div class="flex-1 min-w-0 max-w-2xl">
                <div class="relative w-full">
                    <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" id="searchInput" placeholder="Buscar tickets o proyectos (Ctrl + K)..." class="w-full pl-9 pr-8 py-2 bg-slate-100 border-transparent focus:bg-white border focus:border-indigo-500 rounded-lg text-xs sm:text-sm outline-none transition">
                    <button type="button" id="btnLimpiarSearchInput" class="hidden absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1 rounded" title="Limpiar búsqueda" aria-label="Limpiar búsqueda">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                    </button>
                </div>
            </div>
            
            <div class="flex items-center gap-2 sm:gap-4 ml-1 sm:ml-4 shrink-0">
            <div class="hidden lg:flex items-center gap-3">
                <!-- Indicador: En Proceso -->
                <span id="badgeEnProceso" class="<?= empty($enProceso) ? 'hidden ' : '' ?>flex items-center gap-1.5 px-2.5 py-1 rounded bg-orange-50 text-orange-600 border border-orange-100 text-xs font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-orange-500"></span> <span id="badgeEnProcesoCount"><?= (int)$enProceso ?></span> En Proceso
                </span>

                <!-- Indicador: Críticos -->
                <span id="badgeCriticos" class="<?= empty($criticos) ? 'hidden ' : '' ?>flex items-center gap-1.5 px-2.5 py-1 rounded bg-rose-50 text-rose-600 border border-rose-100 text-xs font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span> <span id="badgeCriticosCount"><?= (int)$criticos ?></span> Críticos
                </span>
            </div>
            
            <div class="hidden lg:block h-6 w-px bg-slate-200 mx-1"></div>
            
            <!-- Campana de Notificaciones -->
    <div class="flex items-center gap-2 sm:gap-4">
    
    <!-- Contenedor Relativo para la Campana y el Menú Desplegable -->
    <div class="relative">
        <button id="btnNotificaciones" class="relative p-1.5 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-600 transition focus:outline-none" title="Ver Notificaciones" aria-label="Ver Notificaciones">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path></svg>
            
            <!-- El punto rojo SOLO aparece si hay notificaciones nuevas -->
            <?php if (!empty($notificaciones)): ?>
                <span class="absolute top-1 right-1 w-2 h-2 bg-rose-500 rounded-full border border-white animate-pulse"></span>
            <?php endif; ?>
        </button>

        <!-- Mini Ventana Desplegable -->
        <div id="menuNotificaciones" class="hidden fixed inset-x-3 top-16 sm:inset-auto sm:absolute sm:right-0 sm:top-full sm:mt-3 w-auto sm:w-80 bg-white rounded-xl shadow-[0_10px_40px_-10px_rgba(0,0,0,0.1)] border border-slate-200 overflow-hidden z-50 transform origin-top-right transition-all">
            <div class="px-4 py-3 bg-slate-50 border-b border-slate-100 flex justify-between items-center">
                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider">Notificaciones</span>
                <?php if (!empty($notificaciones)): ?>
                    <span class="bg-rose-100 text-rose-700 text-[9px] font-black px-2 py-0.5 rounded-full uppercase"><?= count($notificaciones) ?> Nuevas</span>
                <?php endif; ?>
            </div>
            
            <div class="max-h-72 overflow-y-auto custom-scrollbar">
                <?php if (empty($notificaciones)): ?>
                    <div class="px-4 py-8 text-center text-sm text-slate-500 font-medium">No hay notificaciones recientes.</div>
                <?php else: ?>
                    <?php foreach($notificaciones as $notif): 
                        // Verifica el rol en tiempo real para pintar el diseño
                        $esCliente = (strtolower($_SESSION['usuario']['rol']) === 'cliente');
                        $tituloNotif = $esCliente ? 'Ticket Resuelto' : 'Nuevo Ticket Registrado';
                        $colorIcono = $esCliente ? 'text-emerald-500 bg-emerald-50' : 'text-indigo-500 bg-indigo-50';
                        $fechaFormato = date('d M Y - h:i a', strtotime($notif['fecha_actualizacion'] ?? $notif['fecha_creacion']));
                    ?>
                        <a href="index.php?action=ver_ticket&id=<?= $notif['id_requerimiento'] ?>" class="flex items-start gap-3 px-4 py-3 hover:bg-slate-50 border-b border-slate-50 transition cursor-pointer group">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center shrink-0 <?= $colorIcono ?>">
                                <?php if ($esCliente): ?>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                <?php else: ?>
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-bold text-slate-800 mb-0.5 group-hover:text-indigo-600 transition"><?= $tituloNotif ?></p>
                                <p class="text-[11px] text-slate-500 truncate mb-1"><span class="font-semibold">TK-<?= $notif['id_requerimiento'] ?>:</span> <?= htmlspecialchars($notif['titulo']) ?></p>
                                <p class="text-[9px] font-bold text-slate-400"><?= $fechaFormato ?></p>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Botón Nuevo Ticket -->
    <a href="index.php?action=nuevo_ticket" class="px-2.5 sm:px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg shadow-sm transition flex items-center gap-1.5 sm:gap-2 whitespace-nowrap">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
        <span class="hidden sm:inline">Nuevo Ticket</span>
        <span class="sm:hidden">Nuevo</span>
    </a>
</div>
        </div>
        </header>

        <!-- Area Scrollable -->
        <div class="lg:flex-1 lg:overflow-y-auto p-4 pb-12 sm:p-6 custom-scrollbar">
            <!-- Header Título -->
            <div class="mb-5 sm:mb-6">
                <h1 class="text-xl sm:text-2xl font-black text-slate-800">Gestión de Requerimientos y Tareas</h1>
                <p class="text-sm text-slate-500 mt-1 max-w-2xl">Supervisa, asigna y da seguimiento a los tickets del equipo en tiempo real con trazabilidad integral y métricas de desempeño.</p>
                <?php if (strtolower($usuario['rol'] ?? '') === 'admin'): ?>
                <div class="flex flex-wrap items-center gap-2 mt-3">
                    <a href="index.php?action=exportar_excel" class="inline-flex items-center gap-2 px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Excel: Tickets General
                    </a>
                    <a href="index.php?action=ver_pdf_tickets" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-lg shadow-sm transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                        PDF: Tickets General
                    </a>
                    <a href="index.php?action=exportar_excel_proyectos" class="inline-flex items-center gap-2 px-3.5 py-2 bg-violet-600 hover:bg-violet-700 text-white text-xs font-bold rounded-lg shadow-sm transition" title="Ver qué proyecto requiere más ayuda">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        Excel: Carga por Proyectos
                    </a>
                    <a href="index.php?action=ver_pdf_proyectos" target="_blank" class="inline-flex items-center gap-2 px-3.5 py-2 bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold rounded-lg shadow-sm transition" title="Ver diagnóstico de proyectos en PDF">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                        PDF: Carga por Proyectos
                    </a>
                </div>
                <?php endif; ?>
            </div>

            <!-- Dashboard KPIs -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6">
                <!-- Total -->
                <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div class="flex justify-between items-start mb-4">
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Total Tickets</p>
                        <div class="w-8 h-8 rounded bg-indigo-50 text-indigo-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        </div>
                    </div>
                    <div class="flex items-end gap-2">
                        <h3 id="kpiTotal" class="text-3xl font-black text-slate-800 leading-none"><?= $estadisticas['total'] ?></h3>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-3 pt-3 border-t border-slate-100">Volumen consolidado</p>
                </div>

                <!-- Pendientes -->
                <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div class="flex justify-between items-start mb-4">
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Pendientes</p>
                        <div class="w-8 h-8 rounded bg-rose-50 text-rose-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <div class="flex items-end gap-2">
                        <h3 id="kpiPendientes" class="text-3xl font-black text-slate-800 leading-none"><?= $estadisticas['pendientes'] ?></h3>
                        <span class="text-[10px] font-bold text-rose-600 bg-rose-50 px-1.5 py-0.5 rounded border border-rose-100 mb-0.5">! Urgentes</span>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-3 pt-3 border-t border-slate-100">Cola por asignar/atender</p>
                </div>

                <!-- En Proceso -->
                <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div class="flex justify-between items-start mb-4">
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">En Proceso</p>
                        <div class="w-8 h-8 rounded bg-amber-50 text-amber-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <div class="flex items-end gap-2">
                        <h3 id="kpiEnProceso" class="text-3xl font-black text-slate-800 leading-none"><?= $estadisticas['en_proceso'] ?></h3>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-3 pt-3 border-t border-slate-100">En desarrollo activo</p>
                </div>

                <!-- Terminados -->
                <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm flex flex-col justify-between">
                    <div class="flex justify-between items-start mb-4">
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-wider">Terminado</p>
                        <div class="w-8 h-8 rounded bg-emerald-50 text-emerald-600 flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                    </div>
                    <div class="flex items-end gap-2">
                        <h3 id="kpiTerminados" class="text-3xl font-black text-slate-800 leading-none"><?= $estadisticas['terminados'] ?></h3>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-3 pt-3 border-t border-slate-100">Resueltos exitosamente</p>
                </div>
            </div>

            <!-- KPI de Proyectos (Exclusivo Admin) -->
            <?php if (strtolower($usuario['rol'] ?? '') === 'admin'): ?>
            <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm mb-6">
                <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded bg-violet-50 text-violet-600 flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"></path></svg>
                            </div>
                            <div>
                                <h2 class="text-xs font-bold text-slate-700 uppercase tracking-wider">Tickets por Proyecto</h2>
                                <p class="text-[11px] text-slate-400">Total de proyectos activos: <span class="font-bold text-slate-600"><?= count($proyectosKpi ?? []) ?></span></p>
                            </div>
                        </div>
                        <a href="index.php?action=proyectos" class="text-xs font-bold text-indigo-600 hover:text-indigo-700 hover:underline flex items-center gap-1">
                            Ver todos los proyectos &rarr;
                        </a>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="index.php?action=exportar_excel_proyectos" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-bold transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                            Exportar Excel por Proyectos
                        </a>
                        <a href="index.php?action=ver_pdf_proyectos" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-lg text-xs font-bold transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                            Ver PDF por Proyectos
                        </a>
                    </div>
                </div>

                <?php if (empty($proyectosKpi)): ?>
                    <p class="text-xs text-slate-400 italic py-2">No hay proyectos registrados todavía.</p>
                <?php else: ?>
                    <div id="kpiProyectosGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <?php foreach ($proyectosKpi as $proy): ?>
                        <div class="p-3.5 rounded-lg bg-slate-50/80 border border-slate-200/80 hover:border-indigo-200 hover:bg-indigo-50/20 transition flex flex-col justify-between" data-proyecto-card data-proyecto-nombre="<?= htmlspecialchars(mb_strtolower($proy['nombre_proyecto'])) ?>">
                            <div class="flex items-start justify-between gap-2 mb-2">
                                <p class="text-xs font-bold text-slate-700 line-clamp-1" title="<?= htmlspecialchars($proy['nombre_proyecto']) ?>">
                                    <?= htmlspecialchars($proy['nombre_proyecto']) ?>
                                </p>
                                <span class="px-2 py-0.5 text-[11px] font-black rounded-full bg-indigo-100 text-indigo-700 shrink-0">
                                    <?= (int)$proy['total_tickets'] ?> <?= (int)$proy['total_tickets'] === 1 ? 'ticket' : 'tickets' ?>
                                </span>
                            </div>
                            <div class="flex items-center gap-3 text-[10px] font-semibold text-slate-500 pt-2 border-t border-slate-200/60">
                                <span class="flex items-center gap-1" title="Pendientes">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> <?= (int)$proy['pendientes'] ?> pend.
                                </span>
                                <span class="flex items-center gap-1" title="En proceso">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> <?= (int)$proy['en_proceso'] ?> proc.
                                </span>
                                <span class="flex items-center gap-1" title="Terminados">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> <?= (int)$proy['terminados'] ?> term.
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <div><div>
                </div>
            </div>

            <!-- Tabla DataGrid -->
            <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden flex flex-col">
                <!-- Filtros Tabla -->
                <div class="p-3.5 sm:p-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
                    <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
                        <div class="relative w-full sm:w-52">
                            <svg class="w-3.5 h-3.5 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                            <input type="text" id="filterTable" placeholder="Buscar por ID, título..." class="w-full pl-8 pr-3 py-1.5 bg-white border border-slate-300 rounded-md text-xs focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 outline-none shadow-sm">
                        </div>
                        <select id="filterEstado" class="w-full sm:w-auto py-1.5 px-3 bg-white border border-slate-300 rounded-md text-xs text-slate-600 shadow-sm outline-none focus:border-indigo-500 cursor-pointer">
                            <option value="">Estado: Todos</option>
                            <option value="pendiente">Pendiente</option>
                            <option value="en proceso">En Proceso</option>
                            <option value="terminado">Terminado</option>
                        </select>
                    </div>
                    <div class="text-xs text-slate-500 font-medium">
                        Mostrando <span id="rowCount"><?= count($requerimientos) ?></span> requerimientos
                    </div>
                </div>

                <!-- Tabla -->
                <div class="overflow-x-auto w-full custom-scrollbar">
                    <table class="w-full text-left border-collapse min-w-[800px]" id="ticketsTable">
                        <thead class="bg-white text-[10px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-200">
                            <tr>
                                <th class="p-4 pl-6 whitespace-nowrap">ID</th>
                                <th class="p-4">TÍTULO DEL REQUERIMIENTO</th>
                                <th class="p-4">SOLICITANTE</th>
                                <th class="p-4">RESPONSABLE</th>
                                <th class="p-4">ESTADO</th>
                                <th class="p-4 text-center">ACCIONES</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php if(empty($requerimientos)): ?>
                                <tr id="filaVaciaTabla"><td colspan="6" class="p-8 text-center text-slate-500">No hay tickets registrados en el sistema.</td></tr>
                            <?php else: ?>
                                <?php foreach($requerimientos as $req): 
                                    $estado = strtolower($req['estado']);
                                    $bgEstado = $estado === 'pendiente' ? 'bg-rose-50 text-rose-700 border-rose-100' : 
                                                ($estado === 'en proceso' ? 'bg-amber-50 text-amber-700 border-amber-100' : 
                                                'bg-emerald-50 text-emerald-700 border-emerald-100');
                                    $dotEstado = $estado === 'pendiente' ? 'bg-rose-500' : 
                                                 ($estado === 'en proceso' ? 'bg-amber-500' : 'bg-emerald-500');
                                ?>
                                <tr class="hover:bg-slate-50 transition group" data-ticket-id="<?= (int)$req['id_requerimiento'] ?>" data-estado="<?= htmlspecialchars($estado) ?>" data-proyecto="<?= htmlspecialchars(mb_strtolower($req['proyecto'] ?? '')) ?>">
                                    <td class="p-4 pl-6 align-middle">
                                        <span class="font-mono text-xs font-bold text-indigo-600">#TK-<?= htmlspecialchars($req['id_requerimiento']) ?></span>
                                    </td>
                                    <td class="p-4 align-middle max-w-sm">
                                        <p class="font-bold text-slate-800 text-sm group-hover:text-indigo-600 transition-colors"><?= htmlspecialchars($req['titulo']) ?></p>
                                        <p class="text-[11px] text-slate-500 truncate mt-0.5" title="<?= htmlspecialchars($req['descripcion_tecnica']) ?>">
                                            <?= htmlspecialchars($req['descripcion_tecnica']) ?>
                                        </p>
                                        <?php if (!empty($req['fecha_entrega'])):
                                            $hoy = date('Y-m-d');
                                            $vencido = ($estado !== 'terminado' && $req['fecha_entrega'] < $hoy);
                                            $venceHoy = ($estado !== 'terminado' && $req['fecha_entrega'] === $hoy);
                                            $clsFecha = $vencido
                                                ? 'text-rose-600 bg-rose-50 border-rose-200'
                                                : ($venceHoy ? 'text-amber-700 bg-amber-50 border-amber-200' : 'text-indigo-600 bg-indigo-50 border-indigo-100');
                                        ?>
                                            <span class="inline-flex items-center gap-1 mt-1 px-1.5 py-0.5 rounded border text-[10px] font-semibold <?= $clsFecha ?>">
                                                Entrega: <?= date('d/m/Y', strtotime($req['fecha_entrega'])) ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 align-middle">
                                        <p class="font-semibold text-slate-700 text-xs"><?= htmlspecialchars($req['solicitante']) ?></p>
                                        <p class="text-[10px] text-slate-400 capitalize"><?= htmlspecialchars($req['rol_solicitante']) ?></p>
                                    </td>
                                    <td class="p-4 align-middle">
                                        <?php if($req['responsable']): ?>
                                            <div class="flex items-center gap-2">
                                                <div class="w-6 h-6 rounded-full bg-cyan-50 text-cyan-700 flex items-center justify-center text-[9px] font-bold uppercase border border-cyan-100">
                                                    <?= substr($req['responsable'], 0, 2) ?>
                                                </div>
                                                <div>
                                                    <p class="font-semibold text-slate-700 text-xs"><?= htmlspecialchars($req['responsable']) ?></p>
                                                    <p class="text-[10px] text-slate-400">DevOps / Dev</p>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-xs text-slate-400 italic">Sin asignar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 align-middle">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full <?= $bgEstado ?> border text-[11px] font-semibold">
                                            <span class="w-1.5 h-1.5 rounded-full <?= $dotEstado ?>"></span> <?= ucfirst($estado) ?>
                                        </span>
                                    </td>
                                    <td class="p-4 align-middle text-center">
                                        <div class="flex justify-center gap-2">
                                            <a href="index.php?action=ver_ticket&id=<?= $req['id_requerimiento'] ?>" 
                                                class="p-1.5 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded transition inline-flex items-center justify-center" 
                                                title="Ver Detalles">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                    </svg>
                                            </a>
                                             <a href="index.php?action=eliminar_ticket&id=<?= $req['id_requerimiento'] ?>" 
                                                onclick="confirmarEliminacion(event, this.href, '<?= $req['id_requerimiento'] ?>')"
                                                class="text-slate-400 hover:text-rose-600 transition p-1 cursor-pointer" 
                                                title="Eliminar definitivamente">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                                </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <tr id="sinResultadosTabla" class="hidden">
                                <td colspan="6" class="p-8 text-center text-slate-400 text-sm">No se encontraron tickets que coincidan con tu búsqueda.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
    <?php include __DIR__ . '/partials/modal_mi_cuenta.php'; ?>
    <!-- SCRIPT -->
    <script src="view/javascript/developer.js?v=<?= filemtime(__DIR__ . '/javascript/developer.js') ?>"></script>
</body>
</html>
