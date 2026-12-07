<?php
if (!defined('APP_INIT')) { http_response_code(403); exit(); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte General de Tickets (PDF) | PosPerú</title>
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
            border-bottom: 2px solid #312e81;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .brand { font-size: 11px; font-weight: 800; color: #4338ca; text-transform: uppercase; letter-spacing: .08em; }
        h1 { margin: 4px 0 2px; font-size: 20px; color: #0f172a; }
        .subtitle { font-size: 12px; color: #64748b; margin: 0; }
        .meta { text-align: right; font-size: 11px; color: #475569; line-height: 1.5; }

        .kpis {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 18px;
        }
        .kpi {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
            background: #f8fafc;
        }
        .kpi-label { font-size: 10px; font-weight: 700; text-transform: uppercase; color: #64748b; }
        .kpi-val { font-size: 20px; font-weight: 800; color: #0f172a; margin-top: 2px; }

        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        thead th {
            background: #312e81;
            color: #fff;
            text-align: left;
            padding: 8px 9px;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        tbody td {
            padding: 7px 9px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
        }
        tbody tr:nth-child(even) { background: #f8fafc; }
        tr { break-inside: avoid; }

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
        .mono { font-family: ui-monospace, Consolas, monospace; font-weight: 700; color: #3730a3; }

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
        <span class="toolbar-title">Vista PDF · Reporte General de Tickets</span>
        <div class="toolbar-actions">
            <button type="button" class="btn btn-pdf" onclick="window.print()">Imprimir / Guardar PDF</button>
            <a href="index.php?action=exportar_excel" class="btn btn-excel">Descargar Excel</a>
            <button type="button" class="btn btn-close" onclick="window.close(); history.back();">Volver</button>
        </div>
    </div>

    <main class="sheet">
        <div class="header">
            <div>
                <div class="brand">PosPerú · Gestión de Requerimientos</div>
                <h1>Reporte General de Tickets</h1>
                <p class="subtitle">Listado consolidado de requerimientos, responsables, prioridades y fechas de entrega.</p>
            </div>
            <div class="meta">
                <div><strong>Generado:</strong> <?= htmlspecialchars($fechaReporte) ?></div>
                <div><strong>Por:</strong> <?= htmlspecialchars($generadoPor) ?></div>
                <div><strong>Total registros:</strong> <?= count($requerimientos) ?></div>
            </div>
        </div>

        <section class="kpis">
            <div class="kpi">
                <div class="kpi-label">Total Tickets</div>
                <div class="kpi-val"><?= (int)($estadisticas['total'] ?? count($requerimientos)) ?></div>
            </div>
            <div class="kpi">
                <div class="kpi-label">Pendientes</div>
                <div class="kpi-val"><?= (int)($estadisticas['pendientes'] ?? 0) ?></div>
            </div>
            <div class="kpi">
                <div class="kpi-label">En Proceso</div>
                <div class="kpi-val"><?= (int)($estadisticas['en_proceso'] ?? 0) ?></div>
            </div>
            <div class="kpi">
                <div class="kpi-label">Terminados</div>
                <div class="kpi-val"><?= (int)($estadisticas['terminados'] ?? 0) ?></div>
            </div>
        </section>

        <table>
            <thead>
                <tr>
                    <th>ID Ticket</th>
                    <th>Proyecto</th>
                    <th>Título</th>
                    <th>Prioridad</th>
                    <th>Estado</th>
                    <th>Solicitante</th>
                    <th>Responsable</th>
                    <th>Creación</th>
                    <th>Entrega</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requerimientos)): ?>
                    <tr><td colspan="9" style="text-align:center; padding:20px; color:#64748b;">No hay requerimientos registrados.</td></tr>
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
                        <td class="mono">#TK-<?= (int)$req['id_requerimiento'] ?></td>
                        <td><?= htmlspecialchars(empty($req['proyecto']) ? 'Sin Proyecto' : $req['proyecto']) ?></td>
                        <td><strong><?= htmlspecialchars($req['titulo']) ?></strong></td>
                        <td><span class="badge <?= $clsPrio ?>"><?= htmlspecialchars(strtoupper($prio)) ?></span></td>
                        <td><span class="badge <?= $clsEst ?>"><?= htmlspecialchars(strtoupper($est)) ?></span></td>
                        <td><?= htmlspecialchars($req['solicitante']) ?></td>
                        <td><?= htmlspecialchars(empty($req['responsable']) ? 'Sin Asignar' : $req['responsable']) ?></td>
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
