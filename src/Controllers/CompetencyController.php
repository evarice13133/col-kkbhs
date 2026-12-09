<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;
use App\Core\PermissionManager;
use App\Services\AcademicYearService;
use App\Services\TeacherAssignmentExcelService;
use PDO;

/**
 * CompetencyController
 * 
 * Contrôleur pour la gestion des compétences/objectifs des matières.
 * Permet aux administrateurs et enseignants de gérer les compétences
 * selon leurs permissions et affectations.
 */
class CompetencyController
{
    private $db;
    private AcademicYearService $academicYearService;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        $this->academicYearService = new AcademicYearService($this->db);

        if (!Session::isLogged()) {
            header("Location: /login");
            exit;
        }
    }

    public function teacherManagement(): void
    {
        if (Session::get('user_role') !== 'enseignant') {
            header('Location: /');
            exit;
        }

        $activeYearId = $this->academicYearService->getActiveYearId();
        $teacherAssignments = [];
        if ($activeYearId > 0) {
            $stmt = $this->db->prepare("SELECT ta.class_id, ta.subject_id, c.nom AS class_nom, s.nom AS subject_nom
                                        FROM teacher_assignments ta
                                        INNER JOIN classes c ON c.id = ta.class_id AND c.status = 1
                                        INNER JOIN subjects s ON s.id = ta.subject_id AND s.status = 1
                                        INNER JOIN subject_classes sc ON sc.class_id = ta.class_id
                                            AND sc.subject_id = ta.subject_id AND sc.academic_year_id = ta.academic_year_id
                                        WHERE ta.user_id = ? AND ta.academic_year_id = ?
                                        ORDER BY c.nom ASC, s.nom ASC");
            $stmt->execute([(int) Session::get('user_id'), $activeYearId]);
            $teacherAssignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        $title = 'Gestion des compétences';
        include __DIR__ . '/../Views/competencies/teacher.php';
    }

    /**
     * Liste les compétences accessibles à l'utilisateur
     * Filtre par matière, classe et permissions
     */
    public function index()
    {
        $userRole = Session::get('user_role');
        $userId = (int) Session::get('user_id');
        $activeYearId = $this->academicYearService->getActiveYearId();

        if (!in_array($userRole, ['admin', 'superadmin'], true) && !PermissionManager::hasPermission('manage_subjects')) {
            header('Location: /');
            exit;
        }

        // Récupérer les filtres
        $subjectId = (int) ($_GET['subject_id'] ?? 0);
        $classId = (int) ($_GET['class_id'] ?? 0);

        // Construire la requête selon le rôle
        if (in_array($userRole, ['admin', 'superadmin'], true)) {
            // Admin voit toutes les compétences
            $sql = "SELECT c.*, s.nom as subject_nom 
                    FROM competencies c
                    LEFT JOIN subjects s ON c.subject_id = s.id
                    WHERE 1=1";
            $params = [];
            
            if ($subjectId > 0) {
                $sql .= " AND c.subject_id = ?";
                $params[] = $subjectId;
            }
            
            $sql .= " ORDER BY c.subject_id, c.position, c.libelle";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $competencies = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Récupérer toutes les matières pour le filtre
            $subjects = $this->db->query("SELECT id, nom FROM subjects WHERE status = 1 ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        } else {
            // Enseignant ne voit que les compétences de ses matières affectées
            $sql = "SELECT DISTINCT c.*, s.nom as subject_nom
                    FROM competencies c
                    LEFT JOIN subjects s ON c.subject_id = s.id
                    INNER JOIN teacher_assignments ta ON s.id = ta.subject_id
                    WHERE ta.user_id = ? AND ta.academic_year_id = ?";
                $params = [$userId, $activeYearId];
            
            if ($subjectId > 0) {
                $sql .= " AND c.subject_id = ?";
                $params[] = $subjectId;
            }
            
            $sql .= " ORDER BY c.subject_id, c.position, c.libelle";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $competencies = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Récupérer les matières de l'enseignant pour le filtre
            $subjects = $this->db->prepare("SELECT DISTINCT s.id, s.nom 
                                            FROM subjects s
                                            INNER JOIN teacher_assignments ta ON s.id = ta.subject_id
                                            WHERE ta.user_id = ? AND ta.academic_year_id = ? AND s.status = 1
                                            ORDER BY s.nom ASC");
            $subjects->execute([$userId, $activeYearId]);
            $subjects = $subjects->fetchAll(PDO::FETCH_ASSOC);
        }

                $classesStmt = $this->db->prepare("SELECT c.id, c.nom
                                                   FROM classes c
                                                   LEFT JOIN teaching_types tt ON tt.id = c.teaching_type_id
                                                   WHERE c.status = 1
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
                $classesStmt->execute([$activeYearId]);
                $classes = $classesStmt->fetchAll(PDO::FETCH_ASSOC);
        $teachingTypes = $this->db->query("SELECT id, nom, code FROM teaching_types WHERE actif = 1 ORDER BY position ASC, nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        $hasTeachingFormColumn = (bool) $this->db->query("SHOW COLUMNS FROM subject_groups LIKE 'teaching_form_id'")->fetchColumn();
        $groupsSql = "SELECT id, libelle, teaching_type_id" . ($hasTeachingFormColumn ? ", teaching_form_id" : ", NULL AS teaching_form_id") . " FROM subject_groups WHERE status = 1 ORDER BY libelle ASC";
        $groups = $this->db->query($groupsSql)->fetchAll(PDO::FETCH_ASSOC);
        $teachingForms = [];
        if ($this->db->query("SHOW TABLES LIKE 'teaching_forms'")->fetchColumn()) {
            $teachingForms = $this->db->query("SELECT id, nom, teaching_type_id FROM teaching_forms WHERE status = 1 ORDER BY teaching_type_id ASC, nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        }
        $allSubjects = $this->db->query("SELECT s.id, s.nom, s.subject_group_id, sg.libelle AS group_nom,
                            sg.teaching_type_id AS group_type_id,
                            " . ($hasTeachingFormColumn ? "sg.teaching_form_id" : "NULL") . " AS group_form_id
                                         FROM subjects s
                                         LEFT JOIN subject_groups sg ON sg.id = s.subject_group_id
                                         WHERE s.status = 1 ORDER BY s.nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        $subjectClassSql = "SELECT DISTINCT sc.subject_id, sc.class_id
                            FROM subject_classes sc
                            JOIN subjects s ON s.id = sc.subject_id AND s.status = 1
                            JOIN classes c ON c.id = sc.class_id AND c.status = 1
                            LEFT JOIN teaching_types tt ON tt.id = c.teaching_type_id
                            WHERE sc.academic_year_id = ?
                              AND (c.teaching_type_id IS NULL OR tt.actif = 1)
                              AND EXISTS (
                                  SELECT 1 FROM students st
                                  WHERE st.class_id = c.id
                                    AND st.academic_year_id = sc.academic_year_id
                                    AND st.status = 'Inscrit'
                                    AND st.actif = 1
                                    AND st.is_withdrawn = 0
                              )";
        $subjectClassParams = [$activeYearId];
        $subjectClassStmt = $this->db->prepare($subjectClassSql);
        $subjectClassStmt->execute($subjectClassParams);
        $subjectClassMap = [];
        foreach ($subjectClassStmt->fetchAll(PDO::FETCH_ASSOC) as $association) {
            $subjectClassMap[(int) $association['class_id']][] = (int) $association['subject_id'];
        }
        $eligibleSubjectIds = [];
        foreach ($subjectClassMap as $subjectIds) {
            foreach ($subjectIds as $eligibleSubjectId) {
                $eligibleSubjectIds[$eligibleSubjectId] = true;
            }
        }

        include __DIR__ . '/../Views/competencies/index.php';
    }

    public function apiAssignmentData(): void
    {
        header('Content-Type: application/json');
        if (!$this->canManageAssignments()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Non autorisé.']);
            exit;
        }
        $subjects = $this->db->query("SELECT s.id, s.nom, s.subject_group_id, sg.libelle AS group_nom
                                      FROM subjects s LEFT JOIN subject_groups sg ON sg.id = s.subject_group_id
                                      WHERE s.status = 1 ORDER BY s.nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'subjects' => $subjects]);
        exit;
    }

    public function apiAssignmentImpact(): void
    {
        header('Content-Type: application/json');
        if (!$this->canManageAssignments()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Non autorisé.']);
            exit;
        }
        $subjectIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['subject_ids'] ?? [])))));
        $groupId = (int) ($_POST['group_id'] ?? 0);
        if (!$subjectIds || $groupId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Sélectionnez au moins une matière et un groupe.']);
            exit;
        }

        $placeholders = implode(',', array_fill(0, count($subjectIds), '?'));
        $stmt = $this->db->prepare("SELECT s.nom, sg.libelle AS group_nom FROM subjects s
                                    LEFT JOIN subject_groups sg ON sg.id = s.subject_group_id
                                    WHERE s.id IN ($placeholders)");
        $stmt->execute($subjectIds);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'count' => count($rows), 'items' => $rows,
            'message' => count($rows) . ' matière(s) seront rattachée(s) au groupe sélectionné.']);
        exit;
    }

    public function apiAssignSubjects(): void
    {
        header('Content-Type: application/json');
        if (!$this->canManageAssignments()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Non autorisé.']);
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => 'Méthode non autorisée.']);
            exit;
        }
        $subjectIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['subject_ids'] ?? [])))));
        $groupId = (int) ($_POST['group_id'] ?? 0);
        if (!$subjectIds || $groupId <= 0) {
            echo json_encode(['success' => false, 'error' => 'Sélectionnez au moins une matière et un groupe.']);
            exit;
        }
        $groupCheck = $this->db->prepare("SELECT id, teaching_type_id, teaching_form_id, section_id FROM subject_groups WHERE id = ? AND status = 1");
        $groupCheck->execute([$groupId]);
        $group = $groupCheck->fetch(PDO::FETCH_ASSOC);
        if (!$group) {
            echo json_encode(['success' => false, 'error' => 'Groupe invalide.']);
            exit;
        }

        $activeYearId = $this->academicYearService->getActiveYearId();
        $placeholders = implode(',', array_fill(0, count($subjectIds), '?'));
        $classStmt = $this->db->prepare("SELECT s.id AS subject_id, c.teaching_type_id, c.teaching_form_id, c.section_id
                                         FROM subjects s
                                         LEFT JOIN subject_classes sc ON sc.subject_id = s.id AND sc.academic_year_id = ?
                                         LEFT JOIN classes c ON c.id = sc.class_id AND c.status = 1
                                         WHERE s.id IN ($placeholders) AND s.status = 1");
        $classStmt->execute(array_merge([$activeYearId], $subjectIds));
        $subjectClasses = [];
        foreach ($classStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ($row['section_id'] === null) {
                echo json_encode(['success' => false, 'error' => __('subject_group_assignment_needs_class')]);
                exit;
            }
            if ((int) $row['section_id'] !== (int) $group['section_id']
                || (int) $row['teaching_type_id'] !== (int) $group['teaching_type_id']
                || (int) $row['teaching_form_id'] !== (int) $group['teaching_form_id']) {
                echo json_encode(['success' => false, 'error' => __('subject_group_assignment_section_mismatch')]);
                exit;
            }
            $subjectClasses[(int) $row['subject_id']] = true;
        }
        if (count($subjectClasses) !== count($subjectIds)) {
            echo json_encode(['success' => false, 'error' => 'Une matière sélectionnée est introuvable ou inactive.']);
            exit;
        }
        try {
            $this->db->beginTransaction();
            $placeholders = implode(',', array_fill(0, count($subjectIds), '?'));
            $stmt = $this->db->prepare("UPDATE subjects SET subject_group_id = ? WHERE id IN ($placeholders) AND status = 1");
            $stmt->execute(array_merge([$groupId], $subjectIds));
            $updated = $stmt->rowCount();
            $this->db->commit();
            echo json_encode(['success' => true, 'updated' => $updated]);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            echo json_encode(['success' => false, 'error' => 'Affectation impossible : ' . $e->getMessage()]);
        }
        exit;
    }

    private function canManageAssignments(): bool
    {
        return in_array(Session::get('user_role'), ['admin', 'superadmin'], true)
            || PermissionManager::hasPermission('manage_subjects');
    }

    private function teacherHasActiveAssignment(int $userId, int $subjectId, int $classId, int $competencyId = 0): bool
    {
        $activeYearId = $this->academicYearService->getActiveYearId();
        if ($activeYearId <= 0 || $subjectId <= 0 || $classId <= 0) {
            return false;
        }

        if ($competencyId > 0) {
            $stmt = $this->db->prepare("SELECT COUNT(*)
                                        FROM competencies c
                                        INNER JOIN teacher_assignments ta ON ta.subject_id = c.subject_id
                                        WHERE c.id = ? AND c.subject_id = ? AND ta.user_id = ?
                                                                                    AND ta.class_id = ? AND ta.academic_year_id = ?
                                                                                    AND EXISTS (
                                                                                            SELECT 1 FROM subject_classes sc
                                                                                            WHERE sc.subject_id = ta.subject_id AND sc.class_id = ta.class_id
                                                                                                AND sc.academic_year_id = ta.academic_year_id
                                                                                    )");
            $stmt->execute([$competencyId, $subjectId, $userId, $classId, $activeYearId]);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM teacher_assignments
                                        WHERE user_id = ? AND subject_id = ? AND class_id = ?
                                                                                    AND academic_year_id = ?
                                                                                    AND EXISTS (
                                                                                            SELECT 1 FROM subject_classes sc
                                                                                            WHERE sc.subject_id = teacher_assignments.subject_id
                                                                                                AND sc.class_id = teacher_assignments.class_id
                                                                                                AND sc.academic_year_id = teacher_assignments.academic_year_id
                                                                                    )");
            $stmt->execute([$userId, $subjectId, $classId, $activeYearId]);
        }

        return (int) $stmt->fetchColumn() > 0;
    }

    public function apiTeacherAssignmentData(): void
    {
        header('Content-Type: application/json');
        if (!$this->canManageAssignments()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Non autorisé.']);
            exit;
        }
        $typeId = (int) ($_GET['teaching_type_id'] ?? 0);
        $classId = (int) ($_GET['class_id'] ?? 0);
        $activeYearId = $this->academicYearService->getActiveYearId();
        $teachersSql = "SELECT DISTINCT u.id, u.nom, u.prenom, u.username
                        FROM users u
                        INNER JOIN user_teaching_types utt ON utt.user_id = u.id
                        WHERE u.role = 'enseignant' AND u.status = 1";
        $teacherParams = [];
        if ($typeId > 0) {
            $teachersSql .= " AND utt.teaching_type_id = ?";
            $teacherParams[] = $typeId;
        }
        $teachersSql .= " ORDER BY u.nom, u.prenom";
        $teacherStmt = $this->db->prepare($teachersSql);
        $teacherStmt->execute($teacherParams);
        $teachers = $teacherStmt->fetchAll(PDO::FETCH_ASSOC);

        $subjectSql = "SELECT DISTINCT s.id, s.nom, s.teaching_type_id,
                              ta.user_id AS assigned_teacher_id,
                              CONCAT(COALESCE(u.prenom, ''), ' ', COALESCE(u.nom, '')) AS assigned_teacher_name
                       FROM subjects s
                       INNER JOIN subject_classes sc ON sc.subject_id = s.id
                       LEFT JOIN teacher_assignments ta ON ta.subject_id = s.id AND ta.class_id = sc.class_id
                           AND ta.academic_year_id = ?
                       LEFT JOIN users u ON u.id = ta.user_id
                       INNER JOIN teaching_types tt ON tt.id = s.teaching_type_id AND tt.actif = 1
                       WHERE s.status = 1";
        $subjectParams = [$activeYearId];
        if ($classId > 0) {
            $subjectSql .= " AND sc.class_id = ?";
            $subjectParams[] = $classId;
        }
        if ($activeYearId > 0) {
            $subjectSql .= " AND sc.academic_year_id = ?";
            $subjectParams[] = $activeYearId;
        }
        if ($typeId > 0) {
            $subjectSql .= " AND s.teaching_type_id = ?";
            $subjectParams[] = $typeId;
        }
        $subjectSql .= " ORDER BY s.nom ASC";
        $subjectStmt = $this->db->prepare($subjectSql);
        $subjectStmt->execute($subjectParams);
        echo json_encode(['success' => true, 'teachers' => $teachers, 'subjects' => $subjectStmt->fetchAll(PDO::FETCH_ASSOC)]);
        exit;
    }

    public function apiTeacherAssignmentImpact(): void
    {
        header('Content-Type: application/json');
        if (!$this->canManageAssignments()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Non autorisé.']);
            exit;
        }
        $teacherId = (int) ($_POST['teacher_id'] ?? 0);
        $classId = (int) ($_POST['class_id'] ?? 0);
        $subjectIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['subject_ids'] ?? [])))));
        if ($teacherId <= 0 || $classId <= 0 || !$subjectIds) {
            echo json_encode(['success' => false, 'error' => 'Sélectionnez un enseignant, une classe et au moins une matière.']);
            exit;
        }
        $activeYearId = $this->academicYearService->getActiveYearId();
        $placeholders = implode(',', array_fill(0, count($subjectIds), '?'));
        $params = array_merge([$classId, $activeYearId], $subjectIds);
        $stmt = $this->db->prepare("SELECT s.id, s.nom, ta.user_id, CONCAT(COALESCE(u.prenom, ''), ' ', COALESCE(u.nom, '')) AS teacher_name
                                    FROM subjects s
                                    INNER JOIN teacher_assignments ta ON ta.subject_id = s.id AND ta.class_id = ?
                                    LEFT JOIN users u ON u.id = ta.user_id
                                    WHERE ta.academic_year_id = ? AND s.id IN ($placeholders) AND ta.user_id <> ?");
        $stmt->execute(array_merge($params, [$teacherId]));
        $conflicts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'conflicts' => $conflicts, 'has_conflicts' => !empty($conflicts),
            'message' => empty($conflicts) ? 'Aucune affectation existante ne sera remplacée.' : count($conflicts) . ' matière(s) sont déjà affectées et seront retirées de leur enseignant actuel.']);
        exit;
    }

    public function apiAssignTeacherSubjects(): void
    {
        header('Content-Type: application/json');
        if (!$this->canManageAssignments() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Opération non autorisée.']);
            exit;
        }
        $teacherId = (int) ($_POST['teacher_id'] ?? 0);
        $classId = (int) ($_POST['class_id'] ?? 0);
        $subjectIds = array_values(array_unique(array_filter(array_map('intval', (array) ($_POST['subject_ids'] ?? [])))));
        if ($teacherId <= 0 || $classId <= 0 || !$subjectIds) {
            echo json_encode(['success' => false, 'error' => 'Données d’affectation incomplètes.']);
            exit;
        }
        $activeYearId = $this->academicYearService->getActiveYearId();
        try {
            $this->db->beginTransaction();
            $placeholders = implode(',', array_fill(0, count($subjectIds), '?'));
            $valid = $this->db->prepare("SELECT COUNT(*) FROM subject_classes WHERE class_id = ? AND academic_year_id = ? AND subject_id IN ($placeholders)");
            $valid->execute(array_merge([$classId, $activeYearId], $subjectIds));
            if ((int) $valid->fetchColumn() !== count($subjectIds)) {
                throw new \RuntimeException('Une ou plusieurs matières ne sont pas affectées à cette classe.');
            }
            $delete = $this->db->prepare("DELETE FROM teacher_assignments WHERE class_id = ? AND academic_year_id = ? AND subject_id IN ($placeholders)");
            $delete->execute(array_merge([$classId, $activeYearId], $subjectIds));
            $insert = $this->db->prepare("INSERT INTO teacher_assignments (user_id, subject_id, class_id, academic_year_id) VALUES (?, ?, ?, ?)");
            foreach ($subjectIds as $subjectId) $insert->execute([$teacherId, $subjectId, $classId, $activeYearId]);
            $this->db->commit();
            echo json_encode(['success' => true, 'assigned' => count($subjectIds)]);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }

    public function exportTeacherAssignmentsExcel(): void
    {
        if (!$this->canManageAssignments()) {
            http_response_code(403);
            exit('Non autorisé.');
        }

        $activeYearId = $this->academicYearService->getActiveYearId();
        if ($activeYearId <= 0) {
            http_response_code(400);
            exit('Aucune année scolaire active.');
        }

        try {
            $spreadsheet = (new TeacherAssignmentExcelService($this->db))
                ->createBulkWorkbook($activeYearId);
            while (ob_get_level()) {
                ob_end_clean();
            }
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="Affectations_Enseignants_' . $activeYearId . '.xlsx"');
            header('Cache-Control: max-age=0, no-cache, must-revalidate');
            (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
            exit;
        } catch (\Throwable $exception) {
            error_log('[CompetencyController] Teacher assignment Excel export failed: ' . $exception->getMessage());
            http_response_code(400);
            exit('Export impossible : ' . htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8'));
        }
    }

    public function importTeacherAssignmentsExcel(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        if (!$this->canManageAssignments()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Non autorisé.']);
            exit;
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !Session::verifyCsrfToken($_POST['csrf_token'] ?? '')
            || !isset($_FILES['import_file'])
        ) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Requête invalide ou session expirée.']);
            exit;
        }

        $file = $_FILES['import_file'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))
            || (int) ($file['size'] ?? 0) <= 0
            || (int) $file['size'] > 10 * 1024 * 1024
            || strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION)) !== 'xlsx'
        ) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Choisissez un fichier .xlsx valide de 10 Mo maximum.']);
            exit;
        }

        $activeYearId = $this->academicYearService->getActiveYearId();
        if ($activeYearId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Aucune année scolaire active.']);
            exit;
        }

        try {
            $result = (new TeacherAssignmentExcelService($this->db))
                ->importBulk((string) $file['tmp_name'], $activeYearId);
            echo json_encode(['success' => true] + $result);
        } catch (\Throwable $exception) {
            error_log('[CompetencyController] Teacher assignment Excel import failed: ' . $exception->getMessage());
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $exception->getMessage()]);
        }
        exit;
    }

    /**
     * API: Récupère les compétences pour une matière donnée (AJAX)
     */
    public function apiBySubject()
    {
        header('Content-Type: application/json');
        
        $subjectId = (int) ($_GET['subject_id'] ?? 0);
        $classId = (int) ($_GET['class_id'] ?? 0);
        
        if ($subjectId <= 0) {
            echo json_encode(['error' => 'subject_id requis']);
            exit;
        }

        $userRole = Session::get('user_role');
        $userId = (int) Session::get('user_id');
        if (!in_array($userRole, ['admin', 'superadmin'], true)
            && !$this->teacherHasActiveAssignment($userId, $subjectId, $classId)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Affectation active requise pour cette classe et cette matière.']);
            exit;
        }

        if ($classId > 0) {
            $activeYearId = $this->academicYearService->getActiveYearId();
            $classSubjectCheck = $this->db->prepare(
                "SELECT COUNT(*)
                 FROM subject_classes sc
                 JOIN subjects s ON s.id = sc.subject_id AND s.status = 1
                 JOIN classes c ON c.id = sc.class_id AND c.status = 1
                 LEFT JOIN teaching_types tt ON tt.id = c.teaching_type_id
                 WHERE sc.subject_id = ?
                   AND sc.class_id = ?
                   AND sc.academic_year_id = ?
                   AND (c.teaching_type_id IS NULL OR tt.actif = 1)
                   AND EXISTS (
                       SELECT 1 FROM students st
                       WHERE st.class_id = c.id
                         AND st.academic_year_id = sc.academic_year_id
                         AND st.status = 'Inscrit'
                         AND st.actif = 1
                         AND st.is_withdrawn = 0
                   )"
            );
            $classSubjectCheck->execute([$subjectId, $classId, $activeYearId]);
            if ((int) $classSubjectCheck->fetchColumn() === 0) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Cette matière n’est pas affectée à une classe active contenant des élèves inscrits pour l’année en cours.']);
                exit;
            }
        }

        // Récupérer les compétences de la matière
        $stmt = $this->db->prepare("SELECT id, libelle, description, position
                                     FROM competencies 
                                     WHERE subject_id = ? 
                                     ORDER BY position, libelle");
        $stmt->execute([$subjectId]);
        $competencies = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'competencies' => $competencies]);
        exit;
    }

    /**
     * API: Crée une nouvelle compétence (AJAX)
     */
    public function apiCreate()
    {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['error' => 'Méthode non autorisée']);
            exit;
        }

        $userRole = Session::get('user_role');
        $userId = (int) Session::get('user_id');
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $classId = (int) ($_POST['class_id'] ?? 0);

        if ($subjectId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'subject_id requis']);
            exit;
        }

        // Vérifier les permissions
        if (!in_array($userRole, ['admin', 'superadmin'], true)) {
            if (!$this->teacherHasActiveAssignment($userId, $subjectId, $classId)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Affectation active requise pour cette classe et cette matière.']);
                exit;
            }
        }

        $libelle = trim($_POST['libelle'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $position = (int) ($_POST['position'] ?? 0);

        if (empty($libelle)) {
            echo json_encode(['error' => 'Le libellé est obligatoire']);
            exit;
        }

        try {
            $this->db->beginTransaction();

            // Récupérer la position maximale si non spécifiée
            if ($position <= 0 && $subjectId > 0) {
                $maxPos = $this->db->prepare("SELECT MAX(position) FROM competencies WHERE subject_id = ?");
                $maxPos->execute([$subjectId]);
                $position = ((int) $maxPos->fetchColumn()) + 1;
            }

            $stmt = $this->db->prepare("INSERT INTO competencies (subject_id, libelle, description, position, created_by) 
                                        VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$subjectId > 0 ? $subjectId : null, $libelle, $description ?: null, $position, $userId]);

            $competencyId = $this->db->lastInsertId();
            $this->db->commit();

            echo json_encode([
                'success' => true,
                'competency' => [
                    'id' => $competencyId,
                    'libelle' => $libelle,
                    'description' => $description,
                    'position' => $position
                ]
            ]);
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            echo json_encode(['error' => 'Erreur lors de la création: ' . $e->getMessage()]);
        }
        exit;
    }

    /**
     * API: Met à jour une compétence (AJAX)
     */
    public function apiUpdate()
    {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['error' => 'Méthode non autorisée']);
            exit;
        }

        $userRole = Session::get('user_role');
        $userId = (int) Session::get('user_id');
        $competencyId = (int) ($_POST['competency_id'] ?? 0);
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $classId = (int) ($_POST['class_id'] ?? 0);

        if ($competencyId <= 0) {
            echo json_encode(['error' => 'competency_id requis']);
            exit;
        }

        // Vérifier les permissions
        if (!in_array($userRole, ['admin', 'superadmin'], true)) {
            if (!$this->teacherHasActiveAssignment($userId, $subjectId, $classId, $competencyId)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Affectation active requise pour cette compétence.']);
                exit;
            }
        }

        $libelle = trim($_POST['libelle'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $position = (int) ($_POST['position'] ?? 0);

        if (empty($libelle)) {
            echo json_encode(['error' => 'Le libellé est obligatoire']);
            exit;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("UPDATE competencies 
                                        SET libelle = ?, description = ?, position = ? 
                                        WHERE id = ?");
            $stmt->execute([$libelle, $description ?: null, $position, $competencyId]);

            $this->db->commit();

            echo json_encode(['success' => true]);
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            echo json_encode(['error' => 'Erreur lors de la mise à jour: ' . $e->getMessage()]);
        }
        exit;
    }

    /**
     * API: Supprime une compétence (AJAX)
     */
    public function apiDelete()
    {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['error' => 'Méthode non autorisée']);
            exit;
        }

        $userRole = Session::get('user_role');
        $userId = (int) Session::get('user_id');
        $competencyId = (int) ($_POST['competency_id'] ?? 0);
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $classId = (int) ($_POST['class_id'] ?? 0);

        if ($competencyId <= 0) {
            echo json_encode(['error' => 'competency_id requis']);
            exit;
        }

        // Vérifier les permissions
        if (!in_array($userRole, ['admin', 'superadmin'], true)) {
            if (!$this->teacherHasActiveAssignment($userId, $subjectId, $classId, $competencyId)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Affectation active requise pour cette compétence.']);
                exit;
            }
        }

        $checkUsage = $this->db->prepare("SELECT COUNT(*) FROM evaluation_competencies WHERE competency_id = ?");
        $checkUsage->execute([$competencyId]);
        if ((int) $checkUsage->fetchColumn() > 0) {
            echo json_encode(['success' => false, 'error' => 'Cette compétence est utilisée dans des évaluations et ne peut pas être supprimée.']);
            exit;
        }

        try {
            $this->db->beginTransaction();

            $stmt = $this->db->prepare("DELETE FROM competencies WHERE id = ?");
            $stmt->execute([$competencyId]);

            $this->db->commit();

            echo json_encode(['success' => true]);
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            echo json_encode(['error' => 'Erreur lors de la suppression: ' . $e->getMessage()]);
        }
        exit;
    }

    /**
     * API: Associe des compétences à une évaluation (AJAX)
     * Maximum 2 compétences par évaluation
     */
    public function apiLinkToEvaluation()
    {
        header('Content-Type: application/json');
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['error' => 'Méthode non autorisée']);
            exit;
        }

        $classId = (int) ($_POST['class_id'] ?? 0);
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $period = trim($_POST['periode'] ?? '');
        $competencyIds = $_POST['competency_ids'] ?? [];

        if ($classId <= 0 || $subjectId <= 0 || empty($period)) {
            echo json_encode(['error' => 'Paramètres manquants']);
            exit;
        }

        // Limiter à 2 compétences maximum
        if (count($competencyIds) > 2) {
            echo json_encode(['error' => 'Maximum 2 compétences par évaluation']);
            exit;
        }

        // Vérifier les permissions
        $userRole = Session::get('user_role');
        $userId = (int) Session::get('user_id');

        if (!in_array($userRole, ['admin', 'superadmin'], true)) {
            $activeYearId = $this->academicYearService->getActiveYearId();
            $check = $this->db->prepare("SELECT COUNT(*) FROM teacher_assignments
                                         WHERE user_id = ? AND subject_id = ? AND class_id = ? AND academic_year_id = ?");
            $check->execute([$userId, $subjectId, $classId, $activeYearId]);
            
            if ($check->fetchColumn() == 0) {
                echo json_encode(['error' => 'Non autorisé']);
                exit;
            }
        }

        try {
            $activeYear = $this->academicYearService->getActiveYear();
            if (!$activeYear) {
                echo json_encode(['error' => 'Aucune année académique active']);
                exit;
            }

            // Récupérer l'ID de la séquence
            $seqStmt = $this->db->prepare("SELECT id FROM sequences WHERE label = ? LIMIT 1");
            $seqStmt->execute([$period]);
            $sequenceId = $seqStmt->fetchColumn();

            $this->db->beginTransaction();

            // Supprimer les associations existantes pour cette évaluation
            $deleteStmt = $this->db->prepare("DELETE FROM evaluation_competencies 
                                              WHERE class_id = ? AND subject_id = ? 
                                              AND academic_year_id = ? AND periode = ?");
            $deleteStmt->execute([$classId, $subjectId, $activeYear['id'], $period]);

            // Ajouter les nouvelles associations si fournies
            if (!empty($competencyIds)) {
                $insertStmt = $this->db->prepare("INSERT INTO evaluation_competencies 
                                                    (class_id, subject_id, academic_year_id, sequence_id, periode, competency_id, position)
                                                    VALUES (?, ?, ?, ?, ?, ?, ?)");
                
                foreach ($competencyIds as $index => $compId) {
                    $insertStmt->execute([
                        $classId,
                        $subjectId,
                        $activeYear['id'],
                        $sequenceId,
                        $period,
                        (int) $compId,
                        $index + 1
                    ]);
                }
            }

            $this->db->commit();

            echo json_encode(['success' => true]);
        } catch (\PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            echo json_encode(['error' => 'Erreur lors de l\'association: ' . $e->getMessage()]);
        }
        exit;
    }

    /**
     * API: Récupère les compétences associées à une évaluation (AJAX)
     */
    public function apiGetEvaluationCompetencies()
    {
        header('Content-Type: application/json');
        
        $classId = (int) ($_GET['class_id'] ?? 0);
        $subjectId = (int) ($_GET['subject_id'] ?? 0);
        $period = trim($_GET['periode'] ?? '');

        if ($classId <= 0 || $subjectId <= 0 || empty($period)) {
            echo json_encode(['error' => 'Paramètres manquants']);
            exit;
        }

        try {
            $activeYear = $this->academicYearService->getActiveYear();
            if (!$activeYear) {
                echo json_encode(['error' => 'Aucune année académique active']);
                exit;
            }

            $stmt = $this->db->prepare("SELECT ec.competency_id, c.libelle, c.description, ec.position
                                         FROM evaluation_competencies ec
                                         INNER JOIN competencies c ON ec.competency_id = c.id
                                         WHERE ec.class_id = ? AND ec.subject_id = ? 
                                         AND ec.academic_year_id = ? AND ec.periode = ?
                                         ORDER BY ec.position");
            $stmt->execute([$classId, $subjectId, $activeYear['id'], $period]);
            $competencies = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'competencies' => $competencies]);
        } catch (\PDOException $e) {
            echo json_encode(['error' => 'Erreur: ' . $e->getMessage()]);
        }
        exit;
    }

    public function apiPendingEvaluationCompetencies(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => __('invalid_request')], JSON_UNESCAPED_UNICODE);
            exit;
        }
        if (Session::get('user_role') !== 'enseignant') {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => __('unauthorized_action')], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $userId = (int) Session::get('user_id');
        $academicYearId = $this->academicYearService->getActiveYearId();
        if ($userId <= 0 || $academicYearId <= 0) {
            echo json_encode(['success' => true, 'pending' => []], JSON_UNESCAPED_UNICODE);
            exit;
        }

        try {
            $stmt = $this->db->prepare("
                SELECT DISTINCT
                    ta.class_id,
                    ta.subject_id,
                    c.nom AS class_name,
                    s.nom AS subject_name,
                    c.teaching_type_id,
                    seq.id AS sequence_id,
                    seq.position AS sequence_position,
                    seq.label AS periode,
                    COALESCE(NULLIF(seq.code, ''), NULLIF(seq.short_label, ''), seq.label) AS evaluation_label
                FROM teacher_assignments ta
                INNER JOIN subject_classes sc
                    ON sc.class_id = ta.class_id
                    AND sc.subject_id = ta.subject_id
                    AND sc.academic_year_id = ta.academic_year_id
                INNER JOIN classes c ON c.id = ta.class_id AND c.status = 1
                INNER JOIN subjects s ON s.id = ta.subject_id AND s.status = 1
                INNER JOIN sequences seq
                    ON seq.is_active = 1
                    AND (c.teaching_type_id IS NULL OR seq.teaching_type_id = c.teaching_type_id)
                LEFT JOIN teaching_types tt ON tt.id = seq.teaching_type_id
                WHERE ta.user_id = ?
                  AND ta.academic_year_id = ?
                  AND (tt.actif = 1 OR seq.teaching_type_id IS NULL)
                  AND EXISTS (
                      SELECT 1
                      FROM grades g
                      INNER JOIN students st ON st.id = g.student_id
                      WHERE g.subject_id = ta.subject_id
                        AND g.academic_year_id = ta.academic_year_id
                        AND st.class_id = ta.class_id
                        AND st.academic_year_id = ta.academic_year_id
                        AND (g.sequence_id = seq.id OR g.periode = seq.label)
                  )
                  AND NOT EXISTS (
                      SELECT 1
                      FROM evaluation_competencies ec
                      WHERE ec.class_id = ta.class_id
                        AND ec.subject_id = ta.subject_id
                        AND ec.academic_year_id = ta.academic_year_id
                        AND (ec.sequence_id = seq.id OR ec.periode = seq.label)
                  )
                ORDER BY class_name, subject_name, sequence_position
            ");
            $stmt->execute([$userId, $academicYearId]);

            $settingsByTeachingType = [];
            $pending = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $teachingTypeId = (int) ($row['teaching_type_id'] ?? 0);
                if (!array_key_exists($teachingTypeId, $settingsByTeachingType)) {
                    $settingsStore = new \App\Services\SettingsStore($this->db, $teachingTypeId);
                    $settingsByTeachingType[$teachingTypeId] = $settingsStore->getBool('grade_entry_competency_required', false);
                }
                if (!$settingsByTeachingType[$teachingTypeId]) {
                    continue;
                }

                $pending[] = [
                    'class_id' => (int) $row['class_id'],
                    'subject_id' => (int) $row['subject_id'],
                    'class_name' => (string) $row['class_name'],
                    'subject_name' => (string) $row['subject_name'],
                    'periode' => (string) $row['periode'],
                    'evaluation_label' => (string) $row['evaluation_label'],
                ];
            }

            echo json_encode(['success' => true, 'pending' => $pending], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        } catch (\PDOException $e) {
            error_log('Unable to load pending evaluation competencies: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => __('error_loading_competencies')], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
}
