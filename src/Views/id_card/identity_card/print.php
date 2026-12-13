<?php
$lang = \App\Core\Locale::get();
$sectionNameForLanguage = trim((string) ($sectionName ?? ''));
$cardLang = preg_match('/anglophone|english/i', $sectionNameForLanguage)
    ? 'en'
    : (preg_match('/francophone|french/i', $sectionNameForLanguage) ? 'fr' : $lang);
$cardTranslations = require __DIR__ . '/../../../../i18n/' . $cardLang . '.php';
$text = static fn(string $key): string => (string) ($cardTranslations[$key] ?? $key);

$schoolName = trim((string) ($institution['school_name'] ?? '')) ?: 'KEMUEL AND KENDRA BILINGUAL HIGH SCHOOL';
$ministry = trim((string) ($institution['school_ministry_en'] ?? ''))
    ?: 'MINISTRY OF SECONDARY EDUCATION';
$phone = trim((string) ($institution['school_phone'] ?? ''));
$schoolLogo = trim((string) ($institution['school_logo'] ?? ''));
$principalSignature = trim((string) ($institution['principal_signature'] ?? ''));
$schoolStamp = trim((string) ($institution['school_stamp'] ?? ''));

$imagePath = static function (?string $path): string {
    $path = trim((string) $path);
    if ($path === '') {
        return '';
    }
    if (strpos($path, 'uploads/') === 0) {
        return '/public/' . $path;
    }
    if (strpos($path, '/uploads/') === 0) {
        return '/public' . $path;
    }
    if (strpos($path, 'public/') === 0) {
        return '/' . $path;
    }
    return $path;
};

$schoolLogo = $imagePath($schoolLogo);
$principalSignature = $imagePath($principalSignature);
$schoolStamp = $imagePath($schoolStamp);
$formatDate = static fn(?string $date): string => (!$date || $date === '0000-00-00')
    ? '-'
    : date('Y-m-d', strtotime($date));

$yearName = trim((string) ($activeYear['nom'] ?? ''));
$validityStart = '';
$validityEnd = '';
if (!empty($activeYear['start_date'])) {
    $validityStart = substr((string) $activeYear['start_date'], 0, 4);
}
if (!empty($activeYear['end_date'])) {
    $validityEnd = substr((string) $activeYear['end_date'], 0, 4);
}
if ($validityStart === '' || $validityEnd === '') {
    preg_match_all('/\d{4}/', $yearName, $years);
    if (count($years[0]) >= 2) {
        $validityStart = $validityStart ?: $years[0][0];
        $validityEnd = $validityEnd ?: $years[0][1];
    }
}
$validityPeriod = $validityStart !== '' && $validityEnd !== ''
    ? $validityStart . '-' . $validityEnd
    : $yearName;

$verificationKey = rtrim((defined('APP_URL') ? APP_URL : ''), '/') . '|school-card';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($cardLang, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($schoolName . ' - ' . $text('identity_card'), ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #dfe7ef; color: #111827; font-family: Arial, Helvetica, sans-serif; }
        .toolbar { position: sticky; top: 0; z-index: 20; display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 54px; padding: 8px 18px; background: #173c34; color: #fff; }
        .toolbar h1 { margin: 0; font-size: 15px; }
        .toolbar-actions { display: flex; gap: 8px; }
        .toolbar a, .toolbar button { min-height: 38px; display: inline-flex; align-items: center; justify-content: center; padding: 0 14px; border: 0; border-radius: 5px; background: #fff; color: #173c34; font-weight: 700; text-decoration: none; cursor: pointer; }
        .toolbar button { background: #f2c94c; }
        .sheet { width: 297mm; min-height: 210mm; margin: 12px auto; padding: 8mm 15mm; display: grid; gap: 3mm; grid-auto-rows: 54mm; background: #fff; page-break-after: always; }
        .sheet-landscape { grid-template-columns: repeat(3, 85.6mm); align-content: start; }
        .sheet-portrait { width: 210mm; grid-template-columns: repeat(2, 85.6mm); grid-auto-rows: 54mm; align-content: start; }
        .sheet:last-child { page-break-after: auto; }

        .identity-card {
            position: relative;
            width: 85.6mm;
            height: 54mm;
            overflow: hidden;
            border: .22mm solid var(--card-border);
            border-radius: 1.8mm;
            background:
                linear-gradient(150deg, var(--card-background), var(--card-background)),
                repeating-linear-gradient(45deg, transparent 0 1.8mm, rgba(90,150,220,.025) 1.8mm 1.9mm);
            box-shadow: 0 1mm 3mm #17232a20;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .watermark { position: absolute; z-index: 0; left: 31mm; top: 16mm; width: 32mm; height: 23mm; opacity: .07; color: var(--card-accent); pointer-events: none; }
        .watermark-book { position: absolute; left: 10mm; top: 6mm; font-size: 9mm; }
        .watermark-laurel { position: absolute; top: 7.2mm; font-size: 17mm; line-height: 1; }
        .watermark-laurel-left { left: 5.5mm; transform: scaleX(-1); }
        .watermark-laurel-right { right: 5.5mm; }

        .institution-header {
            position: relative;
            z-index: 2;
            height: 13.2mm;
            display: grid;
            grid-template-columns: 10.8mm 1fr 10.8mm;
            align-items: center;
            gap: 1.2mm;
            padding: 1.2mm 3.2mm .4mm;
        }
        .institution-logo { width: 10.4mm; height: 10.4mm; display: flex; align-items: center; justify-content: center; }
        .institution-logo img { width: 100%; height: 100%; object-fit: contain; }
        .institution-logo-fallback { width: 9mm; height: 9mm; display: grid; place-items: center; border: .5mm solid var(--card-accent); border-radius: 50%; color: var(--card-accent); font-size: 4mm; font-weight: 900; }
        .institution-text { min-width: 0; text-align: center; line-height: 1; }
        .ministry-name { color: var(--card-accent); font-size: 2.55mm; font-weight: 900; letter-spacing: -.03mm; white-space: nowrap; }
        .school-name { margin-top: .85mm; color: #247b31; font-size: 2.05mm; font-weight: 900; letter-spacing: -.03mm; white-space: nowrap; }
        .institution-phone { margin-top: .95mm; color: var(--card-accent); font-size: 2.45mm; font-weight: 900; }

        .card-title {
            position: relative;
            z-index: 3;
            width: 45.8mm;
            height: 4.3mm;
            margin: 0 auto .8mm;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 2.2mm;
            background: var(--card-accent);
            color: #fff;
            font-size: 2.55mm;
            font-weight: 900;
            line-height: 1;
            text-align: center;
        }

        .card-body {
            position: relative;
            z-index: 2;
            height: 29.8mm;
            display: grid;
            grid-template-columns: 23.8mm minmax(0, 1fr) 17.2mm;
            gap: 1.2mm;
            padding: 0 2.4mm 0 3.2mm;
        }
        .student-photo { width: 23.8mm; height: 27.6mm; overflow: hidden; border: .5mm solid var(--card-border); border-radius: 1.5mm; background: var(--card-background); box-shadow: inset 0 0 0 .3mm #fff; }
        .student-photo img { width: 100%; height: 100%; display: block; object-fit: cover; object-position: center 25%; }
        .photo-fallback { display: grid; place-items: center; color: var(--card-muted); font-size: 1.7mm; font-weight: 800; text-align: center; }

        .student-details { height: 26.2mm; margin: 1mm 0 0; display: flex; flex-direction: column; justify-content: space-between; overflow: hidden; }
        .detail-row { display: flex; align-items: baseline; min-width: 0; margin: 0; color: var(--card-accent); line-height: 1; }
        .detail-row dt, .detail-row dd { margin: 0; white-space: nowrap; }
        .detail-row dt { flex: 0 0 auto; font-size: 1.58mm; font-weight: 900; }
        .detail-row dd { min-width: 0; margin-left: .65mm; overflow: hidden; color: var(--card-text); font-size: 1.58mm; font-weight: 900; text-overflow: clip; }
        .detail-name dd { font-size: 1.68mm; }

        .security-zone { height: 27.6mm; display: flex; flex-direction: column; align-items: flex-end; justify-content: space-between; padding-top: 1mm; }
        .qr-frame { width: 16.8mm; height: 16.8mm; display: flex; align-items: center; justify-content: center; border: .4mm solid #181818; border-radius: 1mm; background: #fff; }
        .student-qr { width: 15mm; height: 15mm; display: block; object-fit: contain; image-rendering: pixelated; }
        .authentication-mark { width: 17.2mm; height: 8.2mm; display: flex; align-items: center; justify-content: space-between; }
        .authentication-mark.stamp-present { width: 17.2mm; }
        .authentication-mark.stamp-present .school-seal { width: 17.2mm; height: 8.2mm; border: 0; border-radius: 0; background: transparent; }
        .authentication-mark.stamp-present .school-seal::before { display: none; }
        .authentication-mark.stamp-present .principal-signature { display: none; }
        .school-seal { position: relative; width: 8.2mm; height: 8.2mm; flex: 0 0 8.2mm; border: .3mm solid #e31d24; border-radius: 50%; color: #e31d24; background: rgba(255,255,255,.88); }
        .school-seal::before { content: ""; position: absolute; inset: .7mm; border: .1mm solid #e31d24; border-radius: 50%; }
        .school-seal img { position: absolute; left: 50%; top: 50%; width: 6.8mm; height: 6.8mm; transform: translate(-50%, -50%); object-fit: contain; border-radius: 50%; }
        .authentication-mark.stamp-present .school-seal img { width: 17.2mm; height: 8.2mm; border-radius: 0; object-fit: contain; }
        .school-seal-fallback { position: absolute; left: 50%; top: 50%; width: 5.8mm; height: 5.8mm; display: grid; place-items: center; transform: translate(-50%, -50%); border: .1mm solid #e31d24; border-radius: 50%; background: #fff; font-size: 3mm; }
        .principal-signature { width: 8.4mm; height: 8.2mm; display: flex; flex-direction: column; align-items: center; justify-content: flex-start; color: #e31d24; }
        .principal-label { height: 2mm; font-family: "Brush Script MT", cursive; font-size: 1.45mm; font-weight: 700; white-space: nowrap; }
        .principal-signature img { width: 8.4mm; height: 5.8mm; object-fit: contain; }

        .card-footer {
            position: absolute;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 4;
            height: 5.8mm;
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            padding: 0 2.4mm .8mm 3.2mm;
            background: linear-gradient(180deg, var(--card-border) 0 1.3mm, var(--card-accent) 1.3mm);
            color: #fff;
        }
        .card-footer::before { content: ""; position: absolute; left: -1%; top: -1.2mm; width: 102%; height: 2.4mm; background: #edf5ff; clip-path: ellipse(50% 100% at 50% 100%); }
        .id-number, .validity-period { position: relative; z-index: 2; }
        .id-number { font-size: 2.15mm; line-height: 1; }
        .id-number strong { font-size: 2.45mm; }
        .validity-period { min-width: 19mm; height: 4.2mm; display: flex; align-items: center; justify-content: center; border: .2mm solid #d9edff; border-radius: 2.2mm; background: rgba(31,73,154,.42); font-size: 2.45mm; font-weight: 900; }

        @page { size: A4 <?= htmlspecialchars($orientation, ENT_QUOTES, 'UTF-8') ?>; margin: 0; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .sheet { margin: 0; width: 297mm; height: 210mm; padding: 8mm 15mm; box-shadow: none; gap: 3mm; grid-auto-rows: 54mm; break-after: page; }
            .sheet-portrait { width: 210mm; height: 297mm; padding: 9mm 15mm; }
            .identity-card { box-shadow: none; break-inside: avoid; }
        }
    </style>
</head>
<body>
    <?php $printTitle = $classId > 0 ? (string) $class['nom'] : $sectionName; ?>
    <div class="toolbar">
        <h1><?= htmlspecialchars($text('identity_cards_title') . ' · ' . $printTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        <div class="toolbar-actions">
            <a href="<?= htmlspecialchars($routePrefix, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($text('back'), ENT_QUOTES, 'UTF-8') ?></a>
            <button type="button" onclick="window.print()"><?= htmlspecialchars($text('print'), ENT_QUOTES, 'UTF-8') ?></button>
        </div>
    </div>

    <?php foreach ($pages as $pageStudents): ?>
        <section class="sheet sheet-<?= htmlspecialchars($orientation, ENT_QUOTES, 'UTF-8') ?>" aria-label="Identity card sheet">
            <?php foreach ($pageStudents as $student): ?>
                <?php
                $photo = $imagePath($student['photo_eleve'] ?? null);
                $studentId = (int) $student['id'];
                $studentYearId = (int) $academicYearId;
                $verificationPayload = $studentId . '.' . $studentYearId;
                $verificationMac = substr(hash_hmac('sha256', $verificationPayload, $verificationKey), 0, 20);
                $verifyUrl = rtrim((defined('APP_URL') ? APP_URL : ''), '/') . '/verify-card/' . $studentId . '/' . $studentYearId . '/' . $verificationMac;
                $qrCode = \Endroid\QrCode\QrCode::create($verifyUrl)->setSize(320)->setMargin(1);
                $qrDataUri = (new \Endroid\QrCode\Writer\PngWriter())->write($qrCode)->getDataUri();
                $matricule = trim((string) (($student['email'] ?? '') ?: ''));
                $status = trim((string) (($student['status'] ?? '') ?: '-'));
                $statusTranslation = match ($status) {
                    'Inscrit' => $text('identity_card_enrolled'),
                    'Non inscrit' => strtoupper($text('status_non_inscrit')),
                    'Démissionnaire' => strtoupper($text('status_demissionnaire')),
                    'Archivé' => $text('identity_card_archived'),
                    default => strtoupper($status),
                };
                $idNumber = str_pad((string) $studentId, 9, '0', STR_PAD_LEFT);
                ?>
                <article class="identity-card" style="<?= htmlspecialchars(\App\Services\AccessCardPalette::cssVariables($palette), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(trim((string) $student['nom'] . ' ' . (string) $student['prenom']), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="watermark" aria-hidden="true">
                        <span class="watermark-book">📖</span>
                        <span class="watermark-laurel watermark-laurel-left">❧</span>
                        <span class="watermark-laurel watermark-laurel-right">❧</span>
                    </div>

                    <header class="institution-header">
                        <div class="institution-logo">
                            <?php if ($schoolLogo !== ''): ?>
                                <img src="<?= htmlspecialchars($schoolLogo, ENT_QUOTES, 'UTF-8') ?>" alt="">
                            <?php else: ?>
                                <div class="institution-logo-fallback"><?= htmlspecialchars(function_exists('mb_substr') ? mb_substr($schoolName, 0, 1, 'UTF-8') : substr($schoolName, 0, 1), ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="institution-text">
                            <div class="ministry-name"><?= htmlspecialchars(strtoupper($ministry), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="school-name"><?= htmlspecialchars(strtoupper($schoolName), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="institution-phone">TEL: <?= htmlspecialchars($phone !== '' ? $phone : '-', ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div class="institution-logo">
                            <?php if ($schoolLogo !== ''): ?>
                                <img src="<?= htmlspecialchars($schoolLogo, ENT_QUOTES, 'UTF-8') ?>" alt="">
                            <?php else: ?>
                                <div class="institution-logo-fallback"><?= htmlspecialchars(function_exists('mb_substr') ? mb_substr($schoolName, 0, 1, 'UTF-8') : substr($schoolName, 0, 1), ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>
                    </header>

                    <div class="card-title"><?= htmlspecialchars(function_exists('mb_strtoupper') ? mb_strtoupper($text('identity_card'), 'UTF-8') : strtoupper($text('identity_card')), ENT_QUOTES, 'UTF-8') ?></div>

                    <section class="card-body">
                        <?php if (in_array('photo', $cardFields, true)): ?>
                            <div class="student-photo <?= $photo === '' ? 'photo-fallback' : '' ?>">
                                <?php if ($photo !== ''): ?>
                                    <img src="<?= htmlspecialchars($photo, ENT_QUOTES, 'UTF-8') ?>" alt="">
                                <?php else: ?>
                                    <?= htmlspecialchars($text('access_card_no_photo'), ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div></div>
                        <?php endif; ?>

                        <dl class="student-details">
                            <?php if (in_array('last_name', $cardFields, true) || in_array('first_name', $cardFields, true)): ?>
                                <div class="detail-row detail-name">
                                    <dt><?= htmlspecialchars($text('identity_card_name'), ENT_QUOTES, 'UTF-8') ?>:</dt>
                                    <dd><?= htmlspecialchars(trim((string) $student['nom'] . ' ' . (string) $student['prenom']), ENT_QUOTES, 'UTF-8') ?></dd>
                                </div>
                            <?php endif; ?>
                            <?php if (in_array('sex', $cardFields, true)): ?>
                                <div class="detail-row"><dt><?= htmlspecialchars($text('identity_card_sex'), ENT_QUOTES, 'UTF-8') ?>:</dt><dd><?= htmlspecialchars((string) (($student['sexe'] ?? '') ?: '-'), ENT_QUOTES, 'UTF-8') ?></dd></div>
                            <?php endif; ?>
                            <?php if (in_array('birth', $cardFields, true)): ?>
                                <div class="detail-row"><dt><?= htmlspecialchars($text('identity_card_date_of_birth'), ENT_QUOTES, 'UTF-8') ?>:</dt><dd><?= htmlspecialchars($formatDate($student['date_naissance'] ?? null), ENT_QUOTES, 'UTF-8') ?></dd></div>
                            <?php endif; ?>
                            <?php if (in_array('birth_place', $cardFields, true)): ?>
                                <div class="detail-row"><dt><?= htmlspecialchars($text('identity_card_place_of_birth'), ENT_QUOTES, 'UTF-8') ?>:</dt><dd><?= htmlspecialchars((string) (($student['lieu_naissance'] ?? '') ?: '-'), ENT_QUOTES, 'UTF-8') ?></dd></div>
                            <?php endif; ?>
                            <?php if (in_array('matricule', $cardFields, true)): ?>
                                <div class="detail-row"><dt><?= htmlspecialchars($text('identity_card_registration_no'), ENT_QUOTES, 'UTF-8') ?>:</dt><dd><?= htmlspecialchars($matricule !== '' ? $matricule : '-', ENT_QUOTES, 'UTF-8') ?></dd></div>
                            <?php endif; ?>
                            <?php if (in_array('status', $cardFields, true)): ?>
                                <div class="detail-row"><dt><?= htmlspecialchars($text('identity_card_status'), ENT_QUOTES, 'UTF-8') ?>:</dt><dd><?= htmlspecialchars($statusTranslation, ENT_QUOTES, 'UTF-8') ?></dd></div>
                            <?php endif; ?>
                            <?php if (in_array('class_name', $cardFields, true)): ?>
                                <div class="detail-row"><dt><?= htmlspecialchars($text('identity_card_class_form'), ENT_QUOTES, 'UTF-8') ?>:</dt><dd><?= htmlspecialchars(strtoupper((string) $student['class_name']), ENT_QUOTES, 'UTF-8') ?></dd></div>
                            <?php endif; ?>
                            <?php if (in_array('school_year', $cardFields, true)): ?>
                                <div class="detail-row"><dt><?= htmlspecialchars($text('identity_card_academic_year'), ENT_QUOTES, 'UTF-8') ?>:</dt><dd><?= htmlspecialchars($yearName !== '' ? $yearName : '-', ENT_QUOTES, 'UTF-8') ?></dd></div>
                            <?php endif; ?>
                        </dl>

                        <aside class="security-zone">
                            <?php if (in_array('qr_code', $cardFields, true)): ?>
                                <div class="qr-frame"><img class="student-qr" src="<?= htmlspecialchars($qrDataUri, ENT_QUOTES, 'UTF-8') ?>" alt="QR code"></div>
                            <?php else: ?>
                                <div></div>
                            <?php endif; ?>
                            <div class="authentication-mark <?= $schoolStamp !== '' ? 'stamp-present' : '' ?>">
                                <div class="school-seal">
                                    <?php if ($schoolStamp !== ''): ?>
                                        <img src="<?= htmlspecialchars($schoolStamp, ENT_QUOTES, 'UTF-8') ?>" alt="">
                                    <?php else: ?>
                                        <span class="school-seal-fallback">◆</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (in_array('principal_signature', $cardFields, true) && $principalSignature !== ''): ?>
                                    <div class="principal-signature">
                                        <div class="principal-label">The Principal</div>
                                        <img src="<?= htmlspecialchars($principalSignature, ENT_QUOTES, 'UTF-8') ?>" alt="">
                                    </div>
                                <?php else: ?>
                                    <div class="principal-signature"><div class="principal-label">The Principal</div></div>
                                <?php endif; ?>
                            </div>
                        </aside>
                    </section>

                    <footer class="card-footer">
                        <?php if (in_array('id_number', $cardFields, true) || in_array('matricule', $cardFields, true)): ?>
                            <div class="id-number">ID NO: <strong><?= htmlspecialchars($idNumber, ENT_QUOTES, 'UTF-8') ?></strong></div>
                        <?php endif; ?>
                        <div class="validity-period"><?= htmlspecialchars($validityPeriod !== '' ? $validityPeriod : '-', ENT_QUOTES, 'UTF-8') ?></div>
                    </footer>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endforeach; ?>
</body>
</html>
