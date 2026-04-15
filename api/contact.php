<?php
// ============================================================
// TSUNDOKU TOULON — API Contact
// Formulaire public (sans connexion)
// ============================================================

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

session_start();
require_once __DIR__ . '/../database/connect.php';

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'envoyer':      envoyerMessage();  break;
    case 'admin_liste':  adminListe();      break;
    case 'admin_lu':     adminMarquerLu();  break;
    default: reponseErreur('Action inconnue', 404);
}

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
// ENVOYER UN MESSAGE (public)
// ============================================================

function envoyerMessage() {
    global $pdo;
    $data = getBodyJson();

    $nom     = trim($data['nom']     ?? '');
    $email   = trim($data['email']   ?? '');
    $sujet   = trim($data['sujet']   ?? '');
    $message = trim($data['message'] ?? '');

    // Validation côté serveur
    if (empty($nom) || empty($email) || empty($message)) {
        reponseErreur('Nom, email et message sont obligatoires');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        reponseErreur('Adresse email invalide');
    }

    if (strlen($message) < 10) {
        reponseErreur('Message trop court (minimum 10 caractères)');
    }

    if (strlen($message) > 3000) {
        reponseErreur('Message trop long (maximum 3000 caractères)');
    }

    $stmt = $pdo->prepare("
        INSERT INTO contact_messages (nom, email, sujet, message)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$nom, $email, $sujet ?: null, $message]);

    reponseSucces([], 'Message envoyé ! L\'équipe Tsundoku vous répondra dans les plus brefs délais.');
}

// ============================================================
// ADMIN — LISTE DES MESSAGES
// ============================================================

function adminListe() {
    global $pdo;
    verifierAdmin();

    $stmt = $pdo->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
    reponseSucces($stmt->fetchAll());
}

// ============================================================
// ADMIN — MARQUER COMME LU
// ============================================================

function adminMarquerLu() {
    global $pdo;
    verifierAdmin();

    $data = getBodyJson();
    $id   = intval($data['id'] ?? 0);

    if (!$id) reponseErreur('ID manquant');

    $stmt = $pdo->prepare("UPDATE contact_messages SET lu = 1 WHERE id = ?");
    $stmt->execute([$id]);
    reponseSucces([], 'Marqué comme lu');
}
