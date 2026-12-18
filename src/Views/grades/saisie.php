<?php
$title = __('grade_entry_title');
ob_start();

$entrySubtitle = __('grade_entry_subtitle', [
    'class' => (string) $classInfo['nom'],
    'subject' => (string) $subjectInfo['nom'],
]);
$appreciationLabels = [
    'excellent' => __('grade_appreciation_excellent'),
    'veryGood' => __('grade_appreciation_very_good'),
    'good' => __('grade_appreciation_good'),
    'fairlyGood' => __('grade_appreciation_fairly_good'),
    'passable' => __('grade_appreciation_passable'),
    'insufficient' => __('grade_appreciation_insufficient'),
    'veryInsufficient' => __('grade_appreciation_very_insufficient'),
];
?>

<style>
    :root {
        --grade-primary: #4361ee;
        --grade-success: #4cc9f0;
        --grade-warning: #f72585;
        --grade-bg: #f8f9fa;
        --glass-bg: rgba(255, 255, 255, 0.9);
        --transition-fast: all 0.2s ease;
    }

    .grade-saisie-page {
        padding-bottom: 100px;
    }

    .grade-setup-panel {
        background: var(--bg-card, #ffffff);
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: 18px;
        box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
        margin-bottom: 1.5rem;
        overflow: hidden;
    }

    .grade-sequence-status {
        display: block;
        margin-top: 0.35rem;
        font-size: 0.75rem;
        line-height: 1.25;
    }

    .grade-evaluation-select-wrap {
        min-width: 0;
    }

    /* Sticky Toolbar (MS 365 Command Bar) */
    .sticky-grade-toolbar {
        position: relative;
        z-index: 1;
        background: transparent;
        padding: 16px 20px;
        margin: 0;
        border: 0;
        border-bottom: 1px solid var(--border-color, #e2e8f0);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        transition: background-color 0.2s ease;
    }

    .grade-competency-section {
        padding: 18px 20px 16px;
    }

    .grade-competency-details {
        margin: 0;
    }

    .grade-competency-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        list-style: none;
        cursor: pointer;
    }

    .grade-competency-summary::-webkit-details-marker {
        display: none;
    }

    .grade-competency-summary:focus-visible {
        border-radius: 0.35rem;
        outline: 2px solid var(--primary-color, #7c3aed);
        outline-offset: 4px;
    }

    .grade-competency-title {
        color: var(--bs-info, #0dcaf0);
        font-size: 1rem;
        font-weight: 700;
    }

    .grade-competency-chevron {
        transition: transform 0.2s ease;
    }

    .grade-competency-details[open] .grade-competency-chevron {
        transform: rotate(180deg);
    }

    .grade-competency-content {
        padding-top: 1rem;
    }

    .grade-autosave-status {
        min-height: 1.25rem;
        margin: 0.75rem 0;
        text-align: center;
    }

    .grade-autosave-status[data-state="saved"] {
        color: var(--bs-success, #198754);
    }

    .grade-autosave-status[data-state="error"] {
        color: var(--bs-danger, #dc3545);
    }

    .eval-select-pill {
        border-radius: 12px !important;
        border: 1px solid rgba(124, 58, 237, 0.25) !important;
        background: var(--bg-card) !important;
        color: var(--text-main) !important;
        font-weight: 700 !important;
        padding: 0.5rem 1rem !important;
        transition: all 0.2s ease !important;
    }

    .eval-select-pill:focus {
        border-color: #7c3aed !important;
        box-shadow: 0 0 0 4px rgba(124, 58, 237, 0.2) !important;
    }

    /* Grade & Appreciation Input Styling (Canva & MS 365 Premium Style) */
    .input-grade-modern {
        width: 105px !important;
        height: 46px !important;
        border-radius: 14px !important;
        border: 2px solid var(--border-color) !important;
        background: color-mix(in srgb, var(--bg-card) 95%, var(--primary-color)) !important;
        color: var(--text-main) !important;
        font-weight: 800 !important;
        font-size: 1.15rem !important;
        text-align: center !important;
        transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
        box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.03) !important;
        letter-spacing: 0.02em;
    }

    .grade-input-with-clear {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.35rem;
    }

    .grade-clear-button {
        width: 36px;
        height: 36px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .input-grade-modern::placeholder {
        color: var(--text-muted) !important;
        opacity: 0.45 !important;
        font-weight: 600 !important;
        font-size: 1.05rem !important;
    }

    [data-theme="dark"] .input-grade-modern {
        background: rgba(15, 23, 42, 0.7) !important;
        border-color: rgba(255, 255, 255, 0.15) !important;
    }

    .input-grade-modern:hover {
        border-color: rgba(124, 58, 237, 0.4) !important;
        background: var(--bg-card) !important;
        transform: translateY(-1px);
    }

    .input-grade-modern:focus {
        border-color: #7c3aed !important;
        background: var(--bg-card) !important;
        box-shadow: 0 0 0 4px rgba(124, 58, 237, 0.22), 0 4px 12px rgba(124, 58, 237, 0.15) !important;
        transform: scale(1.06);
        outline: none !important;
    }

    /* Live Feedback Colors for High / Low Grades */
    .input-grade-modern.note-high {
        border-color: #10b981 !important;
        background: rgba(16, 185, 129, 0.08) !important;
        color: #059669 !important;
    }

    [data-theme="dark"] .input-grade-modern.note-high {
        background: rgba(16, 185, 129, 0.18) !important;
        color: #34d399 !important;
        border-color: rgba(52, 211, 153, 0.4) !important;
    }

    .input-grade-modern.note-low {
        border-color: #f43f5e !important;
        background: rgba(244, 63, 94, 0.08) !important;
        color: #e11d48 !important;
    }

    [data-theme="dark"] .input-grade-modern.note-low {
        background: rgba(244, 63, 94, 0.18) !important;
        color: #fb7185 !important;
        border-color: rgba(251, 113, 133, 0.4) !important;
    }

    /* Floating Save Button (Canva CTA) */
    .floating-save {
        position: fixed;
        bottom: 30px;
        right: 30px;
        z-index: 1000;
        background: linear-gradient(135deg, #7c3aed 0%, #4f46e5 100%);
        border: none;
        color: #ffffff;
        box-shadow: 0 14px 35px rgba(124, 58, 237, 0.4);
        padding: 14px 28px;
        border-radius: 50px;
        font-weight: 800;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .floating-save:hover {
        transform: translateY(-3px) scale(1.03);
        box-shadow: 0 18px 40px rgba(124, 58, 237, 0.5);
    }

    @media (max-width: 767.98px) {
        .sticky-grade-toolbar {
            padding: 0.75rem 0.85rem !important;
            flex-direction: column !important;
            align-items: stretch !important;
            gap: 0.75rem !important;
        }

        .sticky-grade-toolbar .eval-select-group {
            width: 100% !important;
            flex-direction: column !important;
            align-items: flex-start !important;
            gap: 0.35rem !important;
        }

        .sticky-grade-toolbar select {
            width: 100% !important;
            min-width: 100% !important;
            min-height: 44px !important;
        }

        .sticky-grade-toolbar .grade-evaluation-select-wrap {
            width: 100%;
        }

        .grade-competency-section {
            padding: 16px 14px;
        }

        .floating-save {
            bottom: 15px !important;
            right: 15px !important;
            left: 15px !important;
            width: calc(100% - 30px) !important;
            border-radius: 16px !important;
            text-align: center !important;
            justify-content: center !important;
            min-height: 48px !important;
            display: flex !important;
            align-items: center !important;
        }
    }
</style>

<div class="grade-saisie-page fade-in">
    <form action="/notes/store" method="POST" id="gradeEntryForm" class="no-loader" data-autosave-url="/notes/autosave">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Core\Session::generateCsrfToken(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="class_id" value="<?= $class_id ?>">
        <input type="hidden" name="subject_id" value="<?= $subject_id ?>">
        <input type="hidden" name="periode" value="<?= htmlspecialchars((string) $periode) ?>">
        <?php if (!empty($entryModal)): ?>
            <input type="hidden" name="entry_modal" value="1">
        <?php endif; ?>

        <div class="grade-setup-panel">
        <div class="sticky-grade-toolbar">
            <div class="d-flex align-items-center gap-2 gap-md-3 eval-select-group flex-grow-1">
                <span class="badge bg-primary-subtle text-primary rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px;">
                    <i class="bi bi-calendar-event fs-6"></i>
                </span>
                <label class="fw-bold text-muted-theme small text-uppercase flex-shrink-0"><?= __('evaluation') ?></label>
                <div class="grade-evaluation-select-wrap flex-grow-1">
                    <select class="form-select eval-select-pill shadow-none w-100" style="min-height: 44px;"
                            onchange="window.changeGradeEvaluation(this.value)">
                        <?php foreach ($periodes as $p): ?>
                            <option value="<?= htmlspecialchars((string) $p) ?>" <?= $periode === $p ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) $p) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($entryModal) && !empty($missingEvaluations)): ?>
                        <small class="grade-sequence-status text-muted-theme">
                            <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                            <?= __('grade_entry_missing_evaluations') ?>:
                            <?= htmlspecialchars(implode(', ', array_column($missingEvaluations, 'label')), ENT_QUOTES, 'UTF-8') ?>
                        </small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="d-flex align-items-center justify-content-end gap-2">
                <a href="/notes/export?mode=report&format=pdf&class_id=<?= $class_id ?>&subject_id=<?= $subject_id ?>" target="_blank"
                   class="btn btn-light-theme text-danger rounded-pill px-3 py-2 fw-bold d-flex align-items-center justify-content-center gap-2 shadow-sm border border-danger-subtle w-100 w-md-auto scale-on-hover" style="min-height: 44px;">
                    <i class="bi bi-file-earmark-pdf-fill fs-6 text-danger"></i>
                    <span class="d-inline"><?= __('grade_report_pdf') ?></span>
                </a>
            </div>
        </div>

            <section class="grade-competency-section" aria-labelledby="gradeCompetencyTitle">
                <details class="grade-competency-details">
                    <summary class="grade-competency-summary">
                        <span id="gradeCompetencyTitle" class="grade-competency-title">
                            <i class="bi bi-list-check me-2" aria-hidden="true"></i><?= __('evaluation_competencies') ?? 'Compétences de l\'évaluation' ?>
                        </span>
                        <span class="d-flex align-items-center gap-2">
                            <span class="badge bg-info bg-opacity-10 text-info rounded-pill px-3 py-1 extra-small fw-bold">
                                <?= $competencyRequired ? __('field_required') : __('field_optional') ?> · <?= __('max_2_competencies') ?? 'Max 2 compétences' ?>
                            </span>
                            <i class="bi bi-chevron-down grade-competency-chevron" aria-hidden="true"></i>
                        </span>
                    </summary>
                    <div class="grade-competency-content">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="competency1Select" class="form-label text-muted-theme fw-bold extra-small text-uppercase mb-1">
                                    <?= __('competency_1') ?? 'Compétence 1' ?>
                                    <span class="text-muted fw-normal text-lowercase">(<?= strtolower($competencyRequired ? __('field_required') : __('field_optional')) ?>)</span>
                                </label>
                                <div class="d-flex gap-2">
                                    <select id="competency1Select" name="competency_ids[]" class="form-select premium-input flex-grow-1">
                                        <option value=""><?= __('select_competency_optional') ?? 'Aucune (optionnel)' ?></option>
                                    </select>
                                    <button type="button" class="btn btn-outline-info rounded-circle p-2" onclick="openCompetencyModal(1)" title="<?= __('create_new_competency') ?? 'Créer une nouvelle compétence' ?>">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="competency2Select" class="form-label text-muted-theme fw-bold extra-small text-uppercase mb-1">
                                    <?= __('competency_2') ?? 'Compétence 2 (optionnelle)' ?>
                                </label>
                                <div class="d-flex gap-2">
                                    <select id="competency2Select" name="competency_ids[]" class="form-select premium-input flex-grow-1">
                                        <option value=""><?= __('select_competency_optional') ?? 'Aucune (optionnel)' ?></option>
                                    </select>
                                    <button type="button" class="btn btn-outline-info rounded-circle p-2" onclick="openCompetencyModal(2)" title="<?= __('create_new_competency') ?? 'Créer une nouvelle compétence' ?>">
                                        <i class="bi bi-plus-lg"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div id="competencyStatus" class="form-text extra-small text-muted mt-2">
                            <i class="bi bi-info-circle me-1"></i>
                            <?= __('competency_selection_info') ?? 'Sélectionnez les compétences évaluées pour cette évaluation. Vous pouvez en créer de nouvelles si nécessaire.' ?>
                        </div>
                    </div>
                </details>
            </section>
        </div>

        <div class="registry-card shadow-sm overflow-hidden">
            <div class="table-responsive">
                <table class="table align-middle mb-0 registry-table">
                    <thead>
                        <tr>
                            <th class="ps-4 py-3" style="width: 65%;"><?= __('student') ?></th>
                            <th class="text-center py-3" style="width: 35%;"><?= __('grade_out_of_20') ?></th>
                        </tr>
                    </thead>
                    <tbody class="bg-transparent">
                        <?php foreach ($students as $st): ?>
                            <tr class="student-row transition-base bg-transparent border-bottom border-light border-opacity-10" id="row-<?= $st['student_id'] ?>">
                                <td class="ps-4 py-3 bg-transparent">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="registry-icon">
                                            <?= strtoupper(substr($st['nom'], 0, 1) . substr($st['prenom'], 0, 1)) ?>
                                        </div>
                                        <div class="registry-text-main text-uppercase text-muted"><?= htmlspecialchars((string) $st['nom']) ?> <?= htmlspecialchars((string) $st['prenom']) ?></div>
                                    </div>
                                </td>
                                <td class="text-center bg-transparent">
                                    <?php if (!empty($isEnglishSection)): ?>
                                    <div class="grade-input-with-clear">
                                    <input type="number" step="0.25" min="0" max="20" name="notes[<?= $st['student_id'] ?>]"
                                        class="input-grade-modern js-note-input" 
                                        data-student-id="<?= $st['student_id'] ?>"
                                        data-has-saved-grade="<?= isset($st['valeur']) && $st['valeur'] !== '' ? 'true' : 'false' ?>"
                                        value="<?= isset($st['valeur']) ? htmlspecialchars((string) $st['valeur']) : '' ?>"
                                        placeholder="12.5">
                                        <button type="button" class="btn btn-outline-danger rounded-circle grade-clear-button js-clear-grade"
                                                data-student-id="<?= $st['student_id'] ?>"
                                                aria-label="<?= htmlspecialchars(__('grade_clear') ?? 'Clear mark', ENT_QUOTES, 'UTF-8') ?>"
                                                title="<?= htmlspecialchars(__('grade_clear') ?? 'Clear mark', ENT_QUOTES, 'UTF-8') ?>"
                                                <?= isset($st['valeur']) && $st['valeur'] !== '' ? '' : 'disabled' ?>>
                                            <i class="bi bi-eraser" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                    <?php else: ?>
                                    <input type="number" step="0.25" min="0" max="20" name="notes[<?= $st['student_id'] ?>]"
                                        class="input-grade-modern js-note-input"
                                        data-student-id="<?= $st['student_id'] ?>"
                                        value="<?= isset($st['valeur']) ? htmlspecialchars((string) $st['valeur']) : '' ?>"
                                        placeholder="12.5">
                                    <?php endif; ?>
                                    <input type="hidden" name="appreciations[<?= $st['student_id'] ?>]"
                                        class="js-appreciation-input"
                                        data-student-id="<?= $st['student_id'] ?>"
                                        data-auto-filled="<?= !empty($st['appreciation_auto']) ? 'true' : 'false' ?>"
                                        value="<?= htmlspecialchars((string) ($st['appreciation'] ?? '')) ?>">
                                    <input type="hidden" name="appreciations_auto[<?= $st['student_id'] ?>]"
                                        class="js-appreciation-auto" value="<?= !empty($st['appreciation_auto']) ? '1' : '0' ?>">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($students)): ?>
                            <tr>
                                <td colspan="2" class="text-center py-5 bg-transparent">
                                    <i class="bi bi-inbox fs-1 opacity-25 d-block mb-2"></i>
                                    <span class="opacity-50 fw-bold"><?= __('student_none_in_class') ?></span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="gradeAutosaveStatus" class="grade-autosave-status small text-muted" role="status" aria-live="polite" hidden></div>

        <?php if (!empty($students)): ?>
            <button type="button" class="btn btn-primary floating-save" onclick="confirmGradeSubmission()">
                <i class="bi bi-check2-circle me-2"></i><?= __('save_grades') ?>
            </button>
        <?php endif; ?>
    </form>
</div>

<div class="modal fade" id="newCompetencyModal" tabindex="-1" aria-labelledby="newCompetencyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <form id="newCompetencyForm" class="no-loader" data-manual-submit="true">
                <input type="hidden" id="competencySlotInput" value="1">
                <div class="modal-header border-0 pb-2" style="background: linear-gradient(135deg, rgba(67,97,238,0.08), rgba(124,58,237,0.08));">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="newCompetencyModalLabel"><?= __('create_new_competency') ?? 'Créer une nouvelle compétence' ?></h5>
                        <small class="text-muted">
                            <?= __('subject') ?? 'Matière' ?>: <?= htmlspecialchars((string) $subjectInfo['nom']) ?>
                        </small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <div class="mb-3">
                        <label for="newCompetencyName" class="form-label fw-bold small text-uppercase text-muted-theme">
                            <?= __('competency_name') ?? 'Nom de la compétence' ?>
                        </label>
                        <input type="text" id="newCompetencyName" class="form-control premium-input" required maxlength="255" placeholder="Ex. : Comprendre les fractions">
                    </div>
                    <div class="mb-0">
                        <label for="newCompetencyDescription" class="form-label fw-bold small text-uppercase text-muted-theme">
                            <?= __('description') ?? 'Description' ?>
                        </label>
                        <textarea id="newCompetencyDescription" class="form-control premium-input" rows="3" placeholder="Description optionnelle..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-2">
                    <button type="button" class="btn btn-light-theme rounded-pill px-3" data-bs-dismiss="modal"><?= __('cancel') ?? 'Annuler' ?></button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold">
                        <i class="bi bi-plus-lg me-2"></i><?= __('create') ?? 'Créer' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const appreciationLabels = <?= json_encode($appreciationLabels, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

        // Competency Management for Grade Entry
        const classId = <?= $class_id ?>;
        const subjectId = <?= $subject_id ?>;
        const periode = '<?= htmlspecialchars((string) $periode) ?>';
        const gradeEntryForm = document.getElementById('gradeEntryForm');
        const autosaveStatus = document.getElementById('gradeAutosaveStatus');
        const autosaveLang = <?= __('lang') === 'en' ? 'true' : 'false' ?>;
        const isEnglishSection = <?= !empty($isEnglishSection) ? 'true' : 'false' ?>;
        const gradeProgress = <?= json_encode($gradeProgress, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const pendingGradeSaves = new Map();
        let autosaveTimer = null;
        let autosaveRequest = null;
        let autosavePaused = false;

        const notifyGradeProgress = progress => {
            if (window.parent === window) return;
            window.parent.postMessage({
                type: 'grade-progress-updated',
                classId,
                subjectId,
                filled: Number(progress?.filled ?? 0),
                total: Number(progress?.total ?? 0)
            }, window.location.origin);
        };

        notifyGradeProgress(gradeProgress);
        
        const competency1Select = document.getElementById('competency1Select');
        const competency2Select = document.getElementById('competency2Select');
        const competencyStatus = document.getElementById('competencyStatus');
        let competencySaveInProgress = false;
        let competencySaveQueued = false;
        let savedCompetencyIds = [];

        // Load competencies for the subject
        function loadSubjectCompetencies() {
            const selectedCompetency1 = competency1Select ? competency1Select.value : '';
            const selectedCompetency2 = competency2Select ? competency2Select.value : '';

            return fetch(`/competencies/api/by-subject?subject_id=${subjectId}&class_id=${classId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && Array.isArray(data.competencies)) {
                        [competency1Select, competency2Select].forEach(select => {
                            if (!select) return;

                            const placeholder = <?= json_encode(__('select_competency_optional') ?? 'Aucune (optionnel)') ?>;

                            const currentValue = select.value;
                            const nextOptions = ['<option value="">' + placeholder + '</option>'];

                            data.competencies.forEach(comp => {
                                const option = document.createElement('option');
                                option.value = String(comp.id);
                                option.textContent = comp.libelle;
                                nextOptions.push('<option value="' + String(comp.id) + '">' + (comp.libelle || '') + '</option>');
                            });

                            select.innerHTML = nextOptions.join('');

                            const preferredValue = currentValue || (select.id === 'competency1Select' ? selectedCompetency1 : selectedCompetency2);
                            if (preferredValue && Array.from(select.options).some(option => option.value === preferredValue)) {
                                select.value = preferredValue;
                            }
                        });

                        return loadEvaluationCompetencies();
                    }

                    throw new Error(data.error || <?= json_encode(__('error_loading_competencies') ?? 'Erreur lors du chargement des compétences') ?>);
                })
                .catch(error => {
                    console.error('Error loading competencies:', error);
                    return null;
                });
        }

        // Load competencies already associated with this evaluation
        function loadEvaluationCompetencies() {
            return fetch(`/competencies/api/get-evaluation-competencies?class_id=${classId}&subject_id=${subjectId}&periode=${encodeURIComponent(periode)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.competencies && data.competencies.length > 0) {
                        savedCompetencyIds = [];
                        data.competencies.forEach((comp, index) => {
                            savedCompetencyIds.push(String(comp.competency_id));
                            if (index === 0 && competency1Select) {
                                competency1Select.value = String(comp.competency_id);
                            } else if (index === 1 && competency2Select) {
                                competency2Select.value = String(comp.competency_id);
                            }
                        });
                        updateCompetencyStatus('loaded');
                        return data.progress ?? true;
                    }

                    savedCompetencyIds = [];
                    if (competency1Select) competency1Select.value = '';
                    if (competency2Select) competency2Select.value = '';
                    updateCompetencyStatus('loaded');
                    return false;
                })
                .catch(error => {
                    console.error('Error loading evaluation competencies:', error);
                    return null;
                });
        }

        function saveSelectedCompetencies() {
            const competencyIds = [competency1Select, competency2Select]
                .filter(select => select && select.value)
                .map(select => select.value);

            if (competencyIds.length === 0 && savedCompetencyIds.length === 0) {
                updateCompetencyStatus('loaded');
                return;
            }

            const uniqueCompetencyIds = [...new Set(competencyIds)];
            if (uniqueCompetencyIds.length !== competencyIds.length) return;
            if (competencySaveInProgress) {
                competencySaveQueued = true;
                return;
            }

            const formData = new FormData();
            formData.append('class_id', classId);
            formData.append('subject_id', subjectId);
            formData.append('periode', periode);
            uniqueCompetencyIds.forEach(id => formData.append('competency_ids[]', id));

            const competencySelects = [competency1Select, competency2Select].filter(Boolean);
            competencySelects.forEach(select => { select.disabled = true; });
            competencySaveInProgress = true;
            updateCompetencyStatus('saving');

            fetch('/competencies/api/link-to-evaluation', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) {
                    throw new Error(data.error || <?= json_encode(__('error_saving_competencies') ?? 'Erreur lors de l\'enregistrement') ?>);
                }
                savedCompetencyIds = uniqueCompetencyIds;
                updateCompetencyStatus('saved');
                window.dispatchEvent(new CustomEvent('nm:evaluation-competencies-updated'));
                flushPendingGradeSaves();
            })
            .catch(error => {
                console.error('Error saving competencies:', error);
                updateCompetencyStatus('changed');
                alert(error.message || <?= json_encode(__('error_saving_competencies') ?? 'Erreur lors de l\'enregistrement') ?>);
            })
            .finally(() => {
                competencySelects.forEach(select => { select.disabled = false; });
                competencySaveInProgress = false;
                if (competencySaveQueued) {
                    competencySaveQueued = false;
                    saveSelectedCompetencies();
                }
            });
        }

        // Create new competency via modal
        const competencyModal = document.getElementById('newCompetencyModal');
        const competencySlotInput = document.getElementById('competencySlotInput');
        const competencyNameInput = document.getElementById('newCompetencyName');
        const competencyDescriptionInput = document.getElementById('newCompetencyDescription');
        const competencyForm = document.getElementById('newCompetencyForm');

        window.openCompetencyModal = function(slot) {
            if (!competencyModal || !competencySlotInput) return;
            competencySlotInput.value = String(slot || 1);
            if (competencyNameInput) {
                competencyNameInput.value = '';
                competencyNameInput.focus();
            }
            if (competencyDescriptionInput) competencyDescriptionInput.value = '';

            const bootstrapModal = typeof bootstrap !== 'undefined' ? bootstrap.Modal.getOrCreateInstance(competencyModal) : null;
            if (bootstrapModal) {
                bootstrapModal.show();
            }
        };

        if (competencyForm) {
            competencyForm.addEventListener('submit', function(event) {
                event.preventDefault();

                const libelle = (competencyNameInput ? competencyNameInput.value.trim() : '').trim();
                const description = competencyDescriptionInput ? competencyDescriptionInput.value.trim() : '';
                const slot = Number(competencySlotInput ? competencySlotInput.value : 1);

                if (!libelle) {
                    if (competencyNameInput) competencyNameInput.focus();
                    alert(<?= json_encode(__('enter_competency_name') ?? 'Entrez le nom de la compétence') ?>);
                    return;
                }

                const formData = new FormData();
                formData.append('subject_id', subjectId);
                formData.append('class_id', classId);
                formData.append('libelle', libelle);
                formData.append('description', description);

                fetch('/competencies/api/create', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (competencyModal && typeof bootstrap !== 'undefined') {
                            const modalInstance = bootstrap.Modal.getInstance(competencyModal);
                            if (modalInstance) modalInstance.hide();
                        }

                        return loadSubjectCompetencies().then(() => {
                            const select = slot === 1 ? competency1Select : competency2Select;
                            if (select) {
                                const createdCompetencyId = String(data.competency.id);
                                select.value = createdCompetencyId;
                                if (select.value === createdCompetencyId) {
                                    select.dispatchEvent(new Event('change', { bubbles: true }));
                                }
                            }
                        });
                    }

                    throw new Error(data.error || <?= json_encode(__('error_creating_competency') ?? 'Erreur lors de la création') ?>);
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert(error.message || <?= json_encode(__('error_creating_competency') ?? 'Erreur lors de la création') ?>);
                });
            });
        }

        // Update competency status message
        function updateCompetencyStatus(status) {
            if (!competencyStatus) return;
            
            const messages = {
                loaded: '<i class="bi bi-check-circle text-success me-1"></i><?= __('competencies_loaded') ?? 'Compétences chargées' ?>',
                saving: '<i class="bi bi-arrow-repeat spin me-1"></i><?= __('saving') ?? 'Enregistrement...' ?>',
                saved: '<i class="bi bi-check-circle-fill text-success me-1"></i><?= __('competencies_saved') ?? 'Compétences enregistrées avec succès' ?>',
                changed: '<i class="bi bi-exclamation-circle text-warning me-1"></i><?= __('competencies_changed_not_saved') ?? 'Modifications non enregistrées' ?>'
            };
            
            competencyStatus.innerHTML = messages[status] || competencyStatus.innerHTML;
        }

        // Track changes to show unsaved status
        [competency1Select, competency2Select].forEach(select => {
            if (select) {
                select.addEventListener('change', function() {
                    if (competency1Select && competency2Select && competency1Select.value && competency2Select.value && competency1Select.value === competency2Select.value) {
                        alert(<?= json_encode(__('max_2_competencies_error') ?? 'Une compétence ne peut pas être sélectionnée deux fois') ?>);
                        this.value = '';
                    }
                    updateCompetencyStatus('changed');
                    saveSelectedCompetencies();
                });
            }
        });

        // Initial load
        loadSubjectCompetencies();

        function getAppreciation(note) {
            if (note >= 18) return appreciationLabels.excellent;
            if (note >= 16) return appreciationLabels.veryGood;
            if (note >= 14) return appreciationLabels.good;
            if (note >= 12) return appreciationLabels.fairlyGood;
            if (note >= 10) return appreciationLabels.passable;
            if (note >= 8) return appreciationLabels.insufficient;
            return appreciationLabels.veryInsufficient;
        }

        document.querySelectorAll('.js-note-input').forEach(function (noteInput) {
            const studentId = noteInput.dataset.studentId;
            const appreciationInput = document.querySelector('.js-appreciation-input[data-student-id="' + studentId + '"]');
            const appreciationAutoInput = document.querySelector('.js-appreciation-auto[name="appreciations_auto[' + studentId + ']"]');
            const row = document.getElementById('row-' + studentId);

            if (!appreciationInput || !appreciationAutoInput || !row) return;

            // Initial styling based on value
            function styleNote(val) {
                if (val === '') {
                    noteInput.classList.remove('note-high', 'note-low');
                    row.classList.remove('row-success', 'row-danger');
                    return;
                }
                const fVal = parseFloat(val);
                noteInput.classList.toggle('note-high', fVal >= 10);
                noteInput.classList.toggle('note-low', fVal < 10);
                row.classList.toggle('row-success', fVal >= 10);
                row.classList.toggle('row-danger', fVal < 10);
            }
            
            styleNote(noteInput.value);

            appreciationInput.dataset.autoFilled = appreciationInput.dataset.autoFilled === 'true';
            
            appreciationInput.addEventListener('input', function () {
                appreciationInput.dataset.autoFilled = 'false';
                appreciationAutoInput.value = '0';
            });

            noteInput.addEventListener('input', function () {
                const rawValue = noteInput.value.trim();
                styleNote(rawValue);
                
                if (rawValue === '') {
                    if (appreciationInput.dataset.autoFilled === 'true') appreciationInput.value = '';
                    return;
                }
                if (appreciationInput.dataset.autoFilled === 'true') {
                    appreciationInput.value = getAppreciation(parseFloat(rawValue));
                }
            });
            
            // Support navigation clavier fleches haut/bas
            noteInput.addEventListener('keydown', function(e) {
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    const allInputs = Array.from(document.querySelectorAll('.js-note-input'));
                    const currentIndex = allInputs.indexOf(noteInput);
                    const nextIndex = e.key === 'ArrowDown' ? currentIndex + 1 : currentIndex - 1;
                    if (allInputs[nextIndex]) allInputs[nextIndex].focus();
                }
            });
        });

        const autosaveMessages = {
            queued: autosaveLang ? 'Changes waiting to save…' : 'Modification en attente…',
            saving: autosaveLang ? 'Saving…' : 'Enregistrement…',
            saved: autosaveLang ? 'Saved automatically' : 'Enregistré automatiquement',
            empty: autosaveLang ? 'An empty grade is not saved automatically.' : 'Une note vide n’est pas enregistrée automatiquement.',
            invalid: autosaveLang ? 'The grade must be between 0 and 20.' : 'La note doit être comprise entre 0 et 20.',
            error: autosaveLang ? 'Automatic saving failed. Use the manual button.' : 'Échec de la sauvegarde automatique. Utilisez le bouton manuel.'
        };

        function setAutosaveStatus(state, message) {
            if (!autosaveStatus) return;
            autosaveStatus.hidden = false;
            autosaveStatus.dataset.state = state;
            autosaveStatus.textContent = message;
        }

        async function sendAutosaveBatch(batch) {
            const payload = new FormData();
            payload.append('class_id', gradeEntryForm.elements.namedItem('class_id').value);
            payload.append('subject_id', gradeEntryForm.elements.namedItem('subject_id').value);
            payload.append('periode', gradeEntryForm.elements.namedItem('periode').value);
            payload.append('grades', JSON.stringify(batch));

            const csrfToken = gradeEntryForm.elements.namedItem('csrf_token').value;
            const selectedCompetencies = Array.from(gradeEntryForm.querySelectorAll('[name="competency_ids[]"]'))
                .map(select => select.value)
                .filter(Boolean);
            selectedCompetencies.forEach(id => payload.append('competency_ids[]', id));

            const response = await fetch(gradeEntryForm.dataset.autosaveUrl, {
                method: 'POST',
                body: payload,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                }
            });
            const data = await response.json();
            if (!response.ok || !data || data.success !== true) {
                throw new Error((data && data.message) || autosaveMessages.error);
            }
            batch.forEach(grade => {
                const noteInput = gradeEntryForm.querySelector('.js-note-input[data-student-id="' + grade.student_id + '"]');
                if (!noteInput || !('hasSavedGrade' in noteInput.dataset)) return;
                noteInput.dataset.hasSavedGrade = grade.value === '' ? 'false' : 'true';
                const clearButton = gradeEntryForm.querySelector('.js-clear-grade[data-student-id="' + grade.student_id + '"]');
                if (clearButton) clearButton.disabled = grade.value === '';
            });
            return true;
        }

        async function flushPendingGradeSaves() {
            if (autosavePaused || !gradeEntryForm) return false;
            if (autosaveTimer) {
                clearTimeout(autosaveTimer);
                autosaveTimer = null;
            }

            if (autosaveRequest) {
                const request = autosaveRequest;
                const succeeded = await request;
                if (!succeeded) return false;
                if (pendingGradeSaves.size > 0) return flushPendingGradeSaves();
                return true;
            }

            if (pendingGradeSaves.size === 0) return true;

            const batch = Array.from(pendingGradeSaves.values());
            pendingGradeSaves.clear();
            setAutosaveStatus('saving', autosaveMessages.saving);

            const request = sendAutosaveBatch(batch).catch(error => {
                console.error('Grade autosave failed:', error);
                setAutosaveStatus('error', error.message || autosaveMessages.error);
                return false;
            });
            autosaveRequest = request;
            const succeeded = await request;
            if (autosaveRequest === request) autosaveRequest = null;

            if (!succeeded) {
                if (!autosavePaused) {
                    const latestPending = Array.from(pendingGradeSaves.entries());
                    const retryQueue = new Map();
                    batch.forEach(grade => {
                        const studentId = String(grade.student_id);
                        if (!pendingGradeSaves.has(studentId)) retryQueue.set(studentId, grade);
                    });
                    latestPending.forEach(([studentId, grade]) => retryQueue.set(studentId, grade));
                    pendingGradeSaves.clear();
                    retryQueue.forEach((grade, studentId) => pendingGradeSaves.set(studentId, grade));
                }
                return false;
            }

            setAutosaveStatus('saved', autosaveMessages.saved);
            if (succeeded && succeeded !== true) notifyGradeProgress(succeeded);
            if (pendingGradeSaves.size > 0 && !autosavePaused) return flushPendingGradeSaves();
            return true;
        }

        function schedulePendingGradeSaves() {
            if (autosaveTimer) clearTimeout(autosaveTimer);
            if (pendingGradeSaves.size === 0 || autosavePaused) return;
            autosaveTimer = setTimeout(function () {
                autosaveTimer = null;
                flushPendingGradeSaves();
            }, 1000);
        }

        gradeEntryForm.querySelectorAll('.js-note-input').forEach(noteInput => {
            const clearButton = gradeEntryForm.querySelector('.js-clear-grade[data-student-id="' + noteInput.dataset.studentId + '"]');
            if (clearButton) {
                clearButton.addEventListener('click', function () {
                    noteInput.value = '';
                    noteInput.dispatchEvent(new Event('input', { bubbles: true }));
                    noteInput.focus();
                });
            }

            noteInput.addEventListener('input', function () {
                const studentId = String(noteInput.dataset.studentId || '');
                const rawValue = noteInput.value.trim();

                if (rawValue === '') {
                    pendingGradeSaves.delete(studentId);
                    if (isEnglishSection && noteInput.dataset.hasSavedGrade === 'true') {
                        pendingGradeSaves.set(studentId, {
                            student_id: studentId,
                            value: '',
                            appreciation: '',
                            automatic: false
                        });
                        setAutosaveStatus('pending', autosaveMessages.queued);
                        schedulePendingGradeSaves();
                        return;
                    }
                    setAutosaveStatus(pendingGradeSaves.size > 0 ? 'pending' : 'empty', pendingGradeSaves.size > 0 ? autosaveMessages.queued : autosaveMessages.empty);
                    schedulePendingGradeSaves();
                    return;
                }

                const value = Number(rawValue.replace(',', '.'));
                if (!Number.isFinite(value) || value < 0 || value > 20) {
                    pendingGradeSaves.delete(studentId);
                    noteInput.classList.add('is-invalid', 'border-danger');
                    setAutosaveStatus('error', autosaveMessages.invalid);
                    schedulePendingGradeSaves();
                    return;
                }

                noteInput.classList.remove('is-invalid', 'border-danger');
                const appreciationInput = gradeEntryForm.querySelector('.js-appreciation-input[data-student-id="' + studentId + '"]');
                const automaticInput = gradeEntryForm.querySelector('.js-appreciation-auto[name="appreciations_auto[' + studentId + ']"]');
                if (!appreciationInput || !automaticInput) {
                    setAutosaveStatus('error', autosaveMessages.error);
                    return;
                }

                pendingGradeSaves.delete(studentId);
                pendingGradeSaves.set(studentId, {
                    student_id: studentId,
                    value: rawValue,
                    appreciation: appreciationInput.value,
                    automatic: automaticInput.value === '1'
                });
                setAutosaveStatus('pending', autosaveMessages.queued);
                schedulePendingGradeSaves();
            });
        });

        window.changeGradeEvaluation = function (newPeriode) {
            const entryModalQuery = <?= !empty($entryModal) ? "'&entry_modal=1'" : "''" ?>;
            const nextUrl = '/notes/saisie?class_id=' + encodeURIComponent(classId)
                + '&subject_id=' + encodeURIComponent(subjectId)
                + '&periode=' + encodeURIComponent(newPeriode)
                + entryModalQuery;

            flushPendingGradeSaves().then(succeeded => {
                if (succeeded) window.location.href = nextUrl;
            });
        };

        function submitManualGradeSave(form, showLoading) {
            autosavePaused = true;
            if (autosaveTimer) {
                clearTimeout(autosaveTimer);
                autosaveTimer = null;
            }
            pendingGradeSaves.clear();

            const activeRequest = autosaveRequest;
            if (showLoading && typeof AlertService !== 'undefined') {
                AlertService.loading(<?= json_encode(__('saving'), JSON_UNESCAPED_UNICODE) ?>);
            }
            Promise.resolve(activeRequest).finally(function () {
                pendingGradeSaves.clear();
                form.dataset.confirmed = 'true';
                form.submit();
            });
        }

        // Fonction de confirmation (Noir sur Blanc / Mobile Compact)
        window.confirmGradeSubmission = function() {
            const form = gradeEntryForm;
            if (!form) return;

            const noteInputs = form.querySelectorAll('.js-note-input');
            let hasInvalidGrade = false;

            Array.from(noteInputs).forEach(input => {
                const val = input.value.trim();
                if (val !== '') {
                    const fVal = parseFloat(val);
                    if (fVal > 20) {
                        hasInvalidGrade = true;
                        input.classList.add('is-invalid', 'border-danger');
                    } else {
                        input.classList.remove('is-invalid', 'border-danger');
                    }
                }
            });

            if (hasInvalidGrade) {
                if (typeof AlertService !== 'undefined') {
                    AlertService.toast('error', <?= json_encode(__('grade_max_value'), JSON_UNESCAPED_UNICODE) ?>);
                } else {
                    alert(<?= json_encode(__('grade_max_value'), JSON_UNESCAPED_UNICODE) ?>);
                }
                return;
            }

            const filledCount = Array.from(noteInputs).filter(input => input.value.trim() !== '').length;

            if (typeof AlertService === 'undefined') {
                if (confirm(<?= json_encode(__('confirm_save_grades'), JSON_UNESCAPED_UNICODE) ?>)) {
                    submitManualGradeSave(form, false);
                }
                return;
            }

            const htmlContent = `
                <div style="font-size: 0.85rem; color: #000000;">
                    <p class="mb-2 fw-medium"><?= json_encode(__('grade_save_confirm_text'), JSON_UNESCAPED_UNICODE) ?></p>
                    <div class="d-inline-block px-3 py-1 rounded-pill bg-warning-subtle text-warning-emphasis fw-bold small">
                        ${filledCount === 1 ? <?= json_encode(__('filled_notes_one'), JSON_UNESCAPED_UNICODE) ?>.replace(':count', filledCount) : <?= json_encode(__('filled_notes_many'), JSON_UNESCAPED_UNICODE) ?>.replace(':count', filledCount)}
                    </div>
                </div>
            `;

            AlertService.confirm({
                title: <?= json_encode(__('grade_save_confirm_title'), JSON_UNESCAPED_UNICODE) ?>,
                html: htmlContent,
                icon: 'question',
                confirmText: <?= json_encode(__('confirm'), JSON_UNESCAPED_UNICODE) ?>,
                cancelText: <?= json_encode(__('cancel'), JSON_UNESCAPED_UNICODE) ?>,
                width: '320px',
                background: '#ffffff', // Fond blanc solide
                customClass: {
                    popup: 'rounded-4 shadow-sm p-3 border border-light',
                    title: 'text-black fw-bolder fs-5', // Titre noir
                    confirmButton: 'btn btn-primary btn-sm w-100 mb-2 rounded-pill',
                    cancelButton: 'btn btn-light btn-sm w-100 rounded-pill',
                    actions: 'd-flex flex-column w-100 gap-1'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    submitManualGradeSave(form, true);
                }
            });
        };

        // Empêcher aussi la soumission par "Entrée" sans confirmation
        const form = gradeEntryForm;
        if (form) {
            form.addEventListener('submit', function(e) {
                if (form.dataset.confirmed !== 'true') {
                    e.preventDefault();
                    window.confirmGradeSubmission();
                }
            });
        }
    });
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../templates/layout.php';
?>
