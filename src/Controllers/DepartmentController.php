<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;
use App\Core\PermissionManager;
use App\Services\SettingsStore;
use PDO;

/**
 * DepartmentController
 * 
 * Gère le registre des départements pédagogiques.
 * Accès réservé aux utilisateurs ayant la permission 'manage_departments'.
 */
class DepartmentController
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
        
        if (!Session::isLogged()) {
            header("Location: /login");
            exit;
        }
    }

    /**
     * Liste les départements avec support des filtres et recherche instantanée.
     */
    public function index()
    {
        PermissionManager::requirePermission('manage_departments');

        $q = trim((string) ($_GET['q'] ?? ''));
        $teachingTypes = $this->db->query("SELECT * FROM teaching_types WHERE actif = 1 ORDER BY position ASC, nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        $teaching_type_id = array_key_exists('teaching_type_id', $_GET)
            ? (!empty($_GET['teaching_type_id']) ? (int) $_GET['teaching_type_id'] : null)
            : ((new SettingsStore($this->db))->getDefaultTeachingTypeId() ?: null);
        $teaching_form_id = !empty($_GET['teaching_form_id']) ? (int) $_GET['teaching_form_id'] : null;

        $conditions = [];
        $params = [];

        $conditions[] = "(t.actif = 1 OR d.teaching_type_id IS NULL)";

        if ($q !== '') {
            $conditions[] = "(d.nom LIKE ? OR d.nom_en LIKE ? OR d.code LIKE ?)";
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
            $params[] = '%' . $q . '%';
        }

        if ($teaching_type_id !== null) {
            $conditions[] = "d.teaching_type_id = ?";
            $params[] = $teaching_type_id;
        }

        if ($teaching_form_id !== null) {
            $conditions[] = "d.teaching_form_id = ?";
            $params[] = $teaching_form_id;
        }

        $whereClause = !empty($conditions) ? " WHERE " . implode(" AND ", $conditions) : "";
        $query = "SELECT d.*, t.nom as teaching_type_nom, tf.nom as teaching_form_nom FROM departments d LEFT JOIN teaching_types t ON d.teaching_type_id = t.id LEFT JOIN teaching_forms tf ON d.teaching_form_id = tf.id" . $whereClause . " ORDER BY d.nom ASC";

        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $departments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $teachingForms = $this->db->query("SELECT * FROM teaching_forms WHERE status = 1 ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);
        $teachingFormsByType = [];
        foreach ($teachingForms as $form) {
            $typeId = (int) ($form['teaching_type_id'] ?? 0);
            $teachingFormsByType[$typeId][] = $form;
        }

        $filters = [
            'q' => $q,
            'teaching_type_id' => $teaching_type_id,
            'teaching_form_id' => $teaching_form_id
        ];

        include __DIR__ . '/../Views/departments/index.php';
    }

    /**
     * Formulaire de création.
     */
    public function create()
    {
        PermissionManager::requirePermission('manage_departments');

        $teachingTypes = $this->db->query("SELECT * FROM teaching_types ORDER BY position ASC")->fetchAll(PDO::FETCH_ASSOC);
        $teachingForms = $this->getDepartmentTeachingForms();
        include __DIR__ . '/../Views/departments/create.php';
    }

    /**
     * Enregistre un nouveau département.
     */
    public function store()
    {
        PermissionManager::requirePermission('manage_departments');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom = trim((string)($_POST['nom'] ?? ''));
            $nomEn = trim((string)($_POST['nom_en'] ?? ''));
            $code = strtoupper(trim((string)($_POST['code'] ?? '')));
            $teaching_type_id = !empty($_POST['teaching_type_id']) ? (int) $_POST['teaching_type_id'] : null;
            $teaching_form_id = !empty($_POST['teaching_form_id']) ? (int) $_POST['teaching_form_id'] : null;
            $department = [
                'nom' => $nom,
                'nom_en' => $nomEn,
                'code' => $code,
                'teaching_type_id' => $teaching_type_id,
                'teaching_form_id' => $teaching_form_id,
            ];

            if ($nom === '' || $nomEn === '' || $code === '' || !$teaching_type_id || !$teaching_form_id) {
                $error = __('required');
                $teachingTypes = $this->db->query("SELECT * FROM teaching_types ORDER BY position ASC")->fetchAll(PDO::FETCH_ASSOC);
                $teachingForms = $this->getDepartmentTeachingForms();
                include __DIR__ . '/../Views/departments/create.php';
                return;
            }

            $checkForm = $this->db->prepare("SELECT id FROM teaching_forms WHERE id = ? AND teaching_type_id = ? LIMIT 1");
            $checkForm->execute([$teaching_form_id, $teaching_type_id]);
            if (!$checkForm->fetch()) {
                $error = __('required');
                $teachingTypes = $this->db->query("SELECT * FROM teaching_types ORDER BY position ASC")->fetchAll(PDO::FETCH_ASSOC);
                $teachingForms = $this->getDepartmentTeachingForms();
                include __DIR__ . '/../Views/departments/create.php';
                return;
            }

            try {
                $stmt = $this->db->prepare("INSERT INTO departments (nom, nom_en, code, status, teaching_type_id, teaching_form_id) VALUES (?, ?, ?, 1, ?, ?)");
                $stmt->execute([$nom, $nomEn, $code, $teaching_type_id, $teaching_form_id]);
                
                Session::setFlash('success', __('created_success'));
                header("Location: /departments");
                exit;
            } catch (\PDOException $e) {
                $error = __('error_generic');
                $teachingTypes = $this->db->query("SELECT * FROM teaching_types ORDER BY position ASC")->fetchAll(PDO::FETCH_ASSOC);
                $teachingForms = $this->getDepartmentTeachingForms();
                include __DIR__ . '/../Views/departments/create.php';
            }
        }
    }

    /**
     * Formulaire d'édition.
     */
    public function edit($id)
    {
        PermissionManager::requirePermission('manage_departments');

        $stmt = $this->db->prepare("SELECT * FROM departments WHERE id = ?");
        $stmt->execute([(int)$id]);
        $department = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$department) {
            header("Location: /departments");
            exit;
        }

        $teachingTypes = $this->db->query("SELECT * FROM teaching_types ORDER BY position ASC")->fetchAll(PDO::FETCH_ASSOC);
        $teachingForms = $this->getDepartmentTeachingForms();
        include __DIR__ . '/../Views/departments/edit.php';
    }

    /**
     * Met à jour un département.
     */
    public function update($id)
    {
        PermissionManager::requirePermission('manage_departments');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nom = trim((string)($_POST['nom'] ?? ''));
            $nomEn = trim((string)($_POST['nom_en'] ?? ''));
            $code = strtoupper(trim((string)($_POST['code'] ?? '')));
            $teaching_type_id = !empty($_POST['teaching_type_id']) ? (int) $_POST['teaching_type_id'] : null;
            $teaching_form_id = !empty($_POST['teaching_form_id']) ? (int) $_POST['teaching_form_id'] : null;
            $department = [
                'id' => (int) $id,
                'nom' => $nom,
                'nom_en' => $nomEn,
                'code' => $code,
                'teaching_type_id' => $teaching_type_id,
                'teaching_form_id' => $teaching_form_id,
            ];

            if ($nom === '' || $nomEn === '' || $code === '' || !$teaching_type_id || !$teaching_form_id) {
                $error = __('required');
                $teachingTypes = $this->db->query("SELECT * FROM teaching_types ORDER BY position ASC")->fetchAll(PDO::FETCH_ASSOC);
                $teachingForms = $this->getDepartmentTeachingForms();
                include __DIR__ . '/../Views/departments/edit.php';
                return;
            }

            $checkForm = $this->db->prepare("SELECT id FROM teaching_forms WHERE id = ? AND teaching_type_id = ? LIMIT 1");
            $checkForm->execute([$teaching_form_id, $teaching_type_id]);
            if (!$checkForm->fetch()) {
                $error = __('required');
                $teachingTypes = $this->db->query("SELECT * FROM teaching_types ORDER BY position ASC")->fetchAll(PDO::FETCH_ASSOC);
                $teachingForms = $this->getDepartmentTeachingForms();
                include __DIR__ . '/../Views/departments/edit.php';
                return;
            }

            try {
                $stmt = $this->db->prepare("UPDATE departments SET nom = ?, nom_en = ?, code = ?, teaching_type_id = ?, teaching_form_id = ? WHERE id = ?");
                $stmt->execute([$nom, $nomEn, $code, $teaching_type_id, $teaching_form_id, (int)$id]);
                
                Session::setFlash('success', __('updated_success'));
                header("Location: /departments");
                exit;
            } catch (\PDOException $e) {
                error_log('[DepartmentController] Update failed for department ' . (int) $id . ': ' . $e->getMessage());
                $error = __('error_generic');
                $teachingTypes = $this->db->query("SELECT * FROM teaching_types ORDER BY position ASC")->fetchAll(PDO::FETCH_ASSOC);
                $teachingForms = $this->getDepartmentTeachingForms();
                include __DIR__ . '/../Views/departments/edit.php';
            }
        }
    }

    /**
     * Active/Désactive un département.
     */
    public function toggleStatus($id)
    {
        PermissionManager::requirePermission('manage_departments');

        $stmt = $this->db->prepare("UPDATE departments SET status = NOT status WHERE id = ?");
        $stmt->execute([(int)$id]);
        
        Session::setFlash('success', __('updated_success'));
        header("Location: /departments");
        exit;
    }

    public function delete($id)
    {
        PermissionManager::requirePermission('manage_departments');

        if (Session::get('user_role') !== 'superadmin') {
            Session::setFlash('error', __('department_delete_superadmin_only'));
            header("Location: /departments");
            exit;
        }

        try {
            $deps = [];
            $checkSubjects = $this->db->prepare("SELECT COUNT(*) FROM subjects WHERE department_id = ?");
            $checkSubjects->execute([(int)$id]);
            if ($checkSubjects->fetchColumn() > 0) $deps[] = __('department_dependency_subjects');

            $checkClasses = $this->db->prepare("SELECT COUNT(*) FROM classes WHERE department_id = ?");
            $checkClasses->execute([(int)$id]);
            if ($checkClasses->fetchColumn() > 0) $deps[] = __('department_dependency_classes');

            if (!empty($deps)) {
                Session::setFlash('error', __('department_delete_blocked', ['dependencies' => implode(', ', $deps)]));
                header("Location: /departments");
                exit;
            }

            $stmt = $this->db->prepare("DELETE FROM departments WHERE id = ?");
            $stmt->execute([(int)$id]);
            Session::setFlash('success', __('deleted_success'));
        } catch (\PDOException $e) {
            Session::setFlash('error', __('error_generic'));
        }

        header("Location: /departments");
        exit;
    }

    private function getDepartmentTeachingForms(): array
    {
        $stmt = $this->db->query("
            SELECT tf.*, tt.nom AS teaching_type_nom
            FROM teaching_forms tf
            LEFT JOIN teaching_types tt ON tt.id = tf.teaching_type_id
            WHERE tf.status = 1
            ORDER BY tt.nom ASC, tf.nom ASC
        ");

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
