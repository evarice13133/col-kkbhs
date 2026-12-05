<?php
$title = __('subjects') ?? 'Matières';
ob_start();

$canManage = \App\Core\PermissionManager::hasPermission('manage_subjects');
$isArchivedView = !empty($filters['archived']);
$hasActiveSubjectFilters = !empty($filters['q']) || !empty($filters['teaching_type_id']) || !empty($filters['department_id']) || !empty($filters['class_id']) || !empty($filters['section_id']) || !empty($filters['unassigned_teacher']);
?>

<div class="animate-fade-in container-fluid py-3 px-md-4">

    <div class="subjects-page-heading">
        <div class="subjects-heading-copy">
            <div class="subjects-heading-icon"><i class="bi bi-book-half" aria-hidden="true"></i></div>
            <div>
                <h1><?= __('lang') === 'en' ? 'Subject management' : 'Gestion des matières' ?></h1>
                <p><?= __('lang') === 'en' ? 'Organize subjects, coefficients and teaching groups.' : 'Organisez les matières, leurs coefficients et les groupes de cours.' ?></p>
            </div>
        </div>
        <div class="subjects-heading-actions">
            <?php if (!empty($academicYear['nom'])): ?>
                <span class="subjects-year-badge"><i class="bi bi-calendar3" aria-hidden="true"></i><?= htmlspecialchars((string) $academicYear['nom']) ?></span>
            <?php endif; ?>
            <?php if ($canManage && !$isArchivedView): ?>
                <a href="/subjects/create" class="btn btn-primary subjects-create-button">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span><?= __('add_subject') ?? 'Ajouter une matière' ?></span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <section class="subjects-stats-grid" aria-label="<?= __('lang') === 'en' ? 'Subject summary' : 'Résumé des matières' ?>">
        <?php
        $subjectStatCards = [
            ['icon' => 'bi-book-half', 'label' => __('lang') === 'en' ? 'Total subjects' : 'Total des matières', 'value' => $subjectStats['total_subjects'] ?? 0, 'detail' => __('lang') === 'en' ? 'In the catalog' : 'Dans le catalogue', 'tone' => 'blue'],
            ['icon' => 'bi-check-circle-fill', 'label' => __('lang') === 'en' ? 'Active subjects' : 'Matières actives', 'value' => $subjectStats['active_subjects'] ?? 0, 'detail' => __('lang') === 'en' ? 'Available for use' : 'Disponibles à l’utilisation', 'tone' => 'green'],
            ['icon' => 'bi-people-fill', 'label' => __('lang') === 'en' ? 'Subject groups' : 'Groupes de matières', 'value' => $subjectStats['subject_groups'] ?? 0, 'detail' => __('lang') === 'en' ? 'Configured groups' : 'Groupes configurés', 'tone' => 'purple'],
            ['icon' => 'bi-mortarboard-fill', 'label' => __('lang') === 'en' ? 'Associated classes' : 'Classes associées', 'value' => $subjectStats['associated_classes'] ?? 0, 'detail' => __('lang') === 'en' ? 'For the active year' : 'Pour l’année en cours', 'tone' => 'cyan'],
        ];
        ?>
        <?php foreach ($subjectStatCards as $stat): ?>
            <article class="subjects-stat-card subjects-stat-<?= $stat['tone'] ?>">
                <span class="subjects-stat-icon"><i class="bi <?= $stat['icon'] ?>" aria-hidden="true"></i></span>
                <div class="subjects-stat-content">
                    <span class="subjects-stat-label"><?= $stat['label'] ?></span>
                    <strong><?= number_format((int) $stat['value'], 0, ',', ' ') ?></strong>
                    <span class="subjects-stat-detail"><?= $stat['detail'] ?></span>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <div id="subjectsListContainer" class="subjects-list-shell mb-4">
    <!-- BARRE DE FILTRES ET RECHERCHE INSTANTANÉE -->
    <div class="filter-island-container">
        <div class="filter-island subjects-filter-panel p-3 rounded-4 shadow-sm">
            <form method="GET" action="/subjects" id="subject-filter-form" class="filter-form w-100 m-0">
                <?php if ($isArchivedView): ?>
                    <input type="hidden" name="archived" value="1">
                <?php endif; ?>
                <div class="subjects-filter-layout">
                    <!-- Recherche instantanée -->
                    <div class="subjects-filter-search-field">
                        <label class="subjects-filter-label" for="search-input"><?= htmlspecialchars((string) __('subject'), ENT_QUOTES, 'UTF-8') ?></label>
                        <div class="dept-search-pill position-relative">
                            <i class="bi bi-search search-icon"></i>
                            <input type="text" name="q" id="search-input" class="form-control dept-filter-input ps-5"
                                value="<?= htmlspecialchars((string) ($filters['q'] ?? '')) ?>"
                                placeholder="<?= __('search') ?? 'Rechercher' ?> (<?= __('subject_name') ?? 'Intitulé de la matière' ?>)...">
                        </div>
                    </div>

                    <div class="subjects-filter-controls-scroll">
                        <div class="subjects-filter-fields">
                            <!-- Type Enseignement -->
                            <div class="dept-select-wrapper">
                                <label class="subjects-filter-label" for="filter_teaching_type"><?= htmlspecialchars((string) __('teaching_type'), ENT_QUOTES, 'UTF-8') ?></label>
                                <select name="teaching_type_id" id="filter_teaching_type"
                                    class="form-select dept-filter-select">
                                    <option value=""><?= __('all_teaching_types') ?? 'Tous les Types' ?></option>
                                    <?php foreach ($teachingTypes as $tt): ?>
                                        <option value="<?= $tt['id'] ?>" <?= (int) ($filters['teaching_type_id'] ?? 0) === (int) $tt['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $tt['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Département -->
                            <div class="dept-select-wrapper">
                                <label class="subjects-filter-label" for="filter_department"><?= htmlspecialchars((string) __('department'), ENT_QUOTES, 'UTF-8') ?></label>
                                <select name="department_id" id="filter_department" class="form-select dept-filter-select">
                                    <option value=""><?= __('all_departments') ?? 'Tous les départements' ?></option>
                                    <?php foreach ($departments as $dept): ?>
                                        <option value="<?= $dept['id'] ?>"
                                            data-teaching-type="<?= $dept['teaching_type_id'] ?? '' ?>" <?= (int) ($filters['department_id'] ?? 0) === (int) $dept['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string) $dept['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="subjects-filter-unassigned-field">
                                <span class="subjects-filter-label"><?= htmlspecialchars((string) __('subject_bulk_assigned_teachers'), ENT_QUOTES, 'UTF-8') ?></span>
                                <label class="subjects-filter-radio" for="filter_unassigned_teacher">
                                    <input class="form-check-input" type="radio" name="unassigned_teacher" id="filter_unassigned_teacher" value="1"
                                        <?= !empty($filters['unassigned_teacher']) ? 'checked' : '' ?>>
                                    <span><?= htmlspecialchars((string) __('subject_bulk_no_teacher'), ENT_QUOTES, 'UTF-8') ?></span>
                                </label>
                            </div>

                            <!-- Section -->
                            <div class="dept-select-wrapper">
                                <label class="subjects-filter-label" for="filter_section"><?= htmlspecialchars((string) __('section'), ENT_QUOTES, 'UTF-8') ?></label>
                                <select name="section_id" id="filter_section" class="form-select dept-filter-select">
                                    <option value=""><?= __('all_sections') ?? 'Toutes les sections' ?></option>
                                    <?php foreach ($sections as $section): ?>
                                        <option value="<?= (int) $section['id'] ?>" <?= (int) ($filters['section_id'] ?? 0) === (int) $section['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string) $section['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Classe -->
                            <div class="dept-select-wrapper">
                                <label class="subjects-filter-label" for="filter_class"><?= htmlspecialchars((string) __('class'), ENT_QUOTES, 'UTF-8') ?></label>
                                <select name="class_id" id="filter_class" class="form-select dept-filter-select">
                                    <option value=""><?= __('all_classes') ?? 'Toutes les classes' ?></option>
                                    <?php foreach ($classes as $class): ?>
                                        <option value="<?= $class['id'] ?>"
                                            data-teaching-type="<?= $class['teaching_type_id'] ?? '' ?>"
                                            data-department-id="<?= $class['department_id'] ?? '' ?>"
                                            data-section-id="<?= $class['section_id'] ?? '' ?>" <?= (int) ($filters['class_id'] ?? 0) === (int) $class['id'] ? 'selected' : '' ?>>
                                            <?= htmlspecialchars((string) $class['nom']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Actions Filtre -->
                            <div class="d-flex gap-2 align-items-center justify-content-end subjects-filter-actions">
                                <a href="/subjects<?= $isArchivedView ? '?archived=1' : '' ?>"
                                    class="btn btn-light-theme rounded-circle p-2 d-flex align-items-center justify-content-center reset-btn scale-on-hover"
                                    style="width: 42px; height: 42px;" title="<?= __('reset') ?? 'Réinitialiser' ?>" aria-label="<?= __('reset') ?? 'Réinitialiser' ?>">
                                    <i class="bi bi-arrow-counterclockwise fs-5"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            <div class="subjects-list-toolbar">
                <span class="subjects-results-count">
                    <?= __('showing_count', [
                        'start' => $totalCount > 0 ? $offset + 1 : 0,
                        'end' => min($offset + $limit, $totalCount),
                        'total' => $totalCount
                    ]) ?>
                </span>
                <div class="subjects-toolbar-actions">
                    <a id="btn-export-excel" href="/subjects/exportExcel?<?= http_build_query($filters) ?>" class="btn subjects-export-excel">
                        <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
                        <span><?= __('lang') === 'en' ? 'Export Excel' : 'Exporter Excel' ?></span>
                    </a>
                    <a id="btn-export-pdf" href="/subjects/export?<?= http_build_query($filters) ?>" class="btn subjects-export-pdf">
                        <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>
                        <span><?= __('lang') === 'en' ? 'Export PDF' : 'Exporter PDF' ?></span>
                    </a>
                    <?php if ($canManage): ?>
                        <div class="dropdown">
                            <button type="button" class="btn subjects-more-actions dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                                <?= __('lang') === 'en' ? 'More actions' : 'Plus d’actions' ?>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                                <li>
                                    <a href="/subjects<?= $isArchivedView ? '' : '?archived=1' ?>" class="dropdown-item">
                                        <i class="bi bi-archive me-2" aria-hidden="true"></i>
                                        <?= $isArchivedView ? (__('lang') === 'en' ? 'Active subjects' : 'Matières actives') : (__('lang') === 'en' ? 'Recycle bin' : 'Corbeille') ?>
                                    </a>
                                </li>
                                <?php if (!$isArchivedView): ?>
                                    <li>
                                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#importSubjectsModal">
                                            <i class="bi bi-file-earmark-spreadsheet me-2" aria-hidden="true"></i><?= __('import') ?? 'Importer' ?>
                                        </button>
                                    </li>
                                    <li>
                                        <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#subjectBulkSelectionModal">
                                            <i class="bi bi-trash3 me-2" aria-hidden="true"></i><?= __('lang') === 'en' ? 'Bulk archive' : 'Mise en corbeille groupée' ?>
                                        </button>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- LISTE ET PAGINATION DES MATIÈRES -->
        <div class="modern-card border-0 shadow-sm overflow-hidden animate-fade-in">
            <div class="table-responsive subjects-table-wrapper">
                <table class="table-modern subjects-list-table">
                    <thead>
                        <tr>
                            <th class="ps-4 col-subject">
                                <?= __('subject') ?>
                            </th>
                            <th class="col-classes"><?= __('classes') ?? 'Classes concernées' ?></th>
                            <th class="col-coefficient"><?= __('coefficient') ?></th>
                            <th class="col-group"><?= __('group') ?></th>
                            <th class="col-status"><?= __('status') ?></th>
                            <?php if (\App\Core\PermissionManager::hasPermission('manage_subjects')): ?>
                                <th class="text-end pe-4 col-actions"><?= __('actions') ?></th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($subjects)): ?>
                            <tr class="subject-empty-row">
                                <td colspan="<?= $canManage ? 6 : 5 ?>" class="text-center py-5">
                                    <i class="bi bi-book fs-1 opacity-25 mb-3 d-block"></i>
                                    <span class="opacity-50">
                                        <?= $hasActiveSubjectFilters
                                            ? (__('lang') === 'en' ? 'No subjects match these filters.' : 'Aucune matière ne correspond aux filtres sélectionnés.')
                                            : __('no_data') ?>
                                    </span>
                                    <?php if ($hasActiveSubjectFilters): ?>
                                        <div>
                                            <a href="/subjects" class="btn btn-sm btn-light-theme rounded-pill px-3 py-2 mt-3">
                                                <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>
                                                <?= __('lang') === 'en' ? 'Clear filters' : 'Réinitialiser les filtres' ?>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($subjects as $s):
                                $isActive = (int) ($s['status'] ?? 1) === 1;
                                ?>
                                <tr class="subject-row <?= !$isActive ? 'opacity-50 grayscale bg-light' : '' ?>">
                                    <td class="ps-4 col-subject" data-label="<?= htmlspecialchars((string) __('subject'), ENT_QUOTES, 'UTF-8') ?>">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="avatar-init bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center shadow-sm"
                                                style="width: 36px; height: 36px; border: 1px solid rgba(var(--primary-rgb), 0.2);">
                                                <i class="bi bi-book text-primary small"></i>
                                            </div>
                                            <div class="d-flex flex-column align-items-start gap-1">
                                                <div class="fw-bold text-main-theme">
                                                    <?= htmlspecialchars((string) $s['nom']) ?>
                                                </div>
                                                <?php if (empty($s['has_teacher_assignment'])): ?>
                                                    <span class="badge rounded-pill bg-warning bg-opacity-10 text-warning border border-warning border-opacity-25"
                                                        title="<?= htmlspecialchars((string) __('subject_bulk_no_teacher'), ENT_QUOTES, 'UTF-8') ?>">
                                                        <i class="bi bi-person-x me-1" aria-hidden="true"></i><?= htmlspecialchars((string) __('subject_bulk_no_teacher'), ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="col-classes" data-label="<?= htmlspecialchars((string) (__('classes') ?? 'Classes concernées'), ENT_QUOTES, 'UTF-8') ?>">
                                        <?php
                                        $classNames = [];
                                        if (!empty($s['classes_list'])) {
                                            $classNames = array_values(array_filter(array_map('trim', preg_split('/\s*,\s*/', (string) $s['classes_list']))));
                                            $classNames = array_values(array_unique($classNames));
                                        }
                                        ?>
                                        <?php if (empty($classNames)): ?>
                                            <span class="text-muted small"><?= htmlspecialchars((string) __('no_class_associated')) ?></span>
                                        <?php else: ?>
                                            <div class="d-flex flex-wrap gap-1 align-items-center" style="min-height: 28px;">
                                                <?php foreach ($classNames as $className): ?>
                                                    <span class="badge bg-info bg-opacity-10 text-info fw-bold px-2 py-1 rounded-pill" style="font-size: 0.68rem; white-space: nowrap;">
                                                        <i class="bi bi-people-fill me-1"></i><?= htmlspecialchars((string) $className) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="col-coefficient" data-label="<?= htmlspecialchars((string) __('coefficient'), ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-3 py-1 rounded-3">
                                            <?= __('coef') ?>: <?= (int) $s['coefficient'] ?>
                                        </span>
                                        <?php if (isset($s['vhm']) && $s['vhm'] !== null && $s['vhm'] !== ''): ?>
                                            <span class="badge bg-info bg-opacity-10 text-info fw-bold px-2 py-1 rounded-3 ms-1" title="Volume Horaire Ministériel">
                                                VHm: <?= (float) $s['vhm'] ?>h
                                            </span>
                                        <?php endif; ?>
                                        <?php if (isset($s['vhp']) && $s['vhp'] !== null && $s['vhp'] !== ''): ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary fw-bold px-2 py-1 rounded-3 ms-1" title="Volume Horaire Proposé">
                                                VHp: <?= (float) $s['vhp'] ?>h
                                            </span>
                                        <?php endif; ?>
                                        <?php if (isset($s['th_max']) && $s['th_max'] !== null && $s['th_max'] !== ''): ?>
                                            <span class="badge bg-warning bg-opacity-10 text-dark fw-bold px-2 py-1 rounded-3 ms-1" title="Taux Horaire Maximal">
                                                TH(Max): <?= (float) $s['th_max'] ?>h
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($s['observations'])): ?>
                                            <div class="mt-1 text-muted extra-small fst-italic">
                                                <i class="bi bi-info-circle me-1"></i><?= htmlspecialchars((string)$s['observations']) ?>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($s['teaching_type_nom'])): ?>
                                            <div class="mt-1 d-flex gap-1 flex-wrap align-items-center">
                                                <span
                                                    class="badge bg-success bg-opacity-10 text-success fw-bold px-2 py-1 rounded-pill"
                                                    style="font-size: 0.65rem;">
                                                    <i
                                                        class="bi bi-diagram-3-fill me-1"></i><?= htmlspecialchars((string) $s['teaching_type_nom']) ?>
                                                </span>
                                                <?php if (!empty($s['code_uv'])): ?>
                                                    <span
                                                        class="badge bg-purple bg-opacity-10 text-purple border border-purple border-opacity-25 px-2 py-1 rounded-pill"
                                                        style="font-size: 0.65rem; color: #8b5cf6; background: rgba(139,92,246,0.1);">
                                                        UV: <?= htmlspecialchars((string) $s['code_uv']) ?>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($s['code_ue'])): ?>
                                                    <span
                                                        class="badge bg-dark bg-opacity-10 text-dark border border-dark border-opacity-25 px-2 py-1 rounded-pill"
                                                        style="font-size: 0.65rem;">
                                                        UE: <?= htmlspecialchars((string) $s['code_ue']) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="col-group" data-label="<?= htmlspecialchars((string) __('group'), ENT_QUOTES, 'UTF-8') ?>">
                                        <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-1 rounded-3">
                                            <?= htmlspecialchars((string) (($s['group_list'] ?? '') ?: ($s['subject_group_libelle'] ?? $s['groupe'] ?? 'Groupe 1'))) ?>
                                        </span>
                                    </td>
                                    <td class="col-status" data-label="<?= htmlspecialchars((string) __('status'), ENT_QUOTES, 'UTF-8') ?>">
                                        <?php if ($isActive): ?>
                                            <span
                                                class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 rounded-pill px-2 py-1"
                                                style="font-size: 0.7rem;">
                                                <i class="bi bi-check-circle-fill me-1"></i> <?= __('active') ?>
                                            </span>
                                        <?php else: ?>
                                            <span
                                                class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 rounded-pill px-2 py-1"
                                                style="font-size: 0.7rem;">
                                                <i class="bi bi-x-circle-fill me-1"></i> <?= __('inactive') ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if (\App\Core\PermissionManager::hasPermission('manage_subjects')): ?>
                                        <td class="text-end pe-4 col-actions" data-label="<?= htmlspecialchars((string) __('actions'), ENT_QUOTES, 'UTF-8') ?>">
                                            <div class="d-flex justify-content-end gap-1 align-items-center table-row-actions">
                                                <?php if ($isActive): ?>
                                                    <a href="/subjects/edit?id=<?= $s['id'] ?>"
                                                        class="btn btn-sm btn-action-modern text-primary" title="<?= __('edit') ?>">
                                                        <i class="bi bi-pencil-square fs-5"></i>
                                                    </a>
                                                    <button type="button"
                                                        class="btn btn-sm btn-action-modern text-danger"
                                                        data-impact-delete="subject"
                                                        data-id="<?= $s['id'] ?>"
                                                        title="<?= __('lang') === 'en' ? 'Archive' : 'Mettre à la corbeille' ?>">
                                                        <i class="bi bi-archive fs-5"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <form action="/subjects/restore?id=<?= (int) $s['id'] ?>" method="POST" class="d-inline">
                                                        <input type="hidden" name="csrf_token" value="<?= \App\Core\Session::generateCsrfToken() ?>">
                                                        <button type="submit" class="btn btn-sm btn-action-modern text-success" title="<?= __('lang') === 'en' ? 'Restore' : 'Restaurer' ?>">
                                                            <i class="bi bi-arrow-counterclockwise fs-5"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- PAGINATION -->
        <?php if ($totalPages > 1): ?>
            <div class="subjects-pagination d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div class="text-muted small">
                    <?= __('showing_count', [
                        'start' => $offset + 1,
                        'end' => min($offset + $limit, $totalCount),
                        'total' => $totalCount
                    ]) ?>
                </div>
                <nav aria-label="Page navigation">
                    <ul class="pagination pagination-modern mb-0">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link"
                                    href="?<?= http_build_query(array_merge($filters, ['page' => $page - 1])) ?>"
                                    aria-label="Previous">
                                    <i class="bi bi-chevron-left"></i>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php
                        $start = max(1, $page - 2);
                        $end = min($totalPages, $page + 2);
                        if ($start > 1): ?>
                            <li class="page-item"><a class="page-link"
                                    href="?<?= http_build_query(array_merge($filters, ['page' => 1])) ?>">1</a></li>
                            <?php if ($start > 2): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li><?php endif; ?>
                        <?php endif; ?>

                        <?php for ($i = $start; $i <= $end; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link"
                                    href="?<?= http_build_query(array_merge($filters, ['page' => $i])) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($end < $totalPages): ?>
                            <?php if ($end < $totalPages - 1): ?>
                                <li class="page-item disabled"><span class="page-link">...</span></li><?php endif; ?>
                            <li class="page-item"><a class="page-link"
                                    href="?<?= http_build_query(array_merge($filters, ['page' => $totalPages])) ?>"><?= $totalPages ?></a>
                            </li>
                        <?php endif; ?>

                        <?php if ($page < $totalPages): ?>
                            <li class="page-item">
                                <a class="page-link"
                                    href="?<?= http_build_query(array_merge($filters, ['page' => $page + 1])) ?>"
                                    aria-label="Next">
                                    <i class="bi bi-chevron-right"></i>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
        <?php endif; ?>
    </div>
        <?php if ($canManage): ?>
            <div class="modal fade" id="subjectBulkSelectionModal" tabindex="-1"
                aria-labelledby="subjectBulkSelectionModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content subject-bulk-modal-content rounded-4 border-0 shadow-lg">
                        <div class="modal-header border-bottom border-theme-light">
                            <div>
                                <h5 class="modal-title fw-bold text-main-theme" id="subjectBulkSelectionModalLabel">
                                    <i class="bi bi-trash3 text-danger me-2"></i>
                                    <?= __('lang') === 'en' ? 'Select subjects to delete' : 'Sélectionner les matières à supprimer' ?>
                                </h5>
                                <div class="small text-muted-theme mt-1">
                                    <?= __('lang') === 'en' ? 'Search, filter by class, and select up to 100 subjects.' : 'Recherchez, filtrez par classe et sélectionnez jusqu’à 100 matières.' ?>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="<?= __('lang') === 'en' ? 'Close' : 'Fermer' ?>"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-2 mb-2">
                                <div class="col-md-7">
                                    <label for="subject-bulk-search" class="form-label small fw-semibold">
                                        <?= __('lang') === 'en' ? 'Search by subject name' : 'Rechercher une matière' ?>
                                    </label>
                                    <input type="search" id="subject-bulk-search" class="form-control"
                                        placeholder="<?= __('lang') === 'en' ? 'Type a subject name…' : 'Saisir le nom d’une matière…' ?>">
                                </div>
                                <div class="col-md-5">
                                    <label for="subject-bulk-class" class="form-label small fw-semibold">
                                        <?= __('lang') === 'en' ? 'Filter by class' : 'Filtrer par classe' ?>
                                    </label>
                                    <select id="subject-bulk-class" class="form-select">
                                        <option value=""><?= __('lang') === 'en' ? 'All classes' : 'Toutes les classes' ?></option>
                                        <?php foreach ($subjectBulkClasses as $bulkClass): ?>
                                            <option value="<?= (int) $bulkClass['id'] ?>">
                                                <?= htmlspecialchars((string) $bulkClass['nom'], ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" role="switch"
                                    id="subject-bulk-unassigned">
                                <label class="form-check-label small fw-semibold" for="subject-bulk-unassigned">
                                    <?= __('lang') === 'en'
                                        ? 'Only subjects with no class or teacher assignment'
                                        : 'Uniquement les matières sans affectation de classe ni d’enseignant' ?>
                                </label>
                            </div>
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <span class="small fw-semibold text-main-theme">
                                    <?= __('lang') === 'en' ? 'Selected:' : 'Sélection :' ?>
                                    <span id="subject-bulk-selected-count">0</span>/100
                                </span>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill"
                                    id="subject-bulk-select-visible">
                                    <?= __('lang') === 'en' ? 'Select visible results' : 'Sélectionner les résultats affichés' ?>
                                </button>
                            </div>
                            <div id="subject-bulk-load-error" class="alert alert-danger py-2 d-none" role="alert"></div>
                            <div class="table-responsive border rounded-3">
                                <table class="table table-hover align-middle mb-0 subject-bulk-table">
                                    <thead>
                                        <tr>
                                            <th style="width: 42px;"></th>
                                            <th><?= __('subject') ?></th>
                                            <th><?= __('subject_bulk_assigned_classes') ?></th>
                                            <th><?= __('subject_bulk_assigned_teachers') ?></th>
                                        </tr>
                                    </thead>
                                    <tbody id="subject-bulk-results">
                                        <tr><td colspan="4" class="text-center py-4 text-muted-theme">
                                            <?= __('lang') === 'en' ? 'Loading subjects…' : 'Chargement des matières…' ?>
                                        </td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <button type="button" class="btn btn-sm btn-light-theme" id="subject-bulk-prev">
                                    <i class="bi bi-chevron-left"></i>
                                    <?= __('lang') === 'en' ? 'Previous' : 'Précédent' ?>
                                </button>
                                <span class="small text-muted-theme" id="subject-bulk-page-info"></span>
                                <button type="button" class="btn btn-sm btn-light-theme" id="subject-bulk-next">
                                    <?= __('lang') === 'en' ? 'Next' : 'Suivant' ?>
                                    <i class="bi bi-chevron-right"></i>
                                </button>
                            </div>
                        </div>
                        <div class="modal-footer border-top border-theme-light">
                            <button type="button" class="btn btn-light-theme rounded-pill px-3"
                                data-bs-dismiss="modal"><?= __('cancel') ?? (__('lang') === 'en' ? 'Cancel' : 'Annuler') ?></button>
                            <button type="button" class="btn btn-danger rounded-pill px-3 fw-semibold"
                                id="subject-bulk-review" disabled>
                                <i class="bi bi-shield-exclamation me-1"></i>
                                <?= __('lang') === 'en' ? 'Review impact' : 'Vérifier l’impact' ?>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <!-- MODALE IMPORT EXCEL MATIÈRES -->
        <div class="modal fade" id="importSubjectsModal" tabindex="-1" aria-labelledby="importSubjectsModalLabel"
            aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden"
                    style="background: var(--bg-card);">
                    <div class="modal-header border-bottom border-theme-light p-4 bg-success bg-opacity-10">
                        <h5 class="modal-title fw-black text-main-theme" id="importSubjectsModalLabel">
                            <i
                                class="bi bi-file-earmark-spreadsheet-fill me-2 text-success"></i><?= __('import_subjects') ?? 'Importer des matières' ?>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <?php include __DIR__ . '/_import_form.php'; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .subject-bulk-modal-content {
            background: var(--bg-card);
            color: var(--text-main);
        }

        #subjectBulkSelectionModal .subject-bulk-table {
            --bs-table-bg: var(--bg-card);
            --bs-table-color: var(--text-main);
            --bs-table-border-color: var(--border-color);
            --bs-table-hover-bg: color-mix(in srgb, var(--bg-card) 90%, var(--text-main));
            color: var(--text-main);
            background-color: var(--bg-card);
        }

        #subjectBulkSelectionModal .subject-bulk-table > :not(caption) > * > * {
            color: var(--text-main);
            background-color: var(--bg-card);
            border-color: var(--border-color);
        }

        #subjectBulkSelectionModal .subject-bulk-table thead th {
            font-size: 0.8rem;
            white-space: nowrap;
        }

        #subjectBulkSelectionModal .subject-bulk-table tbody tr:hover > * {
            background-color: color-mix(in srgb, var(--bg-card) 90%, var(--text-main));
        }

        .subject-bulk-count {
            min-width: 2rem;
            border: 0;
            border-radius: 999px;
            padding: 0.2rem 0.55rem;
            background: var(--primary-soft);
            color: var(--primary-color);
            font-weight: 700;
            line-height: 1.2;
        }

        .subject-bulk-count:hover,
        .subject-bulk-count:focus-visible {
            outline: 2px solid var(--primary-color);
            outline-offset: 2px;
        }

        .subject-assignment-tooltip .tooltip-inner {
            max-width: 320px;
            color: #0f172a;
            background: #fff;
            border: 1px solid #cbd5e1;
            text-align: left;
        }

        [data-theme="dark"] .subject-assignment-tooltip .tooltip-inner {
            color: #f8fafc;
            background: #0f172a;
            border-color: #475569;
        }

        .subject-bulk-delete-popup {
            width: min(34rem, calc(100vw - 2rem)) !important;
            padding: 1.5rem !important;
            border: 1px solid var(--border-color, #e2e8f0) !important;
            border-radius: 1.25rem !important;
            background: var(--bg-card, #fff) !important;
            color: var(--text-main, #0f172a) !important;
            backdrop-filter: none !important;
        }

        [data-theme="dark"] .subject-bulk-delete-popup {
            border-color: #334155 !important;
            background: #0f172a !important;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.55) !important;
        }

        .subject-bulk-delete-popup .subject-bulk-delete-title {
            margin: 0 0 0.75rem !important;
            color: var(--text-main, #0f172a) !important;
            font-size: 1.4rem !important;
            line-height: 1.25 !important;
        }

        .subject-bulk-delete-popup .premium-swal-icon {
            width: 3.5rem !important;
            height: 3.5rem !important;
            margin: 0.25rem auto 0.75rem !important;
            border-width: 2px !important;
            font-size: 2rem !important;
        }

        .subject-bulk-delete-popup .subject-bulk-delete-html {
            margin: 0 !important;
            color: var(--text-muted, #64748b) !important;
            font-size: 0.92rem !important;
            line-height: 1.45 !important;
        }

        .subject-bulk-delete-summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 0.75rem;
            color: var(--text-main, #0f172a);
            font-weight: 600;
        }

        .subject-bulk-delete-summary strong {
            display: inline-flex;
            min-width: 2rem;
            height: 2rem;
            align-items: center;
            justify-content: center;
            padding: 0 0.55rem;
            border-radius: 999px;
            background: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        .subject-bulk-delete-notice {
            display: flex;
            align-items: flex-start;
            gap: 0.65rem;
            padding: 0.75rem 0.85rem;
            border: 1px solid transparent;
            border-radius: 0.75rem;
            text-align: left;
        }

        .subject-bulk-delete-notice i {
            flex: 0 0 auto;
            margin-top: 0.12rem;
        }

        .subject-bulk-delete-notice-success {
            margin-bottom: 0.75rem;
            border-color: rgba(25, 135, 84, 0.24);
            background: rgba(25, 135, 84, 0.08);
            color: #198754;
        }

        [data-theme="dark"] .subject-bulk-delete-notice-success {
            border-color: rgba(74, 222, 128, 0.25);
            background: rgba(34, 197, 94, 0.12);
            color: #86efac;
        }

        .subject-bulk-delete-notice-danger {
            border-color: rgba(220, 53, 69, 0.25);
            background: rgba(220, 53, 69, 0.08);
            color: var(--text-main, #0f172a);
            font-size: 0.84rem;
        }

        .subject-bulk-delete-critical-title {
            margin: 0 0 0.5rem;
            color: #dc3545;
            font-weight: 700;
        }

        .subject-bulk-delete-impact-table {
            margin-bottom: 0.75rem;
            color: var(--text-main, #0f172a);
            border-color: var(--border-color, #e2e8f0);
        }

        .subject-bulk-delete-impact-table > :not(caption) > * > * {
            color: inherit;
            background: var(--bg-card, #fff);
            border-color: var(--border-color, #e2e8f0);
        }

        .subject-bulk-delete-popup .subject-bulk-delete-actions {
            gap: 0.65rem !important;
            margin-top: 1rem !important;
        }

        .subject-bulk-delete-popup .subject-bulk-delete-confirm-btn,
        .subject-bulk-delete-popup .subject-bulk-delete-cancel-btn {
            min-height: 2.75rem;
            padding: 0.65rem 1.1rem !important;
            font-size: 0.86rem !important;
            letter-spacing: 0 !important;
            text-transform: none !important;
            box-shadow: none !important;
        }

        .subject-bulk-delete-popup .subject-bulk-delete-confirm-btn {
            border: 1px solid #dc3545 !important;
            background: #dc3545 !important;
            color: #fff !important;
        }

        .subject-bulk-delete-popup .subject-bulk-delete-confirm-btn:hover {
            border-color: #bb2d3b !important;
            background: #bb2d3b !important;
            transform: translateY(-1px) !important;
        }

        .subject-bulk-delete-popup .subject-bulk-delete-cancel-btn {
            border: 1px solid var(--border-color, #dce6f0) !important;
            background: #f8fafc !important;
            color: var(--text-main, #334155) !important;
        }

        [data-theme="dark"] .subject-bulk-delete-popup .subject-bulk-delete-cancel-btn {
            border-color: #334155 !important;
            background: #020617 !important;
            color: #f8fafc !important;
        }

        .subject-bulk-delete-popup .premium-swal-close-btn {
            color: var(--text-muted, #64748b) !important;
        }

        @media (max-width: 575.98px) {
            .subject-bulk-delete-popup {
                padding: 1.2rem !important;
            }

            .subject-bulk-delete-popup .subject-bulk-delete-actions {
                flex-direction: column-reverse !important;
                align-items: stretch !important;
            }

            .subject-bulk-delete-popup .subject-bulk-delete-confirm-btn,
            .subject-bulk-delete-popup .subject-bulk-delete-cancel-btn {
                width: 100%;
                margin: 0 !important;
            }
        }

        .subject-assignment-tooltip-list {
            text-align: left;
            padding-left: 1rem;
        }

        .subjects-page-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.25rem;
            margin: 0 0 1.15rem;
        }

        .subjects-heading-copy,
        .subjects-heading-actions {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }

        .subjects-heading-copy {
            min-width: 0;
        }

        .subjects-heading-icon {
            display: grid;
            width: 46px;
            height: 46px;
            flex: 0 0 46px;
            place-items: center;
            border-radius: 12px;
            background: rgba(var(--primary-rgb, 59, 130, 246), 0.12);
            color: #315bff;
            font-size: 1.35rem;
        }

        .subjects-page-heading h1 {
            margin: 0 0 0.2rem;
            color: var(--text-main, #0f172a);
            font-size: clamp(1.25rem, 2vw, 1.65rem);
            font-weight: 800;
            line-height: 1.2;
        }

        .subjects-page-heading p {
            margin: 0;
            color: var(--text-muted, #64748b);
            font-size: 0.85rem;
        }

        .subjects-heading-actions {
            flex: 0 0 auto;
        }

        .subjects-year-badge,
        .subjects-create-button {
            display: inline-flex;
            min-height: 40px;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.55rem 0.85rem;
            border: 1px solid var(--border-theme, #dbe3ef);
            border-radius: 9px;
            background: var(--bg-card, #fff);
            color: var(--text-main, #0f172a);
            font-size: 0.8rem;
            font-weight: 650;
            text-decoration: none;
            white-space: nowrap;
        }

        .subjects-year-badge {
            color: var(--text-muted, #475569);
        }

        .subjects-create-button {
            padding-inline: 1rem;
            border-color: #315bff;
            background: #315bff;
            color: #fff;
            box-shadow: 0 4px 10px rgba(49, 91, 255, 0.2);
        }

        .subjects-create-button:hover,
        .subjects-create-button:focus-visible {
            border-color: #2449df;
            background: #2449df;
            color: #fff;
        }

        .subjects-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.8rem;
            margin-bottom: 1rem;
        }

        .subjects-stat-card {
            display: flex;
            min-width: 0;
            min-height: 88px;
            align-items: center;
            gap: 0.8rem;
            padding: 0.8rem 0.95rem;
            border: 1px solid var(--border-theme, #e4eaf3);
            border-radius: 10px;
            background: var(--bg-card, #fff);
            box-shadow: 0 3px 12px rgba(15, 23, 42, 0.035);
        }

        .subjects-stat-icon {
            display: grid;
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            place-items: center;
            border-radius: 50%;
            font-size: 1.05rem;
        }

        .subjects-stat-content {
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 0.06rem;
        }

        .subjects-stat-label {
            overflow: hidden;
            color: var(--text-muted, #64748b);
            font-size: 0.72rem;
            font-weight: 650;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .subjects-stat-content strong {
            color: var(--text-main, #0f172a);
            font-size: 1.25rem;
            line-height: 1.25;
        }

        .subjects-stat-detail {
            overflow: hidden;
            color: var(--text-muted, #94a3b8);
            font-size: 0.66rem;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .subjects-stat-blue .subjects-stat-icon { background: #eaf0ff; color: #315bff; }
        .subjects-stat-green .subjects-stat-icon { background: #e5f8ef; color: #12a568; }
        .subjects-stat-purple .subjects-stat-icon { background: #f2eaff; color: #8b3dce; }
        .subjects-stat-cyan .subjects-stat-icon { background: #e2f8fb; color: #08a4b7; }

        [data-theme="dark"] .subjects-stat-blue .subjects-stat-icon { background: rgba(49, 91, 255, 0.18); }
        [data-theme="dark"] .subjects-stat-green .subjects-stat-icon { background: rgba(18, 165, 104, 0.18); }
        [data-theme="dark"] .subjects-stat-purple .subjects-stat-icon { background: rgba(139, 61, 206, 0.18); }
        [data-theme="dark"] .subjects-stat-cyan .subjects-stat-icon { background: rgba(8, 164, 183, 0.18); }

        [data-theme="dark"] .subjects-stat-card {
            border-color: rgba(255, 255, 255, 0.1);
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.12);
        }

        #subjectsListContainer.subjects-list-shell {
            position: relative;
            overflow: visible;
            border: 1px solid var(--border-theme, #e4eaf3);
            border-radius: 13px;
            background: var(--bg-card, #fff);
            box-shadow: 0 5px 18px rgba(15, 23, 42, 0.045);
        }

        [data-theme="dark"] #subjectsListContainer.subjects-list-shell {
            border-color: rgba(255, 255, 255, 0.1);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
        }

        [data-theme="dark"] #subjectsListContainer .filter-island.subjects-filter-panel {
            background: transparent;
        }

        #subjectsListContainer .filter-island-container {
            position: relative;
            z-index: 5;
            margin: 0 !important;
            overflow: visible;
        }

        #subjectsListContainer .filter-island.subjects-filter-panel {
            border: 0;
            border-radius: 0 !important;
            background: transparent;
            box-shadow: none;
        }

        .subjects-list-toolbar {
            position: relative;
            z-index: 6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-top: 1rem;
            padding-top: 0.8rem;
            border-top: 1px solid var(--border-theme, #e8edf5);
        }

        .subjects-results-count {
            color: var(--text-muted, #64748b);
            font-size: 0.76rem;
            white-space: nowrap;
        }

        .subjects-toolbar-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.55rem;
        }

        .subjects-toolbar-actions .btn {
            display: inline-flex;
            min-height: 36px;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.45rem 0.8rem;
            border: 1px solid transparent;
            border-radius: 7px;
            font-size: 0.76rem;
            font-weight: 650;
            white-space: nowrap;
        }

        .subjects-toolbar-actions .dropdown.show {
            position: relative;
            z-index: 8;
        }

        .subjects-toolbar-actions .subjects-export-excel {
            background: #e8f8ef;
            color: #128353;
        }

        .subjects-toolbar-actions .subjects-export-pdf {
            background: #fff0f1;
            color: #d92d3a;
        }

        .subjects-toolbar-actions .subjects-more-actions {
            border-color: var(--border-theme, #e0e6ef);
            background: var(--bg-card, #fff);
            color: var(--text-main, #334155);
        }

        .subjects-toolbar-actions .dropdown-menu {
            min-width: 12rem;
            padding: 0.4rem;
            border: 1px solid var(--border-theme, #e0e6ef);
            border-radius: 9px;
            background: var(--bg-card, #fff);
        }

        .subjects-toolbar-actions .dropdown-item {
            padding: 0.55rem 0.65rem;
            border-radius: 6px;
            color: var(--text-main, #334155);
            font-size: 0.8rem;
        }

        .subjects-toolbar-actions .dropdown-item:hover,
        .subjects-toolbar-actions .dropdown-item:focus {
            background: var(--bg-body, #f1f5f9);
        }

        #subjectsListContainer > .modern-card {
            position: relative;
            z-index: 1;
            overflow: visible !important;
            border-top: 1px solid var(--border-theme, #e8edf5) !important;
            border-radius: 0 !important;
            background: transparent;
            box-shadow: none !important;
            transform: none !important;
        }

        #subjectsListContainer .subjects-table-wrapper {
            overflow-x: auto;
        }

        .subjects-list-table thead th {
            padding-top: 0.8rem;
            padding-bottom: 0.8rem;
            background: color-mix(in srgb, var(--bg-body, #f8fafc) 55%, var(--bg-card, #fff));
            font-size: 0.72rem;
            font-weight: 750;
            white-space: nowrap;
        }

        .subjects-list-table tbody tr {
            border-bottom: 1px solid var(--border-theme, #edf1f7);
        }

        .subjects-list-table tbody tr:last-child {
            border-bottom: 0;
        }

        .subjects-list-table tbody td {
            padding-top: 0.62rem;
            padding-bottom: 0.62rem;
            vertical-align: middle;
        }

        .subjects-list-table tbody tr:hover {
            background: color-mix(in srgb, var(--primary-color, #315bff) 3%, transparent);
        }

        .subjects-pagination {
            padding: 0.8rem 1rem;
            border-top: 1px solid var(--border-theme, #e8edf5);
        }

        .dept-header-card {
            background: var(--bg-card);
            border: 1px solid var(--border-theme);
            backdrop-filter: blur(16px);
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.06) !important;
        }

        [data-theme="dark"] .dept-header-card {
            background: rgba(30, 41, 59, 0.7);
            border-color: rgba(255, 255, 255, 0.1);
            box-shadow: 0 12px 32px rgba(0, 0, 0, 0.18) !important;
        }

        .subjects-header-content {
            z-index: 2;
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }

        .subjects-header-title {
            min-width: 0;
        }

        .subjects-header-title h1 {
            font-size: clamp(1.25rem, 2vw, 1.65rem);
            font-weight: 800;
            line-height: 1.2 !important;
        }

        .subjects-header-title p {
            max-width: 48rem;
            line-height: 1.5;
        }

        .subjects-header-actions {
            display: flex;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 0.55rem;
        }

        .subjects-header-action-group {
            display: contents;
        }

        .subjects-header-actions .btn {
            min-height: 42px;
            flex: 0 0 auto;
            white-space: nowrap;
        }

        .subjects-header-management {
            display: contents;
        }

        .subjects-header-actions .btn-primary {
            padding-inline: 1.15rem !important;
        }

        .dept-header-bg {
            position: absolute;
            top: 0;
            right: 0;
            width: 320px;
            height: 100%;
            background: radial-gradient(circle at top right, rgba(var(--primary-rgb, 59, 130, 246), 0.15), transparent 70%);
            pointer-events: none;
        }

        .dept-icon-wrapper {
            width: 52px;
            height: 52px;
            background: rgba(var(--primary-rgb, 59, 130, 246), 0.12);
            border: 1px solid rgba(var(--primary-rgb, 59, 130, 246), 0.2);
            box-shadow: inset 0 0 12px rgba(var(--primary-rgb, 59, 130, 246), 0.1);
        }

        .scale-on-hover {
            transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.2s ease;
        }

        .scale-on-hover:hover {
            transform: translateY(-2px) scale(1.02);
        }

        /* Filter Bar High Contrast Styles */
        .filter-island {
            background: var(--bg-card, #ffffff);
            border: 1px solid var(--border-theme, #e2e8f0);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
            transition: all 0.3s ease;
        }

        [data-theme="dark"] .filter-island {
            background: rgba(30, 41, 59, 0.7);
            border-color: rgba(255, 255, 255, 0.1);
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.25);
        }

        .dept-search-pill {
            display: flex;
            align-items: center;
        }

        .search-icon {
            position: absolute;
            left: 14px;
            color: var(--primary-color, #3b82f6);
            font-size: 1rem;
            z-index: 5;
            pointer-events: none;
        }

        .dept-filter-input {
            background: var(--bg-body, #f8fafc) !important;
            border: 1px solid var(--border-theme, #cbd5e1) !important;
            color: var(--text-main, #0f172a) !important;
            border-radius: 50px !important;
            padding: 10px 16px 10px 42px !important;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.2s ease;
        }

        .dept-filter-input:focus {
            border-color: var(--primary-color) !important;
            box-shadow: 0 0 0 3px rgba(var(--primary-rgb, 59, 130, 246), 0.15) !important;
        }

        [data-theme="dark"] .dept-filter-input {
            background: rgba(15, 23, 42, 0.6) !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
            color: #f8fafc !important;
        }

        .dept-filter-select {
            background-color: var(--bg-body, #f8fafc) !important;
            border: 1px solid var(--border-theme, #cbd5e1) !important;
            color: var(--text-main, #0f172a) !important;
            border-radius: 50px !important;
            padding: 10px 20px !important;
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.2s ease;
        }

        .dept-filter-select:focus {
            border-color: var(--primary-color) !important;
            box-shadow: 0 0 0 3px rgba(var(--primary-rgb, 59, 130, 246), 0.15) !important;
        }

        [data-theme="dark"] .dept-filter-select {
            background-color: rgba(15, 23, 42, 0.6) !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
            color: #f8fafc !important;
        }

        .dept-filter-select option,
        select.premium-input option {
            background-color: #ffffff;
            color: #0f172a;
            padding: 10px;
        }

        [data-theme="dark"] .dept-filter-select option,
        [data-theme="dark"] select.premium-input option {
            background-color: #1e293b !important;
            color: #f8fafc !important;
        }

        .btn-light-theme {
            background: var(--bg-body, #f1f5f9);
            color: var(--text-main, #334155);
            border: 1px solid var(--border-theme, #cbd5e1);
        }

        [data-theme="dark"] .btn-light-theme {
            background: rgba(255, 255, 255, 0.1);
            color: #f8fafc;
            border-color: rgba(255, 255, 255, 0.12);
        }

        .filter-island.subjects-filter-panel {
            width: 100%;
            max-width: none !important;
            padding: 1rem !important;
            border-radius: 14px !important;
        }

        .subjects-filter-layout {
            display: flex !important;
            flex-direction: column !important;
            align-items: stretch !important;
            gap: 0.75rem !important;
            width: 100%;
            min-width: 0;
        }

        .subjects-filter-controls-scroll {
            width: 100%;
            min-width: 0;
            overflow-x: auto;
            overflow-y: hidden;
            overscroll-behavior-x: contain;
        }

        .subjects-filter-fields {
            display: grid !important;
            grid-template-columns:
                minmax(110px, 1fr)
                minmax(135px, 1.15fr)
                minmax(190px, 1.4fr)
                minmax(100px, 0.85fr)
                minmax(110px, 0.95fr)
                44px;
            align-items: end;
            gap: 0.6rem !important;
            min-width: 760px;
        }

        .subjects-filter-label {
            display: block;
            margin: 0 0 0.35rem;
            color: var(--text-muted, #64748b);
            font-size: 0.75rem;
            font-weight: 700;
            line-height: 1.2;
        }

        .subjects-filter-search-field,
        .subjects-filter-fields .dept-select-wrapper,
        .subjects-filter-fields .subjects-filter-unassigned-field {
            width: 100%;
            min-width: 0 !important;
            max-width: none !important;
        }

        .subjects-filter-search-field .dept-search-pill {
            width: 100%;
            min-width: 0;
        }

        #subject-filter-form .dept-filter-input,
        #subject-filter-form .dept-filter-select {
            min-height: 44px;
            border-radius: 10px !important;
        }

        #subject-filter-form .dept-filter-select {
            padding: 10px 14px !important;
        }

        .subjects-filter-radio {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            min-height: 44px;
            padding: 0.5rem 0.65rem;
            border: 1px solid var(--border-theme, #cbd5e1);
            border-radius: 10px;
            background: var(--bg-body, #f8fafc);
            color: var(--text-main, #0f172a);
            font-size: 0.72rem;
            font-weight: 600;
            white-space: nowrap;
            cursor: pointer;
        }

        .subjects-filter-radio .form-check-input {
            flex: 0 0 auto;
            margin: 0;
            accent-color: var(--primary-color, #7c3aed);
        }

        .subjects-filter-actions {
            align-self: end;
            flex-wrap: nowrap;
        }

        .subjects-filter-actions .reset-btn {
            width: 44px !important;
            height: 44px !important;
            flex: 0 0 44px;
        }

        @media (max-width: 575.98px) {
            .subjects-page-heading {
                align-items: flex-start;
                gap: 0.8rem;
            }

            .subjects-heading-actions {
                flex-direction: column;
                align-items: stretch;
                gap: 0.45rem;
            }

            .subjects-year-badge,
            .subjects-create-button {
                min-height: 36px;
                padding: 0.45rem 0.6rem;
                font-size: 0.72rem;
            }

            .subjects-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0.55rem;
            }

            .subjects-stat-card {
                min-height: 76px;
                gap: 0.55rem;
                padding: 0.65rem;
            }

            .subjects-stat-icon {
                width: 34px;
                height: 34px;
                flex-basis: 34px;
                font-size: 0.9rem;
            }

            .subjects-stat-label {
                font-size: 0.65rem;
            }

            .subjects-stat-detail {
                font-size: 0.6rem;
            }

            .subjects-list-toolbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .subjects-toolbar-actions {
                width: 100%;
                justify-content: flex-start;
                flex-wrap: wrap;
            }

            .subjects-toolbar-actions .btn {
                padding-inline: 0.65rem;
            }

            .filter-island.subjects-filter-panel {
                padding: 0.9rem !important;
            }

        }

        /* Animations */
        .animate-slide-down {
            animation: slideDown 0.6s cubic-bezier(0.23, 1, 0.32, 1);
        }

        @keyframes slideDown {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }

            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* Pagination Modern Style */
        .pagination-modern {
            gap: 8px;
        }

        .pagination-modern .page-item .page-link {
            border: none;
            border-radius: 12px;
            color: var(--text-main);
            background: var(--bg-card);
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            transition: all 0.2s;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.02);
        }

        .pagination-modern .page-item.active .page-link {
            background: var(--primary-color);
            color: white;
            box-shadow: 0 10px 15px -3px rgba(var(--primary-rgb), 0.3);
        }

        .pagination-modern .page-item .page-link:hover:not(.active) {
            background: color-mix(in srgb, var(--primary-color) 10%, transparent);
            color: var(--primary-color);
            transform: translateY(-2px);
        }

        /* Thème sombre pour le tableau des matières */
        [data-theme="dark"] .modern-card {
            background: rgba(30, 41, 59, 0.7);
            border-color: rgba(255, 255, 255, 0.08);
        }

        [data-theme="dark"] .table-modern thead th {
            background: rgba(255, 255, 255, 0.05);
            color: #ffffff;
            border-bottom-color: rgba(255, 255, 255, 0.1);
        }

        [data-theme="dark"] .table-modern tbody tr {
            border-bottom-color: rgba(255, 255, 255, 0.05);
        }

        [data-theme="dark"] .table-modern tbody tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }

        [data-theme="dark"] .table-modern tbody td {
            color: #e0e0e0;
        }

        [data-theme="dark"] .table-modern tbody td .fw-bold {
            color: #ffffff;
        }

        [data-theme="dark"] .table-modern tbody td .text-muted {
            color: #a0a0a0;
        }

        @media (max-width: 767.98px) {
            .filter-island {
                border-radius: 24px;
                min-width: 100%;
                padding: 1rem !important;
            }
        }

        @media (max-width: 575.98px) {
            .subjects-header-content {
                gap: 1rem;
            }

            .subjects-header-title {
                align-items: flex-start !important;
                gap: 0.8rem !important;
            }

            .subjects-header-title .dept-icon-wrapper {
                width: 44px;
                height: 44px;
            }

            .subjects-header-actions,
            .subjects-header-action-group {
                width: 100%;
            }

            .subjects-header-action-group {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .subjects-header-actions .btn {
                width: 100%;
                min-width: 0;
                padding-inline: 0.65rem !important;
                font-size: 0.82rem;
            }

            .subjects-header-actions .btn-primary {
                grid-column: 1 / -1;
            }
        }

        .table-modern .col-actions .table-row-actions .btn i {
            font-size: 1.5rem !important;
            line-height: 1;
        }

        @media (max-width: 991.98px) {
            #subjectsListContainer .subjects-table-wrapper {
                overflow: visible !important;
            }

            #subjectsListContainer .subjects-list-table,
            #subjectsListContainer .subjects-list-table tbody {
                display: block;
                width: 100%;
            }

            #subjectsListContainer .subjects-list-table {
                min-width: 0 !important;
                table-layout: auto;
            }

            #subjectsListContainer .subjects-list-table thead {
                display: none;
            }

            #subjectsListContainer .subjects-list-table tbody {
                display: grid;
                gap: 0.75rem;
                padding: 0.75rem;
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-row {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 0 0.9rem;
                min-width: 0;
                padding: 0.5rem 0.85rem;
                border: 1px solid var(--border-color, #e2e8f0);
                border-radius: 10px;
                background: var(--bg-card, #fff);
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-row td {
                display: flex;
                flex-direction: column;
                align-items: flex-start;
                justify-content: center;
                min-width: 0;
                width: 100%;
                gap: 0.25rem;
                padding: 0.75rem 0.15rem !important;
                border-radius: 0;
                text-align: left !important;
                font-size: 0.95rem;
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-row td::before {
                content: attr(data-label);
                margin-bottom: 0.1rem;
                color: var(--text-muted, #64748b);
                font-size: 0.8rem;
                font-weight: 700;
                line-height: 1.25;
                text-transform: uppercase;
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-row td.col-subject {
                grid-column: 1 / -1;
                padding: 0.6rem 0 0.75rem !important;
                border-bottom: 1px solid var(--border-color, #e2e8f0);
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-row td.col-subject::before {
                content: none;
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-row td.col-subject > div {
                width: 100%;
                min-width: 0;
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-row td.col-subject .fw-bold {
                font-size: 1.05rem;
                line-height: 1.3;
                overflow-wrap: anywhere;
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-row td.col-classes .badge,
            #subjectsListContainer .subjects-list-table tbody tr.subject-row td.col-coefficient .badge,
            #subjectsListContainer .subjects-list-table tbody tr.subject-row td.col-group .badge,
            #subjectsListContainer .subjects-list-table tbody tr.subject-row td.col-status .badge {
                padding: 0.4rem 0.6rem !important;
                font-size: 0.85rem !important;
                line-height: 1.35;
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-row td.col-coefficient .extra-small {
                font-size: 0.82rem !important;
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-row td .badge {
                max-width: 100%;
                white-space: normal !important;
                overflow-wrap: anywhere;
                text-align: left;
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-row td.col-actions {
                grid-column: 1 / -1;
                flex-direction: row;
                justify-content: flex-end;
                gap: 0.5rem;
                padding-top: 0.5rem !important;
                border-top: 1px solid var(--border-color, #e2e8f0);
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-row td.col-actions::before {
                margin: 0 auto 0 0;
            }

            #subjectsListContainer .subjects-list-table .table-row-actions,
            #subjectsListContainer .subjects-list-table .table-row-actions .btn {
                visibility: visible !important;
                opacity: 1 !important;
                transform: none;
            }

            #subjectsListContainer .subjects-list-table .table-row-actions .btn {
                width: 40px;
                height: 40px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-empty-row {
                display: block;
                padding: 0;
                border: 0;
                background: transparent;
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-empty-row td {
                display: block;
                text-align: center !important;
            }
        }

        @media (max-width: 359.98px) {
            #subjectsListContainer .subjects-list-table tbody tr.subject-row {
                grid-template-columns: minmax(0, 1fr);
            }

            #subjectsListContainer .subjects-list-table tbody tr.subject-row td.col-subject,
            #subjectsListContainer .subjects-list-table tbody tr.subject-row td.col-actions {
                grid-column: 1;
            }
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const filterForm = document.getElementById('subject-filter-form');
            const searchInput = document.getElementById('search-input');
            const filterTT = document.getElementById('filter_teaching_type');
            const filterDept = document.getElementById('filter_department');
            const filterClass = document.getElementById('filter_class');
            const filterSection = document.getElementById('filter_section');
            const filterUnassignedTeacher = document.getElementById('filter_unassigned_teacher');
            let debounceTimer;

            if (searchInput && filterForm) {
                searchInput.addEventListener('input', function () {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(() => {
                        filterForm.submit();
                    }, 400);
                });
            }

            const bulkSelectionModalEl = document.getElementById('subjectBulkSelectionModal');
            const bulkSearchInput = document.getElementById('subject-bulk-search');
            const bulkClassSelect = document.getElementById('subject-bulk-class');
            const bulkUnassignedFilter = document.getElementById('subject-bulk-unassigned');
            const bulkResults = document.getElementById('subject-bulk-results');
            const bulkLoadError = document.getElementById('subject-bulk-load-error');
            const bulkPageInfo = document.getElementById('subject-bulk-page-info');
            const bulkSelectedCount = document.getElementById('subject-bulk-selected-count');
            const bulkSelectVisible = document.getElementById('subject-bulk-select-visible');
            const bulkPrevious = document.getElementById('subject-bulk-prev');
            const bulkNext = document.getElementById('subject-bulk-next');
            const bulkReviewButton = document.getElementById('subject-bulk-review');
            const bulkDeleteCsrf = <?= json_encode(\App\Core\Session::generateCsrfToken()) ?>;
            const bulkDeleteText = {
                title: <?= json_encode(__('lang') === 'en' ? 'Archive subjects' : 'Mise en corbeille des matières') ?>,
                warning: <?= json_encode(__('lang') === 'en'
                    ? 'Selected subjects will be hidden from current lists. Grades, assignments, timetable links and competencies will be kept and can be restored.'
                    : 'Les matières seront masquées des listes actives. Notes, affectations, liens d’emploi du temps et compétences seront conservés et restaurables.') ?>,
                selected: <?= json_encode(__('lang') === 'en' ? 'Selected subjects:' : 'Matières sélectionnées :') ?>,
                critical: <?= json_encode(__('lang') === 'en' ? 'Critical impact cases:' : 'Cas à impact critique :') ?>,
                noCritical: <?= json_encode(__('lang') === 'en'
                    ? 'No selected subject has grade records (no critical case detected).'
                    : 'Aucune matière sélectionnée ne possède de notes (aucun cas critique détecté).') ?>,
                loading: <?= json_encode(__('lang') === 'en' ? 'Loading subjects…' : 'Chargement des matières…') ?>,
                noResults: <?= json_encode(__('lang') === 'en' ? 'No subjects found for these filters.' : 'Aucune matière trouvée pour ces filtres.') ?>,
                assignedClasses: <?= json_encode(__('subject_bulk_assigned_classes')) ?>,
                assignedTeachers: <?= json_encode(__('subject_bulk_assigned_teachers')) ?>,
                noAssignedClasses: <?= json_encode(__('subject_bulk_no_class')) ?>,
                noAssignedTeachers: <?= json_encode(__('subject_bulk_no_teacher')) ?>,
                page: <?= json_encode(__('lang') === 'en' ? 'Page' : 'Page') ?>,
                of: <?= json_encode(__('lang') === 'en' ? 'of' : 'sur') ?>,
                selectedLimit: <?= json_encode(__('lang') === 'en' ? 'You can select up to 100 subjects per operation.' : 'Vous pouvez sélectionner jusqu’à 100 matières par opération.') ?>,
                confirm: <?= json_encode(__('lang') === 'en' ? 'Move to recycle bin' : 'Mettre à la corbeille') ?>,
                cancel: <?= json_encode(__('lang') === 'en' ? 'Cancel' : 'Annuler') ?>,
                error: <?= json_encode(__('lang') === 'en' ? 'Unable to delete selected subjects.' : 'Impossible de supprimer les matières sélectionnées.') ?>,
                success: <?= json_encode(__('lang') === 'en' ? 'Selected subjects were moved to the recycle bin.' : 'Les matières sélectionnées ont été mises à la corbeille.') ?>
            };
            const selectedSubjects = new Map();
            let bulkCurrentPage = 1;
            let bulkTotalPages = 1;
            let bulkLoadSequence = 0;
            let bulkSearchTimer;

            function escapeHtml(value) {
                return String(value).replace(/[&<>"']/g, character => ({
                    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
                })[character]);
            }

            function refreshBulkSelectionState() {
                if (!bulkSelectedCount || !bulkReviewButton) return;
                bulkSelectedCount.textContent = String(selectedSubjects.size);
                bulkReviewButton.disabled = selectedSubjects.size === 0;
                bulkResults?.querySelectorAll('[data-bulk-subject-id]').forEach(checkbox => {
                    checkbox.checked = selectedSubjects.has(Number(checkbox.value));
                    checkbox.disabled = !checkbox.checked && selectedSubjects.size >= 100;
                });
            }

            function renderAssignmentTooltip(items, emptyLabel) {
                if (!items.length) return `<span>${escapeHtml(emptyLabel)}</span>`;
                return `<ul class="subject-assignment-tooltip-list mb-0">${items
                    .map(item => `<li>${escapeHtml(item)}</li>`).join('')}</ul>`;
            }

            function initializeAssignmentTooltips() {
                bulkResults?.querySelectorAll('[data-subject-assignment-tooltip]').forEach(element => {
                    bootstrap.Tooltip.getOrCreateInstance(element, {
                        html: true,
                        sanitize: true,
                        trigger: 'hover focus',
                        placement: 'top',
                        customClass: 'subject-assignment-tooltip'
                    });
                });
            }

            async function loadBulkSubjects(page = 1) {
                if (!bulkResults) return;
                const sequence = ++bulkLoadSequence;
                bulkResults.querySelectorAll('[data-subject-assignment-tooltip]').forEach(element => {
                    bootstrap.Tooltip.getInstance(element)?.dispose();
                });
                bulkResults.innerHTML = `<tr><td colspan="4" class="text-center py-4 text-muted-theme">${escapeHtml(bulkDeleteText.loading)}</td></tr>`;
                bulkLoadError?.classList.add('d-none');
                const params = new URLSearchParams({
                    q: bulkSearchInput?.value.trim() || '',
                    class_id: bulkUnassignedFilter?.checked ? '' : (bulkClassSelect?.value || ''),
                    unassigned: bulkUnassignedFilter?.checked ? '1' : '0',
                    page: String(page)
                });
                try {
                    const response = await fetch(`/subjects/bulk-selection?${params}`, {
                        headers: { 'Accept': 'application/json' }
                    });
                    const data = await response.json();
                    if (!response.ok || !data.success) {
                        throw new Error(data.message || bulkDeleteText.error);
                    }
                    if (sequence !== bulkLoadSequence) return;
                    bulkCurrentPage = Number(data.page);
                    bulkTotalPages = Math.max(1, Math.ceil(Number(data.total) / Number(data.page_size)));
                    if (!data.subjects.length) {
                        bulkResults.innerHTML = `<tr><td colspan="4" class="text-center py-4 text-muted-theme">${escapeHtml(bulkDeleteText.noResults)}</td></tr>`;
                    } else {
                        bulkResults.innerHTML = data.subjects.map(subject => `
                            <tr>
                                <td><input type="checkbox" class="form-check-input" data-bulk-subject-id
                                    value="${Number(subject.id)}" aria-label="${escapeHtml(subject.name)}"></td>
                                <td class="fw-semibold text-main-theme">${escapeHtml(subject.name)}</td>
                                <td>
                                    <button type="button" class="subject-bulk-count" data-subject-assignment-tooltip
                                        data-bs-title="" aria-label="${escapeHtml(bulkDeleteText.assignedClasses)}: ${subject.classes.length}">
                                        ${subject.classes.length}
                                    </button>
                                </td>
                                <td>
                                    <button type="button" class="subject-bulk-count" data-subject-assignment-tooltip
                                        data-bs-title="" aria-label="${escapeHtml(bulkDeleteText.assignedTeachers)}: ${subject.teachers.length}">
                                        ${subject.teachers.length}
                                    </button>
                                </td>
                            </tr>`).join('');
                        data.subjects.forEach((subject, index) => {
                            const row = bulkResults.children[index];
                            const tooltipButtons = row.querySelectorAll('[data-subject-assignment-tooltip]');
                            tooltipButtons[0].setAttribute('data-bs-title',
                                renderAssignmentTooltip(subject.classes, bulkDeleteText.noAssignedClasses));
                            tooltipButtons[1].setAttribute('data-bs-title',
                                renderAssignmentTooltip(subject.teachers, bulkDeleteText.noAssignedTeachers));
                        });
                        initializeAssignmentTooltips();
                    }
                    const start = data.total === 0 ? 0 : ((bulkCurrentPage - 1) * Number(data.page_size)) + 1;
                    const end = Math.min(bulkCurrentPage * Number(data.page_size), Number(data.total));
                    bulkPageInfo.textContent = `${start}-${end} / ${data.total} · ${bulkDeleteText.page} ${bulkCurrentPage} ${bulkDeleteText.of} ${bulkTotalPages}`;
                    bulkPrevious.disabled = bulkCurrentPage <= 1;
                    bulkNext.disabled = bulkCurrentPage >= bulkTotalPages;
                    refreshBulkSelectionState();
                } catch (error) {
                    if (sequence !== bulkLoadSequence) return;
                    bulkResults.innerHTML = '';
                    bulkLoadError.textContent = error.message || bulkDeleteText.error;
                    bulkLoadError.classList.remove('d-none');
                }
            }

            if (bulkSelectionModalEl) {
                bulkSelectionModalEl.addEventListener('show.bs.modal', () => loadBulkSubjects(1));
            }
            bulkSearchInput?.addEventListener('input', () => {
                clearTimeout(bulkSearchTimer);
                bulkSearchTimer = setTimeout(() => loadBulkSubjects(1), 300);
            });
            bulkClassSelect?.addEventListener('change', () => loadBulkSubjects(1));
            bulkUnassignedFilter?.addEventListener('change', () => {
                if (bulkClassSelect) {
                    bulkClassSelect.disabled = bulkUnassignedFilter.checked;
                    if (bulkUnassignedFilter.checked) bulkClassSelect.value = '';
                }
                loadBulkSubjects(1);
            });
            bulkPrevious?.addEventListener('click', () => loadBulkSubjects(Math.max(1, bulkCurrentPage - 1)));
            bulkNext?.addEventListener('click', () => loadBulkSubjects(Math.min(bulkTotalPages, bulkCurrentPage + 1)));

            bulkResults?.addEventListener('change', event => {
                const checkbox = event.target.closest('[data-bulk-subject-id]');
                if (!checkbox) return;
                const id = Number(checkbox.value);
                if (checkbox.checked && selectedSubjects.size >= 100) {
                    checkbox.checked = false;
                    AlertService.toast('warning', bulkDeleteText.selectedLimit);
                    return;
                }
                if (checkbox.checked) {
                    const row = checkbox.closest('tr');
                    selectedSubjects.set(id, row.querySelector('td:nth-child(2)').textContent.trim());
                } else {
                    selectedSubjects.delete(id);
                }
                refreshBulkSelectionState();
            });
            bulkSelectVisible?.addEventListener('click', () => {
                bulkResults?.querySelectorAll('[data-bulk-subject-id]').forEach(checkbox => {
                    if (selectedSubjects.size >= 100) return;
                    const id = Number(checkbox.value);
                    const row = checkbox.closest('tr');
                    selectedSubjects.set(id, row.querySelector('td:nth-child(2)').textContent.trim());
                });
                refreshBulkSelectionState();
                if (selectedSubjects.size >= 100) AlertService.toast('warning', bulkDeleteText.selectedLimit);
            });

            bulkReviewButton?.addEventListener('click', async () => {
                const subjectIds = Array.from(selectedSubjects.keys());
                if (!subjectIds.length) return;
                bulkReviewButton.disabled = true;
                bootstrap.Modal.getInstance(bulkSelectionModalEl)?.hide();
                try {
                    const analyses = [];
                    for (let i = 0; i < subjectIds.length; i += 10) {
                        const batch = subjectIds.slice(i, i + 10);
                        const results = await Promise.all(batch.map(async id => {
                            const response = await fetch(`/api/impact-analysis?type=subject&id=${encodeURIComponent(id)}`, {
                                headers: { 'Accept': 'application/json' }
                            });
                            const data = await response.json();
                            if (!response.ok || data.error) throw new Error(data.message || bulkDeleteText.error);
                            return data;
                        }));
                        analyses.push(...results);
                    }

                    const criticalCases = analyses.filter(analysis => analysis.risk_level === 'critical');
                    const criticalRows = criticalCases.map(analysis => {
                        const stats = (analysis.stats || []).map(stat =>
                            `<li>${escapeHtml(stat.label)} : <strong>${escapeHtml(stat.count)}</strong></li>`
                        ).join('');
                        return `<tr><td>${escapeHtml(analysis.entity.name)}</td><td><ul class="mb-0 ps-3">${stats}</ul></td></tr>`;
                    }).join('');
                    const criticalReport = criticalCases.length
                        ? `<p class="subject-bulk-delete-critical-title">${escapeHtml(bulkDeleteText.critical)} ${criticalCases.length}</p>
                           <div class="table-responsive"><table class="table table-sm subject-bulk-delete-impact-table">
                             <thead><tr><th><?= addslashes(__('lang') === 'en' ? 'Subject' : 'Matière') ?></th>
                               <th><?= addslashes(__('lang') === 'en' ? 'Impact details' : 'Détails de l’impact') ?></th></tr></thead>
                             <tbody>${criticalRows}</tbody>
                           </table></div>`
                        : `<div class="subject-bulk-delete-notice subject-bulk-delete-notice-success">
                             <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                             <span>${escapeHtml(bulkDeleteText.noCritical)}</span>
                           </div>`;
                    const confirmation = await AlertService.confirm({
                        title: bulkDeleteText.title,
                        html: `<div class="subject-bulk-delete-content">
                            <div class="subject-bulk-delete-summary">
                                <span>${escapeHtml(bulkDeleteText.selected)}</span>
                                <strong>${subjectIds.length}</strong>
                            </div>
                            ${criticalReport}
                            <div class="subject-bulk-delete-notice subject-bulk-delete-notice-danger">
                                <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
                                <span>${escapeHtml(bulkDeleteText.warning)}</span>
                            </div>
                        </div>`,
                        icon: 'warning',
                        confirmText: bulkDeleteText.confirm,
                        cancelText: bulkDeleteText.cancel,
                        confirmButtonColor: '#dc3545',
                        customClass: {
                            popup: 'premium-swal-popup subject-bulk-delete-popup',
                            title: 'premium-swal-title subject-bulk-delete-title',
                            closeButton: 'premium-swal-close-btn',
                            icon: 'premium-swal-icon',
                            htmlContainer: 'premium-swal-html subject-bulk-delete-html',
                            actions: 'premium-swal-actions subject-bulk-delete-actions',
                            confirmButton: 'premium-swal-confirm-btn subject-bulk-delete-confirm-btn',
                            cancelButton: 'premium-swal-cancel-btn subject-bulk-delete-cancel-btn'
                        }
                    });
                    if (!confirmation.isConfirmed) {
                        bulkReviewButton.disabled = false;
                        return;
                    }

                    const formData = new FormData();
                    subjectIds.forEach(id => formData.append('ids[]', String(id)));
                    formData.append('csrf_token', bulkDeleteCsrf);
                    const response = await fetch('/subjects/bulk-delete', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': bulkDeleteCsrf, 'Accept': 'application/json' },
                        body: formData
                    });
                    const result = await response.json();
                    if (!response.ok || !result.success) throw new Error(result.message || bulkDeleteText.error);
                    AlertService.toast('success', result.message || bulkDeleteText.success);
                    window.location.reload();
                } catch (error) {
                    console.error('Bulk subject deletion failed:', error);
                    AlertService.error(bulkDeleteText.title, error.message || bulkDeleteText.error);
                    if (bulkSelectionModalEl && !bulkSelectionModalEl.classList.contains('show')) {
                        bootstrap.Modal.getOrCreateInstance(bulkSelectionModalEl).show();
                    }
                    bulkReviewButton.disabled = false;
                }
            });

            [filterTT, filterDept, filterClass, filterSection].forEach(selectEl => {
                if (selectEl && filterForm) {
                    selectEl.addEventListener('change', function () {
                        if (selectEl === filterTT || selectEl === filterDept || selectEl === filterSection) {
                            updateDependentFilters();
                        }
                        filterForm.submit();
                    });
                }
            });
            if (filterUnassignedTeacher && filterForm) {
                filterUnassignedTeacher.addEventListener('change', function () {
                    filterForm.submit();
                });
            }

            // L'import ne doit pas dependre de la presence des filtres de la liste.
            const earlyImportFileInput = document.getElementById('subject-import-file');
            const earlyImportFileName = document.getElementById('subject-import-file-name');
            const defaultEarlyImportFileName = earlyImportFileName ? earlyImportFileName.textContent : '';
            const earlyImportSubmitBtn = document.getElementById('subject-import-submit');
            if (earlyImportFileInput && earlyImportSubmitBtn) {
                earlyImportFileInput.addEventListener('change', function () {
                    earlyImportSubmitBtn.disabled = earlyImportFileInput.files.length === 0;
                    if (earlyImportFileName) {
                        earlyImportFileName.textContent = earlyImportFileInput.files.length > 0 ? earlyImportFileInput.files[0].name : defaultEarlyImportFileName;
                    }
                });
            }

            if (!filterTT || !filterClass) return;

            const originalDepts = filterDept ? Array.from(filterDept.options).filter(opt => opt.value !== '') : [];
            const originalClasses = Array.from(filterClass.options).filter(opt => opt.value !== '');

            function updateDependentFilters() {
                const selectedTT = filterTT.value;

                // 1. Filtrer les Départements
                if (filterDept) {
                    const currentDeptId = filterDept.value;
                    filterDept.innerHTML = '<option value=""><?= addslashes(__('all_departments') ?? 'Tous les départements') ?></option>';
                    let deptValid = false;

                    originalDepts.forEach(opt => {
                        const optTT = opt.getAttribute('data-teaching-type');
                        if (!selectedTT || !optTT || optTT === selectedTT) {
                            const cloned = opt.cloneNode(true);
                            if (cloned.value === currentDeptId) {
                                cloned.selected = true;
                                deptValid = true;
                            }
                            filterDept.appendChild(cloned);
                        }
                    });

                    if (currentDeptId && !deptValid) {
                        filterDept.value = '';
                    }
                }

                // 2. Filtrer les Classes
                const selectedDept = filterDept ? filterDept.value : '';
                const selectedSection = filterSection ? filterSection.value : '';
                const currentClassId = filterClass.value;
                filterClass.innerHTML = '<option value=""><?= addslashes(__('all_classes') ?? 'Toutes les classes') ?></option>';
                let classValid = false;

                originalClasses.forEach(opt => {
                    const optTT = opt.getAttribute('data-teaching-type');
                    const optDept = opt.getAttribute('data-department-id') || '';
                    const optSection = opt.getAttribute('data-section-id') || '';
                    const matchesTeachingType = !selectedTT || !optTT || optTT === selectedTT;
                    const matchesDepartment = !selectedDept || optDept === selectedDept;
                    const matchesSection = !selectedSection || optSection === selectedSection;
                    if (matchesTeachingType && matchesDepartment && matchesSection) {
                        const cloned = opt.cloneNode(true);
                        if (cloned.value === currentClassId) {
                            cloned.selected = true;
                            classValid = true;
                        }
                        filterClass.appendChild(cloned);
                    }
                });

                if (currentClassId && !classValid) {
                    filterClass.value = '';
                }

                updateExportLinks();
            }

            function updateExportLinks() {
                const searchInput = document.getElementById('search-input');
                const btnPdf = document.getElementById('btn-export-pdf');
                const btnExcel = document.getElementById('btn-export-excel');
                
                const params = new URLSearchParams();
                if (searchInput && searchInput.value.trim() !== '') params.set('q', searchInput.value.trim());
                if (filterTT && filterTT.value) params.set('teaching_type_id', filterTT.value);
                if (filterDept && filterDept.value) params.set('department_id', filterDept.value);
                if (filterClass && filterClass.value) params.set('class_id', filterClass.value);
                if (filterSection && filterSection.value) params.set('section_id', filterSection.value);
                if (filterUnassignedTeacher && filterUnassignedTeacher.checked) params.set('unassigned_teacher', '1');

                const queryString = params.toString() ? `?${params.toString()}` : '';
                if (btnPdf) btnPdf.setAttribute('href', `/subjects/export${queryString}`);
                if (btnExcel) btnExcel.setAttribute('href', `/subjects/exportExcel${queryString}`);
            }

            if (filterDept) filterDept.addEventListener('change', updateExportLinks);
            if (filterClass) filterClass.addEventListener('change', updateExportLinks);
            if (filterSection) filterSection.addEventListener('change', updateExportLinks);
            if (searchInput) searchInput.addEventListener('input', updateExportLinks);

            updateDependentFilters();

            // Gestion de l'importation Excel Matières via AJAX
            const importModalEl = document.getElementById('importSubjectsModal');
            const importForm = document.getElementById('subjectImportForm');
            const importFileInput = document.getElementById('subject-import-file');
            const importSubmitBtn = document.getElementById('subject-import-submit');

            if (importFileInput && importSubmitBtn) {
                importFileInput.addEventListener('change', function () {
                    importSubmitBtn.disabled = importFileInput.files.length === 0;
                });
            }

            if (importForm) {
                importForm.addEventListener('submit', function (e) {
                    e.preventDefault();

                    if (!importFileInput || importFileInput.files.length === 0) {
                        return;
                    }

                    const formData = new FormData(importForm);
                    if (importSubmitBtn) importSubmitBtn.disabled = true;

                    fetch('/subjects/upload', {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        body: formData
                    })
                        .then(async response => {
                            const data = await response.json();
                            return { ok: response.ok, data: data };
                        })
                        .then(({ ok, data }) => {
                            if (importSubmitBtn) importSubmitBtn.disabled = false;

                            if (ok && data.success) {
                                if (importModalEl) {
                                    const bsModal = bootstrap.Modal.getInstance(importModalEl) || new bootstrap.Modal(importModalEl);
                                    bsModal.hide();
                                }
                                importForm.reset();
                                if (importSubmitBtn) importSubmitBtn.disabled = true;

                                if (typeof AlertService !== 'undefined') {
                                    AlertService.toast('success', data.message);
                                }

                                refreshSubjectsList();
                            } else {
                                const errorMsg = data.message || "<?= addslashes((string) __('error_occurred')) ?>";
                                if (typeof AlertService !== 'undefined') {
                                    AlertService.error("<?= addslashes((string) __('error_title')) ?>", errorMsg);
                                } else {
                                    alert(errorMsg);
                                }
                            }
                        })
                        .catch(err => {
                            if (importSubmitBtn) importSubmitBtn.disabled = false;
                            console.error('Import submit error:', err);
                            if (typeof AlertService !== 'undefined') {
                                AlertService.toast('error', "<?= addslashes((string) __('communication_error')) ?>");
                            }
                        });
                });
            }

            function refreshSubjectsList() {
                fetch(window.location.href, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                    .then(res => res.text())
                    .then(html => {
                        const parser = new DOMParser();
                        const doc = parser.parseFromString(html, 'text/html');
                        const newContent = doc.getElementById('subjectsListContainer');
                        const currentContent = document.getElementById('subjectsListContainer');
                        if (newContent && currentContent) {
                            currentContent.innerHTML = newContent.innerHTML;
                        }
                    })
                    .catch(err => console.error('Error refreshing subjects list:', err));
            }
        });
    </script>

    <?php $content = ob_get_clean(); ?>

    <?php include __DIR__ . '/../templates/layout.php'; ?>