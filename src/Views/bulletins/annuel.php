<?php
/**
 * 1. INITIALISATION DES DONNÉES
 * Variables transmises par le BulletinController pour le bilan annuel.
 */
$embeddedBatch = $embeddedBatch ?? false;
$isLastBulletin = $isLastBulletin ?? !$embeddedBatch;
$institution = $institution ?? [];
$activeYear = $activeYear ?? [];
$student = $student ?? [];
$rows = $rows ?? [];                           // Notes annuelles par matière
$groupedRows = $groupedRows ?? [];             // Matières regroupées par groupes
$classStats = $classStats ?? [];               // Statistiques annuelles de la classe
$discipline = $discipline ?? [];               // Bilan disciplinaire annuel
$rank = $rank ?? null;                         // Rang annuel
$effectif = $effectif ?? 0;
$average = $average ?? null;
$mention = $mention ?? '';
$total_coefficients = $total_coefficients ?? 0;
$total_coef_valide = $total_coef_valide ?? 0;
$termAverages = $termAverages ?? [];
$termRanks = $termRanks ?? [];
$globalAppreciation = $globalAppreciation ?? '-';

/**
 * 2. LOGIQUE DE TAILLE DE POLICE DYNAMIQUE
 */
$subjectCount = count($rows);
$baseFontSize = 14;
$pageMargin = '0.5cm';
$lineHeight = 1.3;
$logoSize = '95px';

if ($subjectCount >= 10 && $subjectCount <= 12) {
    $baseFontSize = 12;
    $pageMargin = '0.3cm';
    $lineHeight = 1.2;
} elseif ($subjectCount >= 13 && $subjectCount <= 15) {
    $baseFontSize = 11;
    $pageMargin = '0.25cm';
    $lineHeight = 1.15;
} elseif ($subjectCount > 15) {
    $baseFontSize = 10;
    $pageMargin = '0.2cm';
    $lineHeight = 1.1;
    $logoSize = '80px';
}

$lang = $lang ?? \App\Core\Session::get('app_lang', 'fr');
$i = $institution;
$contactLabels = [
    'bp' => __('bp'),
    'tel' => __('tel'),
    'fax' => __('fax'),
    'email' => __('email'),
    'web' => __('web')
];
$contact = trim($contactLabels['tel'] . ': ' . ($i['school_phone'] ?? '') . ' | ' . ($i['school_city'] ?? ''));
$studentLastName = function_exists('mb_strtoupper') ? mb_strtoupper((string) ($student['nom'] ?? ''), 'UTF-8') : strtoupper((string) ($student['nom'] ?? ''));
$schoolDisplayName = function_exists('mb_strtoupper') ? mb_strtoupper((string) ($i['school_name'] ?? $i['school_code'] ?? ''), 'UTF-8') : strtoupper((string) ($i['school_name'] ?? $i['school_code'] ?? ''));
$schoolCodeWatermark = function_exists('mb_strtoupper') ? mb_strtoupper(trim((string) ($i['school_code'] ?? '')), 'UTF-8') : strtoupper(trim((string) ($i['school_code'] ?? '')));
$birthDate = $student['date_naissance'] ?? null;
$birthPlace = trim((string) ($student['lieu_naissance'] ?? ''));
$birthPlace = $birthPlace !== '' ? $birthPlace : '-';
$isRedoublant = !empty($student['is_redoublant']);

/**
 * 2. FONCTIONS D'AFFICHAGE (HELPERS)
 * Identiques aux autres bulletins pour garantir une cohérence visuelle.
 */
if (!function_exists('formatNote')) {
    function formatNote($val)
    {
        if ($val === null || $val === '-') {
            return '-';
        }
        $n = (float) $val;
        $fmt = number_format($n, 2, ',', ' ');
        if ($n >= 10) {
            return '<span class="vert">' . $fmt . '</span>';
        }
        return '<span class="rouge">' . $fmt . '</span>';
    }
}

if (!function_exists('formatSimple')) {
    function formatSimple($val)
    {
        if ($val === null || $val === '-') {
            return '-';
        }
        return number_format((float) $val, 2, ',', ' ');
    }
}

if (!function_exists('formatBulletinDate')) {
    function formatBulletinDate($val)
    {
        if ($val === null || $val === '') {
            return '-';
        }
        $timestamp = strtotime((string) $val);
        if ($timestamp === false) {
            return '-';
        }
        return date('d/m/Y', $timestamp);
    }
}

/**
 * 3. LOGIQUE DES STYLES
 * Le bulletin annuel utilise le fichier partiel bulletin_header.php pour les styles et l'entête.
 */
if (isset($styleOnly)) {
    $styleOnly = true;
    include __DIR__ . '/bulletin_header.php';
    return;
}
?>
<?php if (!$embeddedBatch && empty($isPdf)): ?>
    <!DOCTYPE html>
    <html lang="<?= htmlspecialchars((string) ($lang ?? 'fr'), ENT_QUOTES, 'UTF-8') ?>">

    <head>
        <meta charset="UTF-8">
        <title><?= htmlspecialchars((string) ($pdf_filename ?? 'bulletin-annuel')) ?></title>
        <style>
            <?php $styleOnly = true;
            include __DIR__ . '/bulletin_header.php'; ?>
        </style>
    </head>

    <body class="<?= (($_GET['show_competences'] ?? '1') === '0') ? 'competences-hidden' : '' ?>">
        <?php if (empty($isPdf)) include __DIR__ . '/bulletin_loading.php'; ?>
        <!-- BARRE D'OUTILS (Non visible à l'impression) -->
        <div class="pv-toolbar">
            <div class="pv-toolbar-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"
                    style="vertical-align:-3px; margin-right:5px;">
                    <path
                        d="M14 14V4.5L9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2zM9.5 3A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5v2z" />
                    <path
                        d="M4.603 14.087a.81.81 0 0 1-.438-.42c-.195-.388-.13-.776.08-1.102.198-.307.526-.568.897-.787a7.68 7.68 0 0 1 1.482-.645 19.697 19.697 0 0 0 1.062-2.227 7.269 7.269 0 0 1-.43-1.295c-.086-.4-.119-.796-.046-1.136.075-.354.274-.672.65-.823.192-.077.4-.12.602-.077a.7.7 0 0 1 .471.215c.15.18-.162 1.305-.162 1.305v.006c-.316.427-.58.111-.58.111s.54.407.728.846c.155.362.29.74.405 1.134.208.718 36 1.4.453 1.954.555.15 1.144.33 1.705.513.29.096.55.195.74.296.262.138.45.321.492.51.042.19.014.39-.115.546-.129.155-.327.24-.546.269-.219.03-.466-.02-.713-.102a4.954 4.954 0 0 1-1.396-.757c-.88-.705-1.58-1.748-1.9-2.235-.351.054-.7.108-1.049.157-.428.06-1.08.125-1.764.125-.453.03-.9.08-1.332.146-.356.055-.705.12-1.05.19-.24.049-.49.123-.715.22z" />
                </svg>
                <?= __('bulletin_print_export_mode') ?>
            </div>
            <div class="pv-toolbar-hint">
                <?= __('pv_print_hint') ?>
            </div>
            <div>
                <a href="/bulletins?class_id=<?= (int) $student['class_id'] ?>" class="pv-btn pv-btn-back">
                    &larr; <?= __('back') ?>
                </a>
                <button class="pv-btn pv-btn-print" onclick="window.print()">
                    <?= __('pv_print_btn') ?>
                </button>
                <?php include __DIR__ . '/bulletin_competence_toggle.php'; ?>
                <?php include __DIR__ . '/bulletin_palette.php'; ?>
                <a href="<?= $_SERVER['REQUEST_URI'] . (strpos($_SERVER['REQUEST_URI'], '?') !== false ? '&' : '?') ?>format=pdf"
                    class="pv-btn pv-btn-download">
                    <i class="bi bi-file-pdf"></i> <?= __('pv_download_btn') ?>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if (!$embeddedBatch && !empty($isPdf)): ?>
        <style>
            <?php $styleOnly = true; include __DIR__ . '/bulletin_header.php'; unset($styleOnly); ?>
        </style>
    <?php endif; ?>

    <div class="print-page-frame" aria-hidden="true"></div>
    <div class="bulletin-wrapper<?= $isLastBulletin ? ' bulletin-wrapper-last' : '' ?>">
        <div class="bulletin-sheet">
        <?php
        // Inclure le partiel d'entête HTML
        $bulletinType = __('annual_short');
        include __DIR__ . '/bulletin_header_html.php';
        ?>

        <?php $bulletinPeriod = 'annuel'; include __DIR__ . '/bulletin_grades_table.php'; ?>

        <!-- C. TABLEAU DES NOTES ANNUELLES (Synthèse des 3 trimestres) -->
        <div class="grades-table-wrap legacy-grades-table">
            <?php if (($lang ?? 'fr') !== 'en'): ?>
                <div class="grades-watermark"><?= htmlspecialchars($schoolCodeWatermark) ?></div>
            <?php endif; ?>
            <?php
            $groupedRowsCount = count($groupedRows);
            $groupsPerTable = max(1, (int) ceil($groupedRowsCount / 3));
            $groupedRowsChunks = array_chunk($groupedRows, $groupsPerTable);
            while (count($groupedRowsChunks) < 3) {
                $groupedRowsChunks[] = [];
            }
            ?>
            <?php foreach ($groupedRowsChunks as $chunkIndex => $groupsChunk): ?>
                <?php if ($chunkIndex === 0): ?>
                    <table class="grades-table-header">
                        <colgroup>
                            <col style="width:37.5%;">
                            <col style="width:10%;">
                            <col style="width:10%;">
                            <col style="width:10%;">
                            <col style="width:7%;">
                            <col style="width:5%;">
                            <col style="width:7.5%;">
                            <col style="width:5%;">
                            <col style="width:8%;">
                        </colgroup>
                        <tr>
                            <th><?= __('subjects') ?></th>
                            <th><?= __('trimester_short') ?> 1</th>
                            <th><?= __('trimester_short') ?> 2</th>
                            <th><?= __('trimester_short') ?> 3</th>
                            <th><?= __('annual_avg_short') ?></th>
                            <th><?= __('coef') ?></th>
                            <th><?= __('total') ?></th>
                            <th><?= __('rank') ?></th>
                            <th><?= __('appreciation') ?></th>
                        </tr>
                    </table>
                <?php endif; ?>
                <table class="grades-table">
                    <colgroup>
                        <col style="width:37.5%;">
                        <col style="width:10%;">
                        <col style="width:10%;">
                        <col style="width:10%;">
                        <col style="width:7%;">
                        <col style="width:5%;">
                        <col style="width:7.5%;">
                        <col style="width:5%;">
                        <col style="width:8%;">
                    </colgroup>
                    <tbody>
                        <?php foreach ($groupsChunk as $group): ?>
                            <?php foreach ($group['rows'] as $row): ?>
                                <tr>
                                    <td class="left">
                                        <div class="subject-line">
                                            <span class="subject-name"><?= htmlspecialchars($row['subject']) ?></span>
                                            <?php if ($showTeacherNamesOnBulletins): ?>
                                                <span class="teacher-info"><?= htmlspecialchars(__('teacher'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars($row['teacher'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?= isset($row['term_values'][0]) ? formatNote($row['term_values'][0]) : '-' ?></td>
                                    <td><?= isset($row['term_values'][1]) ? formatNote($row['term_values'][1]) : '-' ?></td>
                                    <td><?= isset($row['term_values'][2]) ? formatNote($row['term_values'][2]) : '-' ?></td>
                                    <td><?= formatNote($row['annual_note']) ?></td>
                                    <td><?= (int) $row['coefficient'] ?></td>
                                    <td><?= formatSimple($row['annual_note'] * $row['coefficient']) ?></td>
                                    <td><?= $row['rank_subject'] ?? '-' ?></td>
                                    <td><?= htmlspecialchars($row['appreciation']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php foreach ($groupsChunk as $group): ?>
                    <?php
                    /**
                     * CALCULS DES SOUS-TOTAUX ANNUELS PAR GROUPE
                     */
                    $groupTrimTotals = [0.0, 0.0, 0.0];
                    $groupTrimHasTotals = [false, false, false];
                    $groupAnnualTotal = 0.0;
                    $groupHasAnnualTotal = false;
                    foreach ($group['rows'] as $groupRow) {
                        foreach ([0, 1, 2] as $termIndex) {
                            if (($groupRow['term_values'][$termIndex] ?? null) !== null && $groupRow['term_values'][$termIndex] !== '') {
                                $groupTrimTotals[$termIndex] += (float) $groupRow['term_values'][$termIndex];
                                $groupTrimHasTotals[$termIndex] = true;
                            }
                        }
                        if (($groupRow['annual_note'] ?? null) !== null && $groupRow['annual_note'] !== '') {
                            $groupAnnualTotal += (float) $groupRow['annual_note'];
                            $groupHasAnnualTotal = true;
                        }
                    }

                    $groupPoints = (float) ($group['total_points'] ?? 0);
                    $groupCoeffs = (int) ($group['total_coefficients'] ?? 0);
                    
                    // Calcul de la moyenne du groupe (Moy = Points / Coefs)
                    $groupAverage = $group['average'] ?? ($groupCoeffs > 0 ? round($groupPoints / $groupCoeffs, 2) : 0);
                    
                    ?>
                    <table class="group-subtotal-line" style="width: 100%; border-collapse: collapse; border: none; margin: 4px 0 3px; background-color: transparent; color: #333; font-weight: normal; font-size: <?= $baseFontSize + 1 ?>px;">
                        <colgroup>
                            <col style="width:50%;">
                            <col style="width:25%;">
                            <col style="width:5%;">
                            <col style="width:20%;">
                        </colgroup>
                        <tr class="subject-group">
                            <td style="text-align: left; padding: 3px 6px; border: none;"><?= chr(65 + $chunkIndex) ?> - <?= htmlspecialchars($group['label']) ?></td>
                            <td style="text-align: center; padding: 3px 6px; border: none;"><strong><?= formatSimple($groupPoints) ?> <?= __('points') ?> / <?= (float) ($group['total_coeffs_all'] ?? 0) ?> <?= __('coef') ?></strong></td>
                            <td style="text-align: center; padding: 3px 6px; border: none;">&nbsp;</td>
                            <td style="text-align: right; padding: 3px 6px; border: none;"><strong class="<?= $groupAverage >= 10 ? 'vert' : 'rouge' ?>"><?= __('average') ?>: <?= formatSimple($groupAverage) ?></strong></td>
                        </tr>
                    </table>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </div>

        <?php include __DIR__ . '/bulletin_statistics.php'; ?>

    </div>
    </div>

    <?php if (!$embeddedBatch): ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const downloadBtns = document.querySelectorAll('.pv-btn-download');
            downloadBtns.forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    showPdfGuidance();
                });
            });
        });

        function showPdfGuidance() {
            let modal = document.getElementById('pdf-guidance-modal');
            if (!modal) {
                modal = document.createElement('div');
                modal.id = 'pdf-guidance-modal';
                modal.innerHTML = `
                    <div class="pdf-modal-backdrop" onclick="closePdfGuidance()"></div>
                    <div class="pdf-modal-card">
                        <div class="pdf-modal-header">
                            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="#ffd700" viewBox="0 0 16 16" style="vertical-align: middle;">
                                <path d="M14 14V4.5L9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2zM9.5 3A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5v2z"/>
                                <path d="M4.603 14.087a.81.81 0 0 1-.438-.42c-.195-.388-.13-.776.08-1.102.198-.307.526-.568.897-.787a7.68 7.68 0 0 1 1.482-.645 19.697 19.697 0 0 0 1.062-2.227 7.269 7.269 0 0 1-.43-1.295c-.086-.4-.119-.796-.046-1.136.075-.354.274-.672.65-.823.192-.077.4-.12.602-.077a.7.7 0 0 1 .471.215c.15.18-.162 1.305-.162 1.305v.006c-.316.427-.58.111-.58.111s.54.407.728.846c.155.362.29.74.405 1.134.208.718.36 1.4.453 1.954.555.15 1.144.33 1.705.513.29.096.55.195.74.296.262.138.45.321.492.51.042.19.014.39-.115.546-.129.155-.327.24-.546.269-.219.03-.466-.02-.713-.102a4.954 4.954 0 0 1-1.396-.757c-.88-.705-1.58-1.748-1.9-2.235-.351.054-.7.108-1.049.157-.428.06-1.08.125-1.764.125-.453.03-.9.08-1.332.146-.356.055-.705.12-1.05.19-.24.049-.49.123-.715.22z"/>
                            </svg>
                            <h2><?= htmlspecialchars(__('bulletin_pdf_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                        </div>
                        <div class="pdf-modal-body">
                            <p><?= htmlspecialchars(__('bulletin_pdf_intro'), ENT_QUOTES, 'UTF-8') ?></p>
                            <div class="pdf-step">
                                <span class="pdf-step-num">1</span>
                                <span class="pdf-step-text"><?= htmlspecialchars(__('bulletin_pdf_step1'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="pdf-step">
                                <span class="pdf-step-num">2</span>
                                <span class="pdf-step-text"><?= htmlspecialchars(__('bulletin_pdf_destination'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="pdf-step">
                                <span class="pdf-step-num">3</span>
                                <span class="pdf-step-text"><?= htmlspecialchars(__('bulletin_pdf_step3'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>
                        <div class="pdf-modal-footer">
                            <button class="pdf-modal-btn cancel" onclick="closePdfGuidance()"><?= htmlspecialchars(__('bulletin_pdf_cancel'), ENT_QUOTES, 'UTF-8') ?></button>
                            <button class="pdf-modal-btn confirm" onclick="launchPdfPrint()"><?= htmlspecialchars(__('bulletin_pdf_launch'), ENT_QUOTES, 'UTF-8') ?></button>
                        </div>
                    </div>
                `;
                document.body.appendChild(modal);
            }
            modal.style.display = 'block';
        }

        function closePdfGuidance() {
            const modal = document.getElementById('pdf-guidance-modal');
            if (modal) {
                modal.style.display = 'none';
            }
        }

        function launchPdfPrint() {
            closePdfGuidance();
            setTimeout(() => {
                window.print();
            }, 300);
        }
        </script>
    </body>

    </html>
<?php endif; ?>