<?php
if (!defined('APP_INIT')) { http_response_code(403); exit(); }
require_once __DIR__ . '/../model/Requerimiento.php';

class RequerimientoController {

    // ==========================================================
    // Configuración de evidencias (imágenes adjuntas)
    // ==========================================================
    // Tipo MIME real (detectado por contenido) => extensión con la que se guarda
    private const EVIDENCIA_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    private const EVIDENCIA_MAX_ARCHIVOS = 3;
    private const EVIDENCIA_MAX_BYTES    = 5 * 1024 * 1024; // 5 MB por imagen
    // Formato de nombre: tk_{id_ticket}_{timestamp}_{n}.{ext}
    private const EVIDENCIA_PATRON       = '/^tk_(\d+)_\d+_\d+\.(jpe?g|png|webp)$/i';

    private static function dirUploads(): string {
        return __DIR__ . '/../uploads/';
    }

    // Admin y developer ven todos los tickets; el cliente solo los que él solicitó.
    private function puedeVerTicket(array $ticket): bool {
        $usuario = $_SESSION['usuario'] ?? null;
        if (!$usuario) {
            return false;
        }
        if (in_array(strtolower($usuario['rol']), ['admin', 'developer'], true)) {
            return true;
        }
        return (int)$ticket['id_solicitante'] === (int)$usuario['id'];
    }

    // Normaliza la prioridad recibida; si no es válida devuelve $porDefecto.
    private function normalizarPrioridad($valor, ?string $porDefecto = 'media'): ?string {
        $valor = strtolower(trim((string)$valor));
        return in_array($valor, Requerimiento::PRIORIDADES, true) ? $valor : $porDefecto;
    }

    // Valida fecha de entrega (YYYY-MM-DD). Devuelve null si está vacía, la fecha si es válida o false si es inválida.
    private function normalizarFechaEntrega($valor) {
        $valor = trim((string)$valor);
        if ($valor === '') {
            return null;
        }
        $dt = DateTime::createFromFormat('Y-m-d', $valor);
        if (!$dt || $dt->format('Y-m-d') !== $valor) {
            return false;
        }
        return $valor;
    }

    // Respuesta JSON de error con código HTTP
    private function errorJson(int $codigo, string $mensaje): void {
        http_response_code($codigo);
        echo json_encode(['success' => false, 'message' => $mensaje]);
        exit();
    }

    // Guarda hasta 3 imágenes validando tamaño y tipo real del archivo (no solo la extensión).
    private function guardarEvidencias(int $id_req): void {
        if (empty($_FILES['evidencias']['name'][0])) {
            return;
        }

        $upload_dir = self::dirUploads();
        if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $total_archivos = min(count($_FILES['evidencias']['name']), self::EVIDENCIA_MAX_ARCHIVOS);

        for ($i = 0; $i < $total_archivos; $i++) {
            if ($_FILES['evidencias']['error'][$i] !== UPLOAD_ERR_OK) { continue; }
            if ($_FILES['evidencias']['size'][$i] > self::EVIDENCIA_MAX_BYTES) { continue; }

            $tmp  = $_FILES['evidencias']['tmp_name'][$i];
            $mime = $finfo->file($tmp);
            if (!isset(self::EVIDENCIA_MIMES[$mime])) { continue; }

            $nombre_archivo = "tk_{$id_req}_" . time() . "_{$i}." . self::EVIDENCIA_MIMES[$mime];
            move_uploaded_file($tmp, $upload_dir . $nombre_archivo);
        }
    }

    public function procesarNuevo() {
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id_solicitante      = $_SESSION['usuario']['id'];
            $id_proyecto         = !empty($_POST['id_proyecto']) ? (int)$_POST['id_proyecto'] : null;
            $titulo              = trim($_POST['titulo'] ?? '');
            $prioridad           = trim($_POST['prioridad'] ?? '');
            $descripcion_tecnica = trim($_POST['descripcion_tecnica'] ?? '');
            $fecha_entrega       = $this->normalizarFechaEntrega($_POST['fecha_entrega'] ?? '');

            if ($fecha_entrega === false) {
                echo json_encode(['success' => false, 'message' => 'La fecha de entrega no tiene un formato válido.']);
                exit();
            }

            if (empty($titulo) || empty($prioridad) || empty($descripcion_tecnica)) {
                echo json_encode(['success' => false, 'message' => 'Completa todos los campos obligatorios (*).']);
                exit();
            }

            $prioridad = $this->normalizarPrioridad($prioridad);
            $reqModel  = new Requerimiento();
            $id_req    = $reqModel->registrar($id_proyecto, $titulo, $descripcion_tecnica, $prioridad, $id_solicitante, $fecha_entrega);

            if ($id_req) {
                $this->guardarEvidencias($id_req);

                echo json_encode([
                    'success'          => true,
                    'message'          => 'Requerimiento registrado correctamente.',
                    'id_requerimiento' => $id_req
                ]);
            } else {
                echo json_encode([
                    'success' => false,
                    'message' => 'Error al registrar el requerimiento en la base de datos.'
                ]);
            }
            exit();
        }
    }

    public function verDetalle() {
        $id_requerimiento = (int)($_GET['id'] ?? 0);
        if (!$id_requerimiento) {
            header("Location: index.php?action=dashboard");
            exit();
        }

        $reqModel = new Requerimiento();
        $ticket   = $reqModel->obtenerDetalle($id_requerimiento);

        // Un cliente solo puede ver sus propios tickets.
        if (!$ticket || !$this->puedeVerTicket($ticket)) {
            http_response_code(404);
            echo "El ticket no existe.";
            exit();
        }

        $subtareas   = $reqModel->listarSubtareas($id_requerimiento);
        $comentarios = $reqModel->listarComentarios($id_requerimiento);
        $tecnicos    = $reqModel->listarTecnicos();

        require_once __DIR__ . '/../view/ticket_detalle.php';
    }

    // Sirve una imagen de evidencia solo si el usuario puede ver el ticket al que pertenece.
    public function verEvidencia() {
        $archivo = basename((string)($_GET['archivo'] ?? ''));

        if (!preg_match(self::EVIDENCIA_PATRON, $archivo, $coincidencias)) {
            http_response_code(404); exit();
        }

        $ruta = self::dirUploads() . $archivo;
        if (!is_file($ruta)) {
            http_response_code(404); exit();
        }

        $reqModel = new Requerimiento();
        $ticket   = $reqModel->obtenerDetalle((int)$coincidencias[1]);
        if (!$ticket || !$this->puedeVerTicket($ticket)) {
            http_response_code(404); exit();
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($ruta);
        if (!isset(self::EVIDENCIA_MIMES[$mime])) {
            http_response_code(404); exit();
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($ruta));
        header('Content-Disposition: inline; filename="' . $archivo . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=3600');
        readfile($ruta);
        exit();
    }

    // Procesar el formulario de nuevo ticket
    public function guardarTicket() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $reqModel = new Requerimiento();

            $id_proyecto    = !empty($_POST['id_proyecto']) ? (int)$_POST['id_proyecto'] : null;
            $titulo         = $_POST['titulo'] ?? '';
            $descripcion    = $_POST['descripcion_tecnica'] ?? '';
            $prioridad      = $this->normalizarPrioridad($_POST['prioridad'] ?? 'media');
            $fecha_entrega  = $this->normalizarFechaEntrega($_POST['fecha_entrega'] ?? '');
            if ($fecha_entrega === false) {
                $fecha_entrega = null;
            }
            $id_responsable = !empty($_POST['id_responsable']) ? (int)$_POST['id_responsable'] : null;
            $subtareas      = $_POST['subtareas'] ?? [];
            $subtareas_resp = $_POST['subtareas_responsable'] ?? [];
            $id_solicitante = $_SESSION['usuario']['id'];

            if (!empty(trim($titulo)) && !empty(trim($descripcion))) {
                $id_req = $reqModel->registrar($id_proyecto, $titulo, $descripcion, $prioridad, $id_solicitante, $fecha_entrega);

                if ($id_req) {
                    if ($id_responsable) {
                        $reqModel->asignarResponsableTicket($id_req, $id_responsable);
                    }

                    foreach ((array)$subtareas as $idx => $subtarea) {
                        if (!empty(trim($subtarea))) {
                            $id_resp_sub = !empty($subtareas_resp[$idx]) ? (int)$subtareas_resp[$idx] : null;
                            $reqModel->insertarSubtarea($id_req, $subtarea, $id_resp_sub);
                        }
                    }

                    $this->guardarEvidencias($id_req);

                    header("Location: index.php?action=dashboard");
                    exit();
                }
            }
        }

        header("Location: index.php?action=nuevo_ticket&error=1");
        exit();
    }

    // Mostrar el formulario para crear un nuevo ticket
    public function nuevoTicket() {
        require_once __DIR__ . '/../model/Proyecto.php';
        $reqModel  = new Requerimiento();
        $proyModel = new Proyecto();
        $tecnicos  = $reqModel->listarTecnicos();
        $proyectos = $proyModel->listarProyectos();
        require_once __DIR__ . '/../view/nuevo_ticket.php';
    }

    // Funciones AJAX para interactuar con la vista de detalle
    public function agregarSubtarea() {
        header('Content-Type: application/json');
        $id_req  = (int)($_POST['id_requerimiento'] ?? 0);
        $desc    = trim($_POST['descripcion'] ?? '');
        $id_resp = !empty($_POST['id_responsable']) ? (int)$_POST['id_responsable'] : null;

        if ($id_req && $desc) {
            $reqModel = new Requerimiento();
            $res = $reqModel->insertarSubtarea($id_req, $desc, $id_resp);
            echo json_encode(['success' => $res]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit();
    }

    // AJAX: Asignar o cambiar el responsable de una subtarea
    public function asignarResponsableSubtarea() {
        header('Content-Type: application/json');
        $id_sub = (int)($_POST['id_subtarea'] ?? 0);
        $id_usr = !empty($_POST['id_usuario']) ? (int)$_POST['id_usuario'] : null;

        if (!$id_sub) {
            $this->errorJson(400, 'Falta el ID de la subtarea.');
        }

        $reqModel = new Requerimiento();
        $res = $reqModel->asignarResponsableSubtarea($id_sub, $id_usr);
        echo json_encode(['success' => $res]);
        exit();
    }

    public function agregarComentario() {
        header('Content-Type: application/json');
        $id_req = (int)($_POST['id_requerimiento'] ?? 0);
        $msg    = trim($_POST['mensaje'] ?? '');
        $id_usr = $_SESSION['usuario']['id'] ?? '';

        if ($id_req && $msg && $id_usr) {
            $reqModel = new Requerimiento();
            $ticket   = $reqModel->obtenerDetalle($id_req);
            if (!$ticket || !$this->puedeVerTicket($ticket)) {
                $this->errorJson(403, 'No tienes acceso a este ticket.');
            }

            $res = $reqModel->insertarComentario($id_req, $id_usr, $msg);
            echo json_encode(['success' => $res]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit();
    }

    // AJAX: Cambiar estado (y opcionalmente prioridad) de un ticket.
    public function actualizarEstado() {
        header('Content-Type: application/json');
        $id_req    = (int)($_POST['id_requerimiento'] ?? 0);
        $estado    = strtolower(trim($_POST['estado'] ?? ''));
        $prioridad = trim($_POST['prioridad'] ?? '');

        if (!$id_req) {
            $this->errorJson(400, 'Falta el ID del ticket.');
        }
        if (!in_array($estado, Requerimiento::ESTADOS, true)) {
            $this->errorJson(422, 'Estado no válido.');
        }

        $prioridadFinal = null;
        if ($prioridad !== '') {
            $prioridadFinal = $this->normalizarPrioridad($prioridad, null);
            if ($prioridadFinal === null) {
                $this->errorJson(422, 'Prioridad no válida.');
            }
        }

        $actualizarFechaEntrega = array_key_exists('fecha_entrega', $_POST);
        $fechaEntregaFinal = null;
        if ($actualizarFechaEntrega) {
            $fechaEntregaFinal = $this->normalizarFechaEntrega($_POST['fecha_entrega']);
            if ($fechaEntregaFinal === false) {
                $this->errorJson(422, 'Fecha de entrega no válida.');
            }
        }

        $reqModel = new Requerimiento();
        $res = $reqModel->actualizarEstadoTicket($id_req, $estado, $prioridadFinal, $fechaEntregaFinal, $actualizarFechaEntrega);
        echo json_encode(['success' => $res]);
        exit();
    }

    // AJAX: Asignar Responsable
    public function asignarResponsable() {
        header('Content-Type: application/json');
        $id_req = (int)($_POST['id_requerimiento'] ?? 0);
        $id_usr = (int)($_POST['id_usuario'] ?? 0);

        if ($id_req && $id_usr) {
            $reqModel = new Requerimiento();
            $res = $reqModel->asignarResponsableTicket($id_req, $id_usr);
            echo json_encode(['success' => $res]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit();
    }

    // AJAX: Marcar Subtarea
    public function marcarSubtarea() {
        header('Content-Type: application/json');
        $id_sub = (int)($_POST['id_subtarea'] ?? 0);
        $estado = strtolower(trim($_POST['estado'] ?? 'pendiente'));

        if (!$id_sub) {
            $this->errorJson(400, 'Falta el ID de la subtarea');
        }
        if (!in_array($estado, Requerimiento::ESTADOS_SUBTAREA, true)) {
            $this->errorJson(422, 'Estado de subtarea no válido.');
        }

        $reqModel = new Requerimiento();
        $res = $reqModel->actualizarEstadoSubtarea($id_sub, $estado);
        echo json_encode(['success' => $res]);
        exit();
    }

    public function verKanban() {
        $reqModel       = new Requerimiento();
        $todosTickets   = $reqModel->listarParaKanban();
        $notificaciones = $reqModel->obtenerNotificacionesTecnicos();

        $kanban = [
            'pendiente'  => [],
            'en proceso' => [],
            'terminado'  => []
        ];

        foreach ($todosTickets as $t) {
            $est = strtolower($t['estado']);
            if (array_key_exists($est, $kanban)) {
                $kanban[$est][] = $t;
            } else {
                $kanban['pendiente'][] = $t;
            }
        }

        require_once __DIR__ . '/../view/kanban.php';
    }

    // Tickets donde el usuario logueado es el responsable
    public function misAsignaciones() {
        $usuario        = $_SESSION['usuario'];
        $reqModel       = new Requerimiento();
        $asignaciones   = $reqModel->listarAsignadosA($usuario['id']);
        $notificaciones = $reqModel->obtenerNotificacionesTecnicos();

        $resumen = ['total' => count($asignaciones), 'pendiente' => 0, 'en proceso' => 0, 'terminado' => 0];
        foreach ($asignaciones as $a) {
            $est = strtolower($a['estado']);
            if (isset($resumen[$est])) { $resumen[$est]++; }
        }

        require_once __DIR__ . '/../view/mis_asignaciones.php';
    }

    public function exportarExcel() {
        $reqModel       = new Requerimiento();
        $requerimientos = $reqModel->listarTodos();

        require_once __DIR__ . '/../vendor/autoload.php';

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Requerimientos');

        $cabeceras = [
            'A1' => 'ID Ticket',
            'B1' => 'Proyecto',
            'C1' => 'Título',
            'D1' => 'Prioridad',
            'E1' => 'Estado',
            'F1' => 'Solicitante',
            'G1' => 'Responsable Asignado',
            'H1' => 'Fecha de Creación',
            'I1' => 'Fecha de Entrega'
        ];
        foreach ($cabeceras as $celda => $texto) {
            $sheet->setCellValue($celda, $texto);
            $sheet->getStyle($celda)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $sheet->getStyle($celda)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF312E81');
        }

        $fila = 2;
        foreach ($requerimientos as $req) {
            $fecha = isset($req['fecha_creacion']) ? date('d/m/Y H:i', strtotime($req['fecha_creacion'])) : 'N/A';
            $fechaEntrega = !empty($req['fecha_entrega']) ? date('d/m/Y', strtotime($req['fecha_entrega'])) : 'Sin definir';
            $sheet->setCellValue('A' . $fila, '#TK-' . $req['id_requerimiento']);
            $sheet->setCellValue('B' . $fila, empty($req['proyecto']) ? 'Sin Proyecto' : $req['proyecto']);
            $sheet->setCellValue('C' . $fila, $req['titulo']);
            $sheet->setCellValue('D' . $fila, strtoupper($req['prioridad']));
            $sheet->setCellValue('E' . $fila, strtoupper($req['estado']));
            $sheet->setCellValue('F' . $fila, $req['solicitante']);
            $sheet->setCellValue('G' . $fila, empty($req['responsable']) ? 'Sin Asignar' : $req['responsable']);
            $sheet->setCellValue('H' . $fila, $fecha);
            $sheet->setCellValue('I' . $fila, $fechaEntrega);
            $fila++;
        }

        foreach (range('A', 'I') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="Reporte_Tickets_General_PosPeru.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }

    /**
     * Prepara y ordena los datos de diagnóstico por proyectos y su detalle de tickets
     * para reutilizarlos tanto en la exportación a Excel como en la vista PDF.
     */
    private function prepararDatosReporteProyectos(Requerimiento $reqModel): array {
        $proyectos      = $reqModel->obtenerKpiProyectos();
        $requerimientos = $reqModel->listarTodos();

        // Ordenar proyectos priorizando los que requieren más ayuda
        usort($proyectos, function ($a, $b) {
            $activosA = (int)$a['pendientes'] + (int)$a['en_proceso'];
            $activosB = (int)$b['pendientes'] + (int)$b['en_proceso'];
            if ($activosB !== $activosA) return $activosB <=> $activosA;
            return ((int)($b['urgentes_activos'] ?? 0)) <=> ((int)($a['urgentes_activos'] ?? 0));
        });

        $proyectosPreparados = [];
        foreach ($proyectos as $p) {
            $total      = (int)$p['total_tickets'];
            $pendientes = (int)$p['pendientes'];
            $enProceso  = (int)$p['en_proceso'];
            $terminados = (int)$p['terminados'];
            $urgentes   = (int)($p['urgentes_activos'] ?? 0);
            $numTec     = (int)($p['total_miembros'] ?? 0);
            $activos    = $pendientes + $enProceso;
            $avance     = $total > 0 ? round(($terminados / $total) * 100, 1) . '%' : '0%';

            if ($activos === 0) {
                $diagnostico = 'AL DÍA / SIN PENDIENTES';
                $colorFondo  = 'FFD1FAE5';
                $nivel       = 'ok';
            } elseif ($urgentes >= 2 || $pendientes >= 3 || ($activos > 0 && $numTec === 0)) {
                $diagnostico = 'REQUIERE APOYO URGENTE';
                $colorFondo  = 'FFFEE2E2';
                $nivel       = 'urgente';
            } elseif ($activos >= 2 || $urgentes === 1) {
                $diagnostico = 'CARGA MEDIA / MONITOREAR';
                $colorFondo  = 'FFFEF3C7';
                $nivel       = 'medio';
            } else {
                $diagnostico = 'CARGA CONTROLADA';
                $colorFondo  = 'FFE0E7FF';
                $nivel       = 'controlado';
            }

            $proyectosPreparados[] = [
                'id_proyecto'     => $p['id_proyecto'],
                'nombre_proyecto' => $p['nombre_proyecto'],
                'miembros_txt'    => !empty($p['miembros']) ? $p['miembros'] . " ({$numTec})" : 'Sin miembros asignados (0)',
                'total'           => $total,
                'pendientes'      => $pendientes,
                'en_proceso'      => $enProceso,
                'terminados'      => $terminados,
                'urgentes'        => $urgentes,
                'avance'          => $avance,
                'diagnostico'     => $diagnostico,
                'color_fondo'     => $colorFondo,
                'nivel'           => $nivel,
            ];
        }

        // Contabilizar tickets sin proyecto
        $sinProy = ['total' => 0, 'pendiente' => 0, 'en proceso' => 0, 'terminado' => 0, 'urgentes' => 0];
        foreach ($requerimientos as $r) {
            if (empty($r['proyecto'])) {
                $sinProy['total']++;
                $est = strtolower($r['estado']);
                if (isset($sinProy[$est])) $sinProy[$est]++;
                if (in_array(strtolower($r['prioridad']), ['critica', 'alta'], true) && $est !== 'terminado') {
                    $sinProy['urgentes']++;
                }
            }
        }

        usort($requerimientos, function ($a, $b) {
            $pA = $a['proyecto'] ?? 'ZZZ_Sin Proyecto';
            $pB = $b['proyecto'] ?? 'ZZZ_Sin Proyecto';
            if ($pA !== $pB) return strcmp($pA, $pB);
            return ((int)$b['id_requerimiento']) <=> ((int)$a['id_requerimiento']);
        });

        return [
            'proyectos'      => $proyectosPreparados,
            'sinProyecto'    => $sinProy,
            'requerimientos' => $requerimientos,
        ];
    }

    public function exportarExcelProyectos() {
        $reqModel = new Requerimiento();
        $datos    = $this->prepararDatosReporteProyectos($reqModel);
        $proyectos      = $datos['proyectos'];
        $sinProy        = $datos['sinProyecto'];
        $requerimientos = $datos['requerimientos'];

        require_once __DIR__ . '/../vendor/autoload.php';

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();

        // ==========================================================
        // HOJA 1: Resumen y Diagnóstico por Proyecto
        // ==========================================================
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Diagnóstico Proyectos');

        $cabeceras = [
            'A1' => 'ID Proyecto',
            'B1' => 'Proyecto',
            'C1' => 'Técnicos en Proyecto',
            'D1' => 'Total Tickets',
            'E1' => 'Pendientes',
            'F1' => 'En Proceso',
            'G1' => 'Terminados',
            'H1' => 'Críticos / Alta (Activos)',
            'I1' => '% Avance',
            'J1' => 'Diagnóstico / Nivel de Ayuda'
        ];
        foreach ($cabeceras as $celda => $texto) {
            $sheet->setCellValue($celda, $texto);
            $sheet->getStyle($celda)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $sheet->getStyle($celda)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF4C1D95');
        }

        $fila = 2;
        foreach ($proyectos as $p) {
            $sheet->setCellValue('A' . $fila, '#PR-' . $p['id_proyecto']);
            $sheet->setCellValue('B' . $fila, $p['nombre_proyecto']);
            $sheet->setCellValue('C' . $fila, $p['miembros_txt']);
            $sheet->setCellValue('D' . $fila, $p['total']);
            $sheet->setCellValue('E' . $fila, $p['pendientes']);
            $sheet->setCellValue('F' . $fila, $p['en_proceso']);
            $sheet->setCellValue('G' . $fila, $p['terminados']);
            $sheet->setCellValue('H' . $fila, $p['urgentes']);
            $sheet->setCellValue('I' . $fila, $p['avance']);
            $sheet->setCellValue('J' . $fila, $p['diagnostico']);

            $sheet->getStyle('J' . $fila)->getFont()->setBold(true);
            $sheet->getStyle('J' . $fila)->getFill()
                ->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)
                ->getStartColor()->setARGB($p['color_fondo']);

            $fila++;
        }

        if ($sinProy['total'] > 0) {
            $avanceSin = round(($sinProy['terminado'] / $sinProy['total']) * 100, 1) . '%';
            $sheet->setCellValue('A' . $fila, 'S/P');
            $sheet->setCellValue('B' . $fila, 'Tickets Sin Proyecto Asignado');
            $sheet->setCellValue('C' . $fila, 'N/A');
            $sheet->setCellValue('D' . $fila, $sinProy['total']);
            $sheet->setCellValue('E' . $fila, $sinProy['pendiente']);
            $sheet->setCellValue('F' . $fila, $sinProy['en proceso']);
            $sheet->setCellValue('G' . $fila, $sinProy['terminado']);
            $sheet->setCellValue('H' . $fila, $sinProy['urgentes']);
            $sheet->setCellValue('I' . $fila, $avanceSin);
            $sheet->setCellValue('J' . $fila, ($sinProy['pendiente'] + $sinProy['en proceso'] > 0) ? 'ASIGNAR A UN PROYECTO' : 'COMPLETADOS');
            $sheet->getStyle('A' . $fila . ':J' . $fila)->getFont()->setItalic(true);
        }

        foreach (range('A', 'J') as $columnID) {
            $sheet->getColumnDimension($columnID)->setAutoSize(true);
        }

        // ==========================================================
        // HOJA 2: Detalle de Tickets Agrupados por Proyecto
        // ==========================================================
        $sheetDetalle = $spreadsheet->createSheet();
        $sheetDetalle->setTitle('Detalle por Proyecto');

        $cabDetalle = [
            'A1' => 'Proyecto',
            'B1' => 'ID Ticket',
            'C1' => 'Título del Requerimiento',
            'D1' => 'Prioridad',
            'E1' => 'Estado',
            'F1' => 'Responsable Asignado',
            'G1' => 'Solicitante',
            'H1' => 'Fecha de Creación',
            'I1' => 'Fecha de Entrega'
        ];
        foreach ($cabDetalle as $celda => $texto) {
            $sheetDetalle->setCellValue($celda, $texto);
            $sheetDetalle->getStyle($celda)->getFont()->setBold(true)->getColor()->setARGB('FFFFFFFF');
            $sheetDetalle->getStyle($celda)->getFill()->setFillType(\PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID)->getStartColor()->setARGB('FF1E293B');
        }

        $filaD = 2;
        foreach ($requerimientos as $req) {
            $fecha = isset($req['fecha_creacion']) ? date('d/m/Y H:i', strtotime($req['fecha_creacion'])) : 'N/A';
            $fechaEntrega = !empty($req['fecha_entrega']) ? date('d/m/Y', strtotime($req['fecha_entrega'])) : 'Sin definir';
            $sheetDetalle->setCellValue('A' . $filaD, empty($req['proyecto']) ? 'Sin Proyecto' : $req['proyecto']);
            $sheetDetalle->setCellValue('B' . $filaD, '#TK-' . $req['id_requerimiento']);
            $sheetDetalle->setCellValue('C' . $filaD, $req['titulo']);
            $sheetDetalle->setCellValue('D' . $filaD, strtoupper($req['prioridad']));
            $sheetDetalle->setCellValue('E' . $filaD, strtoupper($req['estado']));
            $sheetDetalle->setCellValue('F' . $filaD, empty($req['responsable']) ? 'Sin Asignar' : $req['responsable']);
            $sheetDetalle->setCellValue('G' . $filaD, $req['solicitante']);
            $sheetDetalle->setCellValue('H' . $filaD, $fecha);
            $sheetDetalle->setCellValue('I' . $filaD, $fechaEntrega);
            $filaD++;
        }

        foreach (range('A', 'I') as $columnID) {
            $sheetDetalle->getColumnDimension($columnID)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="Reporte_Tickets_Por_Proyectos_PosPeru.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save('php://output');
        exit;
    }

    public function verPdfTickets() {
        $reqModel       = new Requerimiento();
        $requerimientos = $reqModel->listarTodos();
        $estadisticas   = $reqModel->obtenerEstadisticasGlobales();
        $generadoPor    = $_SESSION['usuario']['nombre'] ?? 'Administrador';
        $fechaReporte   = date('d/m/Y H:i');

        require_once __DIR__ . '/../view/reporte_pdf_tickets.php';
    }

    public function verPdfProyectos() {
        $reqModel       = new Requerimiento();
        $datos          = $this->prepararDatosReporteProyectos($reqModel);
        $proyectos      = $datos['proyectos'];
        $sinProy        = $datos['sinProyecto'];
        $requerimientos = $datos['requerimientos'];
        $generadoPor    = $_SESSION['usuario']['nombre'] ?? 'Administrador';
        $fechaReporte   = date('d/m/Y H:i');

        require_once __DIR__ . '/../view/reporte_pdf_proyectos.php';
    }

    public function eliminarTicket() {
        if (isset($_GET['id'])) {
            $id_req   = (int)$_GET['id'];
            $reqModel = new Requerimiento();

            if ($reqModel->eliminarDefinitivamente($id_req)) {
                $patron   = self::dirUploads() . "tk_" . $id_req . "_*.*";
                $archivos = glob($patron);
                if ($archivos) {
                    foreach ($archivos as $archivo) {
                        if (is_file($archivo)) {
                            unlink($archivo);
                        }
                    }
                }
            }
        }

        header("Location: index.php?action=dashboard");
        exit();
    }

    // ==========================================================
    // Edición posterior de ticket, subtareas y evidencias (solo técnicos)
    // ==========================================================

    private function listarArchivosEvidencia(int $id_req): array {
        $archivos = glob(self::dirUploads() . "tk_{$id_req}_*.*") ?: [];
        $validos = [];
        foreach ($archivos as $ruta) {
            if (!is_file($ruta)) { continue; }
            $nombre = basename($ruta);
            if (preg_match(self::EVIDENCIA_PATRON, $nombre, $m) && (int)$m[1] === $id_req) {
                $validos[] = $nombre;
            }
        }
        return $validos;
    }

    private function generarNombreEvidencia(int $id_req, string $ext): string {
        $dir = self::dirUploads();
        $ts = time();
        $i = 0;
        do {
            $nombre = "tk_{$id_req}_{$ts}_{$i}.{$ext}";
            $i++;
        } while (file_exists($dir . $nombre));
        return $nombre;
    }

    private function validarArchivoEvidencia(array $archivo): array {
        $error = $archivo['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return ['ok' => false, 'error' => 'La imagen supera el tamaño máximo permitido (5 MB).'];
        }
        if ($error !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'Error al subir la imagen.'];
        }
        if (($archivo['size'] ?? 0) > self::EVIDENCIA_MAX_BYTES) {
            return ['ok' => false, 'error' => 'La imagen supera el límite de 5 MB.'];
        }
        $tmp = $archivo['tmp_name'] ?? '';
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'error' => 'Archivo de carga no válido.'];
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset(self::EVIDENCIA_MIMES[$mime])) {
            return ['ok' => false, 'error' => 'Formato no permitido. Solo se aceptan imágenes JPG, PNG o WebP.'];
        }
        return ['ok' => true, 'ext' => self::EVIDENCIA_MIMES[$mime]];
    }

    public function editarTicket() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->errorJson(405, 'Método no permitido.');
        }

        $id_req      = (int)($_POST['id_requerimiento'] ?? 0);
        $titulo      = trim((string)($_POST['titulo'] ?? ''));
        $descripcion = trim((string)($_POST['descripcion_tecnica'] ?? ''));

        if ($id_req <= 0) {
            $this->errorJson(400, 'Falta el ID del ticket.');
        }
        if ($titulo === '' || $descripcion === '') {
            $this->errorJson(422, 'El título y la descripción no pueden estar vacíos.');
        }

        $reqModel = new Requerimiento();
        if (!$reqModel->actualizarContenido($id_req, $titulo, $descripcion)) {
            $this->errorJson(404, 'No se pudo actualizar el ticket.');
        }

        echo json_encode([
            'success'             => true,
            'titulo'              => $titulo,
            'descripcion_tecnica' => $descripcion,
        ]);
        exit();
    }

    public function editarSubtarea() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->errorJson(405, 'Método no permitido.');
        }

        $id_sub = (int)($_POST['id_subtarea'] ?? 0);
        $desc   = trim((string)($_POST['descripcion'] ?? ''));

        if ($id_sub <= 0) {
            $this->errorJson(400, 'Falta el ID de la subtarea.');
        }
        if ($desc === '') {
            $this->errorJson(422, 'La descripción de la subtarea no puede estar vacía.');
        }

        $reqModel = new Requerimiento();
        if (!$reqModel->actualizarDescripcionSubtarea($id_sub, $desc)) {
            $this->errorJson(404, 'No se pudo actualizar la subtarea.');
        }

        echo json_encode(['success' => true, 'descripcion' => $desc]);
        exit();
    }

    public function eliminarSubtarea() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->errorJson(405, 'Método no permitido.');
        }

        $id_sub = (int)($_POST['id_subtarea'] ?? 0);
        if ($id_sub <= 0) {
            $this->errorJson(400, 'Falta el ID de la subtarea.');
        }

        $reqModel = new Requerimiento();
        if (!$reqModel->eliminarSubtarea($id_sub)) {
            $this->errorJson(404, 'No se pudo eliminar la subtarea.');
        }

        echo json_encode(['success' => true]);
        exit();
    }

    public function agregarEvidencia() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->errorJson(405, 'Método no permitido.');
        }

        $id_req = (int)($_POST['id_requerimiento'] ?? 0);
        if ($id_req <= 0) {
            $this->errorJson(400, 'Falta el ID del ticket.');
        }

        $reqModel = new Requerimiento();
        if (!$reqModel->obtenerDetalle($id_req)) {
            $this->errorJson(404, 'El ticket no existe.');
        }

        if (empty($_FILES['evidencias']) || empty($_FILES['evidencias']['name'])) {
            $this->errorJson(400, 'No se recibió ninguna imagen.');
        }

        $archivos = [];
        if (is_array($_FILES['evidencias']['name'])) {
            $count = count($_FILES['evidencias']['name']);
            for ($i = 0; $i < $count; $i++) {
                if (($_FILES['evidencias']['name'][$i] ?? '') === '' && ($_FILES['evidencias']['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $archivos[] = [
                    'name'     => $_FILES['evidencias']['name'][$i],
                    'tmp_name' => $_FILES['evidencias']['tmp_name'][$i] ?? '',
                    'error'    => $_FILES['evidencias']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size'     => $_FILES['evidencias']['size'][$i] ?? 0,
                ];
            }
        } else {
            $archivos[] = $_FILES['evidencias'];
        }

        if (empty($archivos)) {
            $this->errorJson(400, 'No se recibió ninguna imagen.');
        }

        $existentes  = $this->listarArchivosEvidencia($id_req);
        $disponibles = self::EVIDENCIA_MAX_ARCHIVOS - count($existentes);
        if ($disponibles <= 0) {
            $this->errorJson(422, 'Este ticket ya tiene el máximo de 3 imágenes. Elimina o cambia una existente.');
        }

        $upload_dir = self::dirUploads();
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $guardadas = [];
        $errores   = [];

        foreach ($archivos as $archivo) {
            $nombreOrig = (string)($archivo['name'] ?? 'imagen');
            if (count($guardadas) >= $disponibles) {
                $errores[] = "Se omitió «{$nombreOrig}» por exceder el máximo de " . self::EVIDENCIA_MAX_ARCHIVOS . " imágenes.";
                continue;
            }

            $val = $this->validarArchivoEvidencia($archivo);
            if (!$val['ok']) {
                $errores[] = "{$nombreOrig}: {$val['error']}";
                continue;
            }

            $nombreArchivo = $this->generarNombreEvidencia($id_req, $val['ext']);
            if (move_uploaded_file($archivo['tmp_name'], $upload_dir . $nombreArchivo)) {
                $guardadas[] = $nombreArchivo;
            } else {
                $errores[] = "{$nombreOrig}: No se pudo guardar la imagen en el servidor.";
            }
        }

        if (empty($guardadas)) {
            $this->errorJson(422, $errores[0] ?? 'No se pudo subir ninguna imagen válida.');
        }

        $mensaje = empty($errores)
            ? 'Imágenes agregadas correctamente.'
            : 'Se agregaron ' . count($guardadas) . ' imagen(es). ' . implode(' ', $errores);

        echo json_encode([
            'success'   => true,
            'guardadas' => count($guardadas),
            'omitidas'  => count($errores),
            'message'   => $mensaje,
        ]);
        exit();
    }

    public function reemplazarEvidencia() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->errorJson(405, 'Método no permitido.');
        }

        $id_req  = (int)($_POST['id_requerimiento'] ?? 0);
        $archivo = basename((string)($_POST['archivo'] ?? ''));

        if ($id_req <= 0 || !preg_match(self::EVIDENCIA_PATRON, $archivo, $m) || (int)$m[1] !== $id_req) {
            $this->errorJson(400, 'Referencia de evidencia no válida.');
        }

        $rutaActual = self::dirUploads() . $archivo;
        if (!is_file($rutaActual)) {
            $this->errorJson(404, 'La imagen a reemplazar no existe.');
        }

        if (!isset($_FILES['evidencia'])) {
            $this->errorJson(400, 'No se recibió la nueva imagen.');
        }

        $val = $this->validarArchivoEvidencia($_FILES['evidencia']);
        if (!$val['ok']) {
            $this->errorJson(422, $val['error']);
        }

        $nuevoNombre = $this->generarNombreEvidencia($id_req, $val['ext']);
        $rutaNueva   = self::dirUploads() . $nuevoNombre;

        if (!move_uploaded_file($_FILES['evidencia']['tmp_name'], $rutaNueva)) {
            $this->errorJson(500, 'No se pudo guardar la nueva imagen.');
        }

        if (is_file($rutaActual)) {
            @unlink($rutaActual);
        }

        echo json_encode([
            'success'      => true,
            'archivo'      => $nuevoNombre,
            'ruta_archivo' => 'index.php?action=ver_evidencia&archivo=' . rawurlencode($nuevoNombre),
        ]);
        exit();
    }

    public function eliminarEvidencia() {
        header('Content-Type: application/json');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->errorJson(405, 'Método no permitido.');
        }

        $id_req  = (int)($_POST['id_requerimiento'] ?? 0);
        $archivo = basename((string)($_POST['archivo'] ?? ''));

        if ($id_req <= 0 || !preg_match(self::EVIDENCIA_PATRON, $archivo, $m) || (int)$m[1] !== $id_req) {
            $this->errorJson(400, 'Referencia de evidencia no válida.');
        }

        $ruta = self::dirUploads() . $archivo;
        if (!is_file($ruta)) {
            $this->errorJson(404, 'La imagen no existe.');
        }

        if (!@unlink($ruta)) {
            $this->errorJson(500, 'No se pudo eliminar la imagen del servidor.');
        }

        echo json_encode(['success' => true]);
        exit();
    }
}
