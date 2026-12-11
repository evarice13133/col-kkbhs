<?php
$lang = \App\Core\Locale::get();
$sectionNameForLanguage = trim((string) ($sectionName ?? ''));
$cardLang = preg_match('/anglophone|english/i', $sectionNameForLanguage)
    ? 'en'
    : (preg_match('/francophone|french/i', $sectionNameForLanguage) ? 'fr' : $lang);
$cardTranslations = require __DIR__ . '/../../../../i18n/' . $cardLang . '.php';
$cardText = static fn(string $key): string => (string) ($cardTranslations[$key] ?? $key);
$qrCodeLabel = $cardLang === 'en' ? 'QR code' : 'Code QR';
$schoolName = trim((string) ($institution['school_name'] ?? '')) ?: 'NotesMaster';
$defaultRepublic = $cardLang === 'en' ? 'Republic of Cameroon' : 'République du Cameroun';
$defaultMinistry = $cardLang === 'en' ? 'Ministry of Secondary Education' : 'Ministère des Enseignements Secondaires';
$nationalMotto = $cardLang === 'en' ? 'Peace - Work - Fatherland' : 'Paix - Travail - Patrie';
$republic = trim((string) ($institution[$cardLang === 'en' ? 'school_republic_en' : 'school_republic'] ?? ''));
$combinedRepublic = '/R[eé]publique\s+du\s+Cameroun\s*Republic(?:\s+of\s+Cameroon)?/iu';
if ($republic === '' || preg_match($combinedRepublic, $republic)) {
    $republic = $defaultRepublic;
}
$ministry = trim((string) ($institution[$cardLang === 'en' ? 'school_ministry_en' : 'school_ministry'] ?? '')) ?: $defaultMinistry;
$schoolSlogan = trim((string) ($institution[$cardLang === 'en' ? 'school_slogan_en' : 'school_slogan'] ?? ''))
    ?: ($cardLang === 'en' ? 'Discipline - Work - Success' : 'Discipline - Travail - Succès');
$phone = trim((string) ($institution['school_phone'] ?? ''));
$address = trim((string) ($institution['school_address'] ?? ''));
$city = trim((string) ($institution['school_city'] ?? ''));
$poBox = trim((string) ($institution['school_po_box'] ?? ''));
$email = trim((string) ($institution['school_email'] ?? ''));
$address = $address !== '' ? $address : $city;
$schoolLogo = trim((string) ($institution['school_logo'] ?? ''));

$imagePath = static function (?string $path): string {
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    if (strpos($path, 'uploads/') === 0) {
        $path = '/public/' . $path;
    } elseif (strpos($path, '/uploads/') === 0) {
        $path = '/public' . $path;
    } elseif (strpos($path, 'public/') === 0) {
        $path = '/' . $path;
    }
    return $path;
};
$schoolStamp = $imagePath($institution['school_stamp'] ?? null);

$formatDate = static function (?string $date): string {
    if (!$date || $date === '0000-00-00') {
        return '-';
    }
    $timestamp = strtotime($date);
    return $timestamp === false ? '-' : date('d/m/Y', $timestamp);
};
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($cardLang, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($cardText('identity_cards_title') . ' - ' . $schoolName, ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #e8edf0; color: #17232a; font-family: Arial, sans-serif; }
        .toolbar { position: sticky; top: 0; z-index: 5; display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 20px; background: #173c34; color: #fff; }
        .toolbar h1 { margin: 0; font-size: 15px; }
        .toolbar-actions { display: flex; gap: 8px; }
        .toolbar a, .toolbar button { display: inline-flex; align-items: center; justify-content: center; min-height: 36px; padding: 0 14px; border: 0; border-radius: 4px; color: #173c34; background: #fff; font-size: 13px; font-weight: 700; text-decoration: none; cursor: pointer; }
        .toolbar button { background: #f2c94c; }
        .sheet { margin: 18px auto; padding: 30px; display: grid; grid-auto-rows: max-content; align-content: center; justify-content: center; gap: 12px; background: #fff; box-shadow: 0 8px 28px #17232a1a; page-break-after: always; }
        .sheet-landscape { width: min(100% - 32px, 1123px); min-height: 756px; aspect-ratio: 297 / 210; grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .sheet-portrait { width: min(100% - 32px, 794px); min-height: 1123px; aspect-ratio: 210 / 297; grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .sheet:last-child { page-break-after: auto; }
        .access-card { position: relative; min-width: 0; width: 100%; aspect-ratio: 85.6 / 54; overflow: hidden; border: 1px solid var(--card-border); border-radius: 2.5mm; background: var(--card-background); color: var(--card-text); box-shadow: 0 2px 6px #17232a12; }
        .flag-line { height: 2.2mm; background: linear-gradient(to right, #087b55 0 33.33%, #c82732 33.33% 66.66%, #f0c735 66.66%); }
        .card-inner { height: calc(100% - 2.2mm); padding: 2mm 2.5mm 1.5mm; display: grid; grid-template-rows: 8.2mm auto auto minmax(0, 1fr) auto; overflow: hidden; }
        .card-head { display: grid; grid-template-columns: minmax(0, 1fr) 10mm minmax(0, 1fr); align-items: center; gap: 1mm; min-height: 8.2mm; padding-bottom: .5mm; border-bottom: .25mm solid #d9e1df; }
        .head-government, .head-contact { min-width: 0; display: flex; flex-direction: column; gap: .35mm; color: #53635e; font-size: 1.7mm; line-height: 1.05; }
        .head-government { text-align: center; }
        .head-contact { text-align: right; }
        .head-line { overflow-wrap: anywhere; }
        .head-line-strong { color: var(--card-accent); font-size: 1.7mm; font-weight: 800; text-transform: uppercase; }
        .head-national-motto { font-size: 1.65mm; font-style: italic; }
        .head-logo { display: flex; align-items: center; justify-content: center; }
        .school-logo, .school-mark { width: 9mm; height: 9mm; object-fit: contain; }
        .school-mark { display: grid; place-items: center; border: .6mm solid var(--card-accent); border-radius: 50%; color: var(--card-accent); font-size: 4mm; font-weight: 900; }
        .school-branding { padding: .35mm 1mm .1mm; text-align: center; }
        .school-name { max-width: 100%; color: var(--card-accent); font-size: 2.55mm; font-weight: 900; line-height: 1.08; overflow-wrap: anywhere; text-align: center; text-transform: uppercase; }
        .motto { margin-top: .3mm; color: var(--card-muted); font-size: 2mm; font-style: italic; }
        .card-title { margin: .35mm 0; color: var(--card-accent); font-size: 2.2mm; font-weight: 800; text-align: center; text-decoration: underline; text-underline-offset: .4mm; text-transform: uppercase; }
        .card-body { position: relative; isolation: isolate; display: grid; grid-template-columns: clamp(16mm, 27%, 23mm) minmax(0, 1fr); gap: 2mm; min-height: 0; overflow: hidden; }
        .card-body.no-photo { grid-template-columns: minmax(0, 1fr); }
        .student-photo { position: relative; z-index: 1; width: 100%; height: 100%; align-self: center; overflow: hidden; border: .45mm solid var(--card-border); border-radius: 1mm; background: var(--card-tranche-1); object-fit: cover; box-shadow: 0 .35mm 1mm #17232a26; }
        .photo-fallback { display: grid; place-items: center; color: var(--card-muted); font-size: 2mm; font-weight: 700; text-transform: uppercase; }
        .student-info { position: relative; z-index: 1; min-width: 0; height: 100%; display: grid; grid-template-columns: minmax(0, 1fr) clamp(12mm, 28%, 16mm); align-items: center; gap: 1mm; overflow: hidden; }
        .student-info.no-side-panel { grid-template-columns: minmax(0, 1fr); }
        .student-details { position: relative; min-width: 0; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); align-content: center; gap: 0 .7mm; isolation: isolate; font-weight: 700; }
        .student-name, .student-first-name { grid-column: 1 / -1; }
        .student-qr-column { display: flex; width: 100%; height: 100%; min-width: 0; min-height: 0; flex-direction: column; align-items: center; justify-content: center; gap: .3mm; overflow: hidden; }
        .student-qr { display: block; width: 100%; aspect-ratio: 1; padding: .35mm; border: .25mm solid var(--card-border); background: #fff; image-rendering: crisp-edges; }
        .student-auth-marks { display: grid; width: 100%; min-height: clamp(7mm, 11%, 9mm); grid-template-columns: repeat(2, minmax(0, 1fr)); align-items: center; gap: .4mm; }
        .student-auth-image { display: block; width: 100%; height: clamp(7mm, 11%, 9mm); object-fit: contain; }
        .student-auth-image:only-child { grid-column: 1 / -1; }
        .student-name { overflow: hidden; color: var(--card-text); font-size: 3mm; font-weight: 900; line-height: 1; text-overflow: ellipsis; text-transform: uppercase; white-space: nowrap; }
        .student-first-name { overflow: hidden; color: var(--card-muted); font-size: 2.45mm; font-weight: 800; line-height: 1; text-overflow: ellipsis; text-transform: uppercase; white-space: nowrap; }
        .detail-row { grid-column: 1 / -1; display: flex; align-items: baseline; gap: .55mm; min-width: 0; padding: 0 .45mm; border-left: .65mm solid var(--card-accent); background: #ffffffbd; font-size: 2.25mm; font-weight: 700; line-height: 1; }
        .detail-birth-place, .detail-sex { grid-column: auto; }
        .detail-label { flex: 0 0 auto; color: var(--card-muted); font-size: 1.9mm; font-weight: 800; letter-spacing: .04mm; text-transform: uppercase; }
        .detail-value { min-width: 0; overflow: hidden; color: var(--card-text); font-weight: 700; text-overflow: ellipsis; white-space: nowrap; }
        .card-foot { min-height: 0; display: flex; align-items: center; justify-content: space-between; gap: 1.5mm; margin-top: .35mm; padding: .35mm .5mm 0; border-top: .25mm solid var(--card-border); }
        .card-foot-reference { min-width: 0; display: flex; align-items: center; gap: .8mm; white-space: nowrap; }
        .card-foot-end { display: flex; align-items: center; gap: 1.5mm; margin-left: auto; }
        .matricule-label { display: flex; align-items: center; height: 2.25mm; color: var(--card-muted); font-size: 1.35mm; font-weight: 700; letter-spacing: .12mm; line-height: 1; text-transform: uppercase; }
        .matricule { display: flex; align-items: center; height: 2.25mm; color: var(--card-accent); font-family: monospace; font-size: 2.25mm; font-weight: 800; line-height: 1; }
        .year-badge { max-width: 34mm; overflow: hidden; padding: .8mm 1.5mm; border: .2mm solid var(--card-border); border-radius: 999px; background: var(--card-tranche-1); color: var(--card-text); font-size: 1.7mm; font-weight: 800; line-height: 1.1; text-overflow: ellipsis; white-space: nowrap; }
        @media (max-width: 1000px) {
            .toolbar { align-items: flex-start; flex-direction: column; }
            .sheet { min-height: auto; padding: 16px; }
            .sheet-landscape { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sheet-portrait { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 480px) { .sheet { grid-template-columns: 1fr; } }
        @page { size: A4 <?= htmlspecialchars($orientation, ENT_QUOTES, 'UTF-8') ?>; margin: 0; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .sheet { min-height: 0; margin: 0; padding: 5mm; grid-auto-rows: 54mm; align-content: center; justify-content: center; gap: 2mm; box-shadow: none; page-break-after: always; break-after: page; page-break-inside: avoid; break-inside: avoid; }
            .sheet-landscape { width: 297mm; height: 210mm; grid-template-columns: repeat(3, 85.6mm); grid-template-rows: repeat(3, 54mm); }
            .sheet-portrait { width: 210mm; height: 297mm; grid-template-columns: repeat(2, 85.6mm); grid-template-rows: repeat(5, 54mm); }
            .sheet:last-child { page-break-after: auto; break-after: auto; }
            .access-card { width: 85.6mm; height: 54mm; aspect-ratio: auto; border-radius: 1.2mm; box-shadow: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; page-break-inside: avoid; break-inside: avoid; }
            .card-head { min-height: 8.2mm; flex: 0 0 auto; padding-bottom: .35mm; }
            .head-government, .head-contact { gap: .25mm; line-height: 1; }
            .school-branding { padding: .25mm 1mm .05mm; }
            .card-title { margin: .25mm 0; }
            .student-details { gap: 0 .6mm; }
            .detail-row { font-size: 2.25mm; }
            .detail-label { font-size: 1.9mm; }
            .flag-line, .year-badge { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    <?php $printTitle = $classId > 0 ? (string) $class['nom'] : $sectionName; ?>
    <div class="toolbar">
        <h1><?= htmlspecialchars($cardText('identity_cards_title') . ' · ' . $printTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        <div class="toolbar-actions">
            <a href="<?= htmlspecialchars($routePrefix, ENT_QUOTES, 'UTF-8') ?>?<?= htmlspecialchars(http_build_query(array_merge(
                isset($_GET['section_id'])
                    ? ['section_id' => $sectionId, 'class_id' => $classId]
                    : ['academic_year_id' => $activeYear['id'], 'teaching_type_id' => $teachingTypeId, 'class_id' => $class['id']],
                ['orientation' => $orientation, 'palette' => $palette, 'fields' => $cardFields]
            )), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($cardText('back'), ENT_QUOTES, 'UTF-8') ?></a>
            <button type="button" onclick="window.print()"><?= htmlspecialchars($cardText('print'), ENT_QUOTES, 'UTF-8') ?></button>
        </div>
    </div>

    <?php foreach ($pages as $pageStudents): ?>
        <section class="sheet sheet-<?= htmlspecialchars($orientation, ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(__('identity_cards_per_sheet_' . $orientation), ENT_QUOTES, 'UTF-8') ?>">
            <?php foreach ($pageStudents as $student): ?>
                <?php
                $photo = $imagePath($student['photo_eleve'] ?? null);
                $contact = trim((string) ($student['parent_contact'] ?? ''));
                if ($contact === '') {
                    $contact = trim((string) ($student['guardian_contact'] ?? ''));
                }
                $qrToken = bin2hex(random_bytes(16));
                $qrCode = \Endroid\QrCode\QrCode::create($qrToken)->setSize(320)->setMargin(1);
                $qrDataUri = (new \Endroid\QrCode\Writer\PngWriter())->write($qrCode)->getDataUri();
                ?>
                <article class="access-card" style="<?= htmlspecialchars(\App\Services\AccessCardPalette::cssVariables($palette), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="flag-line"></div>
                    <div class="card-inner">
                        <header class="card-head">
                            <div class="head-government">
                                <div class="head-line head-line-strong"><?= htmlspecialchars($republic, ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="head-line head-national-motto"><?= htmlspecialchars($nationalMotto, ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="head-line"><?= htmlspecialchars($ministry, ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                            <div class="head-logo">
                                <?php if ($schoolLogo !== ''): ?>
                                    <img class="school-logo" src="<?= htmlspecialchars($imagePath($schoolLogo), ENT_QUOTES, 'UTF-8') ?>" alt="">
                                <?php else: ?>
                                    <div class="school-mark" aria-hidden="true"><?= htmlspecialchars(function_exists('mb_substr') ? mb_substr($schoolName, 0, 1, 'UTF-8') : substr($schoolName, 0, 1), ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="head-contact">
                                <?php if ($address !== ''): ?><div class="head-line"><?= htmlspecialchars($address, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                                <?php if ($poBox !== ''): ?><div class="head-line"><?= htmlspecialchars(($cardLang === 'en' ? 'P.O. Box ' : 'BP ') . $poBox, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                                <?php if ($phone !== ''): ?><div class="head-line"><?= htmlspecialchars(($cardLang === 'en' ? 'Tel: ' : 'Tél: ') . $phone, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                                <?php if ($email !== ''): ?><div class="head-line"><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                            </div>
                        </header>
                        <div class="school-branding">
                            <div class="school-name"><?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="motto"><?= htmlspecialchars($schoolSlogan, ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div class="card-title"><?= htmlspecialchars($cardText('identity_card'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="card-body <?= in_array('photo', $cardFields, true) ? '' : 'no-photo' ?>">
                            <?php if (in_array('photo', $cardFields, true)): ?>
                                <?php if ($photo !== ''): ?>
                                    <img class="student-photo" src="<?= htmlspecialchars($photo, ENT_QUOTES, 'UTF-8') ?>" alt="">
                                <?php else: ?>
                                    <div class="student-photo photo-fallback"><?= htmlspecialchars($cardText('access_card_no_photo'), ENT_QUOTES, 'UTF-8') ?></div>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php
                            $hasQrCode = in_array('qr_code', $cardFields, true);
                            $hasSchoolStamp = in_array('school_stamp', $cardFields, true) && $schoolStamp !== '';
                            ?>
                            <div class="student-info <?= $hasQrCode || $hasSchoolStamp ? '' : 'no-side-panel' ?>">
                                <div class="student-details">
                                    <?php if (in_array('last_name', $cardFields, true)): ?>
                                        <div class="student-name"><?= htmlspecialchars((string) ($student['nom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                    <?php if (in_array('first_name', $cardFields, true)): ?>
                                        <div class="student-first-name"><?= htmlspecialchars((string) ($student['prenom'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                    <?php if (in_array('birth', $cardFields, true)): ?>
                                        <div class="detail-row"><span class="detail-label"><?= htmlspecialchars($cardText('access_card_birth'), ENT_QUOTES, 'UTF-8') ?></span><span class="detail-value"><?= htmlspecialchars($formatDate($student['date_naissance'] ?? null), ENT_QUOTES, 'UTF-8') ?></span></div>
                                    <?php endif; ?>
                                    <?php if (in_array('birth_place', $cardFields, true)): ?>
                                        <div class="detail-row detail-birth-place"><span class="detail-label"><?= htmlspecialchars($cardText('access_card_birth_place'), ENT_QUOTES, 'UTF-8') ?></span><span class="detail-value"><?= htmlspecialchars((string) (($student['lieu_naissance'] ?? '') ?: '-'), ENT_QUOTES, 'UTF-8') ?></span></div>
                                    <?php endif; ?>
                                    <?php if (in_array('sex', $cardFields, true)): ?>
                                        <div class="detail-row detail-sex"><span class="detail-label"><?= htmlspecialchars($cardText('access_card_sex'), ENT_QUOTES, 'UTF-8') ?></span><span class="detail-value"><?= htmlspecialchars((string) (($student['sexe'] ?? '') ?: '-'), ENT_QUOTES, 'UTF-8') ?></span></div>
                                    <?php endif; ?>
                                    <?php if (in_array('class_name', $cardFields, true)): ?>
                                        <div class="detail-row"><span class="detail-label"><?= htmlspecialchars($cardText('class'), ENT_QUOTES, 'UTF-8') ?></span><span class="detail-value"><?= htmlspecialchars((string) $student['class_name'], ENT_QUOTES, 'UTF-8') ?></span></div>
                                    <?php endif; ?>
                                    <?php if (in_array('contact', $cardFields, true)): ?>
                                        <div class="detail-row"><span class="detail-label"><?= htmlspecialchars($cardText('access_card_contact'), ENT_QUOTES, 'UTF-8') ?></span><span class="detail-value"><?= htmlspecialchars($contact !== '' ? $contact : '-', ENT_QUOTES, 'UTF-8') ?></span></div>
                                    <?php endif; ?>
                                </div>
                                <?php if ($hasQrCode || $hasSchoolStamp): ?>
                                    <div class="student-qr-column">
                                        <?php if ($hasQrCode): ?>
                                            <img class="student-qr" src="<?= htmlspecialchars($qrDataUri, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($qrCodeLabel, ENT_QUOTES, 'UTF-8') ?>">
                                        <?php endif; ?>
                                        <?php if ($hasSchoolStamp): ?>
                                            <div class="student-auth-marks">
                                                <img class="student-auth-image" src="<?= htmlspecialchars($schoolStamp, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($cardText('school_stamp_label'), ENT_QUOTES, 'UTF-8') ?>">
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <footer class="card-foot">
                            <?php if (in_array('matricule', $cardFields, true)): ?>
                                <div class="card-foot-reference">
                                    <span class="matricule-label"><?= htmlspecialchars($cardText('matricule'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="matricule"><?= htmlspecialchars((string) (($student['email'] ?? '') ?: '-'), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            <?php endif; ?>
                            <?php if (in_array('school_year', $cardFields, true)): ?>
                                <div class="card-foot-end">
                                    <?php if (in_array('school_year', $cardFields, true)): ?>
                                        <div class="year-badge"><?= htmlspecialchars((string) $activeYear['nom'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </footer>
                    </div>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
</body>
</html>