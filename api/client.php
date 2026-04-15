<?php
// ============================================================
// TSUNDOKU TOULON — API Clients (espace visiteurs)
// Sessions clients : $_SESSION['client_id'] (≠ admin user_id)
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
    case 'connexion':        connexionClient();   break;
    case 'deconnexion':      deconnexionClient(); break;
    case 'verifier_session': verifierSession();   break;
    case 'profil':           getProfil();         break;
    // Routes admin
    case 'admin_liste':      adminListe();        break;
    case 'admin_creer':      adminCreerClient();  break;
    case 'admin_points':     adminPoints();       break;
    default: reponseErreur('Action inconnue', 404);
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

// Vérifie que la session client est active
function verifierClient() {
    if (!isset($_SESSION['client_id'])) {
        reponseErreur('Connexion requise', 401);
    }
}

// Vérifie que la session admin est active
function verifierAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        reponseErreur('Non autorisé', 401);
    }
}

// ============================================================
// CONNEXION CLIENT
// ============================================================

function connexionClient() {
    global $pdo;
    $data = getBodyJson();

    $email = trim($data['email'] ?? '');
    $mdp   = $data['password'] ?? '';

    if (empty($email) || empty($mdp)) {
        reponseErreur('Email et mot de passe requis');
    }

    // Chercher le client par email
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $client = $stmt->fetch();

    // Vérifications
    if (!$client) {
        reponseErreur('Email ou mot de passe incorrect', 401);
    }

    if (!$client['actif']) {
        reponseErreur('Compte non activé. Consultez le lien envoyé par la boutique.', 403);
    }

    if (!password_verify($mdp, $client['mdpasse'])) {
        reponseErreur('Email ou mot de passe incorrect', 401);
    }

    // Créer la session client (namespace séparé des admins)
    $_SESSION['client_id']     = $client['id'];
    $_SESSION['client_nom']    = $client['nom'];
    $_SESSION['client_prenom'] = $client['prenom'];
    $_SESSION['client_email']  = $client['email'];

    reponseSucces([
        'nom'    => $client['nom'],
        'prenom' => $client['prenom'],
        'email'  => $client['email'],
        'points' => $client['points_fidelite']
    ], 'Connexion réussie');
}

// ============================================================
// DÉCONNEXION CLIENT
// ============================================================

function deconnexionClient() {
    // Supprimer uniquement les clés client de la session
    unset($_SESSION['client_id'], $_SESSION['client_nom'], $_SESSION['client_prenom'], $_SESSION['client_email']);
    reponseSucces([], 'Déconnexion réussie');
}

// ============================================================
// VÉRIFIER SESSION (appelé au chargement de la page)
// ============================================================

function verifierSession() {
    if (isset($_SESSION['client_id'])) {
        reponseSucces([
            'connecte' => true,
            'nom'      => $_SESSION['client_nom'],
            'prenom'   => $_SESSION['client_prenom']
        ]);
    } else {
        reponseSucces(['connecte' => false]);
    }
}

// ============================================================
// PROFIL CLIENT (avec stats réservations)
// ============================================================

function getProfil() {
    global $pdo;
    verifierClient();

    $stmt = $pdo->prepare("SELECT id, nom, prenom, email, telephone, points_fidelite, created_at FROM clients WHERE id = ?");
    $stmt->execute([$_SESSION['client_id']]);
    $client = $stmt->fetch();

    if (!$client) {
        reponseErreur('Client introuvable', 404);
    }

    // Compter les réservations actives du client
    $stmtR = $pdo->prepare("SELECT COUNT(*) as total FROM reservations WHERE id_client = ? AND statut IN ('en_attente','prete')");
    $stmtR->execute([$_SESSION['client_id']]);
    $client['reservations_actives'] = $stmtR->fetch()['total'];

    reponseSucces($client);
}

// ============================================================
// ADMIN — LISTE DES CLIENTS
// ============================================================

function adminListe() {
    global $pdo;
    verifierAdmin();

    $stmt = $pdo->query("
        SELECT c.id, c.nom, c.prenom, c.email, c.telephone, c.actif, c.points_fidelite, c.created_at,
               COUNT(r.id) as nb_reservations_actives
        FROM clients c
        LEFT JOIN reservations r ON r.id_client = c.id AND r.statut IN ('en_attente','prete')
        GROUP BY c.id
        ORDER BY c.created_at DESC
    ");
    reponseSucces($stmt->fetchAll());
}

// ============================================================
// ADMIN — CRÉER UN COMPTE CLIENT + TOKEN D'ACTIVATION
// ============================================================

function adminCreerClient() {
    global $pdo;
    verifierAdmin();

    $d = getBodyJson();
    $nom       = trim($d['nom']       ?? '');
    $prenom    = trim($d['prenom']    ?? '');
    $email     = trim($d['email']     ?? '');
    $telephone = trim($d['telephone'] ?? '');

    if (empty($nom) || empty($prenom) || empty($email)) {
        reponseErreur('Nom, prénom et email obligatoires');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        reponseErreur('Email invalide');
    }

    // Vérifier unicité email
    $stmt = $pdo->prepare("SELECT id FROM clients WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        reponseErreur('Un compte avec cet email existe déjà');
    }

    // Générer token d'activation
    $token     = bin2hex(random_bytes(32));
    $expiry    = date('Y-m-d H:i:s', strtotime('+7 days'));

    $stmt = $pdo->prepare("
        INSERT INTO clients (nom, prenom, email, telephone, token_activation, token_expiry, actif)
        VALUES (?, ?, ?, ?, ?, ?, 0)
    ");
    $stmt->execute([$nom, $prenom, $email, $telephone ?: null, $token, $expiry]);

    $id = $pdo->lastInsertId();

    // Construire l'URL d'activation
    $baseUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
             . '://' . $_SERVER['HTTP_HOST'];
    $activationUrl = $baseUrl . '/tsundoku-toulon/activer.php?token=' . $token;

    reponseSucces([
        'id'             => $id,
        'token'          => $token,
        'activation_url' => $activationUrl,
        'expiry'         => $expiry
    ], 'Compte créé. Partagez le lien d\'activation avec le client.');
}

// ============================================================
// ADMIN — MODIFIER LES POINTS DE FIDÉLITÉ
// ============================================================

function adminPoints() {
    global $pdo;
    verifierAdmin();

    $d  = getBodyJson();
    $id = intval($d['id']     ?? 0);
    $op = $d['operation']     ?? 'set'; // 'add' | 'sub' | 'set'
    $nb = intval($d['points'] ?? 0);

    if (!$id) reponseErreur('ID client manquant');

    if ($op === 'add') {
        $stmt = $pdo->prepare("UPDATE clients SET points_fidelite = points_fidelite + ? WHERE id = ?");
        $stmt->execute([$nb, $id]);
    } elseif ($op === 'sub') {
        $stmt = $pdo->prepare("UPDATE clients SET points_fidelite = GREATEST(0, points_fidelite - ?) WHERE id = ?");
        $stmt->execute([$nb, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE clients SET points_fidelite = ? WHERE id = ?");
        $stmt->execute([max(0, $nb), $id]);
    }

    // Retourner le nouveau solde
    $stmt = $pdo->prepare("SELECT points_fidelite FROM clients WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    reponseSucces(['points' => $row['points_fidelite']], 'Points mis à jour');
}
