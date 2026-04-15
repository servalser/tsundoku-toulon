<?php
// ============================================================
// TSUNDOKU TOULON — API Contenu public
// Agenda, Galerie, Instagram (routes GET publiques + admin CRUD)
// ============================================================

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();
require_once __DIR__ . '/../database/connect.php';

$type   = $_GET['type']   ?? '';  // agenda | galerie | instagram
$action = $_GET['action'] ?? 'get';

switch ($type) {
    case 'agenda':
        if ($action === 'get')    getAgenda();
        elseif ($action === 'add')    { verifierAdmin(); addAgenda(); }
        elseif ($action === 'edit')   { verifierAdmin(); editAgenda(); }
        elseif ($action === 'delete') { verifierAdmin(); deleteAgenda(); }
        else reponseErreur('Action inconnue');
        break;

    case 'galerie':
        if ($action === 'get')    getGalerie();
        elseif ($action === 'add')    { verifierAdmin(); addGalerie(); }
        elseif ($action === 'delete') { verifierAdmin(); deleteGalerie(); }
        else reponseErreur('Action inconnue');
        break;

    case 'instagram':
        if ($action === 'get')    getInstagram();
        elseif ($action === 'add')    { verifierAdmin(); addInstagram(); }
        elseif ($action === 'delete') { verifierAdmin(); deleteInstagram(); }
        else reponseErreur('Action inconnue');
        break;

    default: reponseErreur('Type inconnu', 404);
}

// ============================================================
// UTILITAIRES
// ============================================================

function reponseSucces($data = [], $msg = 'OK') {
    echo json_encode(['success' => true, 'message' => $msg, 'data' => $data]);
    exit;
}

function reponseErreur($msg = 'Erreur', $code = 400) {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $msg]);
    exit;
}

function getBodyJson() {
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

function verifierAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        reponseErreur('Non autorisé', 401);
    }
}

// ============================================================
// AGENDA
// ============================================================

function getAgenda() {
    global $pdo;
    // Seulement les événements futurs (ou aujourd'hui)
    $stmt = $pdo->query("
        SELECT * FROM agenda
        WHERE DATE(date_evenement) >= CURDATE()
        ORDER BY date_evenement ASC
        LIMIT 20
    ");
    reponseSucces($stmt->fetchAll());
}

function addAgenda() {
    global $pdo;
    $d = getBodyJson();

    if (empty($d['titre']) || empty($d['date_evenement'])) {
        reponseErreur('Titre et date sont obligatoires');
    }

    $stmt = $pdo->prepare("
        INSERT INTO agenda (titre, description, date_evenement, lieu, image, lien)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $d['titre'],
        $d['description'] ?? null,
        $d['date_evenement'],
        $d['lieu']  ?? 'Tsundoku Toulon — 20 Rue Pierre Semard, Toulon',
        $d['image'] ?? null,
        $d['lien']  ?? null
    ]);
    reponseSucces(['id' => $pdo->lastInsertId()], 'Événement ajouté');
}

function editAgenda() {
    global $pdo;
    $d = getBodyJson();
    if (empty($d['id'])) reponseErreur('ID manquant');

    $stmt = $pdo->prepare("
        UPDATE agenda SET titre=?, description=?, date_evenement=?, lieu=?, image=?, lien=?
        WHERE id=?
    ");
    $stmt->execute([
        $d['titre'],
        $d['description'] ?? null,
        $d['date_evenement'],
        $d['lieu']  ?? 'Tsundoku Toulon — 20 Rue Pierre Semard, Toulon',
        $d['image'] ?? null,
        $d['lien']  ?? null,
        $d['id']
    ]);
    reponseSucces([], 'Événement modifié');
}

function deleteAgenda() {
    global $pdo;
    $d = getBodyJson();
    if (empty($d['id'])) reponseErreur('ID manquant');
    $pdo->prepare("DELETE FROM agenda WHERE id=?")->execute([$d['id']]);
    reponseSucces([], 'Événement supprimé');
}

// ============================================================
// GALERIE
// ============================================================

function getGalerie() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM galerie ORDER BY ordre ASC, created_at DESC LIMIT 12");
    reponseSucces($stmt->fetchAll());
}

function addGalerie() {
    global $pdo;
    $d = getBodyJson();
    if (empty($d['url_image'])) reponseErreur('URL image obligatoire');

    $stmt = $pdo->prepare("INSERT INTO galerie (url_image, legende, ordre) VALUES (?, ?, ?)");
    $stmt->execute([$d['url_image'], $d['legende'] ?? null, intval($d['ordre'] ?? 0)]);
    reponseSucces(['id' => $pdo->lastInsertId()], 'Photo ajoutée');
}

function deleteGalerie() {
    global $pdo;
    $d = getBodyJson();
    if (empty($d['id'])) reponseErreur('ID manquant');
    $pdo->prepare("DELETE FROM galerie WHERE id=?")->execute([$d['id']]);
    reponseSucces([], 'Photo supprimée');
}

// ============================================================
// INSTAGRAM
// ============================================================

function getInstagram() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM instagram_posts ORDER BY ordre ASC, created_at DESC LIMIT 9");
    reponseSucces($stmt->fetchAll());
}

function addInstagram() {
    global $pdo;
    $d = getBodyJson();
    if (empty($d['url_image'])) reponseErreur('URL image obligatoire');

    $stmt = $pdo->prepare("INSERT INTO instagram_posts (url_image, url_post, legende, ordre) VALUES (?, ?, ?, ?)");
    $stmt->execute([$d['url_image'], $d['url_post'] ?? null, $d['legende'] ?? null, intval($d['ordre'] ?? 0)]);
    reponseSucces(['id' => $pdo->lastInsertId()], 'Post Instagram ajouté');
}

function deleteInstagram() {
    global $pdo;
    $d = getBodyJson();
    if (empty($d['id'])) reponseErreur('ID manquant');
    $pdo->prepare("DELETE FROM instagram_posts WHERE id=?")->execute([$d['id']]);
    reponseSucces([], 'Post supprimé');
}
