<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;
use App\Core\PermissionManager;
use App\Services\Import\ExcelTemplateService;
use App\Services\Import\SubjectImportProcessor;
use App\Services\AcademicYearService;
use PDO;

class SubjectController
{
    private $db;
    private AcademicYearService $academicYearService;

    private function resolveCurrentUserId(): int
    {
        $userId = (int) Session::get('user_id', 0);
        if ($userId > 0) {
            $stmt = $this->db->prepare("SELECT id FROM users WHERE id = ? LIMIT 1");
            $stmt->execute([$userId]);
            if ((int) $stmt->fetchColumn() > 0) {
                return $userId;
            }
        }

        $fallbackStmt = $this->db->prepare("SELECT id FROM users ORDER BY id ASC LIMIT 1");
        $fallbackStmt->execute();
        $fallbackUserId = (int) $fallbackStmt->fetchColumn();

        if ($fallbackUserId > 0) {
            error_log("[SubjectController] Invalid or missing session user_id, fallback to user_id={$fallbackUserId}.");
            return $fallbackUserId;
        }

        throw new \RuntimeException("Aucun utilisateur valide n'est disponible pour créer les compétences de la matière.");
    }

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        $this->academicYearService = new AcademicYearService($this->db);
        if (!Session::isLogged()) {
            header("Location: /login");
            exit;
        }

        $this->db->exec("CREATE TABLE IF NOT EXISTS subject_classes (
            subject_id INT NOT NULL, class_id INT NOT NULL, academic_year_id INT NOT NULL,
            PRIMARY KEY (subject_id, class_id, academic_year_id),
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
            FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
            FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON UPDATE CASCADE
        )");

        $this->db->exec("CREATE TABLE IF NOT EXISTS subject_group_assignments (
            subject_id INT NOT NULL,
            subject_group_id INT NOT NULL,
            PRIMARY KEY (subject_id, subject_group_id),
            FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
            FOREIGN KEY (subject_group_id) REFERENCES subject_groups(id) ON DELETE CASCADE
        )");

        // Ensure optional columns exist in subjects table
        try {
            $this->db->exec("ALTER TABLE subjects ADD COLUMN groupe VARCHAR(50) DEFAULT 'Groupe 1'");
        } catch (\PDOException $e) {}
        try {
            $this->db->exec("ALTER TABLE subjects ADD COLUMN teaching_form_id INT NULL AFTER teaching_type_id");
        } catch (\PDOException $e) {}
        try {
            $this->db->exec("ALTER TABLE subjects ADD COLUMN vhm DECIMAL(8,2) DEFAULT NULL");
        } catch (\PDOException $e) {}
        try {
            $this->db->exec("ALTER TABLE subjects ADD COLUMN vhp DECIMAL(8,2) DEFAULT NULL");
        } catch (\PDOException $e) {}
        try {
            $this->db->exec("ALTER TABLE subjects ADD COLUMN th_max DECIMAL(8,2) DEFAULT NULL");
        } catch (\PDOException $e) {}
        try {
            $this->db->exec("ALTER TABLE subjects ADD COLUMN observations TEXT DEFAULT NULL");
        } catch (\PDOException $e) {}
        // Garantir que la colonne `id` est PRIMARY KEY et AUTO_INCREMENT de façon non destructive.
        try {
            // Vérifier s'il existe des doublons d'ID -> ne pas appliquer la modification automatiquement
            $dupStmt = $this->db->query("SELECT id, COUNT(*) AS c FROM subjects GROUP BY id HAVING c > 1");
            $hasDup = ($dupStmt && $dupStmt->fetchColumn() !== false);
            if (!$hasDup) {
                try {
                    $this->db->exec("ALTER TABLE subjects MODIFY id INT(11) NOT NULL AUTO_INCREMENT");
                } catch (\PDOException $e) {
                    // Si MODIFY échoue, on continue et on tentera d'ajouter la PK si possible
                }

                try {
                    $this->db->exec("ALTER TABLE subjects ADD PRIMARY KEY (id)");
                } catch (\PDOException $e) {
                    // PK peut déjà exister ou échouer si données incohérentes
                }

                // Synchroniser la valeur AUTO_INCREMENT avec le max(id)+1
                try {
                    $maxId = (int) $this->db->query("SELECT COALESCE(MAX(id),0) FROM subjects")->fetchColumn();
                    $next = $maxId + 1;
                    $this->db->exec("ALTER TABLE subjects AUTO_INCREMENT = " . (int)$next);
                } catch (\PDOException $e) {
                    // Ne pas bloquer l'exécution sur l'échec de la synchronisation
                }
            } else {
                // Si doublons détectés, on ne change rien automatiquement — opération manuelle requise
                // Éventuelle journalisation à ajouter ici si nécessaire
            }
        } catch (\PDOException $e) {
            // Ignorer les erreurs d'audit ici pour ne pas empêcher l'initialisation de la page
        }

    }

    public function index()
    {
        $page = (int) ($_GET['page'] ?? 1);
        $limit = 16;
        $offset = ($page - 1) * $limit;

        $teachingTypes = $this->db->query("SELECT id, nom, code FROM teaching_types WHERE actif = 1 ORDER BY position ASC, nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        $defaultTeachingTypeId = !array_key_exists('teaching_type_id', $_GET) && !empty($teachingTypes)
            ? (int) $teachingTypes[0]['id']
            : null;

        [$subjects, $filters, $totalCount] = $this->fetchSubjectsFromFilters($limit, $offset, $defaultTeachingTypeId);
        $totalPages = (int) ceil($totalCount / $limit);

        if ($page > $totalPages && $totalCount > 0) {
            header("Location: /subjects?page=1");
            exit;
        }

        $academicYear = $this->academicYearService->getActiveYear();
        $academicYearId = (int) ($academicYear['id'] ?? 0);
        $activeTeachingTypeId = (int) ($filters['teaching_type_id'] ?? 0);
        $statsStmt = $this->db->prepare(
            "SELECT
                (SELECT COUNT(*)
                 FROM subjects s
                 LEFT JOIN teaching_types tt ON tt.id = s.teaching_type_id
                 WHERE ((? = 0 AND (tt.actif = 1 OR s.teaching_type_id IS NULL))
                        OR s.teaching_type_id = ?)) AS total_subjects,
                (SELECT COUNT(*)
                 FROM subjects s
                 LEFT JOIN teaching_types tt ON tt.id = s.teaching_type_id
                 WHERE s.status = 1
                   AND ((? = 0 AND (tt.actif = 1 OR s.teaching_type_id IS NULL))
                        OR s.teaching_type_id = ?)) AS active_subjects,
                (SELECT COUNT(*)
                 FROM subject_groups sg
                 LEFT JOIN teaching_types tt ON tt.id = sg.teaching_type_id
                 WHERE sg.status = 1
                   AND ((? = 0 AND (tt.actif = 1 OR sg.teaching_type_id IS NULL))
                        OR sg.teaching_type_id = ?)) AS subject_groups,
                (SELECT COUNT(DISTINCT sc.class_id)
                 FROM subject_classes sc
                 JOIN subjects s ON s.id = sc.subject_id AND s.status = 1
                 JOIN classes c ON c.id = sc.class_id AND c.status = 1
                 LEFT JOIN teaching_types subject_tt ON subject_tt.id = s.teaching_type_id
                 LEFT JOIN teaching_types class_tt ON class_tt.id = c.teaching_type_id
                 WHERE sc.academic_year_id = ?
                   AND ((? = 0
                         AND (subject_tt.actif = 1 OR s.teaching_type_id IS NULL)
                         AND (class_tt.actif = 1 OR c.teaching_type_id IS NULL))
                        OR (s.teaching_type_id = ? AND c.teaching_type_id = ?))) AS associated_classes"
        );
        $statsStmt->execute([
            $activeTeachingTypeId,
            $activeTeachingTypeId,
            $activeTeachingTypeId,
            $activeTeachingTypeId,
            $activeTeachingTypeId,
            $activeTeachingTypeId,
            $academicYearId,
            $activeTeachingTypeId,
            $activeTeachingTypeId,
            $activeTeachingTypeId,
        ]);
        $subjectStats = $statsStmt->fetch(PDO::FETCH_ASSOC);

                $classesStmt = $this->db->prepare("SELECT c.id, c.nom, c.teaching_type_id, c.teaching_form_id, c.department_id, c.section_id
                                                                                     FROM classes c
                                                                                     LEFT JOIN departments d ON c.department_id = d.id
                                                                                     LEFT JOIN cycles cy ON c.cycle_id = cy.id
                                                                                     LEFT JOIN sections sec ON c.section_id = sec.id
                                                                                     LEFT JOIN teaching_types tt ON c.teaching_type_id = tt.id
                                                                                     WHERE c.status = 1
                                                                                         AND (c.department_id IS NULL OR d.status = 1)
                                                                                         AND (c.cycle_id IS NULL OR cy.status = 1)
                                                                                         AND (c.section_id IS NULL OR sec.status = 1)
                                                                                         AND (c.teaching_type_id IS NULL OR tt.actif = 1)
                                                                                         AND EXISTS (
                                                                                                 SELECT 1 FROM students st
                                                                                                 WHERE st.class_id = c.id
                                                                                                     AND st.academic_year_id = ?
                                                                                                     AND st.status = 'Inscrit'
                                                                                                     AND st.actif = 1
                                                                                                     AND st.is_withdrawn = 0
                                                                                         )
                                                                                     ORDER BY c.nom ASC");
                $classesStmt->execute([$academicYearId]);
                $classes = $classesStmt->fetchAll(PDO::FETCH_ASSOC);
        $subjectBulkClasses = $this->db->prepare(
            "SELECT c.id, c.nom
             FROM classes c
             LEFT JOIN departments d ON c.department_id = d.id
             LEFT JOIN cycles cy ON c.cycle_id = cy.id
             LEFT JOIN sections sec ON c.section_id = sec.id
             LEFT JOIN teaching_types tt ON c.teaching_type_id = tt.id
             WHERE c.status = 1
               AND (c.department_id IS NULL OR d.status = 1)
               AND (c.cycle_id IS NULL OR cy.status = 1)
               AND (c.section_id IS NULL OR sec.status = 1)
               AND (c.teaching_type_id IS NULL OR tt.actif = 1)
                 AND EXISTS (
                     SELECT 1 FROM students st
                     WHERE st.class_id = c.id
                       AND st.academic_year_id = ?
                       AND st.status = 'Inscrit'
                       AND st.actif = 1
                       AND st.is_withdrawn = 0
                 )
               ORDER BY c.nom ASC"
        );
        $subjectBulkClasses->execute([$academicYearId]);
        $subjectBulkClasses = $subjectBulkClasses->fetchAll(PDO::FETCH_ASSOC);
        $teachingForms = $this->db->query("SELECT id, nom, code, teaching_type_id FROM teaching_forms WHERE status = 1 ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        $departments = $this->db->query("SELECT d.id, d.nom, d.teaching_type_id, d.teaching_form_id FROM departments d LEFT JOIN teaching_types tt ON d.teaching_type_id = tt.id WHERE d.status = 1 AND (d.teaching_type_id IS NULL OR tt.actif = 1) ORDER BY d.nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        $sections = $this->db->query("SELECT id, nom FROM sections WHERE status = 1 ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        include __DIR__ . '/../Views/subjects/index.php';
    }

    public function export()
    {
        [$subjects] = $this->fetchSubjectsFromFilters();

        $settingsStore = new \App\Services\SettingsStore($this->db);
        $logoManager = \App\Core\LogoManager::getInstance($this->db);
        
        $school_name = $settingsStore->get('school_name', 'NotesMaster');
        $logo_base64 = $logoManager->hasLogo() ? $logoManager->getLogoBase64() : '';
        $title = "Registre des matières";

        ob_start();
        include __DIR__ . '/../Views/subjects/templates/export_pdf_subject.php';
        
        $html = ob_get_clean();

        $this->streamPdf($html, "Registre_Matieres_" . date('Y-m-d') . ".pdf");
    }

    public function exportExcel()
    {
        PermissionManager::requirePermission('manage_subjects');

        [$subjects] = $this->fetchSubjectsFromFilters();

        while (ob_get_level()) {
            ob_end_clean();
        }
        ini_set('memory_limit', '512M');

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Matières');

        $headers = [
            'A1' => 'Matière',
            'B1' => 'Coef',
            'C1' => 'Groupe',
            'D1' => 'Classes concernées',
            'E1' => 'VHm',
            'F1' => 'VHp',
            'G1' => 'TH(Max)',
            'H1' => 'Observations'
        ];

        foreach ($headers as $cell => $value) {
            $sheet->setCellValue($cell, $value);
        }

        $headerStyle = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 11
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1F4E78']
            ],
            'alignment' => [
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT
            ]
        ];
        $sheet->getStyle('A1:H1')->applyFromArray($headerStyle);
        $sheet->getStyle('B1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('E1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('F1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle('G1')->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $row = 2;
        foreach ($subjects as $s) {
            $nom = $s['nom'] ?? '';
            $coef = is_numeric($s['coefficient']) ? (float)$s['coefficient'] : 1;
            
            $groupe = !empty($s['subject_group_libelle']) 
                ? $s['subject_group_libelle'] 
                : (!empty($s['groupe']) ? $s['groupe'] : '-');
                
            $classes = !empty($s['classes_list']) ? $s['classes_list'] : '-';
            $vhm = (!empty($s['vhm']) || (isset($s['vhm']) && is_numeric($s['vhm']))) ? (float)$s['vhm'] : null;
            $vhp = (!empty($s['vhp']) || (isset($s['vhp']) && is_numeric($s['vhp']))) ? (float)$s['vhp'] : null;
            $thMax = (!empty($s['th_max']) || (isset($s['th_max']) && is_numeric($s['th_max']))) ? (float)$s['th_max'] : null;
            $observations = !empty($s['observations']) ? $s['observations'] : '';

            $sheet->setCellValue("A{$row}", $nom);
            $sheet->setCellValue("B{$row}", $coef);
            $sheet->setCellValue("C{$row}", $groupe);
            $sheet->setCellValue("D{$row}", $classes);

            if ($vhm !== null) {
                $sheet->setCellValue("E{$row}", $vhm);
                $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode('#,##0');
            } else {
                $sheet->setCellValue("E{$row}", '');
            }

            if ($vhp !== null) {
                $sheet->setCellValue("F{$row}", $vhp);
                $sheet->getStyle("F{$row}")->getNumberFormat()->setFormatCode('#,##0');
            } else {
                $sheet->setCellValue("F{$row}", '');
            }

            if ($thMax !== null) {
                $sheet->setCellValue("G{$row}", $thMax);
                $sheet->getStyle("G{$row}")->getNumberFormat()->setFormatCode('#,##0');
            } else {
                $sheet->setCellValue("G{$row}", '');
            }

            $sheet->setCellValue("H{$row}", $observations);

            $sheet->getStyle("B{$row}")->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);

            $sheet->getStyle("D{$row}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("H{$row}")->getAlignment()->setWrapText(true);

            $row++;
        }

        $lastDataRow = $row - 1;

        // Ligne du Total VHm
        $sheet->setCellValue("A{$row}", 'TOTAL VHm');
        if ($lastDataRow >= 2) {
            $sheet->setCellValue("E{$row}", "=SUM(E2:E{$lastDataRow})");
        } else {
            $sheet->setCellValue("E{$row}", 0);
        }

        $totalStyle = [
            'font' => [
                'bold' => true,
                'size' => 11
            ],
            'borders' => [
                'top' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN],
                'bottom' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_DOUBLE]
            ],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F2F4F7']
            ]
        ];
        $sheet->getStyle("A{$row}:H{$row}")->applyFromArray($totalStyle);
        $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("E{$row}")->getNumberFormat()->setFormatCode('#,##0');

        if ($lastDataRow >= 2) {
            $sheet->setAutoFilter("A1:H{$lastDataRow}");
        }
        $sheet->freezePane('A2');

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = "matieres_etablissement_" . date('Y-m-d') . ".xlsx";

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    protected function streamPdf(string $html, string $filename)
    {
        // Nettoyage complet des tampons de sortie
        while (ob_get_level()) {
            ob_end_clean();
        }

        $options = new \Dompdf\Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'Helvetica');

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');

        try {
            $dompdf->render();
            $dompdf->stream($filename, ["Attachment" => true]);
        } catch (\Throwable $e) {
            echo "Erreur lors de la génération du PDF : " . $e->getMessage();
        }
        exit;
    }

    public function create()
    {
        // Sécurité RBAC : Accès réservé aux administrateurs
        PermissionManager::requirePermission('manage_subjects');
        
        $classes = $this->db->query("SELECT c.id, c.nom, c.teaching_type_id, COALESCE(d.teaching_form_id, c.teaching_form_id) AS teaching_form_id, c.section_id FROM classes c LEFT JOIN departments d ON c.department_id = d.id LEFT JOIN cycles cy ON c.cycle_id = cy.id LEFT JOIN sections sec ON c.section_id = sec.id LEFT JOIN teaching_types tt ON c.teaching_type_id = tt.id WHERE c.status = 1 AND (c.department_id IS NULL OR d.status = 1) AND (c.cycle_id IS NULL OR cy.status = 1) AND (c.section_id IS NULL OR sec.status = 1) AND (c.teaching_type_id IS NULL OR tt.actif = 1) ORDER BY c.nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        $sections = $this->db->query("SELECT id, nom FROM sections WHERE status = 1 ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        $teachingTypes = $this->db->query("SELECT id, nom, code FROM teaching_types WHERE actif = 1 ORDER BY position ASC, nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        $teachingForms = $this->db->query("SELECT id, nom, code, teaching_type_id FROM teaching_forms WHERE status = 1 ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        $deptQuery = "SELECT d.id, d.nom, d.teaching_type_id, d.teaching_form_id FROM departments d LEFT JOIN teaching_types tt ON d.teaching_type_id = tt.id WHERE d.status = 1 AND (d.teaching_type_id IS NULL OR tt.actif = 1) ORDER BY d.nom ASC";
        $departments = $this->db->query($deptQuery)->fetchAll(PDO::FETCH_ASSOC);
        $colCheck = $this->db->query("SHOW COLUMNS FROM subject_groups LIKE 'teaching_form_id'")->fetchColumn();
        if ($colCheck) {
            $subjectGroups = $this->db->query("SELECT id, libelle, teaching_type_id, teaching_form_id, section_id FROM subject_groups WHERE status = 1 ORDER BY libelle ASC")->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $subjectGroups = $this->db->query("SELECT id, libelle, teaching_type_id FROM subject_groups WHERE status = 1 ORDER BY libelle ASC")->fetchAll(PDO::FETCH_ASSOC);
        }
        include __DIR__ . '/../Views/subjects/create.php';
    }

    public function store()
    {
        // Sécurité RBAC : Accès réservé aux administrateurs
        PermissionManager::requirePermission('manage_subjects');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /subjects/create');
            exit;
        }

        if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', __('session_expired_retry') ?? 'Session expirée ou requête invalide.');
            header('Location: /subjects/create');
            exit;
        }

        $nom = trim($_POST['nom'] ?? '');
        $coeff = (int) ($_POST['coefficient'] ?? 1);
        $vhm = (isset($_POST['vhm']) && $_POST['vhm'] !== '' && is_numeric($_POST['vhm'])) ? (float) $_POST['vhm'] : null;
        $vhp = (isset($_POST['vhp']) && $_POST['vhp'] !== '' && is_numeric($_POST['vhp'])) ? (float) $_POST['vhp'] : null;
        $th_max = (isset($_POST['th_max']) && $_POST['th_max'] !== '' && is_numeric($_POST['th_max'])) ? (float) $_POST['th_max'] : null;
        $observations = (isset($_POST['observations']) && trim($_POST['observations']) !== '') ? trim($_POST['observations']) : null;
        $subject_group_id = !empty($_POST['subject_group_id']) ? (int) $_POST['subject_group_id'] : null;
        $groupe = trim($_POST['groupe'] ?? 'Groupe 1');
        $teaching_type_id = !empty($_POST['teaching_type_id']) ? (int) $_POST['teaching_type_id'] : null;
        $teaching_form_id = !empty($_POST['teaching_form_id']) ? (int) $_POST['teaching_form_id'] : null;
        $section_id = !empty($_POST['section_id']) ? (int) $_POST['section_id'] : null;
        $classes_ids = array_values(array_unique(array_map('intval', $_POST['classes'] ?? [])));
        $submittedClassCoefficients = is_array($_POST['class_coefficients'] ?? null) ? $_POST['class_coefficients'] : [];
        $classCoefficients = [];
        $invalidClassCoefficient = false;
        foreach ($classes_ids as $classId) {
            $rawCoefficient = $submittedClassCoefficients[$classId] ?? $coeff;
            $classCoefficient = filter_var($rawCoefficient, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($classCoefficient === false) {
                $invalidClassCoefficient = true;
                break;
            }
            $classCoefficients[$classId] = $classCoefficient;
        }
        
        error_log("[SubjectController::store] POST data received: nom='$nom', tt=$teaching_type_id, tf=$teaching_form_id, grp=$subject_group_id, classes_count=" . count($classes_ids));
        $code_uv = !empty($_POST['code_uv']) ? trim($_POST['code_uv']) : null;
        $code_ue = !empty($_POST['code_ue']) ? trim($_POST['code_ue']) : null;

        if ($teaching_type_id) {
            $stmtTt = $this->db->prepare("SELECT code FROM teaching_types WHERE id = ?");
            $stmtTt->execute([$teaching_type_id]);
            $ttCode = $stmtTt->fetchColumn();
            if ($ttCode !== 'LMD') {
                $code_uv = null;
                $code_ue = null;
            }
        } else {
            $code_uv = null;
            $code_ue = null;
        }

        $reloadCreateView = function (?string $errorMessage, bool $duplicateWarning = false) use ($nom, $coeff, $vhm, $vhp, $th_max, $observations, $subject_group_id, $teaching_type_id, $teaching_form_id, $section_id, $classes_ids, $classCoefficients, $code_uv, $code_ue) {
            $error = $errorMessage;
            $class_coefficients = $classCoefficients;
            $duplicate_warning = $duplicateWarning;
            $classes = $this->db->query("SELECT c.id, c.nom, c.teaching_type_id, COALESCE(d.teaching_form_id, c.teaching_form_id) AS teaching_form_id, c.section_id FROM classes c LEFT JOIN departments d ON c.department_id = d.id LEFT JOIN cycles cy ON c.cycle_id = cy.id LEFT JOIN sections sec ON c.section_id = sec.id LEFT JOIN teaching_types tt ON c.teaching_type_id = tt.id WHERE c.status = 1 AND (c.department_id IS NULL OR d.status = 1) AND (c.cycle_id IS NULL OR cy.status = 1) AND (c.section_id IS NULL OR sec.status = 1) AND (c.teaching_type_id IS NULL OR tt.actif = 1) ORDER BY c.nom ASC")->fetchAll(PDO::FETCH_ASSOC);
            $sections = $this->db->query("SELECT id, nom FROM sections WHERE status = 1 ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
            $teachingTypes = $this->db->query("SELECT id, nom, code FROM teaching_types WHERE actif = 1 ORDER BY position ASC, nom ASC")->fetchAll(PDO::FETCH_ASSOC);
            $teachingForms = $this->db->query("SELECT id, nom, code, teaching_type_id FROM teaching_forms WHERE status = 1 ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
            $deptQuery = "SELECT d.id, d.nom, d.teaching_type_id, d.teaching_form_id FROM departments d LEFT JOIN teaching_types tt ON d.teaching_type_id = tt.id WHERE d.status = 1 AND (d.teaching_type_id IS NULL OR tt.actif = 1) ORDER BY d.nom ASC";
            $departments = $this->db->query($deptQuery)->fetchAll(PDO::FETCH_ASSOC);
            $colCheck = $this->db->query("SHOW COLUMNS FROM subject_groups LIKE 'teaching_form_id'")->fetchColumn();
            if ($colCheck) {
                $subjectGroups = $this->db->query("SELECT id, libelle, teaching_type_id, teaching_form_id, section_id FROM subject_groups WHERE status = 1 ORDER BY libelle ASC")->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $subjectGroups = $this->db->query("SELECT id, libelle, teaching_type_id FROM subject_groups WHERE status = 1 ORDER BY libelle ASC")->fetchAll(PDO::FETCH_ASSOC);
            }
            include __DIR__ . '/../Views/subjects/create.php';
        };

        if (empty($nom) || empty($classes_ids)) {
            $reloadCreateView(__('subject_name_and_class_required'));
            return;
        }

        if ($invalidClassCoefficient) {
            $reloadCreateView(__('class_coefficient_invalid'));
            return;
        }

        if (empty($teaching_type_id) || empty($teaching_form_id) || empty($section_id)) {
            $reloadCreateView("Veuillez sélectionner un type, une forme et une section d’enseignement.");
            return;
        }

        $stmtCheckTt = $this->db->prepare("SELECT id FROM teaching_types WHERE id = ? AND actif = 1");
        $stmtCheckTt->execute([$teaching_type_id]);
        if (!$stmtCheckTt->fetchColumn()) {
            $reloadCreateView("Le type d’enseignement sélectionné est invalide ou inactif.");
            return;
        }

        $stmtCheckTf = $this->db->prepare("SELECT id FROM teaching_forms WHERE id = ? AND status = 1 AND teaching_type_id = ?");
        $stmtCheckTf->execute([$teaching_form_id, $teaching_type_id]);
        if (!$stmtCheckTf->fetchColumn()) {
            $reloadCreateView("La forme d’enseignement sélectionnée est invalide ou inactive pour ce type d’enseignement.");
            return;
        }

        $stmtCheckSection = $this->db->prepare("SELECT id FROM sections WHERE id = ? AND status = 1");
        $stmtCheckSection->execute([$section_id]);
        if (!$stmtCheckSection->fetchColumn()) {
            $reloadCreateView(__('invalid_active_section'));
            return;
        }

        if (empty($subject_group_id)) {
            $reloadCreateView("Le champ Groupe de matières est obligatoire.");
            return;
        }

        $stmtCheckGrp = $this->db->prepare("SELECT id, teaching_type_id, teaching_form_id, section_id, libelle FROM subject_groups WHERE id = ? AND status = 1");
        $stmtCheckGrp->execute([$subject_group_id]);
        $grpData = $stmtCheckGrp->fetch(PDO::FETCH_ASSOC);
        if (!$grpData || (int) $grpData['teaching_type_id'] !== $teaching_type_id
            || (int) $grpData['teaching_form_id'] !== $teaching_form_id
            || (int) $grpData['section_id'] !== $section_id) {
            $reloadCreateView(__('subject_group_scope_mismatch'));
            return;
        }
        $groupe = $grpData['libelle'];

        $placeholders = implode(',', array_fill(0, count($classes_ids), '?'));
        $stmtCheckClasses = $this->db->prepare("SELECT id, nom, teaching_type_id, teaching_form_id, section_id FROM classes WHERE status = 1 AND id IN ($placeholders)");
        $stmtCheckClasses->execute($classes_ids);
        $fetchedClasses = $stmtCheckClasses->fetchAll(PDO::FETCH_ASSOC);
        if (count($fetchedClasses) !== count($classes_ids)) {
            $reloadCreateView("Une ou plusieurs classes sélectionnées sont invalides.");
            return;
        }

        foreach ($fetchedClasses as $class) {
            if (($class['teaching_type_id'] !== null && (int) $class['teaching_type_id'] !== $teaching_type_id)
                || ($class['teaching_form_id'] !== null && (int) $class['teaching_form_id'] !== $teaching_form_id)
                || (int) $class['section_id'] !== $section_id) {
                $reloadCreateView(__('classes_must_match_section'));
                return;
            }
        }

        $academicYearId = $this->academicYearService->getActiveYearId();
        if ($academicYearId <= 0) {
            $reloadCreateView("Aucune année académique active n’est configurée.");
            return;
        }

        $duplicateClasses = $this->findDuplicateClassesForSubjectName($nom, $classes_ids, null, $academicYearId);
        if (!empty($duplicateClasses)) {
            $reloadCreateView(__('subject_duplicate_warning', ['classes' => implode(', ', $duplicateClasses)]), true);
            return;
        }

        try {
            $this->db->beginTransaction();

            $classPlaceholders = implode(',', array_fill(0, count($classes_ids), '?'));
            $lockClasses = $this->db->prepare("SELECT id, teaching_type_id, teaching_form_id, section_id FROM classes WHERE status = 1 AND id IN ($classPlaceholders) ORDER BY id FOR UPDATE");
            $lockClasses->execute($classes_ids);
            $lockedClasses = $lockClasses->fetchAll(PDO::FETCH_ASSOC);
            if (count($lockedClasses) !== count($classes_ids)) {
                throw new \RuntimeException('Une ou plusieurs classes ont changé pendant la création.');
            }
            foreach ($lockedClasses as $class) {
                if (($class['teaching_type_id'] !== null && (int) $class['teaching_type_id'] !== $teaching_type_id)
                    || ($class['teaching_form_id'] !== null && (int) $class['teaching_form_id'] !== $teaching_form_id)
                    || (int) $class['section_id'] !== $section_id) {
                    $this->db->rollBack();
                    $reloadCreateView(__('classes_must_match_section'));
                    return;
                }
            }

            $setMissingClassForms = $this->db->prepare("UPDATE classes SET teaching_form_id = ? WHERE status = 1 AND id IN ($classPlaceholders) AND teaching_form_id IS NULL");
            $setMissingClassForms->execute(array_merge([$teaching_form_id], $classes_ids));

            $duplicateClasses = $this->findDuplicateClassesForSubjectName($nom, $classes_ids, null, $academicYearId);
            if (!empty($duplicateClasses)) {
                $this->db->rollBack();
                $reloadCreateView(__('subject_duplicate_warning', ['classes' => implode(', ', $duplicateClasses)]), true);
                return;
            }

            $userId = $this->resolveCurrentUserId();
            $commonCompetencies = is_array($_POST['competencies'] ?? null) ? $_POST['competencies'] : [];
            $createdCount = 0;

            $hasTeachingFormInSubjects = $this->hasColumn('subjects', 'teaching_form_id');
            $subjectFields = ['nom', 'coefficient', 'groupe', 'subject_group_id', 'teaching_type_id'];
            if ($hasTeachingFormInSubjects) {
                $subjectFields[] = 'teaching_form_id';
            }
            $subjectFields = array_merge($subjectFields, ['code_uv', 'code_ue', 'vhm', 'vhp', 'th_max', 'observations']);
            $subjectPlaceholders = implode(',', array_fill(0, count($subjectFields), '?'));
            $stmtInsertSub = $this->db->prepare("INSERT INTO subjects (" . implode(', ', $subjectFields) . ") VALUES (" . $subjectPlaceholders . ")");
            $stmtInsertSC = $this->db->prepare("INSERT INTO subject_classes (subject_id, class_id, academic_year_id) VALUES (?, ?, ?)");
            $stmtInsertSGA = $this->db->prepare("INSERT IGNORE INTO subject_group_assignments (subject_id, subject_group_id) VALUES (?, ?)");
            $stmtInsertComp = $this->db->prepare("INSERT INTO competencies (subject_id, libelle, position, created_by) VALUES (?, ?, ?, ?)");

            foreach ($classes_ids as $cid) {
                $subjectValues = [$nom, $classCoefficients[$cid] ?? $coeff, $groupe, $subject_group_id, $teaching_type_id];
                if ($hasTeachingFormInSubjects) {
                    $subjectValues[] = $teaching_form_id;
                }
                $subjectValues = array_merge($subjectValues, [$code_uv, $code_ue, $vhm, $vhp, $th_max, $observations]);
                $stmtInsertSub->execute($subjectValues);

                $subject_id = (int) $this->db->lastInsertId();
                if ($subject_id <= 0) {
                    throw new \RuntimeException("Impossible de récupérer l'identifiant unique de la matière pour la classe ID $cid.");
                }

                $stmtInsertSC->execute([$subject_id, (int) $cid, $academicYearId]);

                if ($subject_group_id) {
                    $stmtInsertSGA->execute([$subject_id, $subject_group_id]);
                }

                foreach ($commonCompetencies as $index => $libelle) {
                    $trimmedLib = trim((string) $libelle);
                    if ($trimmedLib !== '') {
                        $stmtInsertComp->execute([$subject_id, $trimmedLib, $index + 1, $userId]);
                    }
                }

                $createdCount++;
            }

            $this->db->commit();

            $successMsg = $createdCount > 1
                ? "La matière « {$nom} » a été désolidarisée et créée individuellement pour {$createdCount} classes."
                : __('subject_created_success');

            Session::setFlash('success', $successMsg);
            header('Location: /subjects');
            exit;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log("[SubjectController::store] Erreur création désolidarisée : " . $e->getMessage());
            $errorMessage = (defined('DEBUG_MODE') && DEBUG_MODE === true)
                ? 'Erreur technique: ' . $e->getMessage()
                : __('server_error_subject_creation');
            $reloadCreateView($errorMessage);
            return;
        }
    }

    public function edit($id)
    {
        \App\Core\PermissionManager::requirePermission('manage_subjects');

        $stmt = $this->db->prepare("SELECT * FROM subjects WHERE id = ?");
        $stmt->execute([$id]);
        $subject = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$subject) {
            header("Location: /subjects");
            exit;
        }

        // Récupérer l'année académique sélectionnée ou utiliser l'année active par défaut
        $selectedYearId = (int) ($_GET['academic_year_id'] ?? 0);
        if ($selectedYearId <= 0) {
            $selectedYearId = $this->academicYearService->getActiveYearId();
        }

        // Récupérer toutes les années académiques pour le sélecteur
        $academicYears = $this->db->query("SELECT id, nom, is_active FROM academic_years ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer les classes assignées pour l'année sélectionnée
        $stmt_assoc = $this->db->prepare("SELECT sc.class_id FROM subject_classes sc JOIN classes c ON c.id = sc.class_id AND c.status = 1 WHERE sc.subject_id = ? AND sc.academic_year_id = ?");
        $stmt_assoc->execute([$id, $selectedYearId]);
        $assigned_classes = $stmt_assoc->fetchAll(PDO::FETCH_COLUMN);

        $classes = $this->db->query("SELECT c.id, c.nom, c.teaching_type_id, COALESCE(d.teaching_form_id, c.teaching_form_id) AS teaching_form_id, c.section_id FROM classes c LEFT JOIN departments d ON c.department_id = d.id LEFT JOIN cycles cy ON c.cycle_id = cy.id LEFT JOIN sections sec ON c.section_id = sec.id LEFT JOIN teaching_types tt ON c.teaching_type_id = tt.id WHERE c.status = 1 AND (c.department_id IS NULL OR d.status = 1) AND (c.cycle_id IS NULL OR cy.status = 1) AND (c.section_id IS NULL OR sec.status = 1) AND (c.teaching_type_id IS NULL OR tt.actif = 1) ORDER BY c.nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        $teachingTypes = $this->db->query("SELECT id, nom, code FROM teaching_types WHERE actif = 1 ORDER BY position ASC, nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        $deptQuery = "SELECT d.id, d.nom, d.teaching_type_id FROM departments d LEFT JOIN teaching_types tt ON d.teaching_type_id = tt.id WHERE d.status = 1 AND (d.teaching_type_id IS NULL OR tt.actif = 1) ORDER BY d.nom ASC";
        $departments = $this->db->query($deptQuery)->fetchAll(PDO::FETCH_ASSOC);
        $subjectGroups = $this->db->query("SELECT id, libelle, teaching_type_id, teaching_form_id, section_id FROM subject_groups WHERE status = 1 ORDER BY libelle ASC")->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer les compétences existantes de la matière
        $stmtComp = $this->db->prepare("SELECT id, libelle, description, position FROM competencies WHERE subject_id = ? ORDER BY position, libelle");
        $stmtComp->execute([$id]);
        $existingCompetencies = $stmtComp->fetchAll(PDO::FETCH_ASSOC);

        include __DIR__ . '/../Views/subjects/edit.php';
    }

    public function update($id)
    {
        \App\Core\PermissionManager::requirePermission('manage_subjects');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
                Session::setFlash('error', __('session_expired_retry') ?? 'Session expirée ou requête invalide.');
                header('Location: /subjects/edit?id=' . (int) $id);
                exit;
            }

            $subjectStmt = $this->db->prepare('SELECT * FROM subjects WHERE id = ? AND status = 1 LIMIT 1');
            $subjectStmt->execute([(int) $id]);
            $subject = $subjectStmt->fetch(PDO::FETCH_ASSOC);
            if (!$subject) {
                Session::setFlash('error', __('subject_delete_failed'));
                header('Location: /subjects');
                exit;
            }

            $nom = trim($_POST['nom'] ?? '');
            $coeff = (int) ($_POST['coefficient'] ?? 1);
            $vhm = (isset($_POST['vhm']) && $_POST['vhm'] !== '' && is_numeric($_POST['vhm'])) ? (float) $_POST['vhm'] : null;
            $vhp = (isset($_POST['vhp']) && $_POST['vhp'] !== '' && is_numeric($_POST['vhp'])) ? (float) $_POST['vhp'] : null;
            $th_max = (isset($_POST['th_max']) && $_POST['th_max'] !== '' && is_numeric($_POST['th_max'])) ? (float) $_POST['th_max'] : null;
            $observations = (isset($_POST['observations']) && trim($_POST['observations']) !== '') ? trim($_POST['observations']) : null;
            $subject_group_id = !empty($_POST['subject_group_id'])
                ? (int) $_POST['subject_group_id']
                : (int) ($subject['subject_group_id'] ?? 0);
            $subject_group_id = $subject_group_id > 0 ? $subject_group_id : null;
            if (!$subject_group_id) {
                Session::setFlash('error', 'Le rattachement à un groupe de modules est obligatoire.');
                header('Location: /subjects/edit?id=' . (int) $id);
                exit;
            }
            $groupe = trim($_POST['groupe'] ?? 'Groupe 1');
            $teaching_type_id = !empty($_POST['teaching_type_id']) ? (int) $_POST['teaching_type_id'] : null;
            $classes_ids = array_values(array_unique(array_map('intval', $_POST['classes'] ?? [])));
            $academicYearId = (int) ($_POST['academic_year_id'] ?? $this->academicYearService->getActiveYearId());
            $legacyAssignmentsStmt = $this->db->prepare(
                'SELECT class_id, academic_year_id
                 FROM subject_classes
                 WHERE subject_id = ?
                 ORDER BY academic_year_id, class_id'
            );
            $legacyAssignmentsStmt->execute([(int) $id]);
            $legacyAssignments = $legacyAssignmentsStmt->fetchAll(PDO::FETCH_ASSOC);
            $legacyClassIds = array_values(array_unique(array_map(
                static fn(array $assignment): int => (int) $assignment['class_id'],
                $legacyAssignments
            )));
            $shouldSplitLegacySubject = count($legacyClassIds) > 1;

            $code_uv = !empty($_POST['code_uv']) ? trim($_POST['code_uv']) : null;
            $code_ue = !empty($_POST['code_ue']) ? trim($_POST['code_ue']) : null;
            if ($teaching_type_id) {
                $stmtTt = $this->db->prepare("SELECT code FROM teaching_types WHERE id = ?");
                $stmtTt->execute([$teaching_type_id]);
                $ttCode = $stmtTt->fetchColumn();
                if ($ttCode !== 'LMD') {
                    $code_uv = null;
                    $code_ue = null;
                }
            } else {
                $code_uv = null;
                $code_ue = null;
            }

            if ($subject_group_id) {
                $grpStmt = $this->db->prepare("SELECT libelle, teaching_type_id, teaching_form_id, section_id FROM subject_groups WHERE id = ? AND status = 1");
                $grpStmt->execute([$subject_group_id]);
                $grpData = $grpStmt->fetch(PDO::FETCH_ASSOC);
                if (!$grpData) {
                    Session::setFlash('error', 'Le groupe de matières sélectionné est invalide ou inactif.');
                    header('Location: /subjects/edit?id=' . (int) $id);
                    exit;
                }
                $groupe = $grpData['libelle'];
            }

            if (empty($nom) || empty($classes_ids)) {
                $error = \__('subject_name_and_one_class_required');
                $subject = ['id' => $id, 'nom' => $nom, 'coefficient' => $coeff, 'groupe' => $groupe, 'subject_group_id' => $subject_group_id, 'teaching_type_id' => $teaching_type_id, 'code_uv' => $code_uv, 'code_ue' => $code_ue, 'vhm' => $vhm, 'vhp' => $vhp, 'th_max' => $th_max, 'observations' => $observations];
                $assigned_classes = $classes_ids;
                $classes = $this->db->query("SELECT c.id, c.nom, c.teaching_type_id, COALESCE(d.teaching_form_id, c.teaching_form_id) AS teaching_form_id, c.section_id FROM classes c LEFT JOIN departments d ON c.department_id = d.id LEFT JOIN cycles cy ON c.cycle_id = cy.id LEFT JOIN sections sec ON c.section_id = sec.id LEFT JOIN teaching_types tt ON c.teaching_type_id = tt.id WHERE c.status = 1 AND (c.department_id IS NULL OR d.status = 1) AND (c.cycle_id IS NULL OR cy.status = 1) AND (c.section_id IS NULL OR sec.status = 1) AND (c.teaching_type_id IS NULL OR tt.actif = 1) ORDER BY c.nom ASC")->fetchAll(PDO::FETCH_ASSOC);
                $teachingTypes = $this->db->query("SELECT id, nom, code FROM teaching_types WHERE actif = 1 ORDER BY position ASC, nom ASC")->fetchAll(PDO::FETCH_ASSOC);
                $academicYears = $this->db->query("SELECT id, nom, is_active FROM academic_years ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
                $deptQuery = "SELECT d.id, d.nom, d.teaching_type_id FROM departments d LEFT JOIN teaching_types tt ON d.teaching_type_id = tt.id WHERE d.status = 1 AND (d.teaching_type_id IS NULL OR tt.actif = 1) ORDER BY d.nom ASC";
                $departments = $this->db->query($deptQuery)->fetchAll(PDO::FETCH_ASSOC);
                $subjectGroups = $this->db->query("SELECT id, libelle, teaching_type_id FROM subject_groups WHERE status = 1 ORDER BY libelle ASC")->fetchAll(PDO::FETCH_ASSOC);
                include __DIR__ . '/../Views/subjects/edit.php';
                return;
            }

            if (count($classes_ids) !== 1) {
                Session::setFlash('error', 'Une fiche de matière ne peut être rattachée qu’à une seule classe. Créez une fiche distincte pour chaque classe.');
                header('Location: /subjects/edit?id=' . (int) $id);
                exit;
            }

            $classPlaceholders = implode(',', array_fill(0, count($classes_ids), '?'));
            $classStmt = $this->db->prepare(
                "SELECT c.id, c.teaching_type_id,
                        COALESCE(d.teaching_form_id, c.teaching_form_id) AS teaching_form_id,
                        c.section_id
                 FROM classes c
                 LEFT JOIN departments d ON d.id = c.department_id
                 WHERE c.status = 1 AND c.id IN ($classPlaceholders)"
            );
            $classStmt->execute($classes_ids);
            $selectedClasses = $classStmt->fetchAll(PDO::FETCH_ASSOC);
            if (count($selectedClasses) !== count($classes_ids)) {
                Session::setFlash('error', 'La classe sélectionnée est invalide ou inactive.');
                header('Location: /subjects/edit?id=' . (int) $id);
                exit;
            }
            $selectedClass = $selectedClasses[0];
            if ((int) $selectedClass['teaching_type_id'] !== (int) $teaching_type_id) {
                Session::setFlash('error', 'Le type d’enseignement doit correspondre à celui de la classe.');
                header('Location: /subjects/edit?id=' . (int) $id);
                exit;
            }
            if (!$shouldSplitLegacySubject && $subject_group_id
                && (int) $selectedClass['teaching_type_id'] !== (int) $grpData['teaching_type_id']) {
                Session::setFlash('error', __('subject_group_scope_mismatch'));
                header('Location: /subjects/edit?id=' . (int) $id);
                exit;
            }

            $duplicateClasses = [];
            if ($shouldSplitLegacySubject) {
                foreach ($legacyAssignments as $assignment) {
                    $duplicateClasses = array_merge(
                        $duplicateClasses,
                        $this->findDuplicateClassesForSubjectName(
                            $nom,
                            [(int) $assignment['class_id']],
                            (int) $id,
                            (int) $assignment['academic_year_id']
                        )
                    );
                }
                if (!in_array((int) $classes_ids[0], $legacyClassIds, true)) {
                    $duplicateClasses = array_merge(
                        $duplicateClasses,
                        $this->findDuplicateClassesForSubjectName($nom, [(int) $classes_ids[0]], (int) $id, $academicYearId)
                    );
                }
                $duplicateClasses = array_values(array_unique($duplicateClasses));
            } else {
                $duplicateClasses = $this->findDuplicateAssignmentsForSubjectName($nom, (int) $id, (int) $classes_ids[0], $academicYearId);
            }
            if (!empty($duplicateClasses)) {
                $error = \__('subject_duplicate_warning', ['classes' => implode(', ', $duplicateClasses)]);
                $duplicate_warning = false;
                $selectedYearId = $academicYearId;
                $subjectStmt = $this->db->prepare("SELECT * FROM subjects WHERE id = ? LIMIT 1");
                $subjectStmt->execute([(int) $id]);
                $subject = $subjectStmt->fetch(PDO::FETCH_ASSOC) ?: [];
                $subject = array_merge($subject, [
                    'id' => $id,
                    'nom' => $nom,
                    'coefficient' => $coeff,
                    'groupe' => $groupe,
                    'subject_group_id' => $subject_group_id,
                    'teaching_type_id' => $teaching_type_id,
                    'code_uv' => $code_uv,
                    'code_ue' => $code_ue,
                    'vhm' => $vhm,
                    'vhp' => $vhp,
                    'th_max' => $th_max,
                    'observations' => $observations,
                ]);
                $assigned_classes = $classes_ids;
                $classes = $this->db->query("SELECT c.id, c.nom, c.teaching_type_id, c.teaching_form_id, c.section_id FROM classes c LEFT JOIN departments d ON c.department_id = d.id LEFT JOIN cycles cy ON c.cycle_id = cy.id LEFT JOIN sections sec ON c.section_id = sec.id LEFT JOIN teaching_types tt ON c.teaching_type_id = tt.id WHERE c.status = 1 AND (c.department_id IS NULL OR d.status = 1) AND (c.cycle_id IS NULL OR cy.status = 1) AND (c.section_id IS NULL OR sec.status = 1) AND (c.teaching_type_id IS NULL OR tt.actif = 1) ORDER BY c.nom ASC")->fetchAll(PDO::FETCH_ASSOC);
                $teachingTypes = $this->db->query("SELECT id, nom, code FROM teaching_types WHERE actif = 1 ORDER BY position ASC, nom ASC")->fetchAll(PDO::FETCH_ASSOC);
                $academicYears = $this->db->query("SELECT id, nom, is_active FROM academic_years ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
                $deptQuery = "SELECT d.id, d.nom, d.teaching_type_id FROM departments d LEFT JOIN teaching_types tt ON d.teaching_type_id = tt.id WHERE d.status = 1 AND (d.teaching_type_id IS NULL OR tt.actif = 1) ORDER BY d.nom ASC";
                $departments = $this->db->query($deptQuery)->fetchAll(PDO::FETCH_ASSOC);
                $subjectGroups = $this->db->query("SELECT id, libelle, teaching_type_id, teaching_form_id, section_id FROM subject_groups WHERE status = 1 ORDER BY libelle ASC")->fetchAll(PDO::FETCH_ASSOC);
                $competenciesStmt = $this->db->prepare("SELECT id, libelle, description, position FROM competencies WHERE subject_id = ? ORDER BY position, libelle");
                $competenciesStmt->execute([(int) $id]);
                $existingCompetencies = $competenciesStmt->fetchAll(PDO::FETCH_ASSOC);
                include __DIR__ . '/../Views/subjects/edit.php';
                return;
            }

            try {
                $this->db->beginTransaction();

                $lockedAssignmentsStmt = $this->db->prepare(
                    'SELECT class_id, academic_year_id
                     FROM subject_classes
                     WHERE subject_id = ?
                     ORDER BY academic_year_id, class_id
                     FOR UPDATE'
                );
                $lockedAssignmentsStmt->execute([(int) $id]);
                $currentAssignments = $lockedAssignmentsStmt->fetchAll(PDO::FETCH_ASSOC);
                $currentClassIds = array_values(array_unique(array_map(
                    static fn(array $assignment): int => (int) $assignment['class_id'],
                    $currentAssignments
                )));
                $splitLegacy = count($currentClassIds) > 1;

                $classLock = $this->db->prepare(
                    'SELECT c.id, c.teaching_type_id,
                            COALESCE(d.teaching_form_id, c.teaching_form_id) AS teaching_form_id,
                            c.section_id
                     FROM classes c
                     LEFT JOIN departments d ON d.id = c.department_id
                     WHERE c.id = ? AND c.status = 1
                     FOR UPDATE'
                );
                $classLock->execute([(int) $classes_ids[0]]);
                $selectedClass = $classLock->fetch(PDO::FETCH_ASSOC);
                if (!$selectedClass) {
                    throw new \RuntimeException('La classe sélectionnée est inactive ou introuvable.');
                }
                if ($splitLegacy !== $shouldSplitLegacySubject) {
                    throw new \RuntimeException('Les rattachements de la matière ont changé. Rechargez la page avant de réessayer.');
                }
                $duplicateClasses = [];
                if ($splitLegacy) {
                    foreach ($currentAssignments as $assignment) {
                        $duplicateClasses = array_merge(
                            $duplicateClasses,
                            $this->findDuplicateClassesForSubjectName(
                                $nom,
                                [(int) $assignment['class_id']],
                                (int) $id,
                                (int) $assignment['academic_year_id']
                            )
                        );
                    }
                    if (!in_array((int) $classes_ids[0], $currentClassIds, true)) {
                        $duplicateClasses = array_merge(
                            $duplicateClasses,
                            $this->findDuplicateClassesForSubjectName($nom, [(int) $classes_ids[0]], (int) $id, $academicYearId)
                        );
                    }
                    $duplicateClasses = array_values(array_unique($duplicateClasses));
                } else {
                    $duplicateClasses = $this->findDuplicateAssignmentsForSubjectName($nom, (int) $id, (int) $classes_ids[0], $academicYearId);
                }
                if (!empty($duplicateClasses)) {
                    $this->db->rollBack();
                    Session::setFlash('error', __('subject_duplicate_warning', ['classes' => implode(', ', $duplicateClasses)]));
                    header('Location: /subjects/edit?id=' . (int) $id);
                    exit;
                }

                $requestedSubjectGroupId = (int) $subject_group_id;
                $groupByClass = [
                    (int) $classes_ids[0] => $this->resolveSubjectGroupForClass(
                        $requestedSubjectGroupId,
                        $selectedClass,
                        (int) $teaching_type_id
                    ),
                ];
                $selectedGroup = $groupByClass[(int) $classes_ids[0]];
                $subject_group_id = (int) $selectedGroup['id'];
                $groupe = (string) $selectedGroup['libelle'];

                $subjectFieldSql = ['nom = ?', 'coefficient = ?', 'groupe = ?', 'subject_group_id = ?', 'teaching_type_id = ?'];
                if ($this->hasColumn('subjects', 'teaching_form_id')) {
                    $subjectFieldSql[] = 'teaching_form_id = ?';
                }
                $subjectFieldSql[] = 'code_uv = ?';
                $subjectFieldSql[] = 'code_ue = ?';
                $subjectFieldSql[] = 'vhm = ?';
                $subjectFieldSql[] = 'vhp = ?';
                $subjectFieldSql[] = 'th_max = ?';
                $subjectFieldSql[] = 'observations = ?';
                $updateValues = [$nom, $coeff, $groupe, $subject_group_id, $teaching_type_id];
                if ($this->hasColumn('subjects', 'teaching_form_id')) {
                    $updateValues[] = $selectedGroup['teaching_form_id'];
                }
                $updateValues = array_merge($updateValues, [$code_uv, $code_ue, $vhm, $vhp, $th_max, $observations, $id]);
                $stmt = $this->db->prepare("UPDATE subjects SET " . implode(', ', $subjectFieldSql) . ' WHERE id = ?');
                $stmt->execute($updateValues);

                $groupLinkDelete = $this->db->prepare("DELETE FROM subject_group_assignments WHERE subject_id = ?");
                $groupLinkDelete->execute([$id]);
                if ($subject_group_id) {
                    $groupLinkInsert = $this->db->prepare("INSERT INTO subject_group_assignments (subject_id, subject_group_id) VALUES (?, ?)");
                    $groupLinkInsert->execute([$id, $subject_group_id]);
                }

                // Mise à jour des compétences
                $competencies = $_POST['competencies'] ?? [];
                
                // Supprimer les compétences existantes de cette matière
                $delCompStmt = $this->db->prepare("DELETE FROM competencies WHERE subject_id = ?");
                $delCompStmt->execute([$id]);
                
                // Réinsérer les nouvelles compétences
                if (!empty($competencies) && is_array($competencies)) {
                    $compStmt = $this->db->prepare("INSERT INTO competencies (subject_id, libelle, position, created_by) VALUES (?, ?, ?, ?)");
                    $userId = $this->resolveCurrentUserId();
                    foreach ($competencies as $index => $libelle) {
                        $libelle = trim($libelle);
                        if (!empty($libelle)) {
                            $compStmt->execute([$id, $libelle, $index + 1, $userId]);
                        }
                    }
                }

                if ($splitLegacy) {
                    $originalSubjectId = (int) $id;
                    $classSubjectIds = [(int) $classes_ids[0] => $originalSubjectId];
                    $classesToLock = array_values(array_unique(array_merge($currentClassIds, [(int) $classes_ids[0]])));
                    $classPlaceholders = implode(',', array_fill(0, count($classesToLock), '?'));
                    $classDetailsStmt = $this->db->prepare(
                        "SELECT c.id, c.teaching_type_id,
                                COALESCE(d.teaching_form_id, c.teaching_form_id) AS teaching_form_id,
                                c.section_id
                         FROM classes c
                         LEFT JOIN departments d ON d.id = c.department_id
                         WHERE c.id IN ($classPlaceholders)
                         ORDER BY c.id
                         FOR UPDATE"
                    );
                    $classDetailsStmt->execute($classesToLock);
                    $classDetails = [];
                    foreach ($classDetailsStmt->fetchAll(PDO::FETCH_ASSOC) as $classDetailsRow) {
                        $classDetails[(int) $classDetailsRow['id']] = $classDetailsRow;
                    }
                    if (count($classDetails) !== count($classesToLock)) {
                        throw new \RuntimeException('Une classe liée à cette matière est introuvable.');
                    }
                    foreach ($currentClassIds as $classId) {
                        if ($classId === (int) $classes_ids[0]) {
                            continue;
                        }
                        $groupByClass[$classId] = $this->resolveSubjectGroupForClass(
                            $requestedSubjectGroupId,
                            $classDetails[$classId],
                            (int) $teaching_type_id
                        );
                    }
                    $updatedSubjectStmt = $this->db->prepare('SELECT * FROM subjects WHERE id = ?');
                    $updatedSubjectStmt->execute([$originalSubjectId]);
                    $updatedSubject = $updatedSubjectStmt->fetch(PDO::FETCH_ASSOC);
                    if (!$updatedSubject) {
                        throw new \RuntimeException('Impossible de relire la matière après sa mise à jour.');
                    }

                    $columnMetadata = $this->db->query('SHOW COLUMNS FROM subjects')->fetchAll(PDO::FETCH_ASSOC);
                    $cloneColumns = [];
                    foreach ($columnMetadata as $column) {
                        $field = (string) $column['Field'];
                        $extra = strtolower((string) ($column['Extra'] ?? ''));
                        if ($field !== 'id'
                            && strpos($extra, 'auto_increment') === false
                            && strpos($extra, 'generated') === false
                            && !in_array($field, ['created_at', 'updated_at'], true)
                            && array_key_exists($field, $updatedSubject)) {
                            $cloneColumns[] = $field;
                        }
                    }
                    if ($cloneColumns === []) {
                        throw new \RuntimeException('Aucune colonne ne permet de dupliquer la matière.');
                    }
                    $cloneInsert = $this->db->prepare(
                        'INSERT INTO subjects (' . implode(', ', $cloneColumns) . ')
                         VALUES (' . implode(', ', array_fill(0, count($cloneColumns), '?')) . ')'
                    );
                    $cloneGroupLink = $this->db->prepare(
                        'INSERT IGNORE INTO subject_group_assignments (subject_id, subject_group_id) VALUES (?, ?)'
                    );
                    $cloneCompetencies = $this->db->prepare(
                        'INSERT INTO competencies (subject_id, libelle, description, position, created_by)
                         SELECT ?, libelle, description, position, created_by
                         FROM competencies WHERE subject_id = ?'
                    );

                    foreach ($currentClassIds as $classId) {
                        if ($classId === (int) $classes_ids[0]) {
                            continue;
                        }
                        $cloneValues = array_map(
                            static fn(string $column) => $updatedSubject[$column],
                            $cloneColumns
                        );
                        foreach (['teaching_type_id', 'teaching_form_id', 'section_id'] as $classField) {
                            $columnIndex = array_search($classField, $cloneColumns, true);
                            if ($columnIndex !== false) {
                                $cloneValues[$columnIndex] = $classField === 'teaching_type_id'
                                    ? $groupByClass[$classId]['teaching_type_id']
                                    : ($classField === 'teaching_form_id'
                                        ? $groupByClass[$classId]['teaching_form_id']
                                        : $groupByClass[$classId]['section_id']);
                            }
                        }
                        foreach (['subject_group_id', 'groupe'] as $groupField) {
                            $columnIndex = array_search($groupField, $cloneColumns, true);
                            if ($columnIndex !== false) {
                                $cloneValues[$columnIndex] = $groupByClass[$classId][$groupField === 'groupe' ? 'libelle' : 'id'];
                            }
                        }
                        $cloneInsert->execute($cloneValues);
                        $classSubjectId = (int) $this->db->lastInsertId();
                        if ($classSubjectId <= 0) {
                            throw new \RuntimeException("Impossible de créer la fiche individuelle de la classe ID {$classId}.");
                        }
                        $classSubjectIds[$classId] = $classSubjectId;

                        if (!empty($groupByClass[$classId]['id'])) {
                            $cloneGroupLink->execute([$classSubjectId, $groupByClass[$classId]['id']]);
                        }
                        if ($this->hasTable('competencies')) {
                            $cloneCompetencies->execute([$classSubjectId, $originalSubjectId]);
                        }
                    }

                    $this->db->prepare('DELETE FROM subject_classes WHERE subject_id = ?')->execute([$originalSubjectId]);
                    $insertAssignment = $this->db->prepare(
                        'INSERT INTO subject_classes (subject_id, class_id, academic_year_id) VALUES (?, ?, ?)'
                    );
                    $selectedClassAssigned = false;
                    foreach ($currentAssignments as $assignment) {
                        $classId = (int) $assignment['class_id'];
                        $yearId = (int) $assignment['academic_year_id'];
                        $insertAssignment->execute([
                            $classSubjectIds[$classId],
                            $classId,
                            $yearId,
                        ]);
                        if ($classId === (int) $classes_ids[0] && $yearId === $academicYearId) {
                            $selectedClassAssigned = true;
                        }
                        $this->moveLegacyClassSubjectData(
                            $originalSubjectId,
                            $classSubjectIds[$classId],
                            $classId,
                            $yearId
                        );
                    }
                    if (!$selectedClassAssigned) {
                        $insertAssignment->execute([$originalSubjectId, (int) $classes_ids[0], $academicYearId]);
                    }
                } else {
                    $stmt_del = $this->db->prepare("DELETE FROM subject_classes WHERE subject_id = ? AND academic_year_id = ?");
                    $stmt_del->execute([$id, $academicYearId]);

                    $stmt_ins = $this->db->prepare("INSERT INTO subject_classes (subject_id, class_id, academic_year_id) VALUES (?, ?, ?)");
                    $stmt_ins->execute([$id, (int) $classes_ids[0], $academicYearId]);
                }

                $this->db->commit();
                Session::setFlash(
                    'success',
                    $splitLegacy
                        ? "La matière « {$nom} » a été désolidarisée et enregistrée individuellement pour " . count($currentClassIds) . ' classes.'
                        : __('subject_updated_success')
                );
                header("Location: /subjects");
                exit;
            } catch (\Throwable $e) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                error_log('[SubjectController] Subject update failed: ' . $e->getMessage());
                $error = \__('server_error_subject_update');
                $subject = ['id' => $id, 'nom' => $nom, 'coefficient' => $coeff, 'groupe' => $groupe, 'teaching_type_id' => $teaching_type_id, 'vhm' => $vhm, 'vhp' => $vhp, 'th_max' => $th_max, 'observations' => $observations];
                $assigned_classes = $classes_ids;
                $classes = $this->db->query("SELECT id, nom FROM classes WHERE status = 1 ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
                $teachingTypes = $this->db->query("SELECT id, nom FROM teaching_types WHERE actif = 1 ORDER BY position ASC, nom ASC")->fetchAll(PDO::FETCH_ASSOC);
                $academicYears = $this->db->query("SELECT id, nom, is_active FROM academic_years ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
                include __DIR__ . '/../Views/subjects/edit.php';
            }
        }
    }

    public function toggleStatus($id)
    {
        if (Session::get('user_role') !== 'superadmin') {
            Session::setFlash('error', __('access_denied_superadmin_only'));
            header("Location: /subjects");
            exit;
        }

        $subjectStmt = $this->db->prepare('SELECT id, nom, status FROM subjects WHERE id = ? LIMIT 1');
        $subjectStmt->execute([(int) $id]);
        $subject = $subjectStmt->fetch(PDO::FETCH_ASSOC);
        if (!$subject) {
            Session::setFlash('error', __('subject_delete_failed'));
            header('Location: /subjects');
            exit;
        }
        if ((int) $subject['status'] === 0) {
            $assignmentsStmt = $this->db->prepare('SELECT class_id, academic_year_id FROM subject_classes WHERE subject_id = ?');
            $assignmentsStmt->execute([(int) $id]);
            foreach ($assignmentsStmt->fetchAll(PDO::FETCH_ASSOC) as $assignment) {
                if ($this->findDuplicateClassesForSubjectName(
                    (string) $subject['nom'],
                    [(int) $assignment['class_id']],
                    (int) $id,
                    (int) $assignment['academic_year_id']
                ) !== []) {
                    Session::setFlash('error', 'Activation impossible : une matière du même nom existe déjà dans cette classe et cette année.');
                    header('Location: /subjects?archived=1');
                    exit;
                }
            }
        }

        $newStatus = (int) $subject['status'] === 1 ? 0 : 1;
        $stmt = $this->db->prepare('UPDATE subjects SET status = ? WHERE id = ?');
        if ($stmt->execute([$newStatus, (int) $id])) {
            Session::setFlash('success', __('status_updated_success'));
        } else {
            Session::setFlash('error', __('status_update_failed'));
        }
        header("Location: /subjects");
        exit;
    }

    public function delete($id)
    {
        \App\Core\PermissionManager::requirePermission('manage_subjects');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Session::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            Session::setFlash('error', __('session_expired_retry') ?? 'Session expirée ou requête invalide.');
            header('Location: /subjects');
            exit;
        }
        try {
            $result = (new \App\Services\SmartDeleteService($this->db))->archiveSubjects([(int) $id]);
            if ($result['success']) {
                Session::setFlash('success', __('subject_deleted_success'));
            } else {
                Session::setFlash('error', __('subject_delete_failed'));
            }
        } catch (\Throwable $e) {
            error_log('[SubjectController] Subject deletion failed: ' . $e->getMessage());
            Session::setFlash('error', __('subject_delete_failed'));
        }
        header("Location: /subjects");
        exit;
    }

    public function restore($id): void
    {
        PermissionManager::requirePermission('manage_subjects');
        if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            Session::setFlash('error', __('session_expired_retry') ?? 'Session expirée ou requête invalide.');
            header('Location: /subjects?archived=1');
            exit;
        }

        $subjectId = (int) $id;
        $this->db->beginTransaction();
        try {
            $subjectStmt = $this->db->prepare('SELECT id, nom FROM subjects WHERE id = ? AND status = 0 LIMIT 1 FOR UPDATE');
            $subjectStmt->execute([$subjectId]);
            $subject = $subjectStmt->fetch(PDO::FETCH_ASSOC);
            if (!$subject) {
                $this->db->rollBack();
                Session::setFlash('error', __('subject_delete_failed'));
                header('Location: /subjects?archived=1');
                exit;
            }

            $assignmentsStmt = $this->db->prepare('SELECT class_id, academic_year_id FROM subject_classes WHERE subject_id = ? ORDER BY class_id, academic_year_id');
            $assignmentsStmt->execute([$subjectId]);
            $assignments = $assignmentsStmt->fetchAll(PDO::FETCH_ASSOC);
            $classIds = array_values(array_unique(array_map(static fn(array $assignment): int => (int) $assignment['class_id'], $assignments)));
            if ($classIds !== []) {
                $placeholders = implode(',', array_fill(0, count($classIds), '?'));
                $classLock = $this->db->prepare("SELECT id FROM classes WHERE id IN ($placeholders) ORDER BY id FOR UPDATE");
                $classLock->execute($classIds);
            }
            $duplicates = [];
            foreach ($assignments as $assignment) {
                $conflicts = $this->findDuplicateClassesForSubjectName(
                    (string) $subject['nom'],
                    [(int) $assignment['class_id']],
                    $subjectId,
                    (int) $assignment['academic_year_id']
                );
                foreach ($conflicts as $className) {
                    $duplicates[] = $className . ' (' . (int) $assignment['academic_year_id'] . ')';
                }
            }
            $duplicates = array_values(array_unique($duplicates));
            if ($duplicates !== []) {
                $this->db->rollBack();
                Session::setFlash('error', 'Restauration impossible : une matière du même nom existe déjà dans ' . implode(', ', $duplicates) . '.');
                header('Location: /subjects?archived=1');
                exit;
            }

            $restoreStmt = $this->db->prepare('UPDATE subjects SET status = 1 WHERE id = ? AND status = 0');
            $restoreStmt->execute([$subjectId]);
            $this->db->commit();
            Session::setFlash($restoreStmt->rowCount() === 1 ? 'success' : 'error', $restoreStmt->rowCount() === 1
                ? 'La matière a été restaurée avec ses rattachements et son historique.'
                : __('subject_delete_failed'));
            header('Location: /subjects?archived=1');
            exit;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('[SubjectController] Subject restore failed: ' . $e->getMessage());
            Session::setFlash('error', __('subject_delete_failed'));
            header('Location: /subjects?archived=1');
            exit;
        }
    }

    public function bulkDelete(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!PermissionManager::hasPermission('manage_subjects')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => __('unauthorized_action')]);
            return;
        }

        if (!Session::verifyCsrfToken($_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => __('unauthorized_action')]);
            return;
        }

        $rawIds = $_POST['ids'] ?? [];
        if (!is_array($rawIds) || $rawIds === [] || count($rawIds) > 100) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => __('subject_delete_failed')]);
            return;
        }

        $ids = [];
        foreach ($rawIds as $rawId) {
            $id = filter_var($rawId, FILTER_VALIDATE_INT);
            if ($id === false || $id <= 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'message' => __('subject_delete_failed')]);
                return;
            }
            $ids[] = (int) $id;
        }

        try {
            $result = (new \App\Services\SmartDeleteService($this->db))->archiveSubjects($ids);
            $archivedCount = $result['archived_count'];
            echo json_encode([
                'success' => true,
                'deleted_count' => $archivedCount,
                'message' => $archivedCount === 1
                    ? 'La matière a été placée dans la corbeille.'
                    : $archivedCount . ' matière(s) ont été placées dans la corbeille.',
            ]);
        } catch (\Throwable $e) {
            error_log('[SubjectController] Bulk subject deletion failed: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => __('subject_delete_failed')]);
        }
    }

    public function import(): void
    {
        include __DIR__ . '/../Views/subjects/import.php';
    }

    public function downloadTemplate(): void
    {
        while (ob_get_level()) {
            ob_end_clean();
        }
        ini_set('memory_limit', '512M');
        $lang = Session::get('app_lang', 'fr') === 'en' ? 'en' : 'fr';

        try {
            $svc = new ExcelTemplateService($this->db);
            $content = $svc->generateSubjectTemplate($lang);
            $filename = $lang === 'fr' ? 'Modele_Import_Matieres_FR.xlsx' : 'Subject_Import_Template_EN.xlsx';
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '"');
            header('Cache-Control: max-age=0');
            echo $content;
            exit;
        } catch (\Throwable $e) {
            Session::setFlash('error', $e->getMessage());
            header('Location: /subjects/import');
            exit;
        }
    }

    public function upload(): void
    {
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false);

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['import_file'])) {
            if ($isAjax) {
                header('Content-Type: application/json', true, 400);
                echo json_encode(['success' => false, 'message' => __('invalid_request')]);
                exit;
            }
            header('Location: /subjects/import');
            exit;
        }

        if (!Session::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
            $errMsg = __('session_expired_retry') ?? 'Session expirée ou requête invalide.';
            if ($isAjax) {
                header('Content-Type: application/json', true, 400);
                echo json_encode(['success' => false, 'message' => $errMsg]);
                exit;
            }
            Session::setFlash('error', $errMsg);
            header('Location: /subjects/import');
            exit;
        }

        $file = $_FILES['import_file'];
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if ($ext !== 'xlsx') {
            $errMsg = __('invalid_file_format_excel');
            if ($isAjax) {
                header('Content-Type: application/json', true, 400);
                echo json_encode(['success' => false, 'message' => $errMsg]);
                exit;
            }
            Session::setFlash('error', $errMsg);
            header('Location: /subjects/import');
            exit;
        }

        $processor = new SubjectImportProcessor($this->db);
        $result = $processor->process((string) $file['tmp_name']);

        if ($result['success']) {
            $successMsg = __('subjects_imported_success', ['count' => $result['count']]);
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'message' => $successMsg, 'count' => $result['count']]);
                exit;
            }
            Session::setFlash('success', $successMsg);
            header('Location: /subjects');
            exit;
        }

        $errors = $result['errors'];
        if ($isAjax) {
            header('Content-Type: application/json', true, 400);
            echo json_encode([
                'success' => false,
                'message' => implode("<br>", array_map('htmlspecialchars', $errors)),
                'errors' => $errors
            ]);
            exit;
        }

        include __DIR__ . '/../Views/subjects/import.php';
    }

    public function bulkSelection(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!PermissionManager::hasPermission('manage_subjects')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => __('unauthorized_action')]);
            return;
        }

        $searchInput = $_GET['q'] ?? '';
        $classIdInput = $_GET['class_id'] ?? '0';
        $unassignedInput = $_GET['unassigned'] ?? '0';
        $pageInput = $_GET['page'] ?? '1';
        if (!is_string($searchInput) || !is_scalar($classIdInput) || !is_scalar($unassignedInput) || !is_scalar($pageInput)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => __('subject_delete_failed')]);
            return;
        }
        $search = trim($searchInput);
        $classId = $classIdInput === '' ? 0 : filter_var($classIdInput, FILTER_VALIDATE_INT);
        $unassigned = filter_var($unassignedInput, FILTER_VALIDATE_INT);
        $page = filter_var($pageInput, FILTER_VALIDATE_INT);
        if (strlen($search) > 400 || $classId === false || $classId < 0 || !in_array($unassigned, [0, 1], true) || $page === false || $page < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => __('subject_delete_failed')]);
            return;
        }

        $pageSize = 50;
        [$subjects, , $totalCount] = $this->fetchSubjectsFromFilters(
            $pageSize,
            ($page - 1) * $pageSize,
            null,
            [
                'q' => $search,
                'class_id' => (int) $classId,
                'teaching_type_id' => 0,
                'department_id' => 0,
                'unassigned' => (int) $unassigned,
            ]
        );
        $classAssignments = [];
        $teacherAssignments = [];
        if ($subjects !== []) {
            $activeYearId = $this->academicYearService->getActiveYearId();
            $subjectIds = array_map(static fn(array $subject): int => (int) $subject['id'], $subjects);
            $placeholders = implode(',', array_fill(0, count($subjectIds), '?'));

            $classStmt = $this->db->prepare(
                "SELECT DISTINCT sc.subject_id, c.id AS class_id, c.nom AS class_name
                 FROM subject_classes sc
                 JOIN classes c ON c.id = sc.class_id AND c.status = 1
                 WHERE sc.academic_year_id = ?
                   AND sc.subject_id IN ($placeholders)
                   AND (c.department_id IS NULL OR EXISTS (
                       SELECT 1 FROM departments d
                       WHERE d.id = c.department_id AND d.status = 1
                   ))
                   AND (c.cycle_id IS NULL OR EXISTS (
                       SELECT 1 FROM cycles cy
                       WHERE cy.id = c.cycle_id AND cy.status = 1
                   ))
                   AND (c.section_id IS NULL OR EXISTS (
                       SELECT 1 FROM sections sec
                       WHERE sec.id = c.section_id AND sec.status = 1
                   ))
                   AND (c.teaching_type_id IS NULL OR EXISTS (
                       SELECT 1 FROM teaching_types tt
                       WHERE tt.id = c.teaching_type_id AND tt.actif = 1
                   ))
                   AND EXISTS (
                       SELECT 1 FROM students st
                       WHERE st.class_id = c.id
                         AND st.academic_year_id = sc.academic_year_id
                         AND st.status = 'Inscrit'
                         AND st.actif = 1
                         AND st.is_withdrawn = 0
                   )
                 ORDER BY c.nom ASC"
            );
            $classStmt->execute(array_merge([$activeYearId], $subjectIds));
            foreach ($classStmt->fetchAll(PDO::FETCH_ASSOC) as $assignment) {
                $classAssignments[(int) $assignment['subject_id']][] = (string) $assignment['class_name'];
            }

            $teacherParams = array_merge([$this->academicYearService->getActiveYearId()], $subjectIds);
            $teacherStmt = $this->db->prepare(
                "SELECT DISTINCT ta.subject_id, u.id AS teacher_id,
                        CONCAT_WS(' ', NULLIF(TRIM(u.prenom), ''), NULLIF(TRIM(u.nom), '')) AS teacher_name
                 FROM teacher_assignments ta
                 JOIN users u ON u.id = ta.user_id AND u.role = 'enseignant' AND u.status = 1
                LEFT JOIN classes c ON c.id = ta.class_id
                 WHERE ta.academic_year_id = ?
                  AND (ta.class_id IS NULL OR c.status = 1)
                  AND ta.subject_id IN ($placeholders)
                 ORDER BY teacher_name ASC"
            );
            $teacherStmt->execute($teacherParams);
            foreach ($teacherStmt->fetchAll(PDO::FETCH_ASSOC) as $assignment) {
                $teacherAssignments[(int) $assignment['subject_id']][] = (string) $assignment['teacher_name'];
            }
        }

        echo json_encode([
            'success' => true,
            'subjects' => array_map(static function (array $subject) use ($classAssignments, $teacherAssignments): array {
                $id = (int) $subject['id'];
                $classes = array_values(array_unique($classAssignments[$id] ?? []));
                $teachers = array_values(array_unique(array_filter($teacherAssignments[$id] ?? [])));
                return [
                    'id' => $id,
                    'name' => (string) $subject['nom'],
                    'classes' => $classes,
                    'teachers' => $teachers,
                ];
            }, $subjects),
            'total' => $totalCount,
            'page' => (int) $page,
            'page_size' => $pageSize,
        ]);
    }

    private function fetchSubjectsFromFilters($limit = null, $offset = null, ?int $defaultTeachingTypeId = null, ?array $filterOverrides = null)
    {
        $filters = $filterOverrides ?? $_GET;
        $archived = !empty($filters['archived']);
        $activeYearId = $this->academicYearService->getActiveYearId();
        $search = trim((string) ($filters['q'] ?? ''));
        $classId = (int) ($filters['class_id'] ?? 0);
        $teachingTypeId = array_key_exists('teaching_type_id', $filters)
            ? (int) $filters['teaching_type_id']
            : (int) ($defaultTeachingTypeId ?? 0);
        $departmentId = (int) ($filters['department_id'] ?? 0);
        $sectionId = (int) ($filters['section_id'] ?? 0);
        $unassigned = !empty($filters['unassigned']);
        $unassignedTeacher = !empty($filters['unassigned_teacher']);
        $sectionFilterCondition = "EXISTS (
            SELECT 1 FROM subject_groups sg_section
            WHERE sg_section.section_id = ?
              AND (
                  sg_section.id = s.subject_group_id
                  OR EXISTS (
                      SELECT 1 FROM subject_group_assignments sga_section
                      WHERE sga_section.subject_id = s.id
                        AND sga_section.subject_group_id = sg_section.id
                  )
              )
        )";
        $teacherAssignmentCondition = "EXISTS (
              SELECT 1
              FROM teacher_assignments ta_indicator
              JOIN users u_indicator ON u_indicator.id = ta_indicator.user_id
                  AND u_indicator.role = 'enseignant' AND u_indicator.status = 1
              LEFT JOIN classes c_indicator ON c_indicator.id = ta_indicator.class_id
              WHERE ta_indicator.subject_id = s.id
                AND ta_indicator.academic_year_id = " . (int) $activeYearId . "
                AND (ta_indicator.class_id IS NULL OR c_indicator.status = 1)
        )";
        $unassignedTeacherCondition = 'NOT ' . $teacherAssignmentCondition;

        if ($archived) {
            $conditions = ['s.status = 0', '(tt.actif = 1 OR s.teaching_type_id IS NULL)'];
            $params = [];
            if ($search !== '') {
                $conditions[] = 's.nom LIKE ?';
                $params[] = '%' . $search . '%';
            }
            if ($teachingTypeId > 0) {
                $conditions[] = 's.teaching_type_id = ?';
                $params[] = $teachingTypeId;
            }
            if ($classId > 0) {
                $conditions[] = 'EXISTS (SELECT 1 FROM subject_classes sc WHERE sc.subject_id = s.id AND sc.class_id = ?)';
                $params[] = $classId;
            }
            if ($departmentId > 0) {
                $conditions[] = 'EXISTS (
                    SELECT 1 FROM subject_classes sc
                    JOIN classes c ON c.id = sc.class_id
                    WHERE sc.subject_id = s.id AND c.department_id = ?
                )';
                $params[] = $departmentId;
            }
            if ($sectionId > 0) {
                $conditions[] = $sectionFilterCondition;
                $params[] = $sectionId;
            }
            if ($unassignedTeacher) {
                $conditions[] = $unassignedTeacherCondition;
            }
            $where = implode(' AND ', $conditions);
            $countStmt = $this->db->prepare("SELECT COUNT(*) FROM subjects s LEFT JOIN teaching_types tt ON tt.id = s.teaching_type_id WHERE {$where}");
            $countStmt->execute($params);
            $totalCount = (int) $countStmt->fetchColumn();

            $sql = "SELECT s.*, tt.nom AS teaching_type_nom,
                           $teacherAssignmentCondition AS has_teacher_assignment,
                           sg.libelle AS subject_group_libelle,
                           COALESCE(GROUP_CONCAT(DISTINCT sg2.libelle ORDER BY sg2.libelle SEPARATOR ', '), sg.libelle, s.groupe) AS group_list,
                           GROUP_CONCAT(DISTINCT c.nom ORDER BY c.nom SEPARATOR ', ') AS classes_list
                    FROM subjects s
                    LEFT JOIN teaching_types tt ON tt.id = s.teaching_type_id
                    LEFT JOIN subject_groups sg ON sg.id = s.subject_group_id
                    LEFT JOIN subject_group_assignments sga ON sga.subject_id = s.id
                    LEFT JOIN subject_groups sg2 ON sg2.id = sga.subject_group_id
                    LEFT JOIN subject_classes sc ON sc.subject_id = s.id
                    LEFT JOIN classes c ON c.id = sc.class_id
                    WHERE {$where}
                    GROUP BY s.id
                    ORDER BY s.nom ASC";
            if ($limit !== null && $offset !== null) {
                $sql .= ' LIMIT ' . (int) $limit . ' OFFSET ' . (int) $offset;
            }
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return [$stmt->fetchAll(PDO::FETCH_ASSOC), [
                'q' => $search,
                'class_id' => $classId,
                'teaching_type_id' => $teachingTypeId,
                'department_id' => $departmentId,
                'section_id' => $sectionId,
                'unassigned' => $unassigned,
                'unassigned_teacher' => $unassignedTeacher,
                'archived' => true,
            ], $totalCount];
        }

        // 1. Count total
        $countSql = "SELECT COUNT(*) FROM subjects s LEFT JOIN teaching_types tt ON s.teaching_type_id = tt.id WHERE (tt.actif = 1 OR s.teaching_type_id IS NULL)";
        $eligibleClassAssignment = "EXISTS (
            SELECT 1
            FROM subject_classes sc_active
            JOIN classes c_active ON c_active.id = sc_active.class_id AND c_active.status = 1
            WHERE sc_active.subject_id = s.id
              AND sc_active.academic_year_id = ?
              AND (c_active.department_id IS NULL OR EXISTS (
                  SELECT 1 FROM departments d_active
                  WHERE d_active.id = c_active.department_id AND d_active.status = 1
              ))
              AND (c_active.cycle_id IS NULL OR EXISTS (
                  SELECT 1 FROM cycles cy_active
                  WHERE cy_active.id = c_active.cycle_id AND cy_active.status = 1
              ))
              AND (c_active.section_id IS NULL OR EXISTS (
                  SELECT 1 FROM sections sec_active
                  WHERE sec_active.id = c_active.section_id AND sec_active.status = 1
              ))
              AND (c_active.teaching_type_id IS NULL OR EXISTS (
                  SELECT 1 FROM teaching_types tt_active
                  WHERE tt_active.id = c_active.teaching_type_id AND tt_active.actif = 1
              ))
              AND EXISTS (
                  SELECT 1 FROM students st_active
                  WHERE st_active.class_id = c_active.id
                    AND st_active.academic_year_id = ?
                    AND st_active.status = 'Inscrit'
                    AND st_active.actif = 1
                    AND st_active.is_withdrawn = 0
              )
        )";
        $hasNoCurrentClassOrTeacher = "(
            NOT EXISTS (
                SELECT 1 FROM subject_classes sc_none
                WHERE sc_none.subject_id = s.id AND sc_none.academic_year_id = ?
            )
            AND NOT EXISTS (
                SELECT 1
                FROM teacher_assignments ta_none
                JOIN users u_none ON u_none.id = ta_none.user_id
                    AND u_none.role = 'enseignant' AND u_none.status = 1
                WHERE ta_none.subject_id = s.id
                  AND ta_none.academic_year_id = ?
            )
        )";
        $countSql .= " AND $eligibleClassAssignment";
        $countParams = [$activeYearId, $activeYearId];
        if ($search !== '') {
            $countSql .= " AND s.nom LIKE ?";
            $countParams[] = '%' . $search . '%';
        }
        if ($classId > 0) {
            $countSql .= " AND EXISTS (
                SELECT 1 FROM subject_classes sc2
                JOIN classes c2 ON c2.id = sc2.class_id AND c2.status = 1
                WHERE sc2.subject_id = s.id AND sc2.academic_year_id = ? AND sc2.class_id = ?
                  AND EXISTS (
                      SELECT 1 FROM students st2
                      WHERE st2.class_id = c2.id AND st2.academic_year_id = ?
                        AND st2.status = 'Inscrit' AND st2.actif = 1 AND st2.is_withdrawn = 0
                  )
            )";
            $countParams[] = $activeYearId;
            $countParams[] = $classId;
            $countParams[] = $activeYearId;
        }
        if ($unassigned) {
            $countSql .= " AND $hasNoCurrentClassOrTeacher";
            $countParams[] = $activeYearId;
            $countParams[] = $activeYearId;
        }
        if ($unassignedTeacher) {
            $countSql .= " AND $unassignedTeacherCondition";
        }
        if ($teachingTypeId > 0) {
            $countSql .= " AND s.teaching_type_id = ?";
            $countParams[] = $teachingTypeId;
        }
        if ($departmentId > 0) {
            $countSql .= " AND EXISTS (
                SELECT 1 FROM subject_classes sc3
                JOIN classes c3 ON c3.id = sc3.class_id AND c3.status = 1
                WHERE sc3.subject_id = s.id AND sc3.academic_year_id = ?
                  AND c3.department_id = ?
                  AND EXISTS (
                      SELECT 1 FROM students st3
                      WHERE st3.class_id = c3.id AND st3.academic_year_id = ?
                        AND st3.status = 'Inscrit' AND st3.actif = 1 AND st3.is_withdrawn = 0
                  )
            )";
            $countParams[] = $activeYearId;
            $countParams[] = $departmentId;
            $countParams[] = $activeYearId;
        }
        if ($sectionId > 0) {
            $countSql .= " AND $sectionFilterCondition";
            $countParams[] = $sectionId;
        }

        $countSql .= $archived ? " AND s.status = 0" : " AND s.status = 1";
        $stmtCount = $this->db->prepare($countSql);
        $stmtCount->execute($countParams);
        $totalCount = (int) $stmtCount->fetchColumn();

        // 2. Fetch data
        $sql = "SELECT s.*, tt.nom as teaching_type_nom,
                $teacherAssignmentCondition AS has_teacher_assignment,
                sg.libelle as subject_group_libelle,
                COALESCE(
                    (SELECT GROUP_CONCAT(DISTINCT sg2.libelle ORDER BY sg2.libelle SEPARATOR ', ')
                     FROM subject_group_assignments sga
                     LEFT JOIN subject_groups sg2 ON sg2.id = sga.subject_group_id
                     WHERE sga.subject_id = s.id),
                    sg.libelle,
                    s.groupe
                ) AS group_list,
                GROUP_CONCAT(DISTINCT c.nom SEPARATOR ', ') as classes_list
                FROM subjects s
                LEFT JOIN subject_classes sc ON s.id = sc.subject_id AND sc.academic_year_id = ?
                LEFT JOIN classes c ON sc.class_id = c.id AND c.status = 1
                    AND (c.department_id IS NULL OR EXISTS (
                        SELECT 1 FROM departments d_active
                        WHERE d_active.id = c.department_id AND d_active.status = 1
                    ))
                    AND (c.cycle_id IS NULL OR EXISTS (
                        SELECT 1 FROM cycles cy_active
                        WHERE cy_active.id = c.cycle_id AND cy_active.status = 1
                    ))
                    AND (c.section_id IS NULL OR EXISTS (
                        SELECT 1 FROM sections sec_active
                        WHERE sec_active.id = c.section_id AND sec_active.status = 1
                    ))
                    AND (c.teaching_type_id IS NULL OR EXISTS (
                        SELECT 1 FROM teaching_types tt_active
                        WHERE tt_active.id = c.teaching_type_id AND tt_active.actif = 1
                    ))
                    AND EXISTS (
                        SELECT 1 FROM students st_active
                        WHERE st_active.class_id = c.id
                          AND st_active.academic_year_id = sc.academic_year_id
                          AND st_active.status = 'Inscrit'
                          AND st_active.actif = 1
                          AND st_active.is_withdrawn = 0
                    )
                LEFT JOIN teaching_types tt ON s.teaching_type_id = tt.id
                LEFT JOIN subject_groups sg ON s.subject_group_id = sg.id
                WHERE (tt.actif = 1 OR s.teaching_type_id IS NULL)";
        $sql .= " AND $eligibleClassAssignment";
        $params = [$activeYearId, $activeYearId, $activeYearId];

        if ($search !== '') {
            $sql .= " AND s.nom LIKE ?";
            $params[] = '%' . $search . '%';
        }

        if ($classId > 0) {
            $sql .= " AND EXISTS (
                SELECT 1 FROM subject_classes sc2
                JOIN classes c2 ON c2.id = sc2.class_id AND c2.status = 1
                WHERE sc2.subject_id = s.id AND sc2.academic_year_id = ? AND sc2.class_id = ?
                  AND EXISTS (
                      SELECT 1 FROM students st2
                      WHERE st2.class_id = c2.id AND st2.academic_year_id = ?
                        AND st2.status = 'Inscrit' AND st2.actif = 1 AND st2.is_withdrawn = 0
                  )
            )";
            $params[] = $activeYearId;
            $params[] = $classId;
            $params[] = $activeYearId;
        }

        if ($unassigned) {
            $sql .= " AND $hasNoCurrentClassOrTeacher";
            $params[] = $activeYearId;
            $params[] = $activeYearId;
        }
        if ($unassignedTeacher) {
            $sql .= " AND $unassignedTeacherCondition";
        }

        if ($teachingTypeId > 0) {
            $sql .= " AND s.teaching_type_id = ?";
            $params[] = $teachingTypeId;
        }

        if ($departmentId > 0) {
            $sql .= " AND EXISTS (
                SELECT 1 FROM subject_classes sc3
                JOIN classes c3 ON c3.id = sc3.class_id AND c3.status = 1
                WHERE sc3.subject_id = s.id AND sc3.academic_year_id = ?
                  AND c3.department_id = ?
                  AND EXISTS (
                      SELECT 1 FROM students st3
                      WHERE st3.class_id = c3.id AND st3.academic_year_id = ?
                        AND st3.status = 'Inscrit' AND st3.actif = 1 AND st3.is_withdrawn = 0
                  )
            )";
            $params[] = $activeYearId;
            $params[] = $departmentId;
            $params[] = $activeYearId;
        }
        if ($sectionId > 0) {
            $sql .= " AND $sectionFilterCondition";
            $params[] = $sectionId;
        }

        $sql .= $archived ? " AND s.status = 0" : " AND s.status = 1";

        $sql .= " GROUP BY s.id ORDER BY s.nom ASC";

        if ($limit !== null && $offset !== null) {
            $sql .= " LIMIT " . (int) $limit . " OFFSET " . (int) $offset;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [$data, ['q' => $search, 'class_id' => $classId, 'teaching_type_id' => $teachingTypeId, 'department_id' => $departmentId, 'section_id' => $sectionId, 'unassigned' => $unassigned, 'unassigned_teacher' => $unassignedTeacher, 'archived' => $archived], $totalCount];
    }

    private function hasColumn(string $table, string $column): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?"
        );
        $stmt->execute([$table, $column]);
        return (bool) $stmt->fetchColumn();
    }

    private function resolveSubjectGroupForClass(int $groupId, array $class, int $teachingTypeId): array
    {
        $sourceStmt = $this->db->prepare(
            'SELECT id, libelle, teaching_type_id, teaching_form_id, section_id
             FROM subject_groups
             WHERE id = ? AND status = 1
             LIMIT 1'
        );
        $sourceStmt->execute([$groupId]);
        $sourceGroup = $sourceStmt->fetch(PDO::FETCH_ASSOC);
        if (!$sourceGroup) {
            throw new \RuntimeException('Le groupe de modules sélectionné est invalide ou inactif.');
        }

        $classTeachingTypeId = (int) ($class['teaching_type_id'] ?? 0);
        if ($classTeachingTypeId !== $teachingTypeId || (int) $sourceGroup['teaching_type_id'] !== $teachingTypeId) {
            throw new \RuntimeException('Le type d’enseignement du groupe ne correspond pas à la classe.');
        }

        $sectionId = !empty($class['section_id']) ? (int) $class['section_id'] : null;
        $teachingFormId = !empty($class['teaching_form_id'])
            ? (int) $class['teaching_form_id']
            : (!empty($sourceGroup['teaching_form_id']) ? (int) $sourceGroup['teaching_form_id'] : null);

        $targetStmt = $this->db->prepare(
            'SELECT id, libelle, teaching_type_id, teaching_form_id, section_id
             FROM subject_groups
             WHERE libelle = ? AND teaching_type_id = ?
               AND teaching_form_id <=> ? AND section_id <=> ?
               AND status = 1
             ORDER BY id ASC
             LIMIT 1'
        );
        $targetStmt->execute([
            (string) $sourceGroup['libelle'],
            $teachingTypeId,
            $teachingFormId,
            $sectionId,
        ]);
        $targetGroup = $targetStmt->fetch(PDO::FETCH_ASSOC);
        if ($targetGroup) {
            return $targetGroup;
        }

        $positionStmt = $this->db->prepare(
            'SELECT COALESCE(MAX(position), 0)
             FROM subject_groups
             WHERE section_id <=> ? AND teaching_form_id <=> ?'
        );
        $positionStmt->execute([$sectionId, $teachingFormId]);
        $position = (int) $positionStmt->fetchColumn() + 1;

        $insertStmt = $this->db->prepare(
            'INSERT INTO subject_groups (libelle, teaching_type_id, teaching_form_id, section_id, position, status)
             VALUES (?, ?, ?, ?, ?, 1)'
        );
        $insertStmt->execute([
            (string) $sourceGroup['libelle'],
            $teachingTypeId,
            $teachingFormId,
            $sectionId,
            $position,
        ]);

        return [
            'id' => (int) $this->db->lastInsertId(),
            'libelle' => (string) $sourceGroup['libelle'],
            'teaching_type_id' => $teachingTypeId,
            'teaching_form_id' => $teachingFormId,
            'section_id' => $sectionId,
        ];
    }

    private function hasTable(string $table): bool
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name = ?'
        );
        $stmt->execute([$table]);
        return (bool) $stmt->fetchColumn();
    }

    private function moveLegacyClassSubjectData(int $sourceSubjectId, int $targetSubjectId, int $classId, int $academicYearId): void
    {
        if ($this->hasTable('grades')
            && $this->hasTable('enrollments')
            && $this->hasColumn('grades', 'student_id')
            && $this->hasColumn('grades', 'academic_year_id')
            && $this->hasColumn('enrollments', 'student_id')
            && $this->hasColumn('enrollments', 'class_id')
            && $this->hasColumn('enrollments', 'academic_year_id')) {
            $this->db->prepare(
                'UPDATE grades g
                 JOIN enrollments e ON e.student_id = g.student_id
                    AND e.academic_year_id = g.academic_year_id
                 SET g.subject_id = ?
                 WHERE g.subject_id = ? AND g.academic_year_id = ?
                   AND e.class_id = ?'
            )->execute([$targetSubjectId, $sourceSubjectId, $academicYearId, $classId]);
        }

        if ($this->hasTable('teacher_assignments')
            && $this->hasColumn('teacher_assignments', 'class_id')
            && $this->hasColumn('teacher_assignments', 'academic_year_id')) {
            $this->db->prepare(
                'UPDATE teacher_assignments
                 SET subject_id = ?
                 WHERE subject_id = ? AND class_id = ? AND academic_year_id = ?'
            )->execute([$targetSubjectId, $sourceSubjectId, $classId, $academicYearId]);
        }

        if ($this->hasTable('timetable_entries')
            && $this->hasTable('timetables')
            && $this->hasColumn('timetables', 'class_id')
            && $this->hasColumn('timetables', 'academic_year_id')) {
            $this->db->prepare(
                'UPDATE timetable_entries te
                 JOIN timetables t ON t.id = te.timetable_id
                 SET te.subject_id = ?
                 WHERE te.subject_id = ? AND t.class_id = ? AND t.academic_year_id = ?'
            )->execute([$targetSubjectId, $sourceSubjectId, $classId, $academicYearId]);
        }

        if ($this->hasTable('teacher_class_competencies')
            && $this->hasColumn('teacher_class_competencies', 'class_id')) {
            $this->db->prepare(
                'UPDATE teacher_class_competencies
                 SET subject_id = ?
                 WHERE subject_id = ? AND class_id = ?'
            )->execute([$targetSubjectId, $sourceSubjectId, $classId]);
        }
    }

    private function findDuplicateClassesForSubjectName(string $nom, array $classIds, ?int $excludeSubjectId = null, ?int $academicYearId = null): array
    {
        $classIds = array_values(array_unique(array_filter(array_map('intval', $classIds))));
        $academicYearId ??= $this->academicYearService->getActiveYearId();
        if ($nom === '' || empty($classIds) || $academicYearId <= 0) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($classIds), '?'));
        $sql = "SELECT DISTINCT c.nom
                FROM subject_classes sc
                JOIN subjects s ON s.id = sc.subject_id
                JOIN classes c ON c.id = sc.class_id
                                WHERE sc.academic_year_id = ?
                                    AND sc.class_id IN ($placeholders)
                                    AND s.status = 1
                  AND LOWER(TRIM(s.nom)) = LOWER(TRIM(?))";
                $params = array_merge([$academicYearId], $classIds, [$nom]);

        if ($excludeSubjectId !== null) {
            $sql .= " AND s.id <> ?";
            $params[] = $excludeSubjectId;
        }

        $sql .= " ORDER BY c.nom ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    private function findDuplicateAssignmentsForSubjectName(string $name, int $subjectId, int $targetClassId, int $academicYearId): array
    {
        $assignmentStmt = $this->db->prepare(
            'SELECT sc.class_id, sc.academic_year_id
             FROM subject_classes sc
             WHERE sc.subject_id = ? AND sc.academic_year_id <> ?'
        );
        $assignmentStmt->execute([$subjectId, $academicYearId]);
        $assignments = $assignmentStmt->fetchAll(PDO::FETCH_ASSOC);
        $assignments[] = ['class_id' => $targetClassId, 'academic_year_id' => $academicYearId];
        $conflicts = [];
        foreach ($assignments as $assignment) {
            $classId = (int) $assignment['class_id'];
            $yearId = (int) $assignment['academic_year_id'];
            $duplicates = $this->findDuplicateClassesForSubjectName($name, [$classId], $subjectId, $yearId);
            if ($duplicates !== []) {
                $conflicts[] = $duplicates[0] . ' (' . $yearId . ')';
            }
        }
        return array_values(array_unique($conflicts));
    }
}
