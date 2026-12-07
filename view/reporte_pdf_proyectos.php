<?php
if (!defined('APP_INIT')) { http_response_code(403); exit(); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Carga por Proyectos (PDF) | PosPerú</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #e2e8f0;
            color: #1e293b;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 20;
            background: #0f172a;
            color: #fff;
            padding: 10px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.25);
        }
        .toolbar-title { font-size: 13px; font-weight: 700; letter-spacing: .02em; }
        .toolbar-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .btn-pdf { background: #dc2626; color: #fff; }
        .btn-pdf:hover { background: #b91c1c; }
        .btn-excel { background: #059669; color: #fff; }
        .btn-excel:hover { background: #047857; }
        .btn-close { background: #334155; color: #e2e8f0; }
        .btn-close:hover { background: #475569; }

        .sheet {
            max-width: 1120px;
            margin: 20px auto;
            background: #fff;
            padding: 28px 32px;
            border-radius: 8px;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.12);
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #4c1d95;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .brand { font-size: 11px; font-weight: 800; color: #6d28d9; text-transform: uppercase; letter-spacing: .08em; }
        h1 { margin: 4px 0 2px; font-size: 20px; color: #0f172a; }
        h2 { margin: 22px 0 10px; font-size: 14px; color: #1e293b; border-left: 4px solid #4c1d95; padding-left: 8px; }
        .subtitle { font-size: 12px; color: #64748b; margin: 0; }
        .meta { text-align: right; font-size: 11px; color: #475569; line-height: 1.5; }

        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        thead th {
            background: #4c1d95;
            color: #fff;
            text-align: left;
            padding: 8px 9px;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        table.detalle thead th { background: #1e293b; }
        tbody td {
            padding: 7px 9px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        tbody tr:nth-child(even) { background: #f8fafc; }
        tr { break-inside: avoid; }
        .num { text-align: center; font-weight: 700; }
        .mono { font-family: ui-monospace, Consolas, monospace; font-weight: 700; color: #4c1d95; }

        .diag {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 9.5px;
            font-weight: 800;
            white-space: nowrap;
        }
        .diag-ok { background: #d1fae5; color: #065f46; }
        .diag-urgente { background: #fee2e2; color: #991b1b; }
        .diag-medio { background: #fef3c7; color: #92400e; }
        .diag-controlado { background: #e0e7ff; color: #3730a3; }

        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .st-pendiente { background: #fee2e2; color: #991b1b; }
        .st-proceso { background: #fef3c7; color: #92400e; }
        .st-terminado { background: #d1fae5; color: #065f46; }
        .pr-critica { background: #ffe4e6; color: #9f1239; }
        .pr-alta { background: #ffedd5; color: #9a3412; }
        .pr-media { background: #e0e7ff; color: #3730a3; }
        .pr-baja { background: #f1f5f9; color: #475569; }

        .page-break { page-break-before: always; break-before: page; }

        .footer {
            margin-top: 16px;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
            font-size: 10px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
        }

        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .sheet { margin: 0; padding: 0; box-shadow: none; max-width: none; border-radius: 0; }
        }
    </style>
</head>
<body>
    <div class="toolbar no-print">
        <span class="toolbar-title">Vista PDF · Diagnóstico y Carga por Proyectos</span>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-pdf" onclick="window.print()">Imprimir / Guardar PDF</button>
            <a href="index.php?action=exportar_excel_proyectos" class="btn btn-excel">Descargar Excel</a>
            <button type="button" class="btn btn-close" onclick="window.close(); history.back();">Volver</button>
        </div>
    </div>

    <main class="sheet">
        <div class="header">
            <div>
                <div class="brand">PosPerú · Gestión de Requerimientos</div>
                <h1>Diagnóstico y Carga por Proyectos</h1>
                <p class="subtitle">Resumen de carga operativa, nivel de urgencia y detalle de tickets agrupados por proyecto.</p>
            </div>
            <div class="meta">
                <div><strong>Generado:</strong> <?= htmlspecialchars($fechaReporte) ?></div>
                <div><strong>Por:</strong> <?= htmlspecialchars($generadoPor) ?></div>
                <div><strong>Proyectos:</strong> <?= count($proyectos) ?></div>
            </div>
        </div>

        <h2>1. Resumen y Diagnóstico por Proyecto</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Proyecto</th>
                    <th>Técnicos en Proyecto</th>
                    <th class="num">Total</th>
                    <th class="num">Pend.</th>
                    <th class="num">Proc.</th>
                    <th class="num">Term.</th>
                    <th class="num">Urgentes</th>
                    <th class="num">% Avance</th>
                    <th>Diagnóstico</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($proyectos) && ($sinProy['total'] ?? 0) === 0): ?>
                    <tr><td colspan="10" style="text-align:center; padding:20px; color:#64748b;">No hay proyectos registrados.</td></tr>
                <?php else: ?>
                    <?php foreach ($proyectos as $p):
                        $clsDiag = 'diag-' . ($p['nivel'] ?? 'controlado');
                    ?>
                    <tr>
                        <td class="mono">#PR-<?= (int)$p['id_proyecto'] ?></td>
                        <td><strong><?= htmlspecialchars($p['nombre_proyecto']) ?></strong></td>
                        <td><?= htmlspecialchars($p['miembros_txt']) ?></td>
                        <td class="num"><?= (int)$p['total'] ?></td>
                        <td class="num"><?= (int)$p['pendientes'] ?></td>
                        <td class="num"><?= (int)$p['en_proceso'] ?></td>
                        <td class="num"><?= (int)$p['terminados'] ?></td>
                        <td class="num"><?= (int)$p['urgentes'] ?></td>
                        <td class="num"><?= htmlspecialchars($p['avance']) ?></td>
                        <td><span class="diag <?= $clsDiag ?>"><?= htmlspecialchars($p['diagnostico']) ?></span></td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if (($sinProy['total'] ?? 0) > 0):
                        $avanceSin = round(($sinProy['terminado'] / $sinProy['total']) * 100, 1) . '%';
                        $diagSin = ($sinProy['pendiente'] + $sinProy['en proceso'] > 0) ? 'ASIGNAR A UN PROYECTO' : 'COMPLETADOS';
                    ?>
                    <tr style="font-style: italic; background: #f8fafc;">
                        <td class="mono">S/P</td>
                        <td>Tickets Sin Proyecto Asignado</td>
                        <td>N/A</td>
                        <td class="num"><?= (int)$sinProy['total'] ?></td>
                        <td class="num"><?= (int)$sinProy['pendiente'] ?></td>
                        <td class="num"><?= (int)$sinProy['en proceso'] ?></td>
                        <td class="num"><?= (int)$sinProy['terminado'] ?></td>
                        <td class="num"><?= (int)$sinProy['urgentes'] ?></td>
                        <td class="num"><?= htmlspecialchars($avanceSin) ?></td>
                        <td><span class="diag diag-medio"><?= htmlspecialchars($diagSin) ?></span></td>
                    </tr>
                    <?php endif; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <h2 class="page-break">2. Detalle de Tickets Agrupados por Proyecto</h2>
        <table class="detalle">
            <thead>
                <tr>
                    <th>Proyecto</th>
                    <th>ID Ticket</th>
                    <th>Título del Requerimiento</th>
                    <th>Prioridad</th>
                    <th>Estado</th>
                    <th>Responsable</th>
                    <th>Solicitante</th>
                    <th>Creación</th>
                    <th>Entrega</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requerimientos)): ?>
                    <tr><td colspan="9" style="text-align:center; padding:20px; color:#64748b;">No hay tickets registrados.</td></tr>
                <?php else: ?>
                    <?php foreach ($requerimientos as $req):
                        $est  = strtolower($req['estado'] ?? 'pendiente');
                        $prio = strtolower($req['prioridad'] ?? 'media');
                        $clsEst = $est === 'pendiente' ? 'st-pendiente' : ($est === 'en proceso' ? 'st-proceso' : 'st-terminado');
                        $clsPrio = $prio === 'critica' ? 'pr-critica' : ($prio === 'alta' ? 'pr-alta' : ($prio === 'media' ? 'pr-media' : 'pr-baja'));
                        $fecha = !empty($req['fecha_creacion']) ? date('d/m/Y H:i', strtotime($req['fecha_creacion'])) : 'N/A';
                        $fechaEntrega = !empty($req['fecha_entrega']) ? date('d/m/Y', strtotime($req['fecha_entrega'])) : 'Sin definir';
                    ?>
                    <tr>
                        <td><?= htmlspecialchars(empty($req['proyecto']) ? 'Sin Proyecto' : $req['proyecto']) ?></td>
                        <td class="mono">#TK-<?= (int)$req['id_requerimiento'] ?></td>
                        <td><strong><?= htmlspecialchars($req['titulo']) ?></strong></td>
                        <td><span class="badge <?= $clsPrio ?>"><?= htmlspecialchars(strtoupper($prio)) ?></span></td>
                        <td><span class="badge <?= $clsEst ?>"><?= htmlspecialchars(strtoupper($est)) ?></span></td>
                        <td><?= htmlspecialchars(empty($req['responsable']) ? 'Sin Asignar' : $req['responsable']) ?></td>
                        <td><?= htmlspecialchars($req['solicitante']) ?></td>
                        <td><?= htmlspecialchars($fecha) ?></td>
                        <td><?= htmlspecialchars($fechaEntrega) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div class="footer">
            <span>TASKPOSPERU · Sistema de Tickets</span>
            <span>Documento generado para visualización e impresión en PDF</span>
        </div>
    </main>
</body>
</html>
