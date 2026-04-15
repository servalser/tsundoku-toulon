<?php
// ============================================================
// TSUNDOKU TOULON — API Réservations
// Max 5 par compte client, max 100 simultanées au total
// Délai de récupération : 7 jours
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
    case 'mes_reservations': mesReservations();    break;
    case 'creer':            creerReservation();   break;
    case 'annuler':          annulerReservation(); break;
    case 'count_total':      countTotal();         break;
    // Routes admin
    case 'admin_liste':      adminListe();         break;
    case 'admin_statut':     adminStatut();        break;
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

function verifierClient() {
    if (!isset($_SESSION['client_id'])) {
        reponseErreur('Connexion requise', 401);
    }
}

function verifierAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        reponseErreur('Non autorisé', 401);
    }
}

// ============================================================
// RÉSERVATIONS DU CLIENT CONNECTÉ
// ============================================================

function mesReservations() {
    global $pdo;
    verifierClient();

    $stmt = $pdo->prepare("
        SELECT * FROM reservations
        WHERE id_client = ?
        ORDER BY date_reservation DESC
    ");
    $stmt->execute([$_SESSION['client_id']]);
    $reservations = $stmt->fetchAll();

    // Calculer les jours restants pour chaque réservation
    foreach ($reservations as &$r) {
        if ($r['statut'] === 'en_attente' || $r['statut'] === 'prete') {
            $limite   = new DateTime($r['date_limite']);
            $aujour   = new DateTime('today');
            $diff     = $aujour->diff($limite);
            $r['jours_restants'] = $diff->invert ? -$diff->days : $diff->days;
        } else {
            $r['jours_restants'] = null;
        }
    }

    reponseSucces($reservations);
}

// ============================================================
// CRÉER UNE RÉSERVATION
// ============================================================

function creerReservation() {
    global $pdo;
    verifierClient();

    $data = getBodyJson();
    $titre = trim($data['titre_manga'] ?? '');

    if (empty($titre)) {
        reponseErreur('Le titre du manga est obligatoire');
    }

    $idClient = $_SESSION['client_id'];

    // Vérification 1 : le client n'a pas déjà 5 réservations actives
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total FROM reservations
        WHERE id_client = ? AND statut IN ('en_attente','prete')
    ");
    $stmt->execute([$idClient]);
    $nbClient = $stmt->fetch()['total'];

    if ($nbClient >= 5) {
        reponseErreur('Vous avez atteint le maximum de 5 réservations simultanées. Récupérez d\'abord vos mangas en boutique.');
    }

    // Vérification 2 : le total global ne dépasse pas 100
    $stmtTotal = $pdo->query("
        SELECT COUNT(*) as total FROM reservations
        WHERE statut IN ('en_attente','prete')
    ");
    $nbTotal = $stmtTotal->fetch()['total'];

    if ($nbTotal >= 100) {
        reponseErreur('La boutique a atteint sa capacité maximale de réservations (100). Réessayez dans quelques jours ou contactez-nous directement.');
    }

    // Calculer la date limite (aujourd'hui + 7 jours)
    $dateLimite = date('Y-m-d', strtotime('+7 days'));

    // Créer la réservation
    $stmt = $pdo->prepare("
        INSERT INTO reservations (id_client, titre_manga, tome, auteur, date_limite)
        VALUES (?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $idClient,
        $titre,
        $data['tome']   ?? null,
        $data['auteur'] ?? null,
        $dateLimite
    ]);

    $newId = $pdo->lastInsertId();

    reponseSucces(
        ['id' => $newId, 'date_limite' => $dateLimite],
        'Réservation créée ! Vous avez 7 jours pour passer en boutique.'
    );
}

// ============================================================
// ANNULER UNE RÉSERVATION (par le client)
// ============================================================

function annulerReservation() {
    global $pdo;
    verifierClient();

    $data = getBodyJson();
    $id   = intval($data['id'] ?? 0);

    if (!$id) {
        reponseErreur('ID manquant');
    }

    // Vérifier que la réservation appartient bien à ce client et est annulable
    $stmt = $pdo->prepare("
        SELECT * FROM reservations
        WHERE id = ? AND id_client = ? AND statut = 'en_attente'
    ");
    $stmt->execute([$id, $_SESSION['client_id']]);
    $resa = $stmt->fetch();

    if (!$resa) {
        reponseErreur('Réservation introuvable ou non annulable');
    }

    $stmt = $pdo->prepare("UPDATE reservations SET statut = 'annulee' WHERE id = ?");
    $stmt->execute([$id]);

    reponseSucces([], 'Réservation annulée');
}

// ============================================================
// COMPTER LES RÉSERVATIONS TOTALES (public, pour afficher le compteur)
// ============================================================

function countTotal() {
    global $pdo;

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM reservations WHERE statut IN ('en_attente','prete')");
    $total = $stmt->fetch()['total'];

    reponseSucces(['total' => $total, 'max' => 100, 'dispo' => 100 - $total]);
}

// ============================================================
// ADMIN — LISTE TOUTES LES RÉSERVATIONS
// ============================================================

function adminListe() {
    global $pdo;
    verifierAdmin();

    // Marquer automatiquement les réservations expirées
    $pdo->query("
        UPDATE reservations
        SET statut = 'expiree'
        WHERE statut = 'en_attente' AND date_limite < CURDATE()
    ");

    $stmt = $pdo->query("
        SELECT r.*, c.nom, c.prenom, c.email
        FROM reservations r
        JOIN clients c ON c.id = r.id_client
        ORDER BY r.date_reservation DESC
    ");

    reponseSucces($stmt->fetchAll());
}

// ============================================================
// ADMIN — CHANGER LE STATUT D'UNE RÉSERVATION
// ============================================================

function adminStatut() {
    global $pdo;
    verifierAdmin();

    $data   = getBodyJson();
    $id     = intval($data['id']     ?? 0);
    $statut = $data['statut'] ?? '';

    $statutsValides = ['en_attente', 'prete', 'recuperee', 'annulee', 'expiree'];
    if (!$id || !in_array($statut, $statutsValides)) {
        reponseErreur('Données invalides');
    }

    $stmt = $pdo->prepare("UPDATE reservations SET statut = ? WHERE id = ?");
    $stmt->execute([$statut, $id]);

    reponseSucces([], 'Statut mis à jour');
}
