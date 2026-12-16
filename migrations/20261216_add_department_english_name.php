<?php

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../src/Core/Database.php';

try {
    $db = \App\Core\Database::getInstance()->getConnection();
    $column = $db->query("SHOW COLUMNS FROM departments LIKE 'nom_en'")->fetch(\PDO::FETCH_ASSOC);

    if ($column) {
        echo "Column departments.nom_en already exists.\n";
        exit(0);
    }

    $db->exec("ALTER TABLE departments ADD COLUMN nom_en VARCHAR(100) NULL AFTER nom");
    echo "Column departments.nom_en added.\n";
} catch (\Throwable $e) {
    fwrite(STDERR, "Failed to add departments.nom_en: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
