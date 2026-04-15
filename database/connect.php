<?php
// ============================================================
// TSUNDOKU TOULON - Connexion PDO sécurisée
// ============================================================

// Paramètres de connexion (à modifier si besoin)
define('DB_HOST', 'localhost');
define('DB_NAME', 'tsundoku_toulon');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Connexion PDO avec gestion d'erreur
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);

} catch (PDOException $e) {
    // Affiche le détail de l'erreur (utile en développement local)
    http_response_code(500);
    die(json_encode([
        'error'   => true,
        'message' => 'Erreur de connexion à la base de données',
        'detail'  => $e->getMessage()   // ← montre la vraie erreur
    ]));
}
