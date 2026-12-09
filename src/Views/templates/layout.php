<?php
/** @var string $content Contenu de la page à injecter */
/** @var string $title Titre de la page */

$user_role = \App\Core\Session::get('user_role');
$user_name = \App\Core\Session::get('user_name', __('user_default'));
$user_initials = strtoupper(substr($user_name, 0, 1));
$app_lang = \App\Core\Session::get('app_lang', 'fr');

// Load settings for logo and school identity
$db = \App\Core\Database::getInstance()->getConnection();
$whatsappTableExists = $db->query("SHOW TABLES LIKE 'whatsapp_settings'")->fetchColumn() !== false;
$whatsappModuleEnabled = true;
if ($whatsappTableExists) {
    $whatsappModuleStmt = $db->query(
        "SELECT setting_value FROM whatsapp_settings WHERE setting_key = 'whatsapp_module_enabled' LIMIT 1"
    );
    $whatsappModuleValue = $whatsappModuleStmt->fetchColumn();
    $whatsappModuleEnabled = (string) $whatsappModuleValue !== '0';
}
$settingsStore = new \App\Services\SettingsStore($db);
$logoManager = \App\Core\LogoManager::getInstance($db);
$school_name = $settingsStore->get('school_name', 'NotesMaster');
$school_code = trim((string) $settingsStore->get('school_code', ''));
$school_identity = $school_code !== '' ? $school_code : $school_name;

// Récupération des données logo pour affichage fiable (base64 ou fallback)
$logoData = [
    'has_logo' => $logoManager->hasLogo(),
    'url' => $logoManager->getLogoUrl(),
    'base64' => $logoManager->hasLogo() ? $logoManager->getLogoBase64() : '',
    'fallback_letter' => $logoManager->getFallbackLetter()
];

$current_path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$current_uri = $_SERVER['REQUEST_URI'];

$isUrlActive = function ($itemUrl) use ($current_path, $current_uri) {
    if ($itemUrl === '/') {
        return $current_path === '/';
    }
    $itemPath = parse_url($itemUrl, PHP_URL_PATH);
    $itemQuery = parse_url($itemUrl, PHP_URL_QUERY);
    
    $pathMatch = ($current_path === $itemPath || strpos($current_path, $itemPath . '/') === 0);
    if (!$pathMatch) {
        return false;
    }
    
    if ($itemQuery) {
        parse_str($itemQuery, $itemParams);
        foreach ($itemParams as $k => $v) {
            if (!isset($_GET[$k]) || $_GET[$k] != $v) {
                return false;
            }
        }
        return true;
    } else {
        if ($itemPath === '/students' && ($current_path === '/students/create' || $current_path === '/students/non-inscrits' || (isset($_GET['only_mine']) && $_GET['only_mine'] == 1))) {
            return false;
        }
        if ($itemPath === '/users' && ($current_path === '/users/create-caissier' || $current_path === '/users/caissiers' || $current_path === '/users/toggle-status')) {
            return false;
        }
        if ($itemPath === '/bulletins' && strpos($current_path, '/bulletins/') === 0) {
            return false;
        }
        if ($itemPath === '/bulletins/discipline' && !in_array($current_path, ['/bulletins/discipline', '/bulletins/discipline/save'])) {
            return false;
        }
        if ($itemPath === '/honors' && strpos($current_path, '/honors/') === 0) {
            return false;
        }
        if ($itemPath === '/expenses' && in_array($current_path, ['/expenses/categories', '/expenses/audit'])) {
            return false;
        }
        if ($itemPath === '/proces-verbal' && strpos($current_path, '/proces-verbal/') === 0) {
            return false;
        }
        if ($itemPath === '/transcripts' && strpos($current_path, '/transcripts/') === 0) {
            return false;
        }
    }
    return true;
};

$isItemAllowed = function ($item) use ($user_role, $whatsappModuleEnabled) {
    if (
        ($item['url'] ?? '') === '/pilotage/whatsapp'
        && !$whatsappModuleEnabled
        && $user_role !== 'superadmin'
    ) {
        return false;
    }

    if ($user_role === 'enseignant') {
        $restrictedUrls = ['/students/create', '/students/non-inscrits', '/classes', '/sequences', '/subjects', '/subject-groups', '/bulletins/discipline', '/users', '/users/caissiers', '/teachers', '/payments', '/discounts', '/scholarships', '/discount_types', '/financial-history', '/expenses', '/expenses/categories', '/expenses/audit', '/bulletins', '/honors', '/proces-verbal', '/transcripts', '/pilotage/rbac', '/academic_years', '/teaching_types', '/levels', '/cycles', '/sections', '/departments', '/settings'];
        if (isset($item['url']) && in_array($item['url'], $restrictedUrls, true)) {
            return false;
        }
    }
    if (isset($item['permission']) && !empty($item['permission'])) {
        return \App\Core\PermissionManager::hasPermission($item['permission']);
    }
    if (isset($item['roles']) && is_array($item['roles'])) {
        if (!in_array($user_role, $item['roles'], true)) {
            return false;
        }
    }
    return true;
};


// Ribbon UI Definition (Inspired by Microsoft Word 365 with Rich Contextual Descriptions)
$ribbon_structure = [
    [
        'id' => 'tab-home',
        'title' => __('home'),
        'icon' => 'bi-house-door',
        'groups' => [
            [
                'title' => __('pilotage') ?? 'Pilotage',
                'items' => [
                    ['icon' => 'bi-speedometer2', 'label' => __('dashboard'), 'url' => '/', 'desc' => __('layout_desc_dashboard')]

                ]
            ],
            [
                'title' => __('enseignant') ?? 'Enseignant',
                'items' => [
                    ['icon' => 'bi-pencil-square', 'label' => __('enter_marks'), 'url' => '/notes', 'permission' => 'manage_marks', 'desc' => __('layout_desc_enter_marks')],
                    ['icon' => 'bi-people', 'label' => __('my_students'), 'url' => '/students', 'permission' => 'view_students', 'desc' => __('layout_desc_my_students')],
                    ['icon' => 'bi-list-check', 'label' => __('competencies_menu'), 'url' => '/competencies/teacher', 'roles' => ['enseignant'], 'desc' => __('teacher_competencies_intro')],
                    ['icon' => 'bi-question-circle', 'label' => __('help'), 'url' => '/documentation', 'desc' => __('layout_desc_help')],


                ]
            ],
            [
                'title' => __('caisse') ?? 'Caisse',
                'items' => [
                    ['icon' => 'bi-credit-card', 'label' => __('payments_menu'), 'url' => '/payments', 'permission' => 'manage_payments', 'desc' => __('layout_desc_payments')],
                    ['icon' => 'bi-exclamation-triangle', 'label' => __('insolvent_title'), 'url' => '/school_fees/insolvables', 'permission' => 'view_financial_reports', 'desc' => __('layout_desc_insolvent')],
                    ['icon' => 'bi-door-open', 'label' => __('classes'), 'url' => '/classes', 'permission' => 'view_classes', 'desc' => __('layout_desc_classes')]
                ]
            ]
        ]
    ],
    [
        'id' => 'tab-pilotage',
        'title' => __('nav_title_pilotage'),
        'icon' => 'bi-sliders2',
        'groups' => [
            [
                'title' => __('layout_security_rights'),
                'items' => [
                    ['icon' => 'bi-shield-lock-fill', 'label' => __('layout_permissions_management'), 'url' => '/pilotage/rbac', 'permission' => 'manage_rbac', 'roles' => ['superadmin', 'admin', 'it_manager'], 'desc' => __('layout_permissions_management_desc')],
                    ['icon' => 'bi-whatsapp', 'label' => 'WhatsApp', 'url' => '/pilotage/whatsapp', 'permission' => 'manage_settings', 'roles' => ['superadmin', 'admin', 'it_manager'], 'desc' => 'Notifications WhatsApp sécurisées et contrôlées.'],
                ]
            ],
            [
                'title' => __('layout_academic_structure'),
                'items' => [
                    ['icon' => 'bi-calendar-event', 'label' => __('academic_years'), 'url' => '/academic_years', 'permission' => 'manage_academic_years', 'roles' => ['superadmin', 'admin', 'it_manager'], 'desc' => __('layout_desc_academic_years')],
                    ['icon' => 'bi-diagram-3', 'label' => __('teaching_types'), 'url' => '/teaching_types', 'permission' => 'manage_teaching_types', 'roles' => ['superadmin', 'admin', 'direction_academique'], 'desc' => __('layout_desc_teaching_types')],
                    ['icon' => 'bi-bar-chart-steps', 'label' => __('layout_levels'), 'url' => '/levels', 'permission' => 'manage_classes_structure', 'roles' => ['superadmin', 'admin', 'direction_academique'], 'desc' => __('layout_levels_desc')],
                    ['icon' => 'bi-layers', 'label' => __('layout_cycles'), 'url' => '/cycles', 'permission' => 'manage_cycles', 'roles' => ['superadmin', 'admin', 'direction_academique'], 'desc' => __('layout_cycles_desc')],
                    ['icon' => 'bi-grid-3x3-gap', 'label' => __('academic_sections'), 'url' => '/sections', 'permission' => 'manage_sections', 'roles' => ['superadmin', 'admin', 'direction_academique'], 'desc' => __('layout_desc_teaching_types')],
                    ['icon' => 'bi-bookmarks', 'label' => __('teaching_forms'), 'url' => '/teaching_forms', 'permission' => 'manage_teaching_forms', 'roles' => ['superadmin', 'admin', 'direction_academique'], 'desc' => __('layout_desc_teaching_forms')],
                    ['icon' => 'bi-building', 'label' => __('departments'), 'url' => '/departments', 'permission' => 'manage_departments', 'roles' => ['superadmin', 'admin', 'it_manager', 'direction_academique'], 'desc' => __('layout_desc_departments')],
                ]
            ],
            [
                'title' => __('layout_system_config'),
                'items' => [
                    ['icon' => 'bi-gear', 'label' => __('settings'), 'url' => '/settings', 'permission' => 'manage_settings', 'roles' => ['superadmin', 'admin', 'direction_academique'], 'desc' => __('layout_desc_settings')],
                    ['icon' => 'bi-question-circle', 'label' => __('help'), 'url' => '/documentation', 'roles' => ['superadmin', 'admin', 'it_manager', 'direction_academique'], 'desc' => __('layout_desc_help_docs')],
                ]
            ]
        ]
    ],
    [
        'id' => 'tab-timetables',
        'title' => __('nav_title_timetables'),
        'icon' => 'bi-calendar3-week',
        'groups' => [
            [
                'title' => __('layout_timetables'),
                'items' => [

                    ['icon' => 'bi-calendar3-week', 'label' => __('my_timetables'), 'url' => '/timetables', 'permission' => 'view_timetables', 'desc' => __('timetables_subtitle')],
                    ['icon' => 'bi-magic', 'label' => __('timetables_wizard_menu'), 'url' => '/timetables/wizard', 'permission' => 'manage_timetables', 'roles' => ['superadmin', 'admin', 'it_manager'], 'desc' => __('timetables_wizard_desc')],
                    ['icon' => 'bi-clock-history', 'label' => __('timetables_slots_menu'), 'url' => '/timetables/slots', 'permission' => 'manage_timetables', 'roles' => ['superadmin', 'admin', 'it_manager'], 'desc' => __('timetables_slots_desc')],
                    ['icon' => 'bi-building', 'label' => __('timetables_rooms_menu'), 'url' => '/timetables/rooms', 'permission' => 'manage_timetables', 'roles' => ['superadmin', 'admin', 'it_manager'], 'desc' => __('timetables_rooms_desc')],
                    ['icon' => 'bi-calendar-range', 'label' => __('timetables_weeks_menu'), 'url' => '/timetables/weeks', 'permission' => 'manage_timetables', 'roles' => ['superadmin', 'admin', 'it_manager'], 'desc' => __('timetables_weeks_desc')]
                ]
            ]
        ]
    ],
    [
        'id' => 'tab-rh',
        'title' => __('nav_title_students'),
        'icon' => 'bi-people',
        'groups' => [
            [
                'title' => __('layout_registrations_students'),
                'items' => [
                    ['icon' => 'bi-person-plus', 'label' => __('register_student_menu'), 'url' => '/students/create', 'permission' => 'manage_students', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_register_student')],
                    ['icon' => 'bi-people', 'label' => __('registered_students_menu'), 'url' => '/students', 'permission' => 'view_students', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_registered_students')],
                    ['icon' => 'bi-person-dash', 'label' => __('unregistered_students_menu'), 'url' => '/students/non-inscrits', 'permission' => 'view_students', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_unregistered_students')],
                    ['icon' => 'bi-person-check', 'label' => __('my_registrations_menu'), 'url' => '/students?only_mine=1', 'permission' => 'view_students', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_my_registrations')],
                    ['icon' => 'bi-camera', 'label' => __('studio_photo_title'), 'url' => '/studio-photo', 'permission' => 'manage_students', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('studio_photo_nav_description')],
                ]
            ]
        ]
    ],
    [
        'id' => 'tab-users',
        'title' => __('nav_title_users'),
        'icon' => 'bi-person-gear',
        'groups' => [
            [
                'title' => __('layout_staff_accounts'),
                'items' => [
                    ['icon' => 'bi-people-fill', 'label' => __('users'), 'url' => '/users', 'permission' => 'manage_users', 'roles' => ['superadmin', 'it_manager'], 'desc' => __('layout_desc_users')],
                    ['icon' => 'bi-person-plus-fill', 'label' => __('manage_cashiers_menu'), 'url' => '/users/caissiers', 'permission' => 'manage_users', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_manage_cashiers')],
                    ['icon' => 'bi-person-badge', 'label' => __('teachers'), 'url' => '/teachers', 'permission' => 'manage_teachers', 'roles' => ['superadmin', 'admin', 'it_manager', 'direction_academique'], 'desc' => __('layout_desc_teachers')],
                ]
            ]
        ]
    ],
    [
        'id' => 'tab-finances',
        'title' => __('nav_title_tuition'),
        'icon' => 'bi-wallet2',
        'groups' => [
            [
                'title' => __('scolarite_menu'),
                'items' => [
                    ['icon' => 'bi-credit-card', 'label' => __('payments_menu'), 'url' => '/payments', 'permission' => 'manage_payments', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_payments')],
                    ['icon' => 'bi-table', 'label' => __('grille_title'), 'url' => '/school_fees/grille', 'permission' => 'view_class_finances', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_grille')],
                    ['icon' => 'bi-diagram-2', 'label' => __('tranches_menu'), 'url' => '/school_fees/tranches', 'permission' => 'edit_class_finances', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_tranches')],
                    ['icon' => 'bi-receipt-cutoff', 'label' => __('versements_menu'), 'url' => '/school_fees/versements', 'permission' => 'view_financial_history', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_versements')],
                    ['icon' => 'bi-exclamation-triangle', 'label' => __('insolvent_title'), 'url' => '/school_fees/insolvables', 'permission' => 'view_financial_reports', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_insolvent')],
                ]
            ],
            [
                'title' => __('discounts'),
                'items' => [
                    ['icon' => 'bi-percent', 'label' => __('discounts_granted'), 'url' => '/discounts', 'permission' => 'manage_discounts', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_discounts_granted')],
                    ['icon' => 'bi-mortarboard', 'label' => __('scholarships'), 'url' => '/scholarships', 'permission' => 'manage_scholarships', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_scholarships')],
                    ['icon' => 'bi-tags', 'label' => __('discount_types_title'), 'url' => '/discount_types', 'permission' => 'manage_discounts', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_discount_types')],
                ]
            ],
        ]
    ],
    [
        'id' => 'tab-expenses',
        'title' => __('nav_title_expenses'),
        'icon' => 'bi-folder2-open',
        'groups' => [
            [
                'title' => __('expenses_menu'),
                'items' => [
                    ['icon' => 'bi-journal-text', 'label' => __('financial_history'), 'url' => '/financial-history', 'permission' => 'view_financial_history', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_financial_history')],
                    ['icon' => 'bi-list-ul', 'label' => __('expenses_list'), 'url' => '/expenses', 'permission' => 'manage_fees', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_expenses_list')],
                    ['icon' => 'bi-tags-fill', 'label' => __('expense_categories'), 'url' => '/expenses/categories', 'permission' => 'manage_fees', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_expense_categories')],
                    ['icon' => 'bi-shield-check', 'label' => __('expense_audit'), 'url' => '/expenses/audit', 'permission' => 'view_system_logs', 'roles' => ['superadmin', 'admin', 'caissier', 'comptable'], 'desc' => __('layout_desc_expense_audit')],
                ]
            ]
        ]
    ],
    [
        'id' => 'tab-notes',
        'title' => __('nav_title_grades'),
        'icon' => 'bi-journal-check',
        'groups' => [
            [
                'title' => __('layout_evaluations_subjects'),
                'items' => [
                    ['icon' => 'bi-check2-square', 'label' => __('evaluations'), 'url' => '/sequences', 'permission' => 'manage_sequences', 'roles' => ['superadmin', 'admin'], 'desc' => __('layout_desc_evaluations')],
                    ['icon' => 'bi-pencil-square', 'label' => __('enter_marks'), 'url' => '/notes', 'permission' => 'manage_marks', 'roles' => ['superadmin', 'admin'], 'desc' => __('layout_desc_enter_marks_central')],
                    ['icon' => 'bi-door-open', 'label' => __('classes'), 'url' => '/classes', 'permission' => 'view_classes', 'roles' => ['superadmin', 'admin'], 'desc' => __('layout_desc_classes_academic')],
                    ['icon' => 'bi-book', 'label' => __('subjects'), 'url' => '/subjects', 'permission' => 'manage_subjects', 'roles' => ['superadmin', 'admin'], 'desc' => __('layout_desc_subjects')],
                    ['icon' => 'bi-collection', 'label' => __('subject_groups') ?? 'Groupe de Modules', 'url' => '/subject-groups', 'permission' => 'manage_subjects', 'roles' => ['superadmin', 'admin'], 'desc' => __('layout_desc_subject_groups')],
                    ['icon' => 'bi-diagram-3', 'label' => 'Compétences et affectations', 'url' => '/competencies', 'permission' => 'manage_subjects', 'roles' => ['superadmin', 'admin'], 'desc' => 'Gestion des compétences et des affectations de matières'],
                    ['icon' => 'bi-shield-check', 'label' => __('discipline_management'), 'url' => '/bulletins/discipline', 'permission' => 'manage_absences', 'roles' => ['superadmin', 'admin'], 'desc' => __('layout_desc_discipline')],
                ]
            ]
        ]
    ],
    [
        'id' => 'tab-print',
        'title' => __('print'),
        'icon' => 'bi-printer',
        'groups' => [
            [
                'title' => __('layout_publishing_documents'),
                'items' => [
                    ['icon' => 'bi-file-earmark-pdf', 'label' => __('bulletins'), 'url' => '/bulletins', 'permission' => 'manage_bulletins', 'roles' => ['superadmin', 'admin'], 'desc' => __('layout_desc_bulletins')],
                    ['icon' => 'bi-person-vcard', 'label' => __('access_cards'), 'url' => '/access-cards', 'permission' => 'manage_bulletins', 'roles' => ['superadmin', 'admin'], 'desc' => __('layout_desc_access_cards')],
                    ['icon' => 'bi-person-badge', 'label' => __('identity_cards'), 'url' => '/identity-cards', 'permission' => 'manage_bulletins', 'roles' => ['superadmin', 'admin'], 'desc' => __('layout_desc_identity_cards')],
                    ['icon' => 'bi-person-vcard', 'label' => __('quick_access_badge_title'), 'url' => '/student-passes', 'permission' => 'manage_bulletins', 'roles' => ['superadmin', 'admin'], 'desc' => __('layout_desc_student_passes')],
                    ['icon' => 'bi-calendar3-week', 'label' => __('layout_timetables_print'), 'url' => '/timetables/print', 'permission' => 'view_timetables', 'desc' => __('layout_desc_timetables_print')],
                    ['icon' => 'bi-award', 'label' => __('honor_roll_title'), 'url' => '/honors', 'permission' => 'manage_bulletins', 'roles' => ['superadmin', 'admin'], 'desc' => __('layout_desc_honor_roll')],
                    ['icon' => 'bi-file-earmark-text', 'label' => __('proces_verbaux'), 'url' => '/proces-verbal', 'permission' => 'manage_bulletins', 'roles' => ['superadmin', 'admin'], 'desc' => __('layout_desc_proces_verbaux')],
                    // ['icon' => 'bi-file-earmark-spreadsheet', 'label' => __('transcripts') ?? 'Relevé de Notes', 'url' => '/transcripts', 'permission' => 'view_transcripts', 'roles' => ['superadmin', 'admin'], 'desc' => 'Génération des relevés de notes consolidés.'],
                ]
            ]
        ]
    ]
];

// Calculate active Ribbon tab dynamically based on current URL route
$active_tab_id = 'tab-home';
foreach ($ribbon_structure as $tab) {
    foreach ($tab['groups'] as $group) {
        foreach ($group['items'] as $item) {
            if ($isItemAllowed($item) && isset($item['url']) && $isUrlActive($item['url'])) {
                $active_tab_id = $tab['id'];
                break 3;
            }
        }
    }
}

// Flat authorized commands list for Command Palette JS
$authorized_commands = [];
foreach ($ribbon_structure as $tab) {
    foreach ($tab['groups'] as $group) {
        foreach ($group['items'] as $item) {
            if ($isItemAllowed($item) && isset($item['url'])) {
                $authorized_commands[] = [
                    'tab' => $tab['title'],
                    'group' => $group['title'],
                    'label' => $item['label'],
                    'icon' => $item['icon'],
                    'url' => $item['url'],
                    'desc' => $item['desc'] ?? ''
                ];
            }
        }
    }
}

// Evaluation réelle et sécurisée de l'onboarding pour l'utilisateur
$user_id = (int) \App\Core\Session::get('user_id', 0);
$onboardingService = new \App\Services\OnboardingService($db);
$onboarding_data = $onboardingService->getOnboardingState($user_id, (string) $user_role);
?>
<!DOCTYPE html>
<html lang="<?= $app_lang ?>" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="/public/assets/camertech-logo.png">
    <link rel="apple-touch-icon" href="/public/assets/camertech-logo.png">
    <script>
        (function () {
            const mediaQuery = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
            const getPreferredTheme = () => {
                const savedTheme = localStorage.getItem('theme');
                if (savedTheme === 'light' || savedTheme === 'dark') {
                    return savedTheme;
                }
                return mediaQuery && mediaQuery.matches ? 'dark' : 'light';
            };

            const applyTheme = () => {
                document.documentElement.setAttribute('data-theme', getPreferredTheme());
            };

            applyTheme();

            if (mediaQuery && typeof mediaQuery.addEventListener === 'function') {
                mediaQuery.addEventListener('change', () => {
                    if (!localStorage.getItem('theme')) {
                        applyTheme();
                    }
                });
            } else if (mediaQuery && typeof mediaQuery.addListener === 'function') {
                mediaQuery.addListener(() => {
                    if (!localStorage.getItem('theme')) {
                        applyTheme();
                    }
                });
            }
        })();

        // --- TRANSLATIONS, COMMANDS & ONBOARDING DATA FOR JAVASCRIPT ---
        window.NM_ONBOARDING_DATA = <?= json_encode($onboarding_data, JSON_UNESCAPED_UNICODE) ?>;
        window.NM_COMMANDS = <?= json_encode($authorized_commands, JSON_UNESCAPED_UNICODE) ?>;
        window.NM_I18N = {
            'lang': <?= json_encode((string) $app_lang) ?>,
            'impact': <?= json_encode([
                'loadingTitle' => __('impact_loading_title'),
                'loadingDescription' => __('impact_loading_description'),
                'cancel' => __('impact_cancel'),
                'analysisErrorTitle' => __('impact_analysis_error_title'),
                'analysisErrorMessage' => __('impact_analysis_error_message'),
                'networkErrorTitle' => __('impact_network_error_title'),
                'serverUnavailable' => __('impact_server_unavailable'),
                'lowRisk' => __('impact_low_risk'),
                'mediumRisk' => __('impact_medium_risk'),
                'highRisk' => __('impact_high_risk'),
                'criticalRisk' => __('impact_critical_risk'),
                'none' => __('impact_none'),
                'target' => __('impact_target'),
                'dependencies' => __('impact_dependencies'),
                'historicalData' => __('impact_historical_data'),
                'invalidReferences' => __('impact_invalid_references'),
                'summaryTitle' => __('impact_summary_title'),
                'noTransferTarget' => __('impact_no_transfer_target'),
                'transferDescription' => __('impact_transfer_description'),
                'noTransferAvailable' => __('impact_no_transfer_available'),
                'explicitConfirmation' => __('impact_explicit_confirmation'),
                'enterName' => __('impact_enter_name'),
                'toAuthorizeDelete' => __('impact_to_authorize_delete'),
                'confirmationChoiceInstruction' => __('impact_confirmation_choice_instruction'),
                'confirmationChoicePlaceholder' => __('impact_confirmation_choice_placeholder'),
                'smartDelete' => __('impact_smart_delete'),
                'directDelete' => __('impact_direct_delete'),
                'transferButton' => __('impact_transfer_button'),
                'archiveButton' => __('impact_archive_button'),
                'safeDeleteButton' => __('impact_safe_delete_button'),
                'directDeleteBlocked' => __('impact_direct_delete_blocked'),
                'directDeleteBlockedMessage' => __('impact_direct_delete_blocked_message'),
                'confirmPermanentDelete' => __('impact_confirm_permanent_delete'),
                'noChangeWithoutValidation' => __('impact_no_change_without_validation'),
                'cancelOperation' => __('impact_cancel_operation'),
                'destinationRequired' => __('impact_destination_required'),
                'selectDestination' => __('impact_select_destination'),
                'wrongConfirmationName' => __('impact_wrong_confirmation_name'),
                'nameMismatch' => __('impact_name_mismatch'),
                'deleteConfirmation' => __('impact_delete_confirmation'),
                'sureDelete' => __('impact_sure_delete'),
                'confirmYes' => __('impact_confirm_yes'),
                'operationSuccess' => __('impact_operation_success'),
                'operationFailure' => __('impact_operation_failure'),
                'processingError' => __('impact_processing_error'),
                'processingFailed' => __('impact_processing_failed'),
                'serverError' => __('impact_server_error'),
                'requestError' => __('impact_request_error'),
                'operationError' => __('impact_operation_error')
            ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
            'confirmation': "<?= addslashes((string) __('confirmation')) ?>",
            'confirm': "<?= addslashes((string) __('confirm')) ?>",
            'cancel': "<?= addslashes((string) __('cancel')) ?>",
            'saving': "<?= addslashes((string) __('saving')) ?>",
            'action_forbidden': "<?= addslashes((string) __('action_forbidden')) ?>",
            'class_not_empty_error': "<?= addslashes((string) __('class_not_empty_error')) ?>",
            'warning_title': "<?= addslashes((string) __('warning_title')) ?>",
            'info_title': "<?= addslashes((string) __('info_title')) ?>",
            'error_title': "<?= addslashes((string) __('error_title')) ?>",
            'success_title': "<?= addslashes((string) __('success_title')) ?>",
            'continue': "<?= addslashes((string) __('continue')) ?>",
            'close': "<?= addslashes((string) __('close')) ?>",
            'understood': "<?= addslashes((string) __('understood')) ?>",
            'ok': "<?= addslashes((string) __('ok')) ?>",
            'are_you_sure': "<?= addslashes((string) __('are_you_sure')) ?>",
            'action_irreversible': "<?= addslashes((string) __('action_irreversible')) ?>",
            'delete': "<?= addslashes((string) __('delete')) ?>",
            'processing': "<?= addslashes((string) __('processing')) ?>",
            'please_wait': "<?= addslashes((string) __('please_wait')) ?>",
            'space_configured': "<?= addslashes((string) __('space_configured')) ?>",
            'configuration_complete': "<?= addslashes((string) __('configuration_complete')) ?>",
            'remaining_step': "<?= addslashes((string) __('remaining_step')) ?>",
            'remaining_steps': "<?= addslashes((string) __('remaining_steps')) ?>",
            'access': "<?= addslashes((string) __('access')) ?>",
            'execute': "<?= addslashes((string) __('execute')) ?>",
            'skip': "<?= addslashes((string) __('skip')) ?>",
            'finish': "<?= addslashes((string) __('finish')) ?>",
            'already_completed': "<?= addslashes((string) __('already_completed')) ?>",
            'onboarding': "<?= addslashes((string) __('onboarding')) ?>",
            'accompaniment_onboarding': "<?= addslashes((string) __('accompaniment_onboarding')) ?>",
            'onboarding_progress_message': "<?= addslashes((string) __('onboarding_progress_message')) ?>"
        };
    </script>
    <title><?= (isset($title) ? $title . ' | ' : '') . __('app_name') ?> - <?= __('app_tagline') ?></title>

    <!-- SEO Meta Tags -->
    <meta name="description" content="<?= isset($meta_description) ? h($meta_description) : __('meta_description_default') ?>">
    <meta name="keywords" content="<?= isset($meta_keywords) ? h($meta_keywords) : __('meta_keywords_default') ?>">
    <link rel="canonical" href="https://copobimat.camertech.com<?= parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?>">
    <meta name="author" content="NoteMaster">
    <meta name="robots" content="index, follow">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://notemaster.camertech.com/">
    <meta property="og:title" content="<?= (isset($title) ? $title . ' | ' : '') . __('app_name') ?>">
    <meta property="og:description" content="<?= __('meta_description_default') ?>">
    <meta property="og:image" content="https://notemaster.camertech.com/public/img/og-image.jpg">

    <!-- Structured Data (JSON-LD) -->
    <script type="application/ld+json"> 
    {
      "@context": "https://schema.org",
      "@type": "SoftwareApplication",
      "name": "NoteMaster",
      "operatingSystem": "All",
      "applicationCategory": "EducationalApplication",
      "description": "<?= addslashes((string) __('app_description')) ?>",
      "offers": {
        "@type": "Offer",
        "price": "0",
        "priceCurrency": "XAF"
      },
      "publisher": {
        "@type": "Organization",
        "name": "NoteMaster",
        "url": "https://notemaster.camertech.com",
        "logo": "https://notemaster.camertech.com/public/img/logo.png"
      }
    }
    </script>

    <!-- Google Fonts: Inter & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">

    <?php
    $asset_version = file_exists(__DIR__ . '/../../../public/css/modern-dashboard.css')
        ? filemtime(__DIR__ . '/../../../public/css/modern-dashboard.css')
        : '2.4.0';
    ?>
    <link rel="stylesheet" href="/public/css/modern-dashboard.css?v=<?= $asset_version ?>">
    <link rel="stylesheet" href="/public/css/alerts-premium.css?v=<?= $asset_version ?>">
    <link rel="stylesheet" href="/public/css/ux-improvements.css?v=<?= $asset_version ?>">
    <link rel="stylesheet" href="/public/css/topbar-onboarding.css?v=<?= $asset_version ?>">
    <?php
    $navbar_stylesheet = __DIR__ . '/../../../public/css/desktop-navbar.css';
    $navbar_asset_version = file_exists($navbar_stylesheet)
        ? filemtime($navbar_stylesheet) . '-' . filesize($navbar_stylesheet)
        : $asset_version;
    ?>
    <link rel="stylesheet" href="/public/css/desktop-navbar.css?v=<?= $navbar_asset_version ?>">

    <style>
        :root {
            --primary-color: #7c3aed;
            --primary-rgb: 124, 58, 237;
        }

        body {
            font-family: 'Inter', sans-serif;
            font-size: 13px;
        }

        h1, h2, h3, h4, h5, h6, .page-title, .ribbon-brand-text {
            font-family: 'Outfit', sans-serif;
        }

        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        .dropdown-menu-modern {
            border: none;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            border-radius: 16px;
            padding: 0.75rem;
            min-width: 240px;
        }

        .dropdown-item-modern {
            border-radius: 10px;
            padding: 0.6rem 1rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.2s;
        }

        .dropdown-item-modern:hover {
            background: #f1f5f9;
        }

        /* --- Global Table Row Actions (Affichage dynamique au survol de la ligne) --- */
        .table-row-actions {
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s ease-in-out, visibility 0.2s ease-in-out, transform 0.2s ease-in-out;
            transform: translateX(4px);
        }

        tr:hover .table-row-actions,
        tr:focus-within .table-row-actions,
        .table-row-actions:focus-within,
        .table-row-actions.show {
            opacity: 1;
            visibility: visible;
            transform: translateX(0);
        }

        /* Survol tactile & mobile : Toujours visible pour garantir l'accessibilité */
        @media (hover: none) {
            .table-row-actions {
                opacity: 1;
                visibility: visible;
                transform: none;
            }
        }

        /* Dark Mode Support for Dropdowns, Modals, Forms & Components */
        [data-theme="dark"] .dropdown-menu-modern {
            background-color: #1e293b;
            border: 1px solid rgba(255, 255, 255, 0.12);
        }

        [data-theme="dark"] .dropdown-item-modern {
            color: #ffffff;
        }

        [data-theme="dark"] .dropdown-item-modern:hover {
            background: rgba(255, 255, 255, 0.08);
        }

        /* Global Dark Mode Contrast & Components Fixes */
        [data-theme="dark"] select,
        [data-theme="dark"] .form-select,
        [data-theme="dark"] .form-control {
            background-color: #1e293b !important;
            color: #f8fafc !important;
            border-color: rgba(255, 255, 255, 0.15) !important;
        }

        [data-theme="dark"] select option,
        [data-theme="dark"] .form-select option {
            background-color: #1e293b !important;
            color: #f8fafc !important;
        }

        [data-theme="dark"] select option:hover,
        [data-theme="dark"] select option:focus,
        [data-theme="dark"] select option:checked,
        [data-theme="dark"] .form-select option:hover,
        [data-theme="dark"] .form-select option:focus,
        [data-theme="dark"] .form-select option:checked {
            background-color: #3b82f6 !important;
            color: #ffffff !important;
        }

        [data-theme="dark"] .dropdown-menu {
            background-color: #1e293b !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.5) !important;
        }

        [data-theme="dark"] .dropdown-item {
            color: #e2e8f0 !important;
        }

        [data-theme="dark"] .dropdown-item:hover,
        [data-theme="dark"] .dropdown-item:focus {
            background-color: rgba(255, 255, 255, 0.08) !important;
            color: #ffffff !important;
        }

        [data-theme="dark"] .modal-content {
            background-color: #0f172a !important;
            color: #f8fafc !important;
            border: 1px solid rgba(255, 255, 255, 0.15) !important;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.6) !important;
        }

        [data-theme="dark"] .modal-header {
            border-bottom-color: rgba(255, 255, 255, 0.1) !important;
        }

        [data-theme="dark"] .modal-footer {
            border-top-color: rgba(255, 255, 255, 0.1) !important;
            background-color: rgba(15, 23, 42, 0.95) !important;
        }

        [data-theme="dark"] .btn-close {
            filter: invert(1) grayscale(100%) brightness(200%);
        }

        [data-theme="dark"] .card-theme,
        [data-theme="dark"] .modern-card {
            background-color: #1e293b !important;
            border-color: rgba(255, 255, 255, 0.1) !important;
            color: #f8fafc !important;
        }

        [data-theme="dark"] .text-muted-theme,
        [data-theme="dark"] .text-muted {
            color: #94a3b8 !important;
        }

        [data-theme="dark"] .text-main-theme {
            color: #f8fafc !important;
        }

        /* Select2 Dark Mode Fixes */
        [data-theme="dark"] .select2-container--default .select2-selection--single,
        [data-theme="dark"] .select2-container--default .select2-selection--multiple {
            background-color: #1e293b !important;
            border-color: rgba(255, 255, 255, 0.15) !important;
            color: #f8fafc !important;
        }

        [data-theme="dark"] .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #f8fafc !important;
        }

        [data-theme="dark"] .select2-dropdown {
            background-color: #1e293b !important;
            border-color: rgba(255, 255, 255, 0.15) !important;
            color: #f8fafc !important;
        }

        [data-theme="dark"] .select2-results__option {
            background-color: #1e293b !important;
            color: #f8fafc !important;
        }

        [data-theme="dark"] .select2-results__option--highlighted[aria-selected] {
            background-color: #3b82f6 !important;
            color: #ffffff !important;
        }

        .btn-theme-soft {
            background: #f8fafc;
            color: #475569;
        }

        [data-theme="dark"] .btn-theme-soft {
            background: rgba(255, 255, 255, 0.1) !important;
            color: #f8fafc !important;
        }

        .user-profile-pill {
            background: #f8fafc;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        [data-theme="dark"] .user-profile-pill {
            background: rgba(255, 255, 255, 0.05) !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
        }
    </style>
    <link rel="stylesheet" href="/public/css/impact-radiography.css?v=<?= $asset_version ?? '1.0' ?>">
</head>

<body>

    <div class="dashboard-wrapper">
        <!-- DESKTOP NAVBAR STREAMLINED NAVIGATION (SAAS STYLE WITH INDEPENDENT DROPDOWNS) -->
        <nav class="desktop-navbar-container" id="desktopNavbarContainer">
            
            <div class="navbar-top-row" id="ribbonTopBar">
                <!-- Gauche : Mobile Button + Logo + Quick Access Toolbar (QAT) + Global Search Input -->
                <div class="d-flex align-items-center gap-2 flex-grow-1 overflow-hidden" style="max-width: 750px;">
                    <!-- Mobile Menu Button (WCAG 44x44px Touch Target) -->
                    <?php if (\App\Core\Session::isLogged()): ?>
                        <button class="btn btn-theme-soft p-0 d-lg-none border-0 rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileRibbonDrawer" title="<?= __('mobile_menu') ?>" aria-label="<?= __('mobile_menu') ?>" style="width: 44px; height: 44px;">
                            <i class="bi bi-list fs-3 text-main-theme"></i>
                        </button>
                    <?php endif; ?>

                    <!-- Brand / Logo -->
                    <a href="/" class="ribbon-brand flex-shrink-0 me-1 text-decoration-none" id="tourBrandLogo">
                        <?php if ($logoData['has_logo'] && !empty($logoData['base64'])): ?>
                            <div class="sidebar-logo-container" style="width: 32px; height: 32px;">
                                <img src="<?= htmlspecialchars($logoData['base64']) ?>" alt="<?= __('logo') ?>" class="sidebar-logo">
                            </div>
                        <?php elseif ($logoData['has_logo'] && !empty($logoData['url'])): ?>
                            <div class="sidebar-logo-container" style="width: 32px; height: 32px;">
                                <img src="<?= htmlspecialchars($logoData['url']) ?>" alt="<?= __('logo') ?>" class="sidebar-logo">
                            </div>
                        <?php else: ?>
                            <div class="logo-fallback-modern" style="width: 32px; height: 32px; font-size: 1.05rem;">
                                <?= htmlspecialchars($logoData['fallback_letter']) ?>
                            </div>
                        <?php endif; ?>
                        <span class="ribbon-brand-text d-none d-sm-inline fw-bold"><?= htmlspecialchars((string) $school_identity) ?></span>
                    </a>

                    <!-- Quick Access Toolbar (QAT) -->
                    <?php if (\App\Core\Session::isLogged()): ?>
                        <div class="ribbon-qat-container d-none d-md-flex me-2 flex-shrink-0" id="tourQAT">
                            <a href="/" class="ribbon-qat-btn <?= $current_path === '/' ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-html="true" title="<div class='tooltip-rich-title'><i class='bi bi-house-door'></i> <?= addslashes((string) __('dashboard')) ?></div><div class='tooltip-rich-desc'><?= addslashes((string) __('layout_desc_dashboard')) ?></div>">
                                <i class="bi bi-house-door"></i>
                            </a>
                            <?php if (\App\Core\PermissionManager::hasPermission('manage_marks')): ?>
                                <a href="/notes" class="ribbon-qat-btn <?= strpos($current_path, '/notes') === 0 ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-html="true" title="<div class='tooltip-rich-title'><i class='bi bi-pencil-square'></i> <?= addslashes((string) __('enter_marks')) ?></div><div class='tooltip-rich-desc'><?= addslashes((string) __('layout_desc_enter_marks')) ?></div>">
                                    <i class="bi bi-pencil-square"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (\App\Core\PermissionManager::hasPermission('view_timetables')): ?>
                                <a href="/timetables" class="ribbon-qat-btn <?= strpos($current_path, '/timetables') === 0 ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-html="true" title="<div class='tooltip-rich-title'><i class='bi bi-calendar3-week'></i> <?= addslashes((string) __('timetables_menu')) ?></div><div class='tooltip-rich-desc'><?= addslashes((string) __('timetables_subtitle')) ?></div>">
                                    <i class="bi bi-calendar3-week"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (\App\Core\PermissionManager::hasPermission('manage_payments')): ?>
                                <a href="/payments" class="ribbon-qat-btn <?= strpos($current_path, '/payments') === 0 ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-html="true" title="<div class='tooltip-rich-title'><i class='bi bi-credit-card'></i> <?= addslashes((string) __('payments_menu')) ?></div><div class='tooltip-rich-desc'><?= addslashes((string) __('layout_desc_payments')) ?></div>">
                                    <i class="bi bi-credit-card"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (\App\Core\PermissionManager::hasPermission('manage_students')): ?>
                                <a href="/students/create" class="ribbon-qat-btn <?= strpos($current_path, '/students/create') === 0 ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-html="true" title="<div class='tooltip-rich-title'><i class='bi bi-person-plus'></i> <?= addslashes((string) __('register_student_menu')) ?></div><div class='tooltip-rich-desc'><?= addslashes((string) __('layout_desc_register_student')) ?></div>">
                                    <i class="bi bi-person-plus"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (\App\Core\PermissionManager::hasPermission('manage_students')): ?>
                                <a href="/studio-photo" class="ribbon-qat-btn square-icon-btn <?= strpos($current_path, '/studio-photo') === 0 ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-html="true" title="<div class='tooltip-rich-title'><i class='bi bi-camera'></i> <?= h(__('studio_photo_title')) ?></div><div class='tooltip-rich-desc'><?= h(__('studio_photo_nav_description')) ?></div>">
                                    <i class="bi bi-camera"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (\App\Core\PermissionManager::hasPermission('manage_bulletins')): ?>
                                <a href="/bulletins" class="ribbon-qat-btn <?= strpos($current_path, '/bulletins') === 0 ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-html="true" title="<div class='tooltip-rich-title'><i class='bi bi-printer'></i> <?= addslashes((string) __('bulletins')) ?></div><div class='tooltip-rich-desc'><?= addslashes((string) __('layout_desc_bulletins')) ?></div>">
                                    <i class="bi bi-printer"></i>
                                </a>
                            <?php endif; ?>
                            <?php if (\App\Core\PermissionManager::hasPermission('manage_rbac')): ?>
                                <a href="/pilotage/rbac" class="ribbon-qat-btn <?= strpos($current_path, '/pilotage/rbac') === 0 ? 'active' : '' ?>" data-bs-toggle="tooltip" data-bs-html="true" title="<div class='tooltip-rich-title'><i class='bi bi-shield-lock-fill'></i> <?= addslashes((string) __('layout_permissions_management')) ?></div><div class='tooltip-rich-desc'><?= addslashes((string) __('layout_permissions_management_desc')) ?></div>">
                                    <i class="bi bi-shield-lock-fill text-primary"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Global Search Trigger (Ctrl+K) -->
                    <?php if (\App\Core\Session::isLogged()): ?>
                        <div class="input-group search-pill bg-white bg-opacity-10 rounded-pill px-2 align-items-center flex-grow-1 cursor-pointer d-none d-sm-flex" id="openCmdPaletteTrigger" style="border: 1px solid var(--border-color) !important; max-width: 340px; min-height: 36px; cursor: pointer;">
                            <span class="input-group-text border-0 bg-transparent text-primary p-1 ps-1">
                                <i class="bi bi-search" style="font-size: 0.85rem;"></i>
                            </span>
                            <input type="text" class="form-control border-0 bg-transparent shadow-none py-1 text-main cursor-pointer"
                                placeholder="<?= addslashes((string) __('search')) ?>... (Ctrl+K)" readonly style="font-size: 0.8rem; height: 32px; cursor: pointer;">
                            <span class="badge bg-secondary bg-opacity-10 text-muted border rounded-pill extra-small px-1-5 py-0 me-1 d-none d-md-inline" style="font-size: 0.65rem;">⌘K</span>
                        </div>
                        <button type="button" class="btn btn-theme-soft rounded-circle d-flex d-sm-none align-items-center justify-content-center p-0 border-0 flex-shrink-0"
                                id="openCmdPaletteTriggerMobile" title="<?= addslashes((string) __('search_command')) ?> (Ctrl+K)" style="width: 44px; height: 44px;">
                            <i class="bi bi-search fs-5 text-primary"></i>
                        </button>
                    <?php endif; ?>
                </div>

                <!-- Droite : Actions Utilitaire + Profil -->
                <div class="d-flex align-items-center gap-1-5 gap-sm-2 flex-shrink-0">
                    <?php if (\App\Core\Session::isLogged()): ?>
                        <!-- 1. Pill Badge Widget de Progression -->
                        <div class="dropdown me-1 d-none" id="onboardingProgressPillDropdown" style="display: none !important;">
                            <div class="onboarding-pill-badge" data-bs-toggle="dropdown" aria-expanded="false" title="<?= addslashes((string) __('onboarding_progress_title')) ?>">
                                <span class="pill-sparkle">✨</span>
                                <span id="onboardingPillText">⚡ 0% <?= __('configured') ?></span>
                                <i class="bi bi-chevron-down extra-small opacity-75 ms-1"></i>
                            </div>
                            <div class="dropdown-menu dropdown-menu-end onboarding-checklist-menu p-3">
                                <div class="onboarding-checklist-header d-flex align-items-center justify-content-between">
                                    <div>
                                        <h6 class="fw-bold m-0 fs-6 text-main-theme"><?= __('layout_onboarding_guide') ?></h6>
                                        <small class="text-muted" id="onboardingChecklistRemaining"><?= __('layout_remaining_steps') ?></small>
                                    </div>
                                    <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2 py-1 extra-small"><?= __('setup') ?></span>
                                </div>
                                <div id="onboardingChecklistContainer" class="d-flex flex-column gap-1 my-2">
                                    <!-- Dynamic Checklist items rendered via JS -->
                                </div>
                                <div class="mt-2 pt-2 border-top text-center">
                                    <a href="/documentation" class="text-decoration-none extra-small text-muted hover-opacity-100">
                                        <i class="bi bi-question-circle me-1"></i> <?= __('layout_need_help_to_configure') ?>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Bouton CTA Dynamique Contextuel -->
                        <a href="/settings" class="btn-onboarding-cta pulse-glow me-1 d-none" id="onboardingPrimaryCTA" style="display: none !important;">
                            <i class="bi bi-rocket-takeoff"></i> <?= __('layout_configure_now') ?>
                        </a>

                        <!-- 3. Smart Notification Bell Dropdown -->
                        <div class="dropdown" id="onboardingBellDropdown">
                            <button type="button" class="btn btn-theme-soft notification-bell-btn rounded-circle d-flex align-items-center justify-content-center p-0 border-0 shadow-sm transition-all"
                                    data-bs-toggle="dropdown" aria-expanded="false" title="<?= addslashes((string) __('layout_notifications_tips')) ?>" style="width: 44px; height: 44px;">
                                <i class="bi bi-bell fs-5 text-main-theme"></i>
                                <span class="notification-bell-badge" id="onboardingBellBadge"></span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end notification-drawer-menu shadow-lg border-0 p-3 mt-2">
                                <div class="d-flex align-items-center justify-content-between pb-2 mb-2 border-bottom">
                                    <h6 class="fw-bold m-0 fs-6 text-main-theme"><?= __('layout_notifications_tips') ?></h6>
                                    <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill extra-small"><?= __('onboarding') ?></span>
                                </div>
                                <div class="notification-item-card">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="p-2 rounded-circle bg-primary bg-opacity-10 text-primary flex-shrink-0">
                                            <i class="bi bi-hand-thumbs-up fs-6"></i>
                                        </div>
                                        <div>
                                            <span class="fw-semibold d-block text-main-theme" style="font-size: 0.82rem;"><?= __('layout_welcome_message') ?></span>
                                            <p class="text-muted extra-small mb-1"><?= __('layout_welcome_desc') ?></p>
                                            <a href="javascript:void(0)" onclick="TopBarOnboarding.updateUI()" class="extra-small text-primary fw-semibold text-decoration-none">
                                                <?= __('layout_view_checklist') ?>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="notification-item-card">
                                    <div class="d-flex align-items-start gap-2">
                                        <div class="p-2 rounded-circle bg-info bg-opacity-10 text-info flex-shrink-0">
                                            <i class="bi bi-lightning-charge fs-6"></i>
                                        </div>
                                        <div>
                                            <span class="fw-semibold d-block text-main-theme" style="font-size: 0.82rem;"><?= __('layout_pro_tip_shortcuts') ?></span>
                                            <p class="text-muted extra-small mb-0"><?= __('layout_pro_tip_shortcuts_desc') ?></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 4. Interactive Guided Tour Button -->
                        <button type="button" class="btn btn-theme-soft rounded-circle d-none d-sm-flex align-items-center justify-content-center p-0 border-0 shadow-sm transition-all"
                                id="startGuidedTour" title="<?= addslashes((string) __('layout_discover_navigation')) ?>" style="width: 44px; height: 44px;">
                            <i class="bi bi-compass fs-5 text-primary"></i>
                        </button>
                    <?php endif; ?>

                    <!-- Theme Toggle -->
                    <button class="theme-toggle-btn btn btn-theme-soft rounded-circle d-flex align-items-center justify-content-center p-0 border-0 shadow-sm transition-all"
                            id="themeToggle" title="<?= __('change_theme') ?>" style="width: 44px; height: 44px;">
                        <i class="bi bi-moon-stars fs-5 text-main-theme"></i>
                    </button>

                    <!-- Compact User Account Avatar Dropdown -->
                    <?php if (\App\Core\Session::isLogged()): ?>
                        <div class="dropdown" id="tourUserAccount">
                            <a href="#"
                                class="user-avatar-btn d-flex align-items-center justify-content-center text-decoration-none"
                                data-bs-toggle="dropdown" aria-expanded="false"
                                data-bs-placement="bottom" title="<?= h($user_name) ?> (<?= h(__($user_role)) ?>)"
                                style="width: 44px; height: 44px;">
                                <?= $user_initials ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 rounded-4 p-2 mt-2" style="min-width: 260px;">
                                <li>
                                    <div class="user-dropdown-header-card d-flex align-items-center gap-2 p-2 rounded-3 bg-card border mb-2">
                                        <div class="user-avatar bg-primary text-white d-flex align-items-center justify-content-center rounded-circle fw-bold shadow-sm flex-shrink-0"
                                            style="width: 40px; height: 40px; font-size: 1.1rem;">
                                            <?= $user_initials ?>
                                        </div>
                                        <div class="d-flex flex-column text-start overflow-hidden">
                                            <span class="text-main-theme fw-bold text-truncate lh-1" style="font-size: 0.9rem;"><?= h($user_name) ?></span>
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill mt-1 w-auto align-self-start extra-small"><?= h(__($user_role)) ?></span>
                                        </div>
                                    </div>
                                </li>
                                <li>
                                    <a class="dropdown-item dropdown-item-modern py-2" href="/profile">
                                        <i class="bi bi-person text-primary fs-5 me-2"></i> <?= __('my_profile') ?>
                                    </a>
                                </li>
                                <?php if (\App\Core\PermissionManager::hasPermission('manage_rbac')): ?>
                                    <li>
                                        <a class="dropdown-item dropdown-item-modern py-2" href="/pilotage/rbac">
                                            <i class="bi bi-shield-lock-fill text-primary fs-5 me-2"></i> <?= __('layout_permissions_management') ?>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <?php if (in_array($user_role, ['superadmin', 'admin'])): ?>
                                    <li>
                                        <a class="dropdown-item dropdown-item-modern py-2" href="/settings">
                                            <i class="bi bi-gear text-secondary fs-5 me-2"></i> <?= __('settings') ?>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <li class="d-none">
                                    <a class="dropdown-item dropdown-item-modern py-2" href="javascript:void(0)" onclick="window.TopBarOnboarding.relaunch();">
                                        <i class="bi bi-compass text-primary fs-5 me-2"></i> <?= __('layout_relaunch_onboarding') ?>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item dropdown-item-modern py-2" href="javascript:void(0)" onclick="document.getElementById('themeToggle').click();">
                                        <i class="bi bi-moon-stars text-warning fs-5 me-2"></i> <?= __('change_theme') ?>
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li><h6 class="dropdown-header small text-uppercase fw-bold text-muted"><?= __('language') ?></h6></li>
                                <li>
                                    <a class="dropdown-item dropdown-item-modern py-2 <?= $app_lang === 'fr' ? 'active' : '' ?>"
                                        href="javascript:void(0)" onclick="UX.switchLanguage('fr')">
                                        <span class="fs-5 me-2">🇫🇷</span> <?= __('french') ?>
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item dropdown-item-modern py-2 <?= $app_lang === 'en' ? 'active' : '' ?>"
                                        href="javascript:void(0)" onclick="UX.switchLanguage('en')">
                                        <span class="fs-5 me-2">🇺🇸</span> <?= __('english') ?>
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <a class="dropdown-item dropdown-item-modern py-2 text-danger" href="/logout">
                                        <i class="bi bi-box-arrow-right fs-5 me-2"></i> <?= __('logout') ?>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="d-flex align-items-center gap-2">
                            <a href="/login" class="btn btn-primary rounded-pill px-3 py-2 btn-sm fw-bold shadow-sm">
                                <?= __('login') ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 2. DESKTOP NAVIGATION BAR (SAAS DROPDOWNS AUTONOMES) -->
            <?php if (\App\Core\Session::isLogged()): ?>
                <div class="desktop-nav-menu-bar d-none d-lg-flex px-3" id="tourRibbonTabs">
                    <div class="desktop-nav-sidebar-header">
                        <div class="desktop-nav-sidebar-heading">
                            <span class="desktop-nav-sidebar-eyebrow"><?= htmlspecialchars((string) __('layout_workspace_navigation'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="desktop-nav-sidebar-title"><?= htmlspecialchars((string) __('layout_main_navigation'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <button type="button" class="desktop-nav-collapse-btn" id="desktopNavCollapseToggle"
                                aria-controls="desktopNavItems" aria-expanded="true"
                                aria-label="<?= htmlspecialchars((string) __('layout_collapse_navigation'), ENT_QUOTES, 'UTF-8') ?>"
                                title="<?= htmlspecialchars((string) __('layout_collapse_navigation'), ENT_QUOTES, 'UTF-8') ?>"
                                data-label-collapse="<?= htmlspecialchars((string) __('layout_collapse_navigation'), ENT_QUOTES, 'UTF-8') ?>"
                                data-label-expand="<?= htmlspecialchars((string) __('layout_expand_navigation'), ENT_QUOTES, 'UTF-8') ?>">
                            <i class="bi bi-chevron-bar-left" aria-hidden="true"></i>
                            <span><?= htmlspecialchars((string) __('layout_collapse_navigation'), ENT_QUOTES, 'UTF-8') ?></span>
                        </button>
                    </div>
                    <div class="desktop-nav-items-wrapper flex-grow-1" id="desktopNavItems">
                        <?php foreach ($ribbon_structure as $tab): ?>
                            <?php
                            $tab_accessible_groups = [];
                            $total_items_in_tab = 0;
                            foreach ($tab['groups'] as $group) {
                                $visible_items = array_filter($group['items'], fn($item) => $isItemAllowed($item));
                                if (!empty($visible_items)) {
                                    $tab_accessible_groups[] = [
                                        'title' => $group['title'],
                                        'items' => array_values($visible_items)
                                    ];
                                    $total_items_in_tab += count($visible_items);
                                }
                            }
                            ?>
                            <?php if ($total_items_in_tab > 0): ?>
                                <?php $isTabActive = ($tab['id'] === $active_tab_id); ?>
                                <div class="nav-dropdown-wrapper">
                                    <button type="button" 
                                            class="nav-item-btn nav-dropdown-trigger <?= $isTabActive ? 'active' : '' ?>" 
                                            id="nav-trigger-<?= $tab['id'] ?>"
                                            aria-expanded="false" 
                                            aria-haspopup="true"
                                            aria-controls="nav-menu-<?= $tab['id'] ?>"
                                            data-nav-target="nav-menu-<?= $tab['id'] ?>">
                                        <i class="bi <?= $tab['icon'] ?>"></i>
                                        <span><?= htmlspecialchars($tab['title']) ?></span>
                                        <i class="bi bi-chevron-down dropdown-arrow"></i>
                                    </button>

                                    <!-- Independent Popover Dropdown Menu -->
                                    <div class="nav-dropdown-menu <?= count($tab_accessible_groups) > 1 || $total_items_in_tab > 6 ? 'multi-column' : '' ?>" 
                                         id="nav-menu-<?= $tab['id'] ?>" 
                                         aria-labelledby="nav-trigger-<?= $tab['id'] ?>" 
                                         role="menu">
                                        <div class="dropdown-content-grid">
                                            <?php foreach ($tab_accessible_groups as $group): ?>
                                                <div class="dropdown-group-section">
                                                    <div class="dropdown-group-header">
                                                        <i class="bi bi-folder2-open me-1"></i> <?= htmlspecialchars($group['title']) ?>
                                                    </div>
                                                    <div class="dropdown-group-links">
                                                        <?php foreach ($group['items'] as $item): ?>
                                                            <?php $itemActive = isset($item['url']) && $isUrlActive($item['url']); ?>
                                                            <?php if (!empty($item['placeholder'])): ?>
                                                            <div class="dropdown-nav-link dropdown-nav-link--placeholder" role="note">
                                                            <?php else: ?>
                                                            <a href="<?= $item['url'] ?>"
                                                               class="dropdown-nav-link <?= $itemActive ? 'active' : '' ?>"
                                                               role="menuitem">
                                                            <?php endif; ?>
                                                                <div class="link-icon-box">
                                                                    <i class="bi <?= $item['icon'] ?>"></i>
                                                                </div>
                                                                <div class="link-text-content">
                                                                    <div class="link-title-row">
                                                                        <span class="link-title"><?= htmlspecialchars($item['label']) ?></span>
                                                                        <?php if ($itemActive): ?>
                                                                            <span class="active-dot"></span>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <?php if (!empty($item['desc'])): ?>
                                                                        <span class="link-desc"><?= htmlspecialchars($item['desc']) ?></span>
                                                                    <?php endif; ?>
                                                                    <?php if (!empty($item['status'])): ?>
                                                                        <span class="link-desc"><?= htmlspecialchars($item['status']) ?></span>
                                                                    <?php endif; ?>
                                                                </div>
                                                            <?php if (!empty($item['placeholder'])): ?>
                                                            </div>
                                                            <?php else: ?>
                                                            </a>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </nav>

        <!-- Mobile Navigation Offcanvas Drawer (Canva SaaS Inspired - Navigation Focus & One-Handed UX) -->
        <?php if (\App\Core\Session::isLogged()): ?>
            <div class="offcanvas offcanvas-start ribbon-mobile-drawer shadow-lg border-0" tabindex="-1" id="mobileRibbonDrawer" aria-labelledby="mobileRibbonDrawerLabel" style="width: 320px; max-width: 88vw;">
                <!-- Offcanvas Header: Canva Workspace Banner -->
                <div class="offcanvas-header flex-column align-items-stretch border-bottom pb-3 pt-3 px-3 position-relative" style="background: linear-gradient(135deg, rgba(124, 58, 237, 0.12) 0%, rgba(59, 130, 246, 0.08) 100%);">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="d-flex align-items-center gap-2-5 overflow-hidden">
                            <?php if ($logoData['has_logo'] && !empty($logoData['base64'])): ?>
                                <img src="<?= htmlspecialchars($logoData['base64']) ?>" alt="Logo" style="width: 36px; height: 36px; object-fit: contain;" class="rounded-2 shadow-sm">
                            <?php elseif ($logoData['has_logo'] && !empty($logoData['url'])): ?>
                                <img src="<?= htmlspecialchars($logoData['url']) ?>" alt="Logo" style="width: 36px; height: 36px; object-fit: contain;" class="rounded-2 shadow-sm">
                            <?php else: ?>
                                <div class="logo-fallback-modern" style="width: 36px; height: 36px; font-size: 1.1rem;">
                                    <?= htmlspecialchars($logoData['fallback_letter']) ?>
                                </div>
                            <?php endif; ?>
                            <div class="d-flex flex-column text-start overflow-hidden">
                                <h5 class="offcanvas-title fw-bold fs-6 text-main-theme m-0 text-truncate" id="mobileRibbonDrawerLabel"><?= htmlspecialchars((string) $school_identity) ?></h5>
                                <span class="extra-small text-primary fw-semibold" style="font-size: 0.7rem;"><?= __('layout_management_space') ?></span>
                            </div>
                        </div>
                        <button type="button" class="btn-close text-reset p-2" data-bs-dismiss="offcanvas" aria-label="<?= addslashes((string) __('close')) ?>" style="width: 48px; height: 48px;"></button>
                    </div>

                    <!-- Canva Workspace Context Pill -->
                    <div class="canva-workspace-pill p-2 rounded-3 d-flex align-items-center justify-content-between mt-1">
                        <div class="d-flex align-items-center gap-2 overflow-hidden">
                            <span class="fs-6">🎓</span>
                            <span class="fw-semibold text-main-theme extra-small text-truncate"><?= h($user_name) ?></span>
                        </div>
                        <span class="badge bg-primary text-white rounded-pill px-2 py-1 extra-small" style="font-size: 0.65rem;"><?= h(__($user_role)) ?></span>
                    </div>
                </div>

                <!-- Real-time Filter Search Box inside Drawer (Module Filter Only) -->
                <div class="mobile-drawer-search-container px-3 pt-3 pb-2 border-bottom">
                    <div class="input-group input-group-sm rounded-pill border overflow-hidden mobile-drawer-search-group" style="min-height: 40px;">
                        <span class="input-group-text border-0 bg-transparent text-muted ps-3 pe-1">
                            <i class="bi bi-search" style="font-size: 0.85rem;"></i>
                        </span>
                        <input type="text" id="mobileDrawerSearch" class="form-control border-0 shadow-none py-2 text-main bg-transparent" placeholder="<?= addslashes((string) __('layout_filter_modules')) ?>" style="font-size: 0.84rem;">
                    </div>
                </div>

                <!-- Accordion Navigation Body (Main Modules) -->
                <div class="offcanvas-body p-2" id="mobileDrawerNavBody" style="overflow-y: auto; scrollbar-width: thin;">
                    <div class="accordion accordion-flush" id="mobileRibbonAccordion">
                        <?php $tabIndex = 0; ?>
                        <?php foreach ($ribbon_structure as $tab): ?>
                            <?php
                            $tab_items = [];
                            foreach ($tab['groups'] as $group) {
                                foreach ($group['items'] as $item) {
                                    if ($isItemAllowed($item)) {
                                        $tab_items[] = array_merge($item, ['group_title' => $group['title']]);
                                    }
                                }
                            }
                            $hasActiveItem = false;
                            foreach ($tab_items as $item) {
                                if (isset($item['url']) && $isUrlActive($item['url'])) {
                                    $hasActiveItem = true;
                                    break;
                                }
                            }
                            $tabIndex++;
                            $collapseId = "mobileTabCollapse_" . $tabIndex;
                            $headingId = "mobileTabHeading_" . $tabIndex;
                            ?>
                            <?php if (count($tab_items) > 0): ?>
                                <div class="accordion-item border-0 mb-1 rounded-3 overflow-hidden mobile-nav-group-item">
                                    <h2 class="accordion-header" id="<?= $headingId ?>">
                                        <button class="accordion-button <?= $hasActiveItem ? '' : 'collapsed' ?> py-2-5 px-3 rounded-3 fw-bold text-main-theme shadow-none bg-transparent" 
                                                type="button" 
                                                data-bs-toggle="collapse" 
                                                data-bs-target="#<?= $collapseId ?>" 
                                                aria-expanded="<?= $hasActiveItem ? 'true' : 'false' ?>" 
                                                aria-controls="<?= $collapseId ?>"
                                                data-onboarding-tab="<?= htmlspecialchars($tab['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                style="font-size: 0.9rem; min-height: 48px;">
                                            <i class="bi <?= $tab['icon'] ?> text-primary fs-5 me-2 flex-shrink-0"></i>
                                            <span class="flex-grow-1 text-truncate"><?= htmlspecialchars($tab['title']) ?></span>
                                            <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill me-2 extra-small"><?= count($tab_items) ?></span>
                                        </button>
                                    </h2>
                                    <div id="<?= $collapseId ?>" 
                                         class="accordion-collapse collapse <?= $hasActiveItem ? 'show' : '' ?>" 
                                         aria-labelledby="<?= $headingId ?>" 
                                         data-bs-parent="#mobileRibbonAccordion">
                                        <div class="accordion-body p-1 ps-2">
                                            <div class="d-flex flex-column gap-1">
                                                <?php foreach ($tab_items as $item): ?>
                                                    <?php $isActive = isset($item['url']) && $isUrlActive($item['url']); ?>
                                                    <?php if (!empty($item['placeholder'])): ?>
                                                    <div class="mobile-drawer-link d-flex align-items-center justify-content-between p-2 rounded-3 text-main transition-all"
                                                         role="note"
                                                         data-menu-label="<?= strtolower(htmlspecialchars($item['label'] . ' ' . $tab['title'])) ?>"
                                                         style="min-height: 44px;">
                                                    <?php else: ?>
                                                    <a href="<?= $item['url'] ?>" 
                                                       class="mobile-drawer-link <?= $isActive ? 'active' : '' ?> d-flex align-items-center justify-content-between p-2 rounded-3 text-decoration-none text-main transition-all"
                                                       data-menu-label="<?= strtolower(htmlspecialchars($item['label'] . ' ' . $tab['title'])) ?>"
                                                       style="min-height: 44px;">
                                                    <?php endif; ?>
                                                        <div class="d-flex align-items-center gap-2-5 overflow-hidden">
                                                            <div class="mobile-drawer-icon-box rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 <?= $isActive ? 'bg-primary text-white shadow-sm' : 'bg-primary bg-opacity-10 text-primary' ?>"
                                                                 style="width: 34px; height: 34px; font-size: 0.9rem;">
                                                                <i class="bi <?= $item['icon'] ?>"></i>
                                                            </div>
                                                            <span class="d-flex flex-column text-truncate">
                                                                <span class="fw-medium text-truncate" style="font-size: 0.86rem;"><?= htmlspecialchars($item['label']) ?></span>
                                                                <?php if (!empty($item['status'])): ?>
                                                                    <small class="text-muted"><?= htmlspecialchars($item['status']) ?></small>
                                                                <?php endif; ?>
                                                            </span>
                                                        </div>
                                                        <?php if ($isActive): ?>
                                                            <i class="bi bi-check-circle-fill text-primary fs-6 me-1 flex-shrink-0"></i>
                                                        <?php elseif (empty($item['placeholder'])): ?>
                                                            <i class="bi bi-chevron-right extra-small text-muted flex-shrink-0 opacity-50"></i>
                                                        <?php endif; ?>
                                                    <?php if (!empty($item['placeholder'])): ?>
                                                    </div>
                                                    <?php else: ?>
                                                    </a>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>

                        <!-- Section "Plus..." (Raccourcis & Assistance Secondaires) -->
                        <div class="accordion-item border-0 mt-2 rounded-3 overflow-hidden mobile-nav-group-item">
                            <h2 class="accordion-header" id="mobileTabHeading_Plus">
                                <button class="accordion-button collapsed py-2-5 px-3 rounded-3 fw-bold text-secondary shadow-none bg-transparent" 
                                        type="button" 
                                        data-bs-toggle="collapse" 
                                        data-bs-target="#mobileTabCollapse_Plus" 
                                        aria-expanded="false" 
                                        aria-controls="mobileTabCollapse_Plus"
                                        style="font-size: 0.88rem; min-height: 48px;">
                                    <i class="bi bi-three-dots text-secondary fs-5 me-2 flex-shrink-0"></i>
                                    <span class="flex-grow-1 text-truncate"><?= __('layout_more_assistance') ?></span>
                                </button>
                            </h2>
                            <div id="mobileTabCollapse_Plus" 
                                 class="accordion-collapse collapse" 
                                 aria-labelledby="mobileTabHeading_Plus" 
                                 data-bs-parent="#mobileRibbonAccordion">
                                <div class="accordion-body p-1 ps-2">
                                    <div class="d-flex flex-column gap-1">
                                        <a href="/documentation" 
                                           class="mobile-drawer-link d-flex align-items-center justify-content-between p-2 rounded-3 text-decoration-none text-main transition-all"
                                           data-menu-label="aide documentation guides" style="min-height: 44px;">
                                            <div class="d-flex align-items-center gap-2-5 overflow-hidden">
                                                <div class="mobile-drawer-icon-box rounded-circle bg-secondary bg-opacity-10 text-secondary d-flex align-items-center justify-content-center flex-shrink-0"
                                                     style="width: 34px; height: 34px; font-size: 0.9rem;">
                                                     <i class="bi bi-question-circle"></i>
                                                </div>
                                                <span class="fw-medium text-truncate" style="font-size: 0.86rem;"><?= __('help') ?> & <?= __('documentation') ?></span>
                                            </div>
                                            <i class="bi bi-chevron-right extra-small text-muted flex-shrink-0 opacity-50"></i>
                                        </a>
                                        <a href="/profile" 
                                           class="mobile-drawer-link d-flex align-items-center justify-content-between p-2 rounded-3 text-decoration-none text-main transition-all"
                                           data-menu-label="mon profil compte" style="min-height: 44px;">
                                            <div class="d-flex align-items-center gap-2-5 overflow-hidden">
                                                <div class="mobile-drawer-icon-box rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                                                     style="width: 34px; height: 34px; font-size: 0.9rem;">
                                                    <i class="bi bi-person-gear"></i>
                                                </div>
                                                <span class="fw-medium text-truncate" style="font-size: 0.86rem;"><?= __('my_profile') ?></span>
                                            </div>
                                            <i class="bi bi-chevron-right extra-small text-muted flex-shrink-0 opacity-50"></i>
                                        </a>
                                        <a href="javascript:void(0)" onclick="document.getElementById('themeToggle').click();" 
                                           class="mobile-drawer-link d-flex align-items-center justify-content-between p-2 rounded-3 text-decoration-none text-main transition-all"
                                           data-menu-label="thème sombre clair mode apparence" style="min-height: 44px;">
                                            <div class="d-flex align-items-center gap-2-5 overflow-hidden">
                                                <div class="mobile-drawer-icon-box rounded-circle bg-warning bg-opacity-10 text-warning d-flex align-items-center justify-content-center flex-shrink-0"
                                                     style="width: 34px; height: 34px; font-size: 0.9rem;">
                                                    <i class="bi bi-moon-stars"></i>
                                                </div>
                                                <span class="fw-medium text-truncate" style="font-size: 0.86rem;"><?= __('change_theme') ?></span>
                                            </div>
                                            <i class="bi bi-chevron-right extra-small text-muted flex-shrink-0 opacity-50"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer Clean Canva Drawer -->
                <div class="offcanvas-footer border-top p-2-5 bg-card text-center">
                    <span class="extra-small text-muted">&copy; <?= date('Y') ?> <?= htmlspecialchars((string) $school_identity) ?></span>
                </div>
            </div>
        <?php endif; ?>

        <!-- Main Content Area -->
        <main class="main-area" id="mainArea">
            <!-- Breadcrumb & Page Info Sub-Header -->
            <div class="page-context-bar px-3 px-md-4 py-2 border-bottom bg-card bg-opacity-50 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <h1 class="page-title fs-5 fw-bold text-main-theme mb-0 text-truncate lh-1">
                        <?= $title ?? __('dashboard') ?>
                    </h1>
                </div>
                <nav aria-label="breadcrumb" class="d-none d-md-block">
                    <ol class="breadcrumb mb-0" style="font-size: 0.75rem; font-weight: 500;">
                        <li class="breadcrumb-item">
                            <a href="/" class="text-decoration-none text-muted hover-primary transition-all"><?= __('home') ?></a>
                        </li>
                        <li class="breadcrumb-item active text-primary" aria-current="page">
                            <?= $title ?? __('dashboard') ?>
                        </li>
                    </ol>
                </nav>
            </div>

            <!-- Page Content Inner -->
            <div class="content-inner">
                <?= $content ?? '' ?>
            </div>

            <!-- Footer -->
            <footer class="footer mt-auto py-3 border-top bg-card shadow-sm">
                <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <span class="text-muted-theme small">&copy; <?= date('Y') ?> <strong><?= __('app_name') ?></strong>. <?= __('footer_made_with') ?></span>
                    <div class="d-flex gap-3">
                        <a href="#" class="text-muted-theme text-decoration-none small hover-primary"><?= __('technical_support') ?></a>
                        <a href="#" class="text-muted-theme text-decoration-none small hover-primary"><?= __('privacy_policy') ?></a>
                    </div>
                </div>
            </footer>
        </main>
    </div>

    <!-- ULTRA-PREMIUM COMMAND PALETTE (CTRL+K / CMD+K) -->
    <div class="command-palette-backdrop" id="commandPalette">
        <div class="command-palette-box">
            <div class="command-palette-header">
                <i class="bi bi-search fs-5 text-primary"></i>
                <input type="text" id="cmdPaletteInput" class="command-palette-input" placeholder="<?= addslashes((string) __('layout_filter_modules')) ?>... (ex: Notes, Inscription, Tarifs)" autocomplete="off">
                <span class="badge bg-secondary bg-opacity-10 text-muted border rounded px-2 py-1 extra-small">ESC</span>
            </div>
            <div class="command-palette-results" id="cmdPaletteResults">
                <!-- Results dynamically populated in JS -->
            </div>
            <div class="command-palette-footer">
                <span><i class="bi bi-arrow-down-up me-1"></i> <?= __('layout_navigation_arrows') ?></span>
                <span><i class="bi bi-box-arrow-in-right me-1"></i> <?= __('layout_enter_to_execute') ?></span>
            </div>
        </div>
    </div>

    <!-- SPOTLIGHT GUIDED TOUR CARD (NO DARK BACKDROP OVERLAY) -->
    <div class="onboarding-card" id="onboardingCard" style="display: none;">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <span class="onboarding-step-badge" id="onboardingStepBadge"><?= __('layout_step') ?> 1 / 5</span>
            <button type="button" class="btn-close" id="closeOnboardingBtn" aria-label="Close"></button>
        </div>
        <h5 class="fw-bold text-main-theme mb-1" id="onboardingTitle"><?= __('layout_welcome_message') ?></h5>
        <p class="small text-muted mb-3" id="onboardingBody"><?= __('layout_tour_desc') ?></p>
        <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <button type="button" class="btn btn-sm btn-light rounded-pill px-3" id="prevOnboardingBtn"><?= __('layout_prev') ?></button>
            <button type="button" class="btn btn-sm btn-primary rounded-pill px-4 fw-bold shadow-sm" id="nextOnboardingBtn"><?= __('layout_next') ?></button>
        </div>
    </div>

    <!-- Scripts de base -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <!-- Services Applicatifs -->
    <script src="/public/js/AlertService.js?v=<?= $asset_version ?>"></script>
    <script src="/public/js/ux-improvements.js?v=<?= $asset_version ?>"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // --- INTERACTIVE SPOTLIGHT GUIDED TOUR CONTROLLER (NO DARK OVERLAY) ---
            const isDesktopNavigation = window.matchMedia('(min-width: 992px)').matches;
            const navigationSteps = Array.from(document.querySelectorAll(
                isDesktopNavigation
                    ? '#desktopNavItems .nav-dropdown-trigger'
                    : '#mobileRibbonAccordion [data-onboarding-tab]'
            )).map(target => {
                const tabId = target.getAttribute('data-onboarding-tab') || target.id.replace('nav-trigger-', '');
                const title = target.querySelector('span')?.textContent.trim() || target.textContent.trim();
                return {
                    target: isDesktopNavigation ? `#${target.id}` : `[data-onboarding-tab="${tabId}"]`,
                    mobile: !isDesktopNavigation,
                    title,
                    body: "<?= addslashes((string) __('layout_tour_menu_body')) ?>"
                };
            });
            const introSteps = [
                {
                    target: '#tourBrandLogo',
                    title: "<?= addslashes((string) __('layout_tour_step1_title')) ?>",
                    body: "<?= addslashes((string) __('layout_tour_step1_body')) ?>"
                },
                {
                    target: '#tourQAT',
                    title: "<?= addslashes((string) __('layout_tour_step2_title')) ?>",
                    body: "<?= addslashes((string) __('layout_tour_step2_body')) ?>"
                },
                {
                    target: document.querySelector('#openCmdPaletteTrigger')?.getClientRects().length
                        ? '#openCmdPaletteTrigger'
                        : '#openCmdPaletteTriggerMobile',
                    title: "<?= addslashes((string) __('layout_tour_step3_title')) ?>",
                    body: "<?= addslashes((string) __('layout_tour_step3_body')) ?>"
                }
            ].filter(step => document.querySelector(step.target)?.getClientRects().length > 0);
            const accountStep = {
                target: '#tourUserAccount',
                title: "<?= addslashes((string) __('layout_tour_step5_title')) ?>",
                body: "<?= addslashes((string) __('layout_tour_step5_body')) ?>"
            };
            const tourSteps = [
                ...introSteps,
                ...navigationSteps,
                ...(document.querySelector(accountStep.target)?.getClientRects().length ? [accountStep] : [])
            ];

            let currentStepIdx = 0;
            const card = document.getElementById('onboardingCard');
            const stepBadge = document.getElementById('onboardingStepBadge');
            const titleEl = document.getElementById('onboardingTitle');
            const bodyEl = document.getElementById('onboardingBody');
            const prevBtn = document.getElementById('prevOnboardingBtn');
            const nextBtn = document.getElementById('nextOnboardingBtn');
            const closeBtn = document.getElementById('closeOnboardingBtn');
            const startBtn = document.getElementById('startGuidedTour');

            const showTourStep = (idx) => {
                // Clear previous highlights
                document.querySelectorAll('.onboarding-highlight').forEach(el => el.classList.remove('onboarding-highlight'));

                if (idx < 0 || idx >= tourSteps.length) {
                    endTour();
                    return;
                }

                currentStepIdx = idx;
                const step = tourSteps[idx];
                const targetEl = document.querySelector(step.target);
                const mobileDrawer = document.getElementById('mobileRibbonDrawer');
                if (step.mobile && mobileDrawer && window.bootstrap?.Offcanvas) {
                    window.bootstrap.Offcanvas.getOrCreateInstance(mobileDrawer).show();
                    const collapse = targetEl?.closest('.accordion-item')?.querySelector('.accordion-collapse');
                    if (collapse && window.bootstrap.Collapse) {
                        window.bootstrap.Collapse.getOrCreateInstance(collapse, { toggle: false }).show();
                    }
                } else if (mobileDrawer?.classList.contains('show') && window.bootstrap?.Offcanvas) {
                    window.bootstrap.Offcanvas.getOrCreateInstance(mobileDrawer).hide();
                }

                stepBadge.textContent = `<?= addslashes((string) __('layout_step')) ?> ${idx + 1} / ${tourSteps.length}`;
                titleEl.textContent = step.title;
                bodyEl.textContent = step.body;

                prevBtn.style.display = idx === 0 ? 'none' : 'inline-block';
                nextBtn.textContent = idx === tourSteps.length - 1 ? '<?= addslashes((string) __('layout_end')) ?>' : '<?= addslashes((string) __('layout_next')) ?>';

                card.style.display = 'block';

                if (targetEl) {
                    if (step.mobile) {
                        targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    targetEl.classList.add('onboarding-highlight');
                    const rect = targetEl.getBoundingClientRect();
                    const cardHeight = 200;
                    
                    let topPos = rect.bottom + 12;
                    if (topPos + cardHeight > window.innerHeight) {
                        topPos = Math.max(20, rect.top - cardHeight - 12);
                    }

                    let leftPos = Math.max(15, Math.min(rect.left, window.innerWidth - 400));
                    
                    card.style.top = topPos + 'px';
                    card.style.left = leftPos + 'px';
                } else {
                    card.style.top = '20%';
                    card.style.left = '50%';
                    card.style.transform = 'translateX(-50%)';
                }
            };

            const endTour = () => {
                card.style.display = 'none';
                document.querySelectorAll('.onboarding-highlight').forEach(el => el.classList.remove('onboarding-highlight'));
                const mobileDrawer = document.getElementById('mobileRibbonDrawer');
                if (mobileDrawer?.classList.contains('show') && window.bootstrap?.Offcanvas) {
                    window.bootstrap.Offcanvas.getOrCreateInstance(mobileDrawer).hide();
                }
                localStorage.setItem('nm_tour_completed_v2', 'true');
            };

            if (startBtn) {
                startBtn.addEventListener('click', () => showTourStep(0));
            }

            if (nextBtn) {
                nextBtn.addEventListener('click', () => showTourStep(currentStepIdx + 1));
            }

            if (prevBtn) {
                prevBtn.addEventListener('click', () => showTourStep(currentStepIdx - 1));
            }

            if (closeBtn) {
                closeBtn.addEventListener('click', endTour);
            }

            // Auto-trigger tour for first-time visitors
            if (!localStorage.getItem('nm_tour_completed_v2')) {
                setTimeout(() => showTourStep(0), 1200);
            }

            // --- DYNAMIC COMMAND PALETTE CONTROLLER (LINEAR / VS CODE STYLE) ---
            const cmdPalette = document.getElementById('commandPalette');
            const cmdPaletteInput = document.getElementById('cmdPaletteInput');
            const cmdPaletteResults = document.getElementById('cmdPaletteResults');
            const openTrigger = document.getElementById('openCmdPaletteTrigger');
            let selectedIndex = 0;
            let currentResults = [];

            const renderResults = (items) => {
                currentResults = items;
                if (items.length === 0) {
                    cmdPaletteResults.innerHTML = `
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-search fs-3 d-block mb-2 text-opacity-50"></i>
                            <span class="small"><?= addslashes((string) __('no_commands_found')) ?></span>
                        </div>`;
                    return;
                }

                cmdPaletteResults.innerHTML = items.map((item, idx) => `
                    <a href="${item.url}" class="command-palette-item ${idx === selectedIndex ? 'selected' : ''}" data-index="${idx}">
                        <div class="d-flex align-items-center gap-3">
                            <i class="bi ${item.icon} fs-5 text-primary"></i>
                            <div>
                                <div class="fw-bold">${item.label}</div>
                                <div class="extra-small text-muted">${item.tab} &bull; ${item.group} - ${item.desc || ''}</div>
                            </div>
                        </div>
                        <span class="command-palette-badge">${item.tab}</span>
                    </a>
                `).join('');
            };

            const openCmdPalette = () => {
                if (!cmdPalette) return;
                cmdPalette.classList.add('active');
                cmdPaletteInput.value = '';
                selectedIndex = 0;
                renderResults(window.NM_COMMANDS || []);
                setTimeout(() => cmdPaletteInput.focus(), 50);
            };

            const closeCmdPalette = () => {
                if (!cmdPalette) return;
                cmdPalette.classList.remove('active');
            };

            if (openTrigger) {
                openTrigger.addEventListener('click', openCmdPalette);
            }

            if (cmdPaletteInput) {
                cmdPaletteInput.addEventListener('input', function () {
                    const q = this.value.trim().toLowerCase();
                    selectedIndex = 0;
                    if (q === '') {
                        renderResults(window.NM_COMMANDS || []);
                    } else {
                        const filtered = (window.NM_COMMANDS || []).filter(item => 
                            item.label.toLowerCase().includes(q) ||
                            item.tab.toLowerCase().includes(q) ||
                            item.group.toLowerCase().includes(q) ||
                            (item.desc && item.desc.toLowerCase().includes(q))
                        );
                        renderResults(filtered);
                    }
                });

                cmdPaletteInput.addEventListener('keydown', function (e) {
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        if (currentResults.length > 0) {
                            selectedIndex = (selectedIndex + 1) % currentResults.length;
                            renderResults(currentResults);
                        }
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        if (currentResults.length > 0) {
                            selectedIndex = (selectedIndex - 1 + currentResults.length) % currentResults.length;
                            renderResults(currentResults);
                        }
                    } else if (e.key === 'Enter') {
                        e.preventDefault();
                        if (currentResults[selectedIndex]) {
                            window.location.href = currentResults[selectedIndex].url;
                        }
                    } else if (e.key === 'Escape') {
                        closeCmdPalette();
                    }
                });
            }

            document.addEventListener('keydown', function (e) {
                if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    if (cmdPalette && cmdPalette.classList.contains('active')) {
                        closeCmdPalette();
                    } else {
                        openCmdPalette();
                    }
                } else if (e.key === 'Escape') {
                    if (cmdPalette && cmdPalette.classList.contains('active')) {
                        closeCmdPalette();
                    } else if (card && card.style.display === 'block') {
                        endTour();
                    }
                }
            });

            if (cmdPalette) {
                cmdPalette.addEventListener('click', function (e) {
                    if (e.target === this) closeCmdPalette();
                });
            }

            // Outside Click Handler to close tour if active and user clicks outside
            document.addEventListener('click', function (e) {
                const navbarContainer = document.getElementById('desktopNavbarContainer');
                if (navbarContainer && !navbarContainer.contains(e.target)) {
                    if (card && card.style.display === 'block' && !card.contains(e.target) && e.target.id !== 'startGuidedTour') {
                        endTour();
                    }
                }
            });

            // Theme Toggle Handler
            const themeToggle = document.getElementById('themeToggle');
            const themeIcon = themeToggle ? themeToggle.querySelector('i') : null;

            const updateThemeIcon = (theme) => {
                if (!themeIcon) return;
                themeIcon.className = theme === 'dark' ? 'bi bi-sun fs-6 text-main-theme' : 'bi bi-moon-stars fs-6 text-main-theme';
            };

            updateThemeIcon(document.documentElement.getAttribute('data-theme'));

            if (themeToggle) {
                themeToggle.addEventListener('click', () => {
                    const currentTheme = document.documentElement.getAttribute('data-theme');
                    const newTheme = currentTheme === 'dark' ? 'light' : 'dark';

                    document.documentElement.setAttribute('data-theme', newTheme);
                    localStorage.setItem('theme', newTheme);
                    updateThemeIcon(newTheme);
                });
            }

            // --- AUTO-DETECTION DES MESSAGES FLASH (Toasts discrets) ---
            <?php if ($flash_success = \App\Core\Session::getFlash('success')): ?>
                AlertService.toast('success', "<?= addslashes((string) $flash_success) ?>");
            <?php endif; ?>

            <?php if ($flash_error = \App\Core\Session::getFlash('error')): ?>
                AlertService.toast('error', "<?= addslashes((string) $flash_error) ?>");
            <?php endif; ?>

            <?php if ($popup_error = \App\Core\Session::getFlash('popup_error')): ?>
                AlertService.error("<?= addslashes((string) __('error_title')) ?>", "<?= addslashes((string) $popup_error) ?>");
            <?php endif; ?>

            // --- MESSAGE DE BIENVENUE FLASH (Connexion uniquement) ---
            <?php if ($welcome_msg = \App\Core\Session::getFlash('welcome_user')): ?>
                Swal.fire({
                    title: "<?= addslashes((string) $welcome_msg) ?>",
                    icon: 'success',
                    timer: 5000,
                    timerProgressBar: true,
                    showConfirmButton: false,
                    width: '320px',
                    background: '#ffffff',
                    customClass: {
                        popup: 'rounded-4 shadow-sm p-4 border border-light',
                        title: 'text-black fw-bolder fs-5'
                    }
                });
            <?php endif; ?>

            // Initialisation des tooltips Bootstrap
            const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(t => new bootstrap.Tooltip(t));
        });
    </script>
    <?php
    $navbar_script = __DIR__ . '/../../../public/js/desktop-navbar.js';
    $navbar_script_version = file_exists($navbar_script)
        ? filemtime($navbar_script) . '-' . filesize($navbar_script)
        : $asset_version;
    ?>
    <script src="/public/js/desktop-navbar.js?v=<?= $navbar_script_version ?>"></script>
    <?php include __DIR__ . '/impact_modal.php'; ?>
    <script src="/public/js/impact-radiography.js?v=<?= $asset_version ?? '1.0' ?>"></script>
    <script src="/public/js/topbar-onboarding.js?v=<?= $asset_version ?>"></script>
    <?php if ($user_role === 'enseignant'): ?>
        <style>
            .competency-reminder {
                position: fixed;
                z-index: 1090;
                top: max(12px, env(safe-area-inset-top));
                left: 50%;
                width: min(760px, calc(100vw - 24px));
                max-height: min(70vh, 560px);
                overflow: auto;
                transform: translateX(-50%);
                box-shadow: 0 12px 36px rgba(20, 32, 54, .24);
            }
            .competency-reminder-list {
                max-height: min(40vh, 300px);
                overflow-y: auto;
            }
        </style>
        <aside id="competencyReminder" class="alert alert-warning competency-reminder" role="alert" aria-live="assertive" hidden>
            <div class="d-flex align-items-start justify-content-between gap-3">
                <div>
                    <h2 class="h6 fw-bold mb-1"><?= h(__('competency_reminder_title')) ?></h2>
                    <p class="mb-2"><?= h(__('competency_reminder_intro')) ?></p>
                </div>
                <button id="competencyReminderDismiss" type="button" class="btn-close flex-shrink-0"
                    aria-label="<?= h(__('competency_reminder_dismiss')) ?>"
                    title="<?= h(__('competency_reminder_dismiss')) ?>"></button>
            </div>
            <ul id="competencyReminderList" class="competency-reminder-list list-unstyled mb-0"></ul>
        </aside>
        <script>
            (() => {
                const reminder = document.getElementById('competencyReminder');
                const reminderList = document.getElementById('competencyReminderList');
                const dismissButton = document.getElementById('competencyReminderDismiss');
                const dismissedUntilKey = 'nm_competency_reminder_dismissed_until_<?= $user_id ?>';
                const checkInterval = 60 * 1000;
                let checkTimer = null;
                let requestPending = false;

                const hideReminder = () => {
                    reminder.hidden = true;
                };

                const scheduleCheck = (delay = checkInterval) => {
                    window.clearTimeout(checkTimer);
                    checkTimer = window.setTimeout(checkPendingCompetencies, Math.max(1000, delay));
                };

                const renderPendingCompetencies = (pending) => {
                    reminderList.replaceChildren();
                    pending.forEach(item => {
                        const listItem = document.createElement('li');
                        listItem.className = 'mb-2';

                        const link = document.createElement('a');
                        const query = new URLSearchParams({
                            class_id: String(item.class_id),
                            subject_id: String(item.subject_id),
                            periode: String(item.periode)
                        });
                        link.href = `/notes/saisie?${query.toString()}`;
                        link.className = 'alert-link';
                        link.textContent = [
                            item.class_name,
                            item.subject_name,
                            item.evaluation_label
                        ].filter(Boolean).join(' — ');

                        const action = document.createElement('span');
                        action.className = 'ms-2 small text-nowrap';
                        action.textContent = <?= json_encode(__('competency_reminder_open'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                        listItem.append(link, action);
                        reminderList.appendChild(listItem);
                    });
                };

                async function checkPendingCompetencies() {
                    if (requestPending) {
                        scheduleCheck(1000);
                        return;
                    }

                    requestPending = true;
                    try {
                        const response = await fetch('/competencies/api/pending-evaluation-competencies', {
                            credentials: 'same-origin',
                            headers: { Accept: 'application/json' },
                            cache: 'no-store'
                        });
                        if (!response.ok) {
                            throw new Error(`HTTP ${response.status}`);
                        }

                        const data = await response.json();
                        if (!data || data.success !== true || !Array.isArray(data.pending)) {
                            throw new Error('Invalid pending competency response.');
                        }

                        if (data.pending.length === 0) {
                            hideReminder();
                            sessionStorage.removeItem(dismissedUntilKey);
                            scheduleCheck();
                            return;
                        }

                        const dismissedUntil = Number(sessionStorage.getItem(dismissedUntilKey) || 0);
                        if (dismissedUntil > Date.now()) {
                            hideReminder();
                            scheduleCheck(dismissedUntil - Date.now());
                            return;
                        }

                        renderPendingCompetencies(data.pending);
                        reminder.hidden = false;
                        scheduleCheck();
                    } catch (error) {
                        console.error('Unable to check pending evaluation competencies.', error);
                        scheduleCheck();
                    } finally {
                        requestPending = false;
                    }
                }

                dismissButton.addEventListener('click', () => {
                    hideReminder();
                    sessionStorage.setItem(dismissedUntilKey, String(Date.now() + checkInterval));
                    scheduleCheck(checkInterval);
                });

                window.addEventListener('nm:evaluation-competencies-updated', checkPendingCompetencies);
                checkPendingCompetencies();
            })();
        </script>
    <?php endif; ?>
</body>

</html>