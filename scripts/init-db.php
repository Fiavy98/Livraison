<?php

// Utilisation : php scripts/init-db.php [--demo]
// LIVRAISON_DB_PATH permet de travailler sur une base isolée.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

$root = dirname(__DIR__);
$path = getenv('LIVRAISON_DB_PATH') ?: $root . '/sql/app.sqlite';
if (!is_dir(dirname($path))) {
    mkdir(dirname($path), 0775, true);
}
try {
    $db = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->beginTransaction();
    $db->exec(file_get_contents($root . '/sql/base.sql'));
    if (in_array('--demo', $argv, true)) {
        $db->exec(file_get_contents($root . '/sql/data.sql'));
    }
    $db->commit();
    require_once $root . '/app/services/Migrations.php';
    \app\services\Migrations::appliquer($db);
    echo "Base prête : $path\n";
    echo "Les données existantes ont été conservées.\n";
} catch (Throwable $exception) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    fwrite(STDERR, 'Initialisation impossible : ' . $exception->getMessage() . "\n");
    exit(1);
}
