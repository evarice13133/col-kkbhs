<?php
$isValid = $valid && is_array($student);
$cardName = $isValid ? trim((string) $student['nom'] . ' ' . (string) $student['prenom']) : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification de carte scolaire</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #eef4fb; font-family: Arial, sans-serif; color: #17233a; }
        .verification-card { width: min(480px, 100%); border: 1px solid #d6dfeb; border-radius: 14px; background: #fff; box-shadow: 0 12px 32px rgba(31,65,105,.12); }
        .verification-header { display: flex; gap: 14px; align-items: center; padding: 22px; border-bottom: 1px solid #e6edf5; }
        .status-icon { width: 48px; height: 48px; flex: 0 0 48px; display: grid; place-items: center; border-radius: 50%; background: <?= $isValid ? '#dcfce7' : '#fee2e2' ?>; color: <?= $isValid ? '#166534' : '#991b1b' ?>; font-size: 24px; font-weight: 900; }
        .verification-header h1 { margin: 0 0 4px; font-size: 21px; }
        .verification-header p { margin: 0; color: #64748b; }
        .verification-body { padding: 20px 22px 24px; }
        .detail { display: grid; grid-template-columns: 140px 1fr; gap: 10px; padding: 9px 0; border-bottom: 1px solid #eef2f7; }
        .detail:last-child { border-bottom: 0; }
        .detail-label { color: #64748b; font-size: 13px; font-weight: 700; }
        .detail-value { color: #17233a; font-weight: 800; }
        .invalid { color: #991b1b; }
    </style>
</head>
<body>
    <main class="verification-card">
        <header class="verification-header">
            <div class="status-icon"><?= $isValid ? '✓' : '!' ?></div>
            <div>
                <h1><?= $isValid ? 'Carte authentique' : 'Carte non valide' ?></h1>
                <p><?= $isValid ? 'Vérification scolaire réussie' : 'Le lien ne correspond à aucune carte active' ?></p>
            </div>
        </header>
        <div class="verification-body">
            <?php if ($isValid): ?>
                <div class="detail"><div class="detail-label">Élève</div><div class="detail-value"><?= htmlspecialchars($cardName, ENT_QUOTES, 'UTF-8') ?></div></div>
                <div class="detail"><div class="detail-label">Matricule</div><div class="detail-value"><?= htmlspecialchars((string) $student['email'], ENT_QUOTES, 'UTF-8') ?></div></div>
                <div class="detail"><div class="detail-label">Classe</div><div class="detail-value"><?= htmlspecialchars((string) $student['class_name'], ENT_QUOTES, 'UTF-8') ?></div></div>
                <div class="detail"><div class="detail-label">Année scolaire</div><div class="detail-value"><?= htmlspecialchars((string) $student['academic_year_name'], ENT_QUOTES, 'UTF-8') ?></div></div>
            <?php else: ?>
                <p class="invalid"><strong>Cette carte ne peut pas être authentifiée.</strong></p>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
