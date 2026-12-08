<?php
/**
 * BULLETIN HEADER PARTIAL
 * Contient les parties communes à tous les types de bulletins (annuel, trimestre, sequence)
 * Utilisé pour faciliter la maintenance et éviter la duplication de code.
 * 
 * Variables requises :
 * - $institution : Informations sur l'école
 * - $activeYear : Année académique en cours
 * - $student : Données personnelles de l'élève
 * - $embeddedBatch : Si vrai, indique qu'on génère plusieurs bulletins à la suite
 * - $isPdf : Si vrai, indique qu'on est en mode PDF
 * - $baseFontSize : Taille de police de base
 * - $pageMargin : Marge de page
 * - $lineHeight : Hauteur de ligne
 * - $logoSize : Taille du logo
 * - $lang : Langue (fr/en)
 * - $contact : Informations de contact
 * - $studentLastName : Nom de l'étudiant en majuscules
 * - $schoolDisplayName : Nom de l'école en majuscules
 * - $schoolCodeWatermark : Code de l'école pour le filigrane
 * - $birthDate : Date de naissance
 * - $birthPlace : Lieu de naissance
 * - $isRedoublant : Si l'élève redouble
 * - $effectif : Effectif de la classe
 * - $showTeacherNamesOnBulletins : Si on affiche les noms des enseignants
 * - $displayMatricule : Matricule à afficher
 * - $bulletinType : Type de bulletin (annual, trimester, sequence)
 * - $pdf_filename : Nom du fichier PDF
 */

// Vérifier si on est en mode styleOnly pour le CSS
$pageContentHeight = $pageContentHeight ?? match ($pageMargin ?? '0.5cm') {
    '0.3cm' => '291mm',
    '0.25cm' => '292mm',
    '0.2cm' => '293mm',
    default => '287mm',
};

if (isset($styleOnly)) {
    ?>
    * { box-sizing: border-box; }
    @page { size: A4 portrait; margin: 2mm 3mm 3mm 3mm; }
    @page :first { margin-top: 2mm; }
    body { font-family: 'Arial', sans-serif; font-size: <?= max(10, $baseFontSize - 2) ?>px; margin: 0; padding: 0; color: #000;
    background: #fff; line-height: <?= $lineHeight ?>; }
    .print-page-frame { display: none; }
    .bulletin-sheet { width: 100%; max-width: 200mm; min-height: 0; margin: 0 auto; display: flex; flex: 1 1 auto; flex-direction: column; page-break-after: auto; page-break-inside: avoid; padding: 0; border: none; }
    .bulletin-sheet:last-child { page-break-after: auto; }
    .bulletin-wrapper { width: 100%; max-width: 210mm; height: auto; min-height: auto; display: flex; flex-direction: column; page-break-after: always; page-break-inside: avoid; margin: 0 auto 3px; padding: 0; border: none; }
    table { width: 99.5%; margin: 0 auto 1px; border-collapse: collapse; table-layout: fixed; border: 1px solid #14347a; }
    th, td { border: 1px solid #14347a; padding: 2px 4px; text-align: center; color: black; }
    th { background-color: #14347a; color: white; text-transform: uppercase; font-weight: bold; border: 2px solid #14347a; }
    .grades-header-row th { border: 2px solid #14347a; background-color: #14347a; color: white; }
    tbody tr:first-child td { border-top: 2px solid #14347a; }
    .subject-group { background: #d9e8fb; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .left { text-align: left; }
    .bold { font-weight: bold; }
    .uppercase { text-transform: uppercase; }
    .vert { color: #198754; font-weight: bold; }
    .rouge { color: #ff0000; }
    .title-box { display: block; width: 100%; text-align: center; font-family: 'Arial Black', Arial, sans-serif; font-size: 19px; margin: 8px auto 5px; text-transform: uppercase;
    padding: 2px 3px; border: 2px solid #000; }
    .header-wrapper { width: 100%; display: grid; grid-template-columns: 40% 20% 40%; align-items: center; column-gap: 6px; margin-bottom: 2px; page-break-inside: avoid; }
    .header-left, .header-center, .header-right { min-width: 0; }
    .header-left, .header-right { font-size: 12px; }
    .header-left { text-align: center; }
    .header-center { display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; }
    .header-right { text-align: center; }
    .header-branding { grid-column: 1 / -1; text-align: center; margin-top: 5px; margin-bottom: 5px; }
    .header-side-content {
        display: inline-flex;
        flex-direction: column;
        align-items: stretch;
        width: 100%;
        max-width: 100%;
        padding: 0 8px;
        margin: 0 auto;
        overflow-wrap: anywhere;
        word-break: normal;
        font-family: 'Arial Black', Arial, sans-serif;
        letter-spacing: 0;
        gap: 2px;
    }
    .header-line-group { display: block; width: 100%; max-width: 100%; margin: 0; }
    .header-line-group + .header-line-group { margin-top: 1px; }
    .header-line-group .header-line { display: block; width: 100%; margin: 0; }
    .header-contact-row { display: flex; align-items: baseline; justify-content: center; gap: 8px; white-space: nowrap; flex-wrap: wrap; margin-top: 2px; }
    .school-name-display, .academic-year-display { margin: 0; line-height: 1.1; }
    .school-name-display { font-family: 'Arial Black', Arial, sans-serif; font-weight: 900; font-size: 16px; color: #0057b8; text-transform: uppercase; text-align: center; overflow-wrap: anywhere; }
    .academic-year-display { margin-top: 1px; margin-bottom: 6px; font-family: Arial, sans-serif; font-weight: 700; font-size: 14px; text-transform: uppercase; text-align: center; }
    .header-line { font-family: 'Arial Black', Arial, sans-serif; font-size: 9px; font-weight: 900; margin: 0; line-height: 1.1; text-transform: uppercase; }
    .header-contact { font-family: 'Arial Black', Arial, sans-serif; font-size: 9px; margin: 0; line-height: 1.1; text-transform: uppercase; }
    .header-side-content .republic-line { font-size: 13px; color: #0057b8; }
    .header-side-content .motto-line { font-size: 10px; font-style: italic; }
    .header-side-content .ministry-line { font-size: 9px; color: #000; }
    .header-side-content .delegation-line { font-size: 9px; }
    .header-side-content .slogan-line { font-size: 9px; }
    .header-contact-label { color: #0057b8; font-size: 9px; }
    .header-contact-value { color: #000; font-weight: 700; font-size: 9px; }
    .logo-box { width: <?= max(55, (int) preg_replace('/\D+/', '', $logoSize) - 20) ?>px; height: <?= max(55, (int) preg_replace('/\D+/', '', $logoSize) - 20) ?>px; margin: 0 auto; display: flex; align-items: center;
    justify-content: center;
    overflow: hidden; }
    .logo-box img { width: 100%; height: 100%; object-fit: contain; display: block; }
    .logo-placeholder { width: <?= $logoSize ?>; height: <?= $logoSize ?>; display: flex; align-items: center;
    justify-content: center; font-size:
    8px; font-weight: bold; letter-spacing: 1px; color: #8b97a3; line-height: 1.2; background: #f4f6f8; border-radius: 50%;
    }
    .school-name { font-weight: bold; font-size: 13px; margin-top: 1px; line-height: 1.1; }
    .grades-table-wrap { position: relative; margin-bottom: 1px; }
    .grades-watermark {
    position: absolute;
    top: 0; left: 0; right: 0; bottom: 0;
    text-align: center;
    padding-top: 120px;
    font-size: 60px;
    font-weight: 900;
    color: #f2f2f2;
    letter-spacing: 5px;
    text-transform: uppercase;
    pointer-events: none;
    user-select: none;
    z-index: -1;
    transform: rotate(-30deg);
    opacity: 0.4;
    }
    .grades-table { position: relative; z-index: 1; table-layout: fixed; width: 100%; border-collapse: collapse; page-break-inside: avoid; }
    .grades-table-header { table-layout: fixed; width: 100%; border-collapse: collapse; }
    .grades-table td:not(.left) { font-size: 0.85em; }
    .subject-line { display: flex; justify-content: space-between; align-items: center; width: 100%; }
    .subject-name { font-weight: bold; font-size: <?= $baseFontSize + 1 ?>px; color: black; }
    .teacher-info { font-size: <?= $baseFontSize - 4 ?>px; font-style: italic; color: #666; font-weight: normal; }
    .student-info-table {
    table-layout: auto;
    border: none;
    margin: 0;
    background: transparent;
    width: 100%;
    border-collapse: collapse;
    border-spacing: 0;
    }
    .student-info-table tr { margin: 0; padding: 0; line-height: 1; }
    .student-info-table td { border: 1px solid #14347a !important; text-align: left; padding: 0 4px; font-size: <?= $baseFontSize + 2 ?>px; line-height: 1; margin: 0; }
    .student-info-table tr + tr td { border-top: 1px solid #14347a !important; }
    .department-banner {
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    font-weight: bold;
    color: #14347A;
    margin: 10px 0;
    padding: 3px 0;
    text-transform: uppercase;
    font-size: 14px;
    letter-spacing: .2px;
    }
    .department-banner::before,
    .department-banner::after {
    content: "";
    flex: 1;
    height: 3px;
    background: linear-gradient(to right, transparent 0%, #9aadd1 16%, #14347A 42%, #14347A 58%, #9aadd1 84%, transparent 100%);
    box-shadow: 0 1px 0 rgba(20, 52, 122, .16);
    margin: 0 14px;
    }
    .department-label {
    font-size: 10px;
    font-weight: 700;
    color: #52658d;
    }
    .department-label::after {
    content: "";
    display: inline-block;
    width: 3px;
    height: 3px;
    margin: 0 5px 2px 4px;
    border-radius: 50%;
    background: #d4a72c;
    }
    .department-name {
    font-size: 12px;
    font-weight: 800;
    color: #14347A;
    }
    }
    .student-photo-cell {
    width: 70px;
    min-width: 70px;
    height: 100%;
    vertical-align: middle;
    padding: 0;
    margin: 0;
    border-right: 1px solid #14347a !important;
    }
    .student-photo-container {
    width: 100%;
    height: auto;
    min-height: 85px;
    background: #fff;
    border: 2px solid #14347a;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    max-width: 100%;
    max-height: 100%;
    padding: 0;
    margin: 0;
    }
    .student-photo-container img {
    width: 100%;
    height: auto;
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
    object-position: center;
    display: block;
    overflow: hidden;
    margin: 0;
    }
    .student-photo-placeholder {
    width: 100%;
    height: auto;
    min-height: 59px;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    font-size: 18px;
    color: #000;
    line-height: 1;
    margin: 0;
    padding: 0;
    }
    .student-identity-row {
    padding: 0 4px;
    border: 1px solid #14347a !important;
    line-height: 1;
    margin: 0;
    }
    .student-info-table td,
    .student-info-table tr + tr td,
    .student-info-table .student-photo-cell {
    border: none !important;
    }
    .student-info-table tr {
    margin: 0;
    padding: 0;
    }
    .student-info-table tr + tr td {
    margin-top: 0;
    padding-top: 0;
    }
    .student-identity-half { width: 50%; }
    .student-info-table td > * { margin: 0; padding: 0; }
    .student-identity-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1px 4px;
        align-items: stretch;
        border: 1px solid #14347a;
        padding: 2px;
    }
    .student-identity-label {
    font-weight: 700;
    margin-right: 2px;
    margin-bottom: 0;
    font-size: <?= $baseFontSize - 7 ?>px;
    line-height: 1;
    display: inline-block;
    vertical-align: middle;
    color: #000;
    }
    .student-identity-value {
    font-weight: 700;
    color: #0057b8;
    margin-bottom: 0;
    font-size: <?= $baseFontSize - 7 ?>px;
    line-height: 1;
    display: inline-block;
    vertical-align: middle;
    border-bottom: 1px solid #14347a;
    padding-bottom: 0;
    }
    .student-identity-item {
    display: inline-block;
    margin-right: 4px;
    min-height: 12px;
    padding: 0 2px;
    }
    .student-identity-item:last-child {
    margin-right: 0;
    }
    .student-name-value {
    font-weight: 900;
    font-size: <?= $baseFontSize - 5 ?>px;
    line-height: 1;
    margin-bottom: 0;
    text-transform: uppercase;
    color: #0057b8;
    display: inline-block;
    vertical-align: middle;
    border-bottom: 1px solid #14347a;
    padding-bottom: 0;
    }
    .check-group { font-family: 'Courier New', monospace; white-space: nowrap; }
    .nowrap { white-space: nowrap; }
    .grades-table th { font-size: <?= $baseFontSize - 1 ?>px; word-wrap: break-word; overflow-wrap: break-word; }
    .grades-table thead th {
    background: #14347a;
    color: white;
    font-weight: 700;
    letter-spacing: 0.2px;
    text-transform: uppercase;
    padding: 2px 4px;
    border-color: #14347a;
    }
    .group-header { background-color: #e9e9e9; text-align: left; padding-left: 8px; }
    .group-subtotal-line {
    width: 100%;
    margin: 6px 0 4px;
    background: transparent;
    color: #333;
    font-weight: normal;
    font-size: <?= $baseFontSize + 1 ?>px;
    text-transform: uppercase;
    white-space: nowrap;
    page-break-inside: avoid;
    break-inside: avoid;
    }
    .teacher-name { font-size: 0.75em; text-transform: uppercase; display: block; margin-top: 1px; }
    .container-table { border: none; margin-bottom: 8px; width: 100%; border-collapse: collapse; }
    .container-table td { border: none; padding: 0; vertical-align: top; }
    .container-table > tr > td:not(:last-child), .container-table > tbody > tr > td:not(:last-child) { padding-right: 10px;
    }
    .compact-layout { margin-bottom: 1px; }
    .compact-layout > tbody > tr > td { padding-right: 0; }
    .compact-layout > tbody > tr > td:last-child { padding-right: 0; }
    .side-table { width: 100%; border: 1px solid #14347a; }
    .side-table th { font-size: <?= $baseFontSize - 2 ?>px; border: 1px solid #14347a; padding: 1px 2px; }
    .side-table td { border: 1px solid #14347a; padding: 1px 2px; font-size: <?= $baseFontSize - 2 ?>px; }
    .compact-side { width: 100%; margin-bottom: 0; }
    .compact-side th, .compact-side td { padding: 1px 2px; line-height: 0.95; }
    .rounded-legend { border: 1px solid #14347a; border-radius: 4px; border-collapse: separate; }
    .signature-table td { border: none; height: 30px; vertical-align: top; padding-top: 1px; }
    .bulletin-footer {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        font-size: 9px;
        font-weight: 700;
        line-height: 1.2;
        color: #dfeeff;
        margin-top: 0;
        padding: 3px 0;
        text-align: center;
        border-top: none;
        background: #14347a !important;
        flex-shrink: 0;
        position: relative;
        z-index: 1;
        box-sizing: border-box;
        page-break-inside: avoid;
    }
    .bulletin-footer .bulletin-name {
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        white-space: nowrap;
        color: #dfeeff;
        position: relative;
        z-index: 1;
    }
    .bulletin-footer .bulletin-copyright {
        flex: 1;
        text-align: center;
        font-weight: 700;
        color: #dfeeff;
        position: relative;
        z-index: 1;
        background: transparent;
    }
    .no-border { border: none !important; }
    .absences-title { text-align: center; vertical-align: middle; width: 15px; font-weight: bold; font-size: 6.5px;
    line-height: 0.8; }
    .avg-box { border: 2px solid #000; padding: 2px; text-align: center; font-size: 9px; }
    .compact-note-box { border: 1px solid #000; border-radius: 4px; padding: 2px 3px; min-height: 75px; }
    .compact-note-title { text-align: center; margin-bottom: 1px; font-size: 7px; font-weight: bold; }
    .legend-text { font-size: 6.5px; line-height: 0.95; text-align: left; }
    .summary-total td { background-color: #f7f7f7; font-weight: bold; }
    .compact-value { font-weight: bold; font-size: 9px; }
    .report-card-grid { position: relative; display: flex; flex-direction: column; flex: 1 1 auto; min-height: 0; margin: 1px 0 1px; page-break-inside: avoid; overflow: hidden; }
    .report-card-watermark { position: absolute; inset: 12% 20%; width: 60%; height: 76%; object-fit: contain; opacity: .28; pointer-events: none; user-select: none; z-index: 0; }
    .report-card-grid > *:not(.report-card-watermark) { position: relative; z-index: 1; }
    .report-card-header-table { display: table; width: 100%; margin: 0; border-collapse: collapse; table-layout: fixed; border: 2px solid #14347a; }
    .report-card-header-table th { border: 1px solid #fff; padding: 2px 2px; text-align: center; vertical-align: middle; font-size: 8.5px; line-height: 1.05; }
    .report-card-header-table thead th { border-bottom: 1px solid #fff; }
    .report-card-main-table { width: 100%; border-collapse: collapse; table-layout: fixed; border: 2px solid #14347a; }
    .report-card-main-table th, .report-card-main-table td { border: 1px solid #14347a !important; padding: 2px 2px; text-align: center; vertical-align: middle; }
    .report-card-top-grid { width: 100%; border-collapse: collapse; table-layout: fixed; border: 2px solid #14347a; margin-bottom: 0; background: #eff3ef; }
    .report-card-top-grid th, .report-card-top-grid td { border: 1px solid #14347a; vertical-align: middle; text-align: center; padding: 4px 3px; font-size: 10px; font-weight: 700; text-transform: uppercase; }
    .report-card-top-grid .label-cell { text-align: left; padding-left: 6px; }
    .report-card-statistics-grid { width: 100%; border-collapse: collapse; table-layout: fixed; border: 2px solid #14347a; margin-top: 0; background: #eef2ee; }
    .report-card-statistics-grid th, .report-card-statistics-grid td { border: 1px solid #14347a; padding: 4px 3px; text-align: center; vertical-align: middle; font-size: 9px; font-weight: 700; }
    .report-card-statistics-grid th { background: #dfe9e5; color: #000; text-transform: uppercase; }
    .report-card-statistics-grid td { background: transparent; }
    .stats-row-label { text-align: left !important; padding-left: 6px !important; text-transform: uppercase; line-height: 1.15; }
    .stats-row-doubleline { line-height: 1.2; }
    .stats-cell-compact { display: flex; flex-direction: column; width: 100%; height: 100%; justify-content: center; }
    .stats-cell-main { display: block; font-size: 8.7px; font-weight: 800; letter-spacing: 0.02em; }
    .stats-cell-split { display: grid; grid-template-columns: 1fr 1fr; gap: 0; margin-top: 2px; border-top: 1px solid #14347a; }
    .stats-cell-split span { display: block; font-size: 7px; font-weight: 700; line-height: 1.2; padding-top: 1px; }
    .stats-cell-split span + span { border-left: 1px solid #14347a; padding-left: 4px; }
    .stats-subrow { display: block; font-size: 7.5px; font-weight: 700; margin-top: 2px; line-height: 1.2; }
    .remarks-cell { background: #f5f2ea !important; }
    .stats-footer-block { width: 100%; border: 2px solid #14347a; border-top: none; background: #efefec; }
    .stats-footer-row { display: grid; grid-template-columns: 1.5fr 1fr; border-top: 1px solid #14347a; }
    .stats-footer-row:first-child { border-top: none; }
    .stats-footer-row span { display: block; padding: 5px 8px; font-size: 10px; font-weight: 700; text-transform: uppercase; }
    .stats-footer-row span:first-child { border-right: 1px solid #14347a; }
    .stats-footer-row span:last-child { text-align: center; }
    .report-card-footer-table { width: 100%; flex: 1 1 auto; min-height: 0; border-collapse: collapse; table-layout: fixed; border: 1px solid #14347a; margin-top: auto; }
    .report-card-footer-table th, .report-card-footer-table td { border: 1px solid #14347a; padding: 3px 4px; text-align: center; vertical-align: top; font-size: 10px; }
    .report-card-footer-table th { background: #14347a; color: #fff; font-weight: 700; }
    .report-card-footer-table th:first-child, .report-card-footer-table td:first-child { width: 33%; }
    .report-card-footer-table th:nth-child(2), .report-card-footer-table td:nth-child(2),
    .report-card-footer-table th:nth-child(3), .report-card-footer-table td:nth-child(3) { width: 11.167%; }
    .report-card-footer-table th:last-child, .report-card-footer-table td:last-child { width: 44.666%; }
    .report-card-footer-table td { height: 70px; }
    .report-card-footer-table .footer-observation { text-align: left; font-weight: 700; }
    .bulletin-sheet table { margin: 0 !important; font-size: 10px !important; }
    .bulletin-sheet table th, .bulletin-sheet table td { font-size: 10px !important; padding: 2px 3px; }
    .bulletin-sheet .report-card-header-table,
    .bulletin-sheet .report-card-main-table,
    .bulletin-sheet .report-card-statistics-table { width: 100% !important; margin-left: 0; margin-right: 0; }
    .bulletin-sheet .report-card-header-table { margin-bottom: 5px !important; }
    .bulletin-sheet .report-card-statistics-table { margin-top: 5px !important; }
    .bulletin-sheet .report-card-grid { margin: 5px 0 0; }
    .bulletin-sheet .report-card-teacher { font-size: 10px !important; }
    .bulletin-sheet .student-info-table td { font-size: 10px !important; }
    .bulletin-sheet .department-banner { margin: 5px 0; padding: 3px 0; font-size: 13px; }
    .bulletin-sheet .department-banner::before,
    .bulletin-sheet .department-banner::after { margin: 0 16px; height: 3px; }
    .bulletin-sheet .department-label { font-size: 11px; }
    .bulletin-sheet .department-name { font-size: 14px; }
    .bulletin-sheet .report-card-legend { margin: 0; padding: 2px 4px; font-size: 10px; flex-wrap: wrap; justify-content: flex-start; gap: 4px 10px; line-height: 1.1; }
    .bulletin-sheet .report-card-footer-table td { height: auto; }
    .report-card-header-table thead th, .report-card-group-header th, .report-card-grand-total th { background: #14347a; color: #fff; font-weight: 700; text-transform: uppercase; }
    .report-card-header-table thead th { height: 18px; }
    .report-card-grid-under-17 .report-card-header-table th {
        height: auto !important;
        line-height: 1.15 !important;
        padding: 4px 3px;
        vertical-align: middle;
    }
    .report-card-grid-under-17 .report-card-main-table th,
    .report-card-grid-under-17 .report-card-main-table td {
        height: auto !important;
        line-height: 1.05 !important;
        padding: 1px 0 !important;
        vertical-align: middle;
    }
    .report-card-grid-under-17 {
        flex: 0 0 auto;
        overflow: visible;
    }
    .report-card-grid-under-17 .report-card-statistics-table,
    .report-card-grid-under-17 .report-card-footer-table {
        flex: 0 0 auto;
    }
    .report-card-grid-under-17 .report-card-footer-table {
        margin-top: 5px !important;
        height: auto !important;
        min-height: 0 !important;
    }
    .report-card-grid-under-17 .report-card-header-table thead th {
        font-size: 9px !important;
        line-height: 9px !important;
    }
    .report-card-group-header th { background: #193f8f; text-align: left; padding-left: 7px; }
    .report-card-grid-under-17 .report-card-group-header th { font-size: 11px !important; }
    .report-card-subject { text-align: center !important; font-weight: 700; font-size: 11px; }
    .report-card-grid-under-17 .report-card-subject { font-size: 12px !important; }
    .report-card-teacher { display: block; font-size: 9px; font-style: italic; font-weight: 400; color: #3d4f6f; }
    body.competences-hidden .report-card-subject-content,
    .report-card-grid.competences-hidden .report-card-subject-content {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        text-align: left;
    }
    body.competences-hidden .report-card-subject-name,
    .report-card-grid.competences-hidden .report-card-subject-name {
        flex: 1 1 auto;
        min-width: 0;
        text-align: left;
    }
    body.competences-hidden .report-card-teacher,
    .report-card-grid.competences-hidden .report-card-teacher {
        flex: 0 1 auto;
        margin-left: auto;
        text-align: right;
    }
    .report-card-competence { text-align: left !important; font-size: 8px; }
    .report-card-grid-under-17 .report-card-competence { font-size: 12px !important; }
    .report-card-subtotal td { background: #d9e8fb; color: #14347a; font-weight: 700; }
    .report-card-grid-under-17 .report-card-subtotal td { font-size: 11px !important; }
    .report-card-grid-under-17 .report-card-main-table tbody tr:not(.report-card-group-header):not(.report-card-subtotal):not(.report-card-grand-total) td { font-size: 12px !important; }
    .report-card-grid-under-17 .report-card-main-table tbody tr:not(.report-card-group-header):not(.report-card-subtotal):not(.report-card-grand-total) .report-card-subject { font-size: 12px !important; }
    .report-card-grid-under-17 .report-card-main-table tbody tr:not(.report-card-group-header):not(.report-card-subtotal):not(.report-card-grand-total) .report-card-competence { font-size: 8px !important; }
    .report-card-grid-under-17 .report-card-main-table td.report-card-competence {
        font-size: 12px !important;
        text-align: center !important;
        margin: 0;
        padding: 0 !important;
        justify-content: center;
    }
    .report-card-grid-under-17 .report-card-main-table tbody tr:not(.report-card-group-header):not(.report-card-subtotal):not(.report-card-grand-total) td.report-card-competence {
        font-size: 8px !important;
    }
    .report-card-grid-under-17 .report-card-main-table tbody tr:not(.report-card-group-header):not(.report-card-subtotal):not(.report-card-grand-total) td {
        font-size: 10px !important;
    }
    .report-card-grid-under-17 .report-card-main-table tbody tr:not(.report-card-group-header):not(.report-card-subtotal):not(.report-card-grand-total) td.report-card-subject {
        font-size: 11px !important;
    }
    .report-card-grid-under-17 .report-card-main-table tbody tr:not(.report-card-group-header):not(.report-card-subtotal):not(.report-card-grand-total) td.report-card-competence {
        font-size: 8px !important;
    }
    .report-card-grand-total th, .report-card-grand-total td { background: #14347a; color: #fff; font-weight: 700; }
    .report-card-legend { display: flex; gap: 10px; justify-content: center; align-items: center; border: 1px solid #14347a; padding: 2px 5px; color: #14347a; font-size: 8px; flex-wrap: wrap; }
    .report-card-lower-grid { display: grid; grid-template-columns: 1.35fr .8fr 1fr; gap: 5px; margin-top: 5px; }
    .report-card-lower-grid table, .report-card-decision-table { width: 100%; border-collapse: collapse; border: 1px solid #14347a; }
    .report-card-lower-grid th, .report-card-decision-table th { background: #14347a; color: #fff; font-weight: 700; }
    .report-card-lower-grid td, .report-card-decision-table td { border: 1px solid #14347a; padding: 3px 5px; }
    .report-card-kpi { text-align: center; font-size: 1.25em; font-weight: 700; color: #14347a; }
    .report-card-decision-table { margin-top: 5px; table-layout: fixed; }
    .report-card-decision-table th, .report-card-decision-table td { width: 33.333%; }
    .remarks-space { height: 72px; vertical-align: top; }
    .report-card-signatures { display: flex; justify-content: space-between; gap: 10px; padding-top: 8px; font-size: .82em; }
    .col-subject { width: calc(14% + 5px); }
    .col-competence { width: calc(46% - 5px); }
    body.competences-hidden .report-card-main-table,
    body.competences-hidden .report-card-header-table,
    .report-card-grid.competences-hidden .report-card-main-table,
    .report-card-grid.competences-hidden .report-card-header-table {
        table-layout: fixed !important;
    }
    body.competences-hidden .col-subject,
    .report-card-grid.competences-hidden .col-subject,
    body.competences-hidden .report-card-main-table td.report-card-subject,
    .report-card-grid.competences-hidden .report-card-main-table td.report-card-subject,
    body.competences-hidden .report-card-header-table th:first-child,
    .report-card-grid.competences-hidden .report-card-header-table th:first-child {
        width: 60% !important;
        min-width: 60% !important;
        max-width: 60% !important;
    }
    body.competences-hidden .col-competence,
    body.competences-hidden .competence-header,
    body.competences-hidden .report-card-competence,
    .report-card-grid.competences-hidden .col-competence,
    .report-card-grid.competences-hidden .competence-header,
    .report-card-grid.competences-hidden .report-card-competence {
        display: none !important;
        width: 0 !important;
        min-width: 0 !important;
        max-width: 0 !important;
        padding: 0 !important;
        border: none !important;
        overflow: hidden !important;
    }
    .col-test { width: 5%; }
    .col-term { width: 5%; }
    .col-average { width: 5.5%; }
    .col-coefficient { width: 6%; }
    .col-score { width: 6%; }
    .col-rank { width: 6%; }
    .col-appreciation { width: 12%; }
    .appreciation-header, .appreciation-cell {
    white-space: normal;
    overflow-wrap: anywhere;
    word-break: break-word;
    }
    .legacy-grades-table { display: none; }
    .legacy-summary-table { display: none; }
    /* BARRE D'OUTILS */
    @media print { .pv-toolbar { display: none !important; } }
    .pv-toolbar {
    position: sticky; top: 0; z-index: 100; display: flex; align-items: center; justify-content: space-between;
    padding: 10px 20px; background: #1a1a2e; color: white; gap: 12px; flex-wrap: wrap; margin-bottom: 15px; font-family:
    Arial, Helvetica, sans-serif;
    }
    .pv-toolbar-title { font-weight: bold; font-size: 13px; opacity: 0.9; }
    .pv-toolbar-hint { font-size: 10px; opacity: 0.6; margin-right: auto; }
    .pv-btn { padding: 7px 18px; border: none; border-radius: 6px; cursor: pointer; font-size: 12px; font-weight: bold;
    text-decoration: none; transition: opacity 0.2s; display: inline-block; }
    .pv-btn-print { background: #0d6efd; color: white; }
    .pv-btn-competences { background: #6f42c1; color: white; margin-right: 5px; }
    .pv-btn-back { background: rgba(255,255,255,0.15); color: white; margin-right: 5px; }
    .pv-btn-download { display: none !important; }
    .pv-palette { position: relative; display: inline-block; vertical-align: middle; font-family: Arial, Helvetica, sans-serif; }
    .pv-btn-palette { list-style: none; background: #6c757d; color: #fff; }
    .pv-btn-palette::-webkit-details-marker { display: none; }
    .pv-palette-panel {
        position: absolute;
        top: calc(100% + 8px);
        right: 0;
        z-index: 300;
        width: min(620px, calc(100vw - 24px));
        max-height: min(75vh, 680px);
        overflow: auto;
        padding: 16px;
        border: 1px solid #dee2e6;
        border-radius: 10px;
        background: #fff;
        color: #212529;
        box-shadow: 0 12px 32px rgba(0, 0, 0, .24);
        text-align: left;
        white-space: normal;
    }
    .pv-palette-panel h2 { color: #212529; }
    .pv-palette-panel p { color: #6c757d; }
    .pv-palette-panel button, .pv-palette-panel input, .pv-palette-panel select { font: inherit; }
    .pv-palette-colors { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    .pv-palette-color { display: grid; grid-template-columns: 1fr auto; align-items: center; gap: 5px 8px; font-size: 12px; font-weight: 600; }
    .pv-palette-color input { grid-column: 1; width: 42px; height: 30px; padding: 2px; border: 1px solid #ced4da; border-radius: 5px; background: #fff; }
    .pv-palette-color output { grid-column: 2; grid-row: 2; font: 11px monospace; color: #495057; }
    .pv-palette-saved { display: grid; grid-template-columns: 1fr 1fr auto; align-items: end; gap: 10px; margin-top: 16px; }
    .pv-palette-saved label { display: grid; gap: 4px; font-size: 12px; font-weight: 600; }
    .pv-palette-saved input, .pv-palette-saved select { min-width: 0; width: 100%; padding: 6px 8px; border: 1px solid #ced4da; border-radius: 5px; background: #fff; color: #212529; font-size: 12px; }
    .pv-palette-actions { display: flex; gap: 6px; }
    .pv-palette-panel button { padding: 6px 9px; border: 1px solid #adb5bd; border-radius: 5px; background: #fff; color: #212529; font-size: 12px; cursor: pointer; }
    .pv-palette-panel .pv-palette-save { border-color: #0d6efd; background: #0d6efd; color: #fff; }
    .pv-palette-panel .pv-palette-delete { border-color: #dc3545; color: #dc3545; }
    .pv-palette-panel button:disabled { opacity: .5; cursor: not-allowed; }
    .pv-palette-hint { margin: 10px 0 0; font-size: 11px; }
    .pv-palette-status { min-height: 1.25em; margin-top: 5px; font-size: 12px; }
    .pv-palette-status.is-error { color: #dc3545; }
    .pv-palette-status.is-success { color: #198754; }
    @media screen and (max-width: 600px) {
    .pv-toolbar { flex-direction: column; align-items: stretch; gap: 8px; }
    .pv-btn { width: 100%; text-align: center; margin: 2px 0 !important; }
    .pv-palette { width: 100%; }
    .pv-palette-panel { right: 0; width: min(620px, calc(100vw - 24px)); }
    .pv-palette-colors { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .pv-palette-saved { grid-template-columns: 1fr; }
    .pv-palette-actions button { flex: 1; }
    .bulletin-sheet { overflow-x: hidden; }
    .grades-table { table-layout: auto; word-wrap: break-word; }
    .grades-table th, .grades-table td { word-wrap: break-word; overflow-wrap: break-word; }
    .student-info-table { display: block; overflow-x: auto; }
    .student-info-table td { display: block; width: 100%; padding: 1px 4px; border-bottom: none !important; }
    .student-info-table tr { display: block; margin-bottom: 0; }
    .header-wrapper { display: flex; flex-direction: column; }
    .header-left, .header-center, .header-right { width: 100%; float: none; margin-bottom: 5px; }
    .school-name-display { font-size: 22px; }
    .academic-year-display { font-size: 12px; }
    }
    @media screen and (max-width: 700px) {
        .report-card-lower-grid { grid-template-columns: 1fr; }
        .report-card-legend, .report-card-signatures { flex-wrap: wrap; justify-content: flex-start; }
        .report-card-main-table, .report-card-header-table { font-size: 10px; }
    }
    @media print {
    .print-page-frame { display: none !important; }
    .bulletin-wrapper { box-sizing: border-box; display: block; width: calc(100% - 2mm); max-width: none; min-height: 0; margin: 0 auto; border: 2px solid #14347a !important; page-break-after: always; page-break-inside: avoid; break-after: page; break-inside: avoid-page; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .bulletin-wrapper:last-of-type { page-break-after: auto; break-after: auto; }
    .bulletin-wrapper.bulletin-wrapper-last { page-break-after: auto !important; break-after: auto !important; }
    .bulletin-sheet { display: flex; flex-direction: column; justify-content: space-between; min-height: 287mm; page-break-inside: avoid; break-inside: avoid-page; border: none; padding: 3px 4px 4px; }
    .bulletin-sheet > * { flex: 0 0 auto; }
    .report-card-grid { display: block; flex: none; min-height: 0; margin: 2px 0; overflow: visible; page-break-inside: avoid; break-inside: avoid-page; }
    .header-wrapper { display: block !important; width: 100%; font-size: 0 !important; }
    .header-left, .header-center, .header-right { display: inline-block !important; vertical-align: top; font-size: 10px; }
    .header-left, .header-right { width: 39% !important; }
    .header-center { width: 20% !important; }
    .header-side-content { display: block !important; }
    .header-contact-row { display: block !important; white-space: normal; }
    .header-contact { display: inline-block !important; margin-right: 3px; }
    .bulletin-sheet .student-header-layout { display: block !important; font-size: 0 !important; }
    .bulletin-sheet .student-photo-block,
    .bulletin-sheet .student-identity-grid { display: inline-block !important; vertical-align: top; }
    .bulletin-sheet .student-photo-block { width: 9% !important; font-size: 10px; }
    .bulletin-sheet .student-identity-grid { width: 90% !important; font-size: 10px; }
    .bulletin-sheet .student-identity-item { display: inline-block !important; width: 24%; vertical-align: top; }
    .bulletin-sheet .student-identity-item.full { display: block !important; width: 100%; }
    .bulletin-sheet .student-identity-footer { display: block !important; }
    .bulletin-sheet .student-identity-footer .student-identity-item { display: inline-block !important; width: 49%; vertical-align: top; }
    .report-card-legend { display: block; }
    .report-card-legend strong { display: block; }
    .report-card-legend span { display: inline-block; margin-right: 4px; }
    table { page-break-inside: avoid; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    tr { page-break-inside: avoid; }
    th, td { border: 1px solid #14347a; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    th { background-color: #14347a !important; color: white !important; border: 2px solid #14347a !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .report-card-header-table th { border: 1px solid #fff !important; }
    .report-card-header-table thead th { border-bottom-color: #fff !important; }
    .bulletin-sheet .report-card-header-table { margin-bottom: 2px !important; }
    .bulletin-sheet .report-card-main-table th,
    .bulletin-sheet .report-card-main-table td { padding: .5px 1px !important; font-size: 9px !important; line-height: 1.05 !important; }
    .bulletin-sheet .report-card-main-table .report-card-subject { font-size: 9px !important; line-height: 1.05 !important; }
    .bulletin-sheet .report-card-main-table .report-card-competence { font-size: 8.5px !important; line-height: 1.05 !important; overflow-wrap: anywhere; }
    .bulletin-sheet .report-card-main-table td.appreciation-cell { padding: 0 !important; font-size: 8px !important; line-height: 1 !important; overflow-wrap: break-word; word-break: break-word; }
    .bulletin-sheet .report-card-grid-under-17 .report-card-main-table tbody tr:not(.report-card-group-header):not(.report-card-subtotal):not(.report-card-grand-total) td { padding-top: 3px !important; padding-bottom: 3px !important; }
    .bulletin-sheet .report-card-main-table .report-card-teacher { font-size: 8px !important; line-height: 1 !important; }
    .bulletin-sheet .report-card-legend { gap: 2px 6px; padding: 1px 3px; font-size: 8px; line-height: 1; }
    .bulletin-sheet .student-header-layout { gap: 4px; margin-bottom: 2px; }
    .bulletin-sheet .student-photo-block { flex-basis: 64px; }
    .bulletin-sheet .student-photo-block .student-photo-container { width: 64px; height: 69px; }
    .bulletin-sheet .student-photo-icon { width: 36px; height: 36px; flex-basis: 36px; }
    .bulletin-sheet .student-identity-grid { overflow: visible; }
    .bulletin-sheet .student-identity-item { min-height: 15px; padding: 1px 2px; gap: 2px; flex-wrap: wrap; }
    .bulletin-sheet .student-identity-item.full { min-height: 22px; padding: 2px; }
    .bulletin-sheet .student-identity-label { font-size: 8.5px; white-space: normal; }
    .bulletin-sheet .student-identity-value { font-size: 9px; white-space: normal; overflow-wrap: anywhere; flex-shrink: 1; }
    .bulletin-sheet .student-name-value { font-size: 12px; overflow-wrap: anywhere; }
    .bulletin-sheet .header-center .logo-box { width: 50px; height: 50px; }
    .bulletin-sheet .title-box { font-size: 14px; margin-bottom: 2px; padding: 1px 2px; }
    .report-card-grid-trimestre .col-subject { width: 15%; }
    .report-card-grid-trimestre .col-competence { width: 37%; }
    .report-card-grid-trimestre .col-test { width: 5%; }
    .report-card-grid-trimestre .col-average { width: 7%; }
    .report-card-grid-trimestre .col-coefficient { width: 5%; }
    .report-card-grid-trimestre .col-score { width: 7%; }
    .report-card-grid-trimestre .col-rank { width: 6%; }
    .report-card-grid-trimestre .col-appreciation { width: 13%; }
    .report-card-grid-annuel .col-subject { width: 15%; }
    .report-card-grid-annuel .col-competence { width: 32%; }
    .report-card-grid-annuel .col-term { width: 5%; }
    .report-card-grid-annuel .col-average { width: 7%; }
    .report-card-grid-annuel .col-coefficient { width: 5%; }
    .report-card-grid-annuel .col-score { width: 7%; }
    .report-card-grid-annuel .col-rank { width: 6%; }
    .report-card-grid-annuel .col-appreciation { width: 13%; }
    .report-card-grid-sequence .col-subject { width: 15%; }
    .report-card-grid-sequence .col-competence { width: 44%; }
    .report-card-grid-sequence .col-sequence { width: 5%; }
    .report-card-grid-sequence .col-average { width: 7%; }
    .report-card-grid-sequence .col-coefficient { width: 5%; }
    .report-card-grid-sequence .col-score { width: 7%; }
    .report-card-grid-sequence .col-rank { width: 6%; }
    .report-card-grid-sequence .col-appreciation { width: 11%; }
    .report-card-grid-trimestre.competences-hidden .col-subject,
    .report-card-grid-trimestre.competences-hidden .report-card-subject,
    .report-card-grid-trimestre.competences-hidden .report-card-header-table th:first-child { width: 52% !important; min-width: 52% !important; max-width: 52% !important; }
    .report-card-grid-annuel.competences-hidden .col-subject,
    .report-card-grid-annuel.competences-hidden .report-card-subject,
    .report-card-grid-annuel.competences-hidden .report-card-header-table th:first-child { width: 47% !important; min-width: 47% !important; max-width: 47% !important; }
    .report-card-grid-sequence.competences-hidden .col-subject,
    .report-card-grid-sequence.competences-hidden .report-card-subject,
    .report-card-grid-sequence.competences-hidden .report-card-header-table th:first-child { width: 59% !important; min-width: 59% !important; max-width: 59% !important; }
    .bulletin-footer {
        position: relative !important;
        left: auto !important;
        right: auto !important;
        bottom: auto !important;
        z-index: 1 !important;
        display: block !important;
        width: 100% !important;
        margin-top: 4px !important;
        padding: 1px 0 !important;
        background: #14347a !important;
        color: #dfeeff !important;
        border-top: none !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
        page-break-inside: avoid;
    }
    .bulletin-footer > span { display: inline-block !important; vertical-align: middle !important; }
    .bulletin-footer .bulletin-name { width: 20%; }
    .bulletin-footer .bulletin-copyright {
        position: relative !important;
        z-index: 1 !important;
        display: inline-block !important;
        width: 80% !important;
        padding: 1px 0 !important;
        background: transparent !important;
        color: #dfeeff !important;
        text-align: center !important;
        white-space: nowrap !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
    .bulletin-footer .bulletin-name {
        position: relative !important;
        z-index: 1 !important;
        color: #dfeeff !important;
    }
    .subject-group { background: #d9e8fb !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
    
    /* MODAL DE GUIDAGE PDF EN HAUTE FIDÉLITÉ */
    #pdf-guidance-modal {
        display: none;
        position: fixed;
        top: 0; left: 0; width: 100vw; height: 100vh;
        z-index: 10000;
        font-family: Arial, Helvetica, sans-serif;
    }
    .pdf-modal-backdrop {
        position: absolute;
        top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(15, 23, 42, 0.65);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
    }
    .pdf-modal-card {
        position: absolute;
        top: 50%; left: 50%;
        transform: translate(-50%, -50%);
        width: 90%;
        max-width: 480px;
        background: rgba(30, 41, 59, 0.98);
        border: 1px solid rgba(255, 255, 255, 0.15);
        border-radius: 16px;
        padding: 24px;
        color: white;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        animation: modalScaleUp 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }
    @keyframes modalScaleUp {
        from { transform: translate(-50%, -45%) scale(0.95); opacity: 0; }
        to { transform: translate(-50%, -50%) scale(1); opacity: 1; }
    }
    .pdf-modal-header {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 16px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        padding-bottom: 12px;
    }
    .pdf-modal-header h2 {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
        color: #ffd700;
    }
    .pdf-modal-body p {
        margin: 0 0 16px;
        font-size: 13px;
        line-height: 1.5;
        color: #cbd5e1;
    }
    .pdf-step {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 12px;
        background: rgba(255, 255, 255, 0.05);
        padding: 10px 14px;
        border-radius: 8px;
        border: 1px solid rgba(255, 255, 255, 0.08);
        text-align: left;
    }
    .pdf-step-num {
        background: #ffd700;
        color: #0f172a;
        width: 22px; height: 22px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 12px;
        flex-shrink: 0;
    }
    .pdf-step-text {
        font-size: 12.5px;
        line-height: 1.4;
        color: #f1f5f9;
    }
    .pdf-modal-footer {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        margin-top: 20px;
    }
    .pdf-modal-btn {
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 13px;
        font-weight: bold;
        transition: all 0.2s;
    }
    .pdf-modal-btn.cancel {
        background: rgba(255, 255, 255, 0.1);
        color: #cbd5e1;
    }
    .pdf-modal-btn.cancel:hover {
        background: rgba(255, 255, 255, 0.15);
        color: white;
    }
    .pdf-modal-btn.confirm {
        background: #ffd700;
        color: #0f172a;
        box-shadow: 0 4px 12px rgba(255, 215, 0, 0.2);
    }
    .pdf-modal-btn.confirm:hover {
        background: #ffea00;
        box-shadow: 0 4px 16px rgba(255, 215, 0, 0.35);
    }
    @media print {
        #pdf-guidance-modal { display: none !important; }
    }
    :root {
        --bulletin-primary: #14347a;
        --bulletin-group: #193f8f;
        --bulletin-border: #14347a;
        --bulletin-background: #ffffff;
        --bulletin-text: #000000;
        --bulletin-header-text: #ffffff;
        --bulletin-accent: #0057b8;
        --bulletin-highlight: #d9e8fb;
        --bulletin-underline: #14347a;
        --bulletin-header-separator: #ffffff;
        --bulletin-footer-text: #dfeeff;
    }
    .bulletin-wrapper {
        border-color: var(--bulletin-border) !important;
        background-color: var(--bulletin-background) !important;
        color: var(--bulletin-text) !important;
    }
    .bulletin-wrapper .bulletin-sheet { background-color: var(--bulletin-background) !important; color: var(--bulletin-text) !important; }
    .bulletin-wrapper table,
    .bulletin-wrapper th,
    .bulletin-wrapper td,
    .bulletin-wrapper .student-photo-container,
    .bulletin-wrapper .student-identity-grid,
    .bulletin-wrapper .student-identity-item,
    .bulletin-wrapper .department-banner::before,
    .bulletin-wrapper .department-banner::after { border-color: var(--bulletin-border) !important; }
    .bulletin-wrapper .report-card-header-table th { border-color: var(--bulletin-header-separator) !important; }
    .bulletin-wrapper .report-card-main-table,
    .bulletin-wrapper .report-card-top-grid,
    .bulletin-wrapper .report-card-statistics-grid,
    .bulletin-wrapper .report-card-footer-table,
    .bulletin-wrapper .report-card-lower-grid table,
    .bulletin-wrapper .report-card-decision-table,
    .bulletin-wrapper .bulletin-statistics table { border-color: var(--bulletin-border) !important; }
    .bulletin-wrapper .report-card-header-table thead th,
    .bulletin-wrapper .report-card-main-table thead th,
    .bulletin-wrapper .grades-table th,
    .bulletin-wrapper .report-card-grand-total th,
    .bulletin-wrapper .report-card-grand-total td,
    .bulletin-wrapper .report-card-footer-table th,
    .bulletin-wrapper .report-card-lower-grid th,
    .bulletin-wrapper .report-card-decision-table th,
    .bulletin-wrapper .bulletin-statistics .statistics-head,
    .bulletin-wrapper .bulletin-footer {
        background-color: var(--bulletin-primary) !important;
        color: var(--bulletin-header-text) !important;
    }
    .bulletin-wrapper .report-card-group-header th { background-color: var(--bulletin-group) !important; }
    .bulletin-wrapper .report-card-subtotal td,
    .bulletin-wrapper .subject-group { background-color: var(--bulletin-highlight) !important; }
    .bulletin-wrapper .report-card-subtotal td,
    .bulletin-wrapper .department-banner,
    .bulletin-wrapper .department-name,
    .bulletin-wrapper .report-card-legend,
    .bulletin-wrapper .report-card-kpi,
    .bulletin-wrapper .bulletin-statistics .statistics-acquisition-result { color: var(--bulletin-primary) !important; }
    .bulletin-wrapper .school-name-display,
    .bulletin-wrapper .header-side-content .republic-line,
    .bulletin-wrapper .header-contact-label,
    .bulletin-wrapper .student-identity-value,
    .bulletin-wrapper .student-name-value { color: var(--bulletin-accent) !important; }
    .bulletin-wrapper .student-identity-label,
    .bulletin-wrapper .report-card-main-table tbody tr:not(.report-card-subtotal):not(.report-card-grand-total):not(.report-card-group-header) td,
    .bulletin-wrapper .report-card-top-grid td,
    .bulletin-wrapper .report-card-statistics-grid td,
    .bulletin-wrapper .report-card-lower-grid td,
    .bulletin-wrapper .report-card-decision-table td,
    .bulletin-wrapper .report-card-footer-table td,
    .bulletin-wrapper .bulletin-statistics td,
    .bulletin-wrapper .report-card-teacher { color: var(--bulletin-text) !important; }
    .bulletin-wrapper .bulletin-footer,
    .bulletin-wrapper .bulletin-footer .bulletin-name,
    .bulletin-wrapper .bulletin-footer .bulletin-copyright { color: var(--bulletin-footer-text) !important; }
    .bulletin-wrapper .student-identity-value,
    .bulletin-wrapper .student-name-value {
        border-bottom-color: var(--bulletin-underline) !important;
        text-decoration-color: var(--bulletin-underline) !important;
    }
    <?php
    return;
}

$i = $institution;
$isEnglish = (($lang ?? \App\Core\Session::get('app_lang', 'fr')) === 'en');
$stateRepublicFr = $i['school_republic'] ?? __('republic_of_cameroon');
$stateRepublicEn = $i['school_republic_en'] ?? __('republic_of_cameroon');
$stateMinistryFr = $i['school_ministry'] ?? __('ministry_secondary_education');
$stateMinistryEn = $i['school_ministry_en'] ?? __('ministry_secondary_education');
$stateMottoFr = $i['school_motto'] ?? __('motto');
$stateMottoEn = $i['school_motto_en'] ?? __('motto');
$stateSloganFr = $i['school_slogan'] ?? __('slogan');
$stateSloganEn = $i['school_slogan_en'] ?? __('slogan');
$stateDelegationFr = $i['school_delegation'] ?? '';
$stateDelegationEn = $i['school_delegation_en'] ?? '';
$stateDelegationFrHtml = nl2br(htmlspecialchars(str_replace(';', "\n", trim((string) $stateDelegationFr)), ENT_QUOTES, 'UTF-8'));
$stateDelegationEnHtml = nl2br(htmlspecialchars(str_replace(';', "\n", trim((string) $stateDelegationEn)), ENT_QUOTES, 'UTF-8'));
$schoolPhone = trim((string) ($i['school_phone'] ?? ''));
$schoolAddress = trim((string) ($i['school_address'] ?? ''));
if ($schoolAddress === '') {
    $schoolAddress = trim((string) ($i['school_city'] ?? ''));
}
$frTranslations = require __DIR__ . '/../../../i18n/fr.php';
$enTranslations = require __DIR__ . '/../../../i18n/en.php';
$phoneLabelFr = $frTranslations['tel'] ?? 'TEL';
$addressLabelFr = $frTranslations['address'] ?? 'Adresse';
$phoneLabelEn = $enTranslations['tel'] ?? 'Tel';
$addressLabelEn = $enTranslations['address'] ?? 'Address';
?>

<?php if (!$embeddedBatch && empty($isPdf)): ?>
    <!DOCTYPE html>
    <html lang="<?= $isEnglish ? 'en' : 'fr' ?>">

    <head>
        <meta charset="UTF-8">
        <title><?= htmlspecialchars((string) ($pdf_filename ?? 'bulletin')) ?></title>
        <style>
            <?php $styleOnly = true;
            include __FILE__; ?>
        </style>
    </head>

    <body>
        <!-- BARRE D'OUTILS (Non visible à l'impression) -->
        <div class="pv-toolbar">
            <div class="pv-toolbar-title">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16"
                    style="vertical-align:-3px; margin-right:5px;">
                    <path
                        d="M14 14V4.5L9.5 0H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2zM9.5 3A1.5 1.5 0 0 0 11 4.5h2V14a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1h5.5v2z" />
                    <path
                        d="M4.603 14.087a.81.81 0 0 1-.438-.42c-.195-.388-.13-.776.08-1.102.198-.307.526-.568.897-.787a7.68 7.68 0 0 1 1.482-.645 19.697 19.697 0 0 0 1.062-2.227 7.269 7.269 0 0 1-.43-1.295c-.086-.4-.119-.796-.046-1.136.075-.354.274-.672.65-.823.192-.077.4-.12.602-.077a.7.7 0 0 1 .471.215c.15.18-.162 1.305-.162 1.305v.006c-.316.427-.58.111-.58.111s.54.407.728.846c.155.362.29.74.405 1.134.208.718.36 1.4.453 1.954.555.15 1.144.33 1.705.513.29.096.55.195.74.296.262.138.45.321.492.51.042.19.014.39-.115.546-.129.155-.327.24-.546.269-.219.03-.466-.02-.713-.102a4.954 4.954 0 0 1-1.396-.757c-.88-.705-1.58-1.748-1.9-2.235-.351.054-.7.108-1.049.157-.428.06-1.08.125-1.764.125-.453.03-.9.08-1.332.146-.356.055-.705.12-1.05.19-.24.049-.49.123-.715.22z" />
                </svg>
                Mode Impression & Export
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
                <a href="<?= $_SERVER['REQUEST_URI'] . (strpos($_SERVER['REQUEST_URI'], '?') !== false ? '&' : '?') ?>format=pdf"
                    class="pv-btn pv-btn-download">
                    <i class="bi bi-file-pdf"></i> <?= __('pv_download_btn') ?>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <div class="bulletin-sheet">
        <!-- A. EN-TÊTE EN TROIS COLONNES -->
        <div class="header-wrapper">
            <div class="header-left">
                <div class="header-side-content">
                    <div class="header-line-group">
                        <p class="header-line republic-line"><?= htmlspecialchars((string) $stateRepublicFr) ?></p>
                    </div>
                    <div class="header-line-group">
                        <p class="header-line motto-line"><?= htmlspecialchars((string) $stateMottoFr) ?></p>
                    </div>
                    <div class="header-line-group">
                        <p class="header-line ministry-line"><?= htmlspecialchars((string) $stateMinistryFr) ?></p>
                    </div>
                    <?php if ($stateDelegationFrHtml !== ''): ?>
                        <div class="header-line-group">
                            <p class="header-line delegation-line"><?= $stateDelegationFrHtml ?></p>
                        </div>
                    <?php endif; ?>
                    <p class="header-line slogan-line"><?= htmlspecialchars((string) $stateSloganFr) ?></p>
                    <div class="header-contact-row">
                        <p class="header-contact"><span class="header-contact-label"><?= htmlspecialchars($phoneLabelFr) ?>:</span> <span class="header-contact-value"><?= htmlspecialchars($schoolPhone) ?></span></p>
                        <p class="header-contact"><span class="header-contact-label"><?= htmlspecialchars($addressLabelFr) ?>:</span> <span class="header-contact-value"><?= htmlspecialchars($schoolAddress) ?></span></p>
                    </div>
                </div>
            </div>

            <div class="header-center">
                <div class="logo-box">
                    <?php if (!empty($i['school_logo_base64'])): ?>
                        <img src="<?= $i['school_logo_base64'] ?>" alt="Logo">
                    <?php elseif (!empty($i['school_logo'])):
                        $logoPath = \App\Core\Helpers::normalizeLogoPath((string) $i['school_logo']); ?>
                        <img src="<?= htmlspecialchars($logoPath) ?>" alt="Logo de l'etablissement">
                    <?php else: ?>
                        <div class="logo-placeholder">LOGO</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="header-right">
                <div class="header-side-content">
                    <div class="header-line-group">
                        <p class="header-line republic-line"><?= htmlspecialchars((string) $stateRepublicEn) ?></p>
                    </div>
                    <div class="header-line-group">
                        <p class="header-line motto-line"><?= htmlspecialchars((string) $stateMottoEn) ?></p>
                    </div>
                    <div class="header-line-group">
                        <p class="header-line ministry-line"><?= htmlspecialchars((string) $stateMinistryEn) ?></p>
                    </div>
                    <?php if ($stateDelegationEnHtml !== ''): ?>
                        <div class="header-line-group">
                            <p class="header-line delegation-line"><?= $stateDelegationEnHtml ?></p>
                        </div>
                    <?php endif; ?>
                    <p class="header-line slogan-line"><?= htmlspecialchars((string) $stateSloganEn) ?></p>
                    <div class="header-contact-row">
                        <p class="header-contact"><span class="header-contact-label"><?= htmlspecialchars($phoneLabelEn) ?>:</span> <span class="header-contact-value"><?= htmlspecialchars($schoolPhone) ?></span></p>
                        <p class="header-contact"><span class="header-contact-label"><?= htmlspecialchars($addressLabelEn) ?>:</span> <span class="header-contact-value"><?= htmlspecialchars($schoolAddress) ?></span></p>
                    </div>
                </div>
            </div>

        </div>

        <div class="header-branding">
            <div class="school-name-display"><?= htmlspecialchars($schoolDisplayName) ?></div>
            <div class="academic-year-display"><?= __('academic_years') ?> : <?= htmlspecialchars((string) ($activeYear['nom'] ?? '')) ?></div>
        </div>

        <!-- B. CARTE D'IDENTITÉ -->
        <table class="student-info-table">
            <tr>
                <td class="student-photo-cell" rowspan="4">
                    <?php if (!empty($student['photo_eleve'])): ?>
                        <?php
                        $photoPath = $student['photo_eleve'];
                        // Gérer les deux formats de chemin: /uploads/ et /public/uploads/
                        if (strpos($photoPath, '/public/uploads/') === 0) {
                            // Le chemin est déjà au bon format
                        } elseif (strpos($photoPath, '/uploads/') === 0) {
                            // Ancien format, ajouter /public/
                            $photoPath = '/public' . $photoPath;
                        }
                        ?>
                        <div class="student-photo-container">
                            <img src="<?= $photoPath ?>" alt="Photo de l'élève">
                        </div>
                    <?php else: ?>
                        <div class="student-photo-placeholder">
                            👤
                        </div>
                    <?php endif; ?>
                </td>
                <td colspan="2" class="student-identity-row student-identity-half">
                    <span class="student-identity-label"><?= __('name_and_surname') ?> :</span>
                    <span class="student-name-value"><?= htmlspecialchars($studentLastName . ' ' . ($student['prenom'] ?? '')) ?></span>
                </td>
                <td colspan="3" class="student-identity-row student-identity-half">
                    <span class="student-identity-label"><?= __('department') ?> :</span>
                    <span class="student-identity-value"><?= htmlspecialchars((string) ($student['department_nom'] ?? '-')) ?></span>
                </td>
            </tr>
            <tr>
                <td class="student-identity-row">
                    <span class="student-identity-label"><?= __('birth_date') ?> :</span>
                    <span class="student-identity-value"><?= htmlspecialchars(formatBulletinDate($birthDate)) ?></span>
                </td>
                <td colspan="2" class="student-identity-row">
                    <span class="student-identity-label"><?= __('birth_place') ?> :</span>
                    <span class="student-identity-value"><?= htmlspecialchars($birthPlace) ?></span>
                </td>
                <td class="student-identity-row">
                    <span class="student-identity-label"><?= __('matricule') ?> :</span>
                    <span class="student-identity-value"><?= htmlspecialchars((string) ($displayMatricule ?? $student['matricule'] ?? '')) ?></span>
                </td>
            </tr>
            <tr>
                <td class="student-identity-row">
                    <span class="student-identity-label"><?= __('class') ?> :</span>
                    <span class="student-identity-value"><?= htmlspecialchars((string) ($student['class_nom'] ?? '')) ?></span>
                </td>
                <td class="student-identity-row">
                    <span class="student-identity-label"><?= __('effectif') ?> :</span>
                    <span class="student-identity-value"><?= (int) $effectif ?></span>
                </td>
                <td class="student-identity-row">
                    <span class="student-identity-label"><?= __('sex') ?> :</span>
                    <span class="student-identity-value"><?= htmlspecialchars((string) ($student['sexe'] ?? '-')) ?></span>
                </td>
                <td colspan="2" class="student-identity-row">
                    <span class="student-identity-label"><?= __('repeating') ?> :</span>
                    <span class="student-identity-value"><?= $isRedoublant ? __('yes') : __('no') ?></span>
                </td>
            </tr>
        </table>

        <div class="title-box" style="font-weight: bold;"><?= __('report_card') ?> <?= strtoupper($bulletinType) ?></div>
