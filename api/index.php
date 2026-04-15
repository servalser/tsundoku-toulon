<?php
// ============================================================
// TSUNDOKU TOULON - API REST
// Gère toutes les requêtes GET et POST du frontend
// ============================================================

// En-têtes CORS et JSON
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Répondre aux requêtes OPTIONS (preflight CORS)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Démarrage de session pour l'authentification
session_start();

// Connexion à la base de données
require_once '../database/connect.php';

// Récupérer le chemin demandé
$path = $_GET['path'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

// ============================================================
// ROUTEUR PRINCIPAL
// ============================================================
switch ($path) {

    // --- Sorties manga ---
    case 'sorties':
        if ($method === 'GET') {
            getSorties();
        } elseif ($method === 'POST') {
            verifierAdmin();
            $action = $_GET['action'] ?? '';
            if ($action === 'add') addSortie();
            elseif ($action === 'edit') editSortie();
            elseif ($action === 'delete') deleteSortie();
            else reponseErreur('Action inconnue');
        }
        break;

    // --- Articles ---
    case 'articles':
        if ($method === 'GET') {
            getArticles();
        } elseif ($method === 'POST') {
            verifierAdmin();
            $action = $_GET['action'] ?? '';
            if ($action === 'add') addArticle();
            elseif ($action === 'edit') editArticle();
            elseif ($action === 'delete') deleteArticle();
            else reponseErreur('Action inconnue');
        }
        break;

    // --- Sélection équipe ---
    case 'selection':
        if ($method === 'GET') {
            getSelection();
        } elseif ($method === 'POST') {
            verifierAdmin();
            $action = $_GET['action'] ?? '';
            if ($action === 'add') addSelection();
            elseif ($action === 'edit') editSelection();
            elseif ($action === 'delete') deleteSelection();
            else reponseErreur('Action inconnue');
        }
        break;

    // --- Quiz ---
    case 'quiz':
        if ($method === 'GET') {
            getQuiz();
        } elseif ($method === 'POST') {
            verifierAdmin();
            $action = $_GET['action'] ?? '';
            if ($action === 'add') addQuiz();
            elseif ($action === 'delete') deleteQuiz();
            elseif ($action === 'toggle') toggleQuiz();
            elseif ($action === 'add_question') addQuestion();
            elseif ($action === 'delete_question') deleteQuestion();
            else reponseErreur('Action inconnue');
        }
        break;

    // --- Score quiz (public) ---
    case 'quiz_score':
        if ($method === 'POST') {
            sauvegarderScore();
        }
        break;

    // --- Avis ---
    case 'avis':
        if ($method === 'GET') {
            getAvis();
        }
        break;

    // --- Connexion admin ---
    case 'login':
        if ($method === 'POST') {
            login();
        }
        break;

    // --- Déconnexion admin ---
    case 'logout':
        if ($method === 'POST') {
            logout();
        }
        break;

    // --- Vérifier si connecté ---
    case 'check_auth':
        checkAuth();
        break;

    // --- Stats pour le dashboard admin ---
    case 'stats':
        verifierAdmin();
        getStats();
        break;

    default:
        reponseErreur('Endpoint introuvable', 404);
        break;
}

// ============================================================
// FONCTIONS UTILITAIRES
// ============================================================

// Envoyer une réponse JSON de succès
function reponseSucces($data = [], $message = 'OK') {
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data' => $data
    ]);
    exit;
}

// Envoyer une réponse JSON d'erreur
function reponseErreur($message = 'Erreur', $code = 400) {
    http_response_code($code);
    echo json_encode([
        'success' => false,
        'message' => $message
    ]);
    exit;
}

// Vérifier que l'utilisateur est admin
function verifierAdmin() {
    if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
        reponseErreur('Non autorisé', 401);
    }
}

// Récupérer les données JSON du body de la requête
function getBodyJson() {
    $corps = file_get_contents('php://input');
    return json_decode($corps, true) ?? [];
}

// ============================================================
// FONCTIONS : SORTIES
// ============================================================

function getSorties() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM sorties ORDER BY date_sortie ASC");
    $sorties = $stmt->fetchAll();
    reponseSucces($sorties);
}

function addSortie() {
    global $pdo;
    $data = getBodyJson();

    // Validation des champs obligatoires
    if (empty($data['titre']) || empty($data['auteur']) || empty($data['date_sortie'])) {
        reponseErreur('Titre, auteur et date de sortie sont obligatoires');
    }

    $stmt = $pdo->prepare("
        INSERT INTO sorties (titre, auteur, date_sortie, image, description, prix)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['titre'],
        $data['auteur'],
        $data['date_sortie'],
        $data['image'] ?? null,
        $data['description'] ?? null,
        $data['prix'] ?? null
    ]);

    reponseSucces(['id' => $pdo->lastInsertId()], 'Sortie ajoutée avec succès');
}

function editSortie() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['id'])) {
        reponseErreur('ID manquant');
    }

    $stmt = $pdo->prepare("
        UPDATE sorties
        SET titre = ?, auteur = ?, date_sortie = ?, image = ?, description = ?, prix = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $data['titre'],
        $data['auteur'],
        $data['date_sortie'],
        $data['image'] ?? null,
        $data['description'] ?? null,
        $data['prix'] ?? null,
        $data['id']
    ]);

    reponseSucces([], 'Sortie modifiée avec succès');
}

function deleteSortie() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['id'])) {
        reponseErreur('ID manquant');
    }

    $stmt = $pdo->prepare("DELETE FROM sorties WHERE id = ?");
    $stmt->execute([$data['id']]);

    reponseSucces([], 'Sortie supprimée');
}

// ============================================================
// FONCTIONS : ARTICLES
// ============================================================

function getArticles() {
    global $pdo;
    // Ne retourne que les articles publiés pour le public
    $stmt = $pdo->query("SELECT * FROM articles WHERE publie = 1 ORDER BY date_publication DESC");
    $articles = $stmt->fetchAll();
    reponseSucces($articles);
}

function addArticle() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['titre']) || empty($data['contenu'])) {
        reponseErreur('Titre et contenu sont obligatoires');
    }

    $stmt = $pdo->prepare("
        INSERT INTO articles (titre, contenu, image, auteur, date_publication, publie)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['titre'],
        $data['contenu'],
        $data['image'] ?? null,
        $data['auteur'] ?? 'L\'équipe Tsundoku',
        $data['date_publication'] ?? date('Y-m-d'),
        $data['publie'] ?? 0
    ]);

    reponseSucces(['id' => $pdo->lastInsertId()], 'Article ajouté avec succès');
}

function editArticle() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['id'])) {
        reponseErreur('ID manquant');
    }

    $stmt = $pdo->prepare("
        UPDATE articles
        SET titre = ?, contenu = ?, image = ?, auteur = ?, date_publication = ?, publie = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $data['titre'],
        $data['contenu'],
        $data['image'] ?? null,
        $data['auteur'] ?? 'L\'équipe Tsundoku',
        $data['date_publication'] ?? date('Y-m-d'),
        $data['publie'] ?? 0,
        $data['id']
    ]);

    reponseSucces([], 'Article modifié avec succès');
}

function deleteArticle() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['id'])) {
        reponseErreur('ID manquant');
    }

    $stmt = $pdo->prepare("DELETE FROM articles WHERE id = ?");
    $stmt->execute([$data['id']]);

    reponseSucces([], 'Article supprimé');
}

// ============================================================
// FONCTIONS : SÉLECTION ÉQUIPE
// ============================================================

function getSelection() {
    global $pdo;
    $stmt = $pdo->query("SELECT * FROM selection_equipe ORDER BY created_at DESC");
    $selection = $stmt->fetchAll();
    reponseSucces($selection);
}

function addSelection() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['titre_manga']) || empty($data['auteur']) || empty($data['note'])) {
        reponseErreur('Titre, auteur et note sont obligatoires');
    }

    $stmt = $pdo->prepare("
        INSERT INTO selection_equipe (titre_manga, auteur, reviewer, note, commentaire, image)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['titre_manga'],
        $data['auteur'],
        $data['reviewer'] ?? 'L\'équipe',
        $data['note'],
        $data['commentaire'] ?? null,
        $data['image'] ?? null
    ]);

    reponseSucces(['id' => $pdo->lastInsertId()], 'Sélection ajoutée avec succès');
}

function editSelection() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['id'])) {
        reponseErreur('ID manquant');
    }

    $stmt = $pdo->prepare("
        UPDATE selection_equipe
        SET titre_manga = ?, auteur = ?, reviewer = ?, note = ?, commentaire = ?, image = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $data['titre_manga'],
        $data['auteur'],
        $data['reviewer'] ?? 'L\'équipe',
        $data['note'],
        $data['commentaire'] ?? null,
        $data['image'] ?? null,
        $data['id']
    ]);

    reponseSucces([], 'Sélection modifiée avec succès');
}

function deleteSelection() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['id'])) {
        reponseErreur('ID manquant');
    }

    $stmt = $pdo->prepare("DELETE FROM selection_equipe WHERE id = ?");
    $stmt->execute([$data['id']]);

    reponseSucces([], 'Sélection supprimée');
}

// ============================================================
// FONCTIONS : QUIZ
// ============================================================

function getQuiz() {
    global $pdo;

    // Récupère le quiz actif avec ses questions
    $stmt = $pdo->query("SELECT * FROM quiz WHERE actif = 1 LIMIT 1");
    $quiz = $stmt->fetch();

    if (!$quiz) {
        reponseSucces(null, 'Aucun quiz actif');
        return;
    }

    // Récupère les questions du quiz actif
    $stmtQ = $pdo->prepare("SELECT * FROM quiz_questions WHERE id_quiz = ? ORDER BY id ASC");
    $stmtQ->execute([$quiz['id']]);
    $quiz['questions'] = $stmtQ->fetchAll();

    reponseSucces($quiz);
}

function addQuiz() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['titre'])) {
        reponseErreur('Le titre est obligatoire');
    }

    $stmt = $pdo->prepare("INSERT INTO quiz (titre, description, actif) VALUES (?, ?, ?)");
    $stmt->execute([
        $data['titre'],
        $data['description'] ?? null,
        $data['actif'] ?? 0
    ]);

    reponseSucces(['id' => $pdo->lastInsertId()], 'Quiz créé avec succès');
}

function deleteQuiz() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['id'])) {
        reponseErreur('ID manquant');
    }

    // La suppression en cascade supprime aussi les questions et scores
    $stmt = $pdo->prepare("DELETE FROM quiz WHERE id = ?");
    $stmt->execute([$data['id']]);

    reponseSucces([], 'Quiz supprimé');
}

function toggleQuiz() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['id'])) {
        reponseErreur('ID manquant');
    }

    // Désactiver tous les quiz d'abord
    $pdo->query("UPDATE quiz SET actif = 0");

    // Activer celui demandé si actif = true
    if (!empty($data['actif'])) {
        $stmt = $pdo->prepare("UPDATE quiz SET actif = 1 WHERE id = ?");
        $stmt->execute([$data['id']]);
    }

    reponseSucces([], 'Statut du quiz mis à jour');
}

function addQuestion() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['id_quiz']) || empty($data['question']) || empty($data['reponse_a']) || empty($data['reponse_b']) || empty($data['bonne_reponse'])) {
        reponseErreur('Champs obligatoires manquants');
    }

    $stmt = $pdo->prepare("
        INSERT INTO quiz_questions (id_quiz, question, reponse_a, reponse_b, reponse_c, reponse_d, bonne_reponse)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $data['id_quiz'],
        $data['question'],
        $data['reponse_a'],
        $data['reponse_b'],
        $data['reponse_c'] ?? null,
        $data['reponse_d'] ?? null,
        strtoupper($data['bonne_reponse'])
    ]);

    reponseSucces(['id' => $pdo->lastInsertId()], 'Question ajoutée');
}

function deleteQuestion() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['id'])) {
        reponseErreur('ID manquant');
    }

    $stmt = $pdo->prepare("DELETE FROM quiz_questions WHERE id = ?");
    $stmt->execute([$data['id']]);

    reponseSucces([], 'Question supprimée');
}

function sauvegarderScore() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['id_quiz']) || empty($data['nom_utilisateur']) || !isset($data['score'])) {
        reponseErreur('Données manquantes');
    }

    $stmt = $pdo->prepare("INSERT INTO quiz_scores (id_quiz, nom_utilisateur, score) VALUES (?, ?, ?)");
    $stmt->execute([
        $data['id_quiz'],
        $data['nom_utilisateur'],
        $data['score']
    ]);

    reponseSucces([], 'Score enregistré !');
}

// ============================================================
// FONCTIONS : AVIS
// ============================================================

function getAvis() {
    global $pdo;

    // Récupère les boutiques avec leurs avis en une seule requête
    $stmt = $pdo->query("
        SELECT
            b.id, b.nom_boutique, b.note_globale,
            a.auteur, a.commentaire, a.note, a.date_avis
        FROM avis_boutiques b
        LEFT JOIN avis_details a ON a.id_boutique = b.id
        ORDER BY b.id ASC, a.date_avis DESC
    ");
    $rows = $stmt->fetchAll();

    // Regrouper les avis par boutique
    $boutiques = [];
    foreach ($rows as $row) {
        $id = $row['id'];
        if (!isset($boutiques[$id])) {
            $boutiques[$id] = [
                'id' => $row['id'],
                'nom_boutique' => $row['nom_boutique'],
                'note_globale' => $row['note_globale'],
                'avis' => []
            ];
        }
        if ($row['auteur']) {
            $boutiques[$id]['avis'][] = [
                'auteur' => $row['auteur'],
                'commentaire' => $row['commentaire'],
                'note' => $row['note'],
                'date_avis' => $row['date_avis']
            ];
        }
    }

    reponseSucces(array_values($boutiques));
}

// ============================================================
// FONCTIONS : AUTHENTIFICATION
// ============================================================

function login() {
    global $pdo;
    $data = getBodyJson();

    if (empty($data['email']) || empty($data['password'])) {
        reponseErreur('Email et mot de passe requis');
    }

    // Chercher l'utilisateur par email
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$data['email']]);
    $user = $stmt->fetch();

    // Vérifier le mot de passe
    if (!$user || !password_verify($data['password'], $user['mdpasse'])) {
        reponseErreur('Email ou mot de passe incorrect', 401);
    }

    // Créer la session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_nom'] = $user['nom'];
    $_SESSION['user_prenom'] = $user['prenom'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];

    reponseSucces([
        'nom' => $user['nom'],
        'prenom' => $user['prenom'],
        'role' => $user['role']
    ], 'Connexion réussie');
}

function logout() {
    // Détruire la session
    session_destroy();
    reponseSucces([], 'Déconnexion réussie');
}

function checkAuth() {
    if (isset($_SESSION['user_id'])) {
        reponseSucces([
            'connecte' => true,
            'nom' => $_SESSION['user_nom'],
            'role' => $_SESSION['user_role']
        ]);
    } else {
        reponseSucces(['connecte' => false]);
    }
}

// ============================================================
// FONCTIONS : STATS DASHBOARD
// ============================================================

function getStats() {
    global $pdo;

    // Compter les entrées dans chaque table
    $stats = [];

    $tables = [
        'sorties' => 'sorties',
        'articles' => 'articles',
        'selection' => 'selection_equipe',
        'quiz' => 'quiz'
    ];

    foreach ($tables as $cle => $table) {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM $table");
        $stats[$cle] = $stmt->fetch()['total'];
    }

    // Articles publiés séparément
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM articles WHERE publie = 1");
    $stats['articles_publies'] = $stmt->fetch()['total'];

    // Prochaines sorties (dans le futur)
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM sorties WHERE date_sortie >= CURDATE()");
    $stats['sorties_a_venir'] = $stmt->fetch()['total'];

    reponseSucces($stats);
}
