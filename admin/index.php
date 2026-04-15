<?php
// ============================================================
// TSUNDOKU TOULON - Panel Admin
// Dashboard avec stats + gestion CRUD complète
// ============================================================

session_start();
require_once '../database/connect.php';

// Vérifier si l'admin est connecté
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    // Rediriger vers le site principal
    header('Location: ../index.html');
    exit;
}

// Récupérer les stats pour le dashboard
$stats = [];
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM sorties");
    $stats['sorties'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM articles");
    $stats['articles'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM articles WHERE publie = 1");
    $stats['articles_publies'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM selection_equipe");
    $stats['selection'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM quiz");
    $stats['quiz'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM sorties WHERE date_sortie >= CURDATE()");
    $stats['sorties_a_venir'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM clients WHERE actif = 1");
    $stats['clients'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM reservations WHERE statut IN ('en_attente','prete')");
    $stats['reservations'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM contact_messages WHERE lu = 0");
    $stats['messages_non_lus'] = $stmt->fetch()['total'];

    $stmt = $pdo->query("SELECT COUNT(*) as total FROM agenda WHERE DATE(date_evenement) >= CURDATE()");
    $stats['agenda'] = $stmt->fetch()['total'];
} catch (PDOException $e) {
    // Stats à 0 si erreur
    $stats = ['sorties' => 0, 'articles' => 0, 'articles_publies' => 0, 'selection' => 0, 'quiz' => 0,
              'sorties_a_venir' => 0, 'clients' => 0, 'reservations' => 0, 'messages_non_lus' => 0, 'agenda' => 0];
}

$nomAdmin = htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Tsundoku Toulon</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Zen+Kaku+Gothic+New:wght@300;400;700&display=swap" rel="stylesheet">

    <!-- CSS du site principal pour la cohérence -->
    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/components.css">

    <style>
        /* ====================================================
           STYLES SPÉCIFIQUES AU PANEL ADMIN
           ==================================================== */

        body {
            padding-top: 0;
        }

        /* Layout principal : sidebar + contenu */
        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        /* --- SIDEBAR --- */
        .sidebar {
            width: 260px;
            background: rgba(10, 5, 15, 0.95);
            border-right: 1px solid rgba(255, 64, 129, 0.2);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            overflow-y: auto;
            z-index: 100;
        }

        .sidebar-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 64, 129, 0.2);
        }

        .sidebar-logo {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 1.3rem;
            background: var(--gradient-principal);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            letter-spacing: 2px;
            display: block;
            margin-bottom: 0.3rem;
        }

        .sidebar-admin {
            font-size: 0.8rem;
            color: var(--texte-gris);
        }

        /* Navigation sidebar */
        .sidebar-nav {
            flex: 1;
            padding: 1rem 0;
        }

        .sidebar-section-titre {
            font-size: 0.72rem;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--texte-gris);
            padding: 0.5rem 1.5rem 0.3rem;
            margin-top: 0.5rem;
        }

        .sidebar-lien {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.8rem 1.5rem;
            color: var(--texte-gris);
            font-size: 0.9rem;
            transition: var(--transition);
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            font-family: 'Zen Kaku Gothic New', sans-serif;
        }

        .sidebar-lien:hover,
        .sidebar-lien.actif {
            color: var(--texte-blanc);
            background: rgba(255, 64, 129, 0.12);
            border-right: 3px solid var(--rose);
        }

        .sidebar-lien .icone {
            font-size: 1.1rem;
            width: 24px;
            text-align: center;
        }

        .sidebar-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid rgba(255, 64, 129, 0.2);
        }

        /* --- CONTENU PRINCIPAL --- */
        .admin-contenu {
            margin-left: 260px;
            flex: 1;
            padding: 2rem;
            max-width: calc(100% - 260px);
        }

        /* En-tête de page */
        .page-header {
            margin-bottom: 2rem;
        }

        .page-titre {
            font-size: 2.5rem;
            color: var(--texte-blanc);
            margin-bottom: 0.3rem;
        }

        .page-sous-titre {
            color: var(--texte-gris);
            font-size: 0.95rem;
        }

        /* Sections de contenu (cachées par défaut) */
        .panneau {
            display: none;
        }

        .panneau.actif {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        /* --- CARDS STATS DASHBOARD --- */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 1.2rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: var(--fond-card);
            border: 1px solid rgba(255, 64, 129, 0.2);
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            transition: var(--transition);
        }

        .stat-card:hover {
            border-color: var(--rose);
            transform: translateY(-3px);
        }

        .stat-icone {
            font-size: 2rem;
            display: block;
            margin-bottom: 0.5rem;
        }

        .stat-chiffre {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 2.5rem;
            background: var(--gradient-principal);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            line-height: 1;
        }

        .stat-label {
            font-size: 0.82rem;
            color: var(--texte-gris);
            margin-top: 0.3rem;
        }

        /* --- TABLEAU DE DONNÉES --- */
        .tableau-conteneur {
            background: var(--fond-card);
            border: 1px solid rgba(255, 64, 129, 0.15);
            border-radius: 12px;
            overflow: hidden;
            margin-top: 1.5rem;
        }

        .tableau-header {
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid rgba(255, 64, 129, 0.15);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .tableau-titre {
            font-size: 1.1rem;
            color: var(--texte-blanc);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead tr {
            background: rgba(255, 64, 129, 0.08);
        }

        th, td {
            padding: 0.9rem 1.2rem;
            text-align: left;
            font-size: 0.88rem;
        }

        th {
            color: var(--texte-gris);
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-size: 0.78rem;
        }

        td {
            color: var(--texte-creme);
            border-top: 1px solid rgba(255, 255, 255, 0.04);
        }

        tr:hover td {
            background: rgba(255, 64, 129, 0.04);
        }

        .td-actions {
            display: flex;
            gap: 0.5rem;
        }

        /* --- MODAL FORMULAIRE --- */
        .modal-large {
            max-width: 650px;
        }

        .modal-large .formulaire {
            max-height: 70vh;
            overflow-y: auto;
            padding-right: 0.5rem;
        }

        /* Ligne de champs côte à côte */
        .champs-ligne {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        /* Toggle publié/non publié */
        .toggle-conteneur {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .toggle {
            position: relative;
            width: 48px;
            height: 26px;
        }

        .toggle input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            inset: 0;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 26px;
            transition: var(--transition);
            border: 1px solid rgba(255, 64, 129, 0.3);
        }

        .toggle-slider::before {
            content: '';
            position: absolute;
            height: 18px;
            width: 18px;
            left: 4px;
            bottom: 3px;
            background: var(--texte-gris);
            border-radius: 50%;
            transition: var(--transition);
        }

        .toggle input:checked + .toggle-slider {
            background: rgba(255, 64, 129, 0.3);
            border-color: var(--rose);
        }

        .toggle input:checked + .toggle-slider::before {
            transform: translateX(22px);
            background: var(--rose);
        }

        /* Sélecteur d'étoiles (note) */
        .etoiles-selector {
            display: flex;
            gap: 0.5rem;
        }

        .etoile-btn {
            font-size: 1.8rem;
            background: none;
            border: none;
            cursor: pointer;
            transition: var(--transition);
            color: rgba(255, 215, 0, 0.3);
            padding: 0;
        }

        .etoile-btn.active,
        .etoile-btn:hover {
            color: var(--or);
            transform: scale(1.2);
        }

        /* Message loader tableau */
        .tableau-chargement {
            padding: 3rem;
            text-align: center;
            color: var(--texte-gris);
        }

        /* Responsive admin */
        @media (max-width: 900px) {
            .sidebar {
                width: 220px;
            }
            .admin-contenu {
                margin-left: 220px;
                max-width: calc(100% - 220px);
            }
        }

        @media (max-width: 640px) {
            .sidebar {
                display: none;
            }
            .admin-contenu {
                margin-left: 0;
                max-width: 100%;
                padding: 1rem;
            }
            .champs-ligne {
                grid-template-columns: 1fr;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
    </style>
</head>
<body>

<div class="admin-layout">

    <!-- ============================================================
         SIDEBAR
         ============================================================ -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <span class="sidebar-logo">TSUNDOKU TOULON</span>
            <p class="sidebar-admin">👤 <?= $nomAdmin ?> · Admin</p>
        </div>

        <nav class="sidebar-nav">
            <p class="sidebar-section-titre">Vue d'ensemble</p>
            <button class="sidebar-lien actif" onclick="afficherPanneau('dashboard')">
                <span class="icone">📊</span> Dashboard
            </button>

            <p class="sidebar-section-titre">Gestion du contenu</p>
            <button class="sidebar-lien" onclick="afficherPanneau('sorties')">
                <span class="icone">📅</span> Sorties manga
            </button>
            <button class="sidebar-lien" onclick="afficherPanneau('articles')">
                <span class="icone">📰</span> Articles
            </button>
            <button class="sidebar-lien" onclick="afficherPanneau('selection')">
                <span class="icone">⭐</span> Sélection équipe
            </button>
            <button class="sidebar-lien" onclick="afficherPanneau('quiz')">
                <span class="icone">🎯</span> Quiz
            </button>
            <button class="sidebar-lien" onclick="afficherPanneau('agenda')">
                <span class="icone">📆</span> Agenda
            </button>
            <button class="sidebar-lien" onclick="afficherPanneau('galerie')">
                <span class="icone">🖼️</span> Galerie
            </button>
            <button class="sidebar-lien" onclick="afficherPanneau('instagram')">
                <span class="icone">📸</span> Instagram
            </button>

            <p class="sidebar-section-titre">Communauté</p>
            <button class="sidebar-lien" onclick="afficherPanneau('clients')">
                <span class="icone">👥</span> Clients
            </button>
            <button class="sidebar-lien" onclick="afficherPanneau('reservations')">
                <span class="icone">📋</span> Réservations
            </button>
            <button class="sidebar-lien" onclick="afficherPanneau('messages')" id="nav-messages">
                <span class="icone">✉️</span> Messages<?php if ($stats['messages_non_lus'] > 0): ?> <span class="badge badge-rose" style="margin-left:auto;font-size:0.75rem"><?= $stats['messages_non_lus'] ?></span><?php endif; ?>
            </button>
        </nav>

        <div class="sidebar-footer">
            <a href="../index.html" class="btn btn-secondaire btn-block btn-sm" style="margin-bottom:0.8rem">
                👁️ Voir le site
            </a>
            <button class="btn btn-danger btn-block btn-sm" onclick="seDeconnecter()">
                🚪 Déconnexion
            </button>
        </div>
    </aside>

    <!-- ============================================================
         CONTENU ADMIN
         ============================================================ -->
    <main class="admin-contenu">

        <!-- ===== PANNEAU : DASHBOARD ===== -->
        <div id="panneau-dashboard" class="panneau actif">
            <div class="page-header">
                <h1 class="page-titre">Dashboard 📊</h1>
                <p class="page-sous-titre">Bienvenue <?= htmlspecialchars($_SESSION['user_prenom'], ENT_QUOTES, 'UTF-8') ?> ! Voici l'état du site.</p>
            </div>

            <!-- Grille de stats -->
            <div class="stats-grid">
                <div class="stat-card">
                    <span class="stat-icone">📅</span>
                    <div class="stat-chiffre"><?= $stats['sorties'] ?></div>
                    <p class="stat-label">Sorties au total</p>
                </div>
                <div class="stat-card">
                    <span class="stat-icone">🔜</span>
                    <div class="stat-chiffre"><?= $stats['sorties_a_venir'] ?></div>
                    <p class="stat-label">À venir</p>
                </div>
                <div class="stat-card">
                    <span class="stat-icone">📰</span>
                    <div class="stat-chiffre"><?= $stats['articles'] ?></div>
                    <p class="stat-label">Articles</p>
                </div>
                <div class="stat-card">
                    <span class="stat-icone">✅</span>
                    <div class="stat-chiffre"><?= $stats['articles_publies'] ?></div>
                    <p class="stat-label">Publiés</p>
                </div>
                <div class="stat-card">
                    <span class="stat-icone">⭐</span>
                    <div class="stat-chiffre"><?= $stats['selection'] ?></div>
                    <p class="stat-label">Coups de cœur</p>
                </div>
                <div class="stat-card">
                    <span class="stat-icone">🎯</span>
                    <div class="stat-chiffre"><?= $stats['quiz'] ?></div>
                    <p class="stat-label">Quiz créés</p>
                </div>
                <div class="stat-card">
                    <span class="stat-icone">👥</span>
                    <div class="stat-chiffre"><?= $stats['clients'] ?></div>
                    <p class="stat-label">Clients actifs</p>
                </div>
                <div class="stat-card">
                    <span class="stat-icone">📋</span>
                    <div class="stat-chiffre"><?= $stats['reservations'] ?></div>
                    <p class="stat-label">Réservations actives</p>
                </div>
                <div class="stat-card">
                    <span class="stat-icone">✉️</span>
                    <div class="stat-chiffre"><?= $stats['messages_non_lus'] ?></div>
                    <p class="stat-label">Messages non lus</p>
                </div>
                <div class="stat-card">
                    <span class="stat-icone">📆</span>
                    <div class="stat-chiffre"><?= $stats['agenda'] ?></div>
                    <p class="stat-label">Événements à venir</p>
                </div>
            </div>

            <!-- Raccourcis rapides -->
            <div class="tableau-conteneur">
                <div class="tableau-header">
                    <h3 class="tableau-titre">⚡ Actions rapides</h3>
                </div>
                <div style="padding: 1.5rem; display:flex; gap:1rem; flex-wrap:wrap;">
                    <button class="btn btn-primaire btn-sm" onclick="afficherPanneau('sorties'); ouvrirModalAjout('sortie')">
                        + Ajouter une sortie
                    </button>
                    <button class="btn btn-primaire btn-sm" onclick="afficherPanneau('articles'); ouvrirModalAjout('article')">
                        + Rédiger un article
                    </button>
                    <button class="btn btn-primaire btn-sm" onclick="afficherPanneau('selection'); ouvrirModalAjout('selection')">
                        + Coup de cœur
                    </button>
                    <button class="btn btn-secondaire btn-sm" onclick="afficherPanneau('quiz'); ouvrirModalAjout('quiz')">
                        + Créer un quiz
                    </button>
                    <button class="btn btn-secondaire btn-sm" onclick="afficherPanneau('clients'); ouvrirModalAjout('client')">
                        + Créer un compte client
                    </button>
                    <button class="btn btn-secondaire btn-sm" onclick="afficherPanneau('agenda'); ouvrirModalAjout('agenda')">
                        + Ajouter un événement
                    </button>
                    <?php if ($stats['messages_non_lus'] > 0): ?>
                    <button class="btn btn-primaire btn-sm" onclick="afficherPanneau('messages')">
                        ✉️ <?= $stats['messages_non_lus'] ?> message(s) non lu(s)
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- ===== PANNEAU : SORTIES ===== -->
        <div id="panneau-sorties" class="panneau">
            <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem">
                <div>
                    <h1 class="page-titre">📅 Sorties Manga</h1>
                    <p class="page-sous-titre">Gérer les prochaines sorties manga</p>
                </div>
                <button class="btn btn-primaire" onclick="ouvrirModalAjout('sortie')">
                    + Ajouter une sortie
                </button>
            </div>

            <div class="tableau-conteneur">
                <div class="tableau-header">
                    <h3 class="tableau-titre">Liste des sorties</h3>
                </div>
                <div id="tableau-sorties">
                    <div class="tableau-chargement">
                        <div class="loader-spinner" style="margin:0 auto 1rem"></div>
                        <p>Chargement...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== PANNEAU : ARTICLES ===== -->
        <div id="panneau-articles" class="panneau">
            <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem">
                <div>
                    <h1 class="page-titre">📰 Articles</h1>
                    <p class="page-sous-titre">Gérer les articles et actualités du blog</p>
                </div>
                <button class="btn btn-primaire" onclick="ouvrirModalAjout('article')">
                    + Rédiger un article
                </button>
            </div>

            <div class="tableau-conteneur">
                <div class="tableau-header">
                    <h3 class="tableau-titre">Liste des articles</h3>
                </div>
                <div id="tableau-articles">
                    <div class="tableau-chargement">
                        <div class="loader-spinner" style="margin:0 auto 1rem"></div>
                        <p>Chargement...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== PANNEAU : SÉLECTION ===== -->
        <div id="panneau-selection" class="panneau">
            <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem">
                <div>
                    <h1 class="page-titre">⭐ Sélection Équipe</h1>
                    <p class="page-sous-titre">Gérer les coups de cœur de l'équipe</p>
                </div>
                <button class="btn btn-primaire" onclick="ouvrirModalAjout('selection')">
                    + Ajouter un coup de cœur
                </button>
            </div>

            <div class="tableau-conteneur">
                <div class="tableau-header">
                    <h3 class="tableau-titre">Coups de cœur</h3>
                </div>
                <div id="tableau-selection">
                    <div class="tableau-chargement">
                        <div class="loader-spinner" style="margin:0 auto 1rem"></div>
                        <p>Chargement...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== PANNEAU : QUIZ ===== -->
        <div id="panneau-quiz" class="panneau">
            <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem">
                <div>
                    <h1 class="page-titre">🎯 Quiz</h1>
                    <p class="page-sous-titre">Créer et gérer les quiz interactifs</p>
                </div>
                <button class="btn btn-primaire" onclick="ouvrirModalAjout('quiz')">
                    + Créer un quiz
                </button>
            </div>

            <div class="tableau-conteneur">
                <div class="tableau-header">
                    <h3 class="tableau-titre">Liste des quiz</h3>
                </div>
                <div id="tableau-quiz">
                    <div class="tableau-chargement">
                        <div class="loader-spinner" style="margin:0 auto 1rem"></div>
                        <p>Chargement...</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===== PANNEAU : CLIENTS ===== -->
        <div id="panneau-clients" class="panneau">
            <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem">
                <div>
                    <h1 class="page-titre">👥 Clients</h1>
                    <p class="page-sous-titre">Gérer les comptes clients et la fidélité</p>
                </div>
                <button class="btn btn-primaire" onclick="ouvrirModalAjout('client')">
                    + Créer un compte
                </button>
            </div>
            <div class="tableau-conteneur">
                <div class="tableau-header">
                    <h3 class="tableau-titre">Liste des clients</h3>
                </div>
                <div id="tableau-clients">
                    <div class="tableau-chargement"><div class="loader-spinner" style="margin:0 auto 1rem"></div><p>Chargement...</p></div>
                </div>
            </div>
        </div>

        <!-- ===== PANNEAU : RÉSERVATIONS ===== -->
        <div id="panneau-reservations" class="panneau">
            <div class="page-header">
                <h1 class="page-titre">📋 Réservations</h1>
                <p class="page-sous-titre">Toutes les réservations en cours — mise à jour automatique des expirations</p>
            </div>
            <div style="display:flex; gap:0.8rem; flex-wrap:wrap; margin-bottom:1.5rem">
                <button class="btn btn-secondaire btn-sm filtre-resa actif" onclick="filtrerResa('tous', this)">Toutes</button>
                <button class="btn btn-secondaire btn-sm filtre-resa" onclick="filtrerResa('en_attente', this)">En attente</button>
                <button class="btn btn-secondaire btn-sm filtre-resa" onclick="filtrerResa('prete', this)">Prête</button>
                <button class="btn btn-secondaire btn-sm filtre-resa" onclick="filtrerResa('recuperee', this)">Récupérée</button>
                <button class="btn btn-secondaire btn-sm filtre-resa" onclick="filtrerResa('expiree', this)">Expirée</button>
            </div>
            <div class="tableau-conteneur">
                <div class="tableau-header">
                    <h3 class="tableau-titre">Liste des réservations</h3>
                    <button class="btn btn-secondaire btn-sm" onclick="chargerTableauReservations()">↻ Actualiser</button>
                </div>
                <div id="tableau-reservations">
                    <div class="tableau-chargement"><div class="loader-spinner" style="margin:0 auto 1rem"></div><p>Chargement...</p></div>
                </div>
            </div>
        </div>

        <!-- ===== PANNEAU : MESSAGES CONTACT ===== -->
        <div id="panneau-messages" class="panneau">
            <div class="page-header">
                <h1 class="page-titre">✉️ Messages</h1>
                <p class="page-sous-titre">Messages reçus via le formulaire de contact</p>
            </div>
            <div class="tableau-conteneur">
                <div class="tableau-header">
                    <h3 class="tableau-titre">Messages reçus</h3>
                    <button class="btn btn-secondaire btn-sm" onclick="chargerMessages()">↻ Actualiser</button>
                </div>
                <div id="tableau-messages">
                    <div class="tableau-chargement"><div class="loader-spinner" style="margin:0 auto 1rem"></div><p>Chargement...</p></div>
                </div>
            </div>
        </div>

        <!-- ===== PANNEAU : AGENDA ===== -->
        <div id="panneau-agenda" class="panneau">
            <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem">
                <div>
                    <h1 class="page-titre">📆 Agenda</h1>
                    <p class="page-sous-titre">Événements affichés sur la page d'accueil (événements futurs uniquement)</p>
                </div>
                <button class="btn btn-primaire" onclick="ouvrirModalAjout('agenda')">
                    + Ajouter un événement
                </button>
            </div>
            <div class="tableau-conteneur">
                <div class="tableau-header">
                    <h3 class="tableau-titre">Événements à venir</h3>
                </div>
                <div id="tableau-agenda">
                    <div class="tableau-chargement"><div class="loader-spinner" style="margin:0 auto 1rem"></div><p>Chargement...</p></div>
                </div>
            </div>
        </div>

        <!-- ===== PANNEAU : GALERIE ===== -->
        <div id="panneau-galerie" class="panneau">
            <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem">
                <div>
                    <h1 class="page-titre">🖼️ Galerie</h1>
                    <p class="page-sous-titre">Photos affichées dans la section galerie de l'accueil (URL d'image)</p>
                </div>
                <button class="btn btn-primaire" onclick="ouvrirModalAjout('galerie')">
                    + Ajouter une photo
                </button>
            </div>
            <div class="tableau-conteneur">
                <div class="tableau-header">
                    <h3 class="tableau-titre">Photos de la galerie</h3>
                </div>
                <div id="tableau-galerie">
                    <div class="tableau-chargement"><div class="loader-spinner" style="margin:0 auto 1rem"></div><p>Chargement...</p></div>
                </div>
            </div>
        </div>

        <!-- ===== PANNEAU : INSTAGRAM ===== -->
        <div id="panneau-instagram" class="panneau">
            <div class="page-header" style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem">
                <div>
                    <h1 class="page-titre">📸 Instagram</h1>
                    <p class="page-sous-titre">Posts affichés dans la section Instagram de l'accueil (collez l'URL de l'image)</p>
                </div>
                <button class="btn btn-primaire" onclick="ouvrirModalAjout('instagram')">
                    + Ajouter un post
                </button>
            </div>
            <div class="tableau-conteneur">
                <div class="tableau-header">
                    <h3 class="tableau-titre">Posts Instagram</h3>
                </div>
                <div id="tableau-instagram">
                    <div class="tableau-chargement"><div class="loader-spinner" style="margin:0 auto 1rem"></div><p>Chargement...</p></div>
                </div>
            </div>
        </div>

    </main><!-- fin admin-contenu -->
</div><!-- fin admin-layout -->

<!-- Modal détail message -->
<div class="modal-overlay" id="modal-message" onclick="if(event.target===this) fermerModal('modal-message')">
    <div class="modal">
        <button class="modal-fermer" onclick="fermerModal('modal-message')">×</button>
        <h2 id="modal-message-titre">Message</h2>
        <div id="modal-message-corps"></div>
    </div>
</div>

<!-- Modal lien activation client -->
<div class="modal-overlay" id="modal-activation" onclick="if(event.target===this) fermerModal('modal-activation')">
    <div class="modal">
        <button class="modal-fermer" onclick="fermerModal('modal-activation')">×</button>
        <h2>✅ Compte créé</h2>
        <div id="modal-activation-corps"></div>
    </div>
</div>

<!-- ============================================================
     MODALES (formulaires CRUD)
     ============================================================ -->

<!-- Modal générique (réutilisée pour tous les formulaires) -->
<div class="modal-overlay" id="modal-formulaire" onclick="if(event.target===this) fermerModalFormulaire()">
    <div class="modal modal-large">
        <button class="modal-fermer" onclick="fermerModalFormulaire()">×</button>
        <h2 id="modal-formulaire-titre">Titre</h2>
        <div id="modal-formulaire-corps">
            <!-- Contenu injecté dynamiquement -->
        </div>
    </div>
</div>

<!-- Modal questions d'un quiz -->
<div class="modal-overlay" id="modal-questions" onclick="if(event.target===this) fermerModal('modal-questions')">
    <div class="modal modal-large">
        <button class="modal-fermer" onclick="fermerModal('modal-questions')">×</button>
        <h2 id="modal-questions-titre">Questions du quiz</h2>
        <div id="modal-questions-corps">
            <!-- Liste des questions + formulaire ajout -->
        </div>
    </div>
</div>

<!-- ============================================================
     JAVASCRIPT ADMIN
     ============================================================ -->
<script>
// URL de l'API (chemin depuis le dossier admin/)
const API_URL = '../api/index.php';

// ID en cours d'édition (null si ajout)
let idEnCoursEdition = null;

// ID du quiz actuellement ouvert dans les questions
let idQuizQuestions = null;

// ============================================================
// NAVIGATION ENTRE PANNEAUX
// ============================================================

function afficherPanneau(nom) {
    // Cacher tous les panneaux
    document.querySelectorAll('.panneau').forEach(p => p.classList.remove('actif'));

    // Activer le bon
    const panneau = document.getElementById('panneau-' + nom);
    if (panneau) {
        panneau.classList.add('actif');
    }

    // Mettre à jour la sidebar
    document.querySelectorAll('.sidebar-lien').forEach(lien => lien.classList.remove('actif'));
    event?.currentTarget?.classList.add('actif');

    // Charger les données du panneau
    switch (nom) {
        case 'sorties':       chargerTableauSorties();       break;
        case 'articles':      chargerTableauArticles();      break;
        case 'selection':     chargerTableauSelection();     break;
        case 'quiz':          chargerTableauQuiz();          break;
        case 'clients':       chargerTableauClients();       break;
        case 'reservations':  chargerTableauReservations();  break;
        case 'messages':      chargerMessages();             break;
        case 'agenda':        chargerTableauAgenda();        break;
        case 'galerie':       chargerTableauGalerie();       break;
        case 'instagram':     chargerTableauInstagram();     break;
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// ============================================================
// UTILITAIRES
// ============================================================

function afficherToast(message, type = 'info') {
    let conteneur = document.getElementById('toast-conteneur');
    if (!conteneur) {
        conteneur = document.createElement('div');
        conteneur.id = 'toast-conteneur';
        conteneur.className = 'toast-conteneur';
        document.body.appendChild(conteneur);
    }
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    const icones = { succes: '✅', erreur: '❌', info: 'ℹ️' };
    toast.innerHTML = `<span>${icones[type] || 'ℹ️'}</span> ${message}`;
    conteneur.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        toast.style.transition = 'all 0.3s ease';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

async function appelAPI(path, methode = 'GET', donnees = null) {
    try {
        const options = {
            method: methode,
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include'
        };
        if (donnees && methode !== 'GET') {
            options.body = JSON.stringify(donnees);
        }
        const reponse = await fetch(`${API_URL}?path=${path}`, options);
        return await reponse.json();
    } catch (e) {
        return { success: false, message: 'Erreur réseau' };
    }
}

function formaterDate(dateStr) {
    if (!dateStr) return '—';
    return new Date(dateStr).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

function fermerModalFormulaire() {
    document.getElementById('modal-formulaire').classList.remove('visible');
    idEnCoursEdition = null;
}

function fermerModal(id) {
    document.getElementById(id).classList.remove('visible');
}

// ============================================================
// GESTION : SORTIES
// ============================================================

async function chargerTableauSorties() {
    document.getElementById('tableau-sorties').innerHTML = `
        <div class="tableau-chargement">
            <div class="loader-spinner" style="margin:0 auto 1rem"></div>
            <p>Chargement...</p>
        </div>`;

    const res = await appelAPI('sorties');

    if (!res.success || res.data.length === 0) {
        document.getElementById('tableau-sorties').innerHTML = `
            <div class="tableau-chargement">
                <p>📚 Aucune sortie. <button class="btn btn-primaire btn-sm" onclick="ouvrirModalAjout('sortie')">+ Ajouter</button></p>
            </div>`;
        return;
    }

    const lignes = res.data.map(s => `
        <tr>
            <td>${s.titre}</td>
            <td>${s.auteur}</td>
            <td>${formaterDate(s.date_sortie)}</td>
            <td>${s.prix ? parseFloat(s.prix).toFixed(2) + ' €' : '—'}</td>
            <td>
                <div class="td-actions">
                    <button class="btn btn-secondaire btn-sm" onclick='ouvrirModalEdition("sortie", ${JSON.stringify(s)})'>✏️</button>
                    <button class="btn btn-danger btn-sm" onclick="confirmerSuppression('sortie', ${s.id}, '${s.titre.replace(/'/g, "\\'")}')">🗑️</button>
                </div>
            </td>
        </tr>
    `).join('');

    document.getElementById('tableau-sorties').innerHTML = `
        <table>
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Auteur</th>
                    <th>Date sortie</th>
                    <th>Prix</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>${lignes}</tbody>
        </table>`;
}

function ouvrirModalAjout(type) {
    idEnCoursEdition = null;
    const titres = {
        sortie:    '+ Ajouter une sortie manga',
        article:   '+ Rédiger un article',
        selection: '+ Ajouter un coup de cœur',
        quiz:      '+ Créer un quiz',
        client:    '+ Créer un compte client',
        agenda:    '+ Ajouter un événement',
        galerie:   '+ Ajouter une photo',
        instagram: '+ Ajouter un post Instagram'
    };

    document.getElementById('modal-formulaire-titre').textContent = titres[type] || 'Ajouter';
    document.getElementById('modal-formulaire-corps').innerHTML = getFormulaireHTML(type, null);
    document.getElementById('modal-formulaire').classList.add('visible');

    // Initialiser le sélecteur d'étoiles si présent
    if (type === 'selection') {
        initialiserEtoiles(0);
    }
}

function ouvrirModalEdition(type, donnees) {
    idEnCoursEdition = donnees.id;
    const titres = {
        sortie:    '✏️ Modifier la sortie',
        article:   '✏️ Modifier l\'article',
        selection: '✏️ Modifier le coup de cœur',
        quiz:      '✏️ Modifier le quiz',
        agenda:    '✏️ Modifier l\'événement'
    };

    document.getElementById('modal-formulaire-titre').textContent = titres[type] || 'Modifier';
    document.getElementById('modal-formulaire-corps').innerHTML = getFormulaireHTML(type, donnees);
    document.getElementById('modal-formulaire').classList.add('visible');

    // Initialiser le sélecteur d'étoiles avec la note existante
    if (type === 'selection' && donnees.note) {
        initialiserEtoiles(donnees.note);
    }
}

// Génère le HTML du formulaire selon le type
function getFormulaireHTML(type, donnees) {
    const d = donnees || {};

    if (type === 'sortie') {
        return `
            <form class="formulaire" onsubmit="soumettreFormulaire(event, 'sortie')">
                <div class="champ">
                    <label>Titre du manga *</label>
                    <input type="text" id="f-titre" value="${d.titre || ''}" placeholder="Ex: One Piece Tome 107" required>
                </div>
                <div class="champs-ligne">
                    <div class="champ">
                        <label>Auteur *</label>
                        <input type="text" id="f-auteur" value="${d.auteur || ''}" placeholder="Ex: Eiichiro Oda" required>
                    </div>
                    <div class="champ">
                        <label>Date de sortie *</label>
                        <input type="date" id="f-date" value="${d.date_sortie || ''}" required>
                    </div>
                </div>
                <div class="champs-ligne">
                    <div class="champ">
                        <label>Prix (€)</label>
                        <input type="number" id="f-prix" value="${d.prix || ''}" placeholder="6.99" step="0.01" min="0">
                    </div>
                    <div class="champ">
                        <label>URL Image (optionnel)</label>
                        <input type="url" id="f-image" value="${d.image || ''}" placeholder="https://...">
                    </div>
                </div>
                <div class="champ">
                    <label>Description</label>
                    <textarea id="f-description" placeholder="Résumé ou infos sur cette sortie...">${d.description || ''}</textarea>
                </div>
                <button type="submit" class="btn btn-primaire btn-block">
                    ${idEnCoursEdition ? '✅ Sauvegarder' : '+ Ajouter la sortie'}
                </button>
            </form>`;
    }

    if (type === 'article') {
        return `
            <form class="formulaire" onsubmit="soumettreFormulaire(event, 'article')">
                <div class="champ">
                    <label>Titre de l'article *</label>
                    <input type="text" id="f-titre" value="${d.titre || ''}" placeholder="Ex: Les 5 mangas de l'année" required>
                </div>
                <div class="champs-ligne">
                    <div class="champ">
                        <label>Auteur</label>
                        <input type="text" id="f-auteur" value="${d.auteur || "L'équipe Tsundoku"}" placeholder="L'équipe Tsundoku">
                    </div>
                    <div class="champ">
                        <label>Date de publication</label>
                        <input type="date" id="f-date" value="${d.date_publication || new Date().toISOString().split('T')[0]}">
                    </div>
                </div>
                <div class="champ">
                    <label>URL Image (optionnel)</label>
                    <input type="url" id="f-image" value="${d.image || ''}" placeholder="https://...">
                </div>
                <div class="champ">
                    <label>Contenu *</label>
                    <textarea id="f-contenu" rows="8" placeholder="Rédige ton article ici..." required>${d.contenu || ''}</textarea>
                </div>
                <div class="champ">
                    <label>Statut</label>
                    <div class="toggle-conteneur">
                        <label class="toggle">
                            <input type="checkbox" id="f-publie" ${d.publie ? 'checked' : ''}>
                            <span class="toggle-slider"></span>
                        </label>
                        <span style="color:var(--texte-gris); font-size:0.9rem">Publier immédiatement</span>
                    </div>
                </div>
                <button type="submit" class="btn btn-primaire btn-block">
                    ${idEnCoursEdition ? '✅ Sauvegarder' : '+ Publier l\'article'}
                </button>
            </form>`;
    }

    if (type === 'selection') {
        return `
            <form class="formulaire" onsubmit="soumettreFormulaire(event, 'selection')">
                <div class="champ">
                    <label>Titre du manga *</label>
                    <input type="text" id="f-titre-manga" value="${d.titre_manga || ''}" placeholder="Ex: Vinland Saga" required>
                </div>
                <div class="champs-ligne">
                    <div class="champ">
                        <label>Auteur *</label>
                        <input type="text" id="f-auteur" value="${d.auteur || ''}" placeholder="Ex: Makoto Yukimura" required>
                    </div>
                    <div class="champ">
                        <label>Recommandé par</label>
                        <input type="text" id="f-reviewer" value="${d.reviewer || "L'équipe"}" placeholder="L'équipe">
                    </div>
                </div>
                <div class="champ">
                    <label>Note *</label>
                    <div class="etoiles-selector" id="etoiles-selector">
                        <button type="button" class="etoile-btn" data-note="1" onclick="selectionnerEtoile(1)">★</button>
                        <button type="button" class="etoile-btn" data-note="2" onclick="selectionnerEtoile(2)">★</button>
                        <button type="button" class="etoile-btn" data-note="3" onclick="selectionnerEtoile(3)">★</button>
                        <button type="button" class="etoile-btn" data-note="4" onclick="selectionnerEtoile(4)">★</button>
                        <button type="button" class="etoile-btn" data-note="5" onclick="selectionnerEtoile(5)">★</button>
                    </div>
                    <input type="hidden" id="f-note" value="${d.note || '5'}" required>
                </div>
                <div class="champ">
                    <label>URL Image (optionnel)</label>
                    <input type="url" id="f-image" value="${d.image || ''}" placeholder="https://...">
                </div>
                <div class="champ">
                    <label>Commentaire</label>
                    <textarea id="f-commentaire" placeholder="Pourquoi tu recommandes ce manga...">${d.commentaire || ''}</textarea>
                </div>
                <button type="submit" class="btn btn-primaire btn-block">
                    ${idEnCoursEdition ? '✅ Sauvegarder' : '+ Ajouter le coup de cœur'}
                </button>
            </form>`;
    }

    if (type === 'quiz') {
        return `
            <form class="formulaire" onsubmit="soumettreFormulaire(event, 'quiz')">
                <div class="champ">
                    <label>Titre du quiz *</label>
                    <input type="text" id="f-titre-quiz" value="${d.titre || ''}" placeholder="Ex: Connais-tu One Piece ?" required>
                </div>
                <div class="champ">
                    <label>Description</label>
                    <textarea id="f-description-quiz" placeholder="Petite intro pour le quiz...">${d.description || ''}</textarea>
                </div>
                <div class="champ">
                    <label>Statut</label>
                    <div class="toggle-conteneur">
                        <label class="toggle">
                            <input type="checkbox" id="f-actif" ${d.actif ? 'checked' : ''}>
                            <span class="toggle-slider"></span>
                        </label>
                        <span style="color:var(--texte-gris); font-size:0.9rem">Activer ce quiz (désactive les autres)</span>
                    </div>
                </div>
                <button type="submit" class="btn btn-primaire btn-block">
                    ${idEnCoursEdition ? '✅ Sauvegarder' : '+ Créer le quiz'}
                </button>
            </form>`;
    }

    if (type === 'client') {
        return `
            <form class="formulaire" onsubmit="soumettreFormulaire(event, 'client')">
                <p style="color:var(--texte-gris); font-size:0.9rem; margin-bottom:1.2rem">
                    Un lien d'activation sera généré. Partagez-le en boutique (WhatsApp, SMS, etc.) pour que le client crée son mot de passe.
                </p>
                <div class="champs-ligne">
                    <div class="champ">
                        <label>Prénom *</label>
                        <input type="text" id="f-prenom" placeholder="Marie" required>
                    </div>
                    <div class="champ">
                        <label>Nom *</label>
                        <input type="text" id="f-nom" placeholder="Dupont" required>
                    </div>
                </div>
                <div class="champ">
                    <label>Email *</label>
                    <input type="email" id="f-email" placeholder="marie@exemple.com" required>
                </div>
                <div class="champ">
                    <label>Téléphone (optionnel)</label>
                    <input type="tel" id="f-telephone" placeholder="06 12 34 56 78">
                </div>
                <button type="submit" class="btn btn-primaire btn-block">
                    + Créer le compte et obtenir le lien
                </button>
            </form>`;
    }

    if (type === 'agenda') {
        return `
            <form class="formulaire" onsubmit="soumettreFormulaire(event, 'agenda')">
                <div class="champ">
                    <label>Titre de l'événement *</label>
                    <input type="text" id="f-titre" value="${d.titre || ''}" placeholder="Ex: Dédicace One Piece" required>
                </div>
                <div class="champs-ligne">
                    <div class="champ">
                        <label>Date et heure *</label>
                        <input type="datetime-local" id="f-date" value="${d.date_evenement ? d.date_evenement.replace(' ', 'T').slice(0,16) : ''}" required>
                    </div>
                    <div class="champ">
                        <label>Lieu</label>
                        <input type="text" id="f-lieu" value="${d.lieu || 'Tsundoku Toulon — 20 Rue Pierre Semard, Toulon'}" placeholder="Tsundoku Toulon...">
                    </div>
                </div>
                <div class="champ">
                    <label>Description</label>
                    <textarea id="f-description" placeholder="Détails de l'événement...">${d.description || ''}</textarea>
                </div>
                <div class="champ">
                    <label>URL Image (optionnel)</label>
                    <input type="url" id="f-image" value="${d.image || ''}" placeholder="https://...">
                </div>
                <div class="champ">
                    <label>Lien externe (optionnel)</label>
                    <input type="url" id="f-lien" value="${d.lien || ''}" placeholder="https://...">
                </div>
                <button type="submit" class="btn btn-primaire btn-block">
                    ${idEnCoursEdition ? '✅ Sauvegarder' : '+ Ajouter l\'événement'}
                </button>
            </form>`;
    }

    if (type === 'galerie') {
        return `
            <form class="formulaire" onsubmit="soumettreFormulaire(event, 'galerie')">
                <div class="champ">
                    <label>URL de l'image *</label>
                    <input type="url" id="f-url-image" placeholder="https://..." required>
                </div>
                <div class="champ">
                    <label>Légende (optionnel)</label>
                    <input type="text" id="f-legende" placeholder="Ex: La boutique en été">
                </div>
                <div class="champ">
                    <label>Ordre d'affichage (0 = premier)</label>
                    <input type="number" id="f-ordre" value="0" min="0">
                </div>
                <button type="submit" class="btn btn-primaire btn-block">+ Ajouter la photo</button>
            </form>`;
    }

    if (type === 'instagram') {
        return `
            <form class="formulaire" onsubmit="soumettreFormulaire(event, 'instagram')">
                <div class="champ">
                    <label>URL de l'image *</label>
                    <input type="url" id="f-url-image" placeholder="https://..." required>
                </div>
                <div class="champ">
                    <label>URL du post Instagram (optionnel)</label>
                    <input type="url" id="f-url-post" placeholder="https://instagram.com/p/...">
                </div>
                <div class="champ">
                    <label>Légende (optionnel)</label>
                    <input type="text" id="f-legende" placeholder="Texte du post">
                </div>
                <div class="champ">
                    <label>Ordre d'affichage (0 = premier)</label>
                    <input type="number" id="f-ordre" value="0" min="0">
                </div>
                <button type="submit" class="btn btn-primaire btn-block">+ Ajouter le post</button>
            </form>`;
    }

    return '<p>Type inconnu</p>';
}

// Soumettre un formulaire (ajouter ou modifier)
async function soumettreFormulaire(event, type) {
    event.preventDefault();
    const btn = event.target.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    let donnees = {};
    let path, action;

    if (type === 'sortie') {
        donnees = {
            titre: document.getElementById('f-titre').value,
            auteur: document.getElementById('f-auteur').value,
            date_sortie: document.getElementById('f-date').value,
            prix: document.getElementById('f-prix').value || null,
            image: document.getElementById('f-image').value || null,
            description: document.getElementById('f-description').value || null
        };
        path = 'sorties';
    } else if (type === 'article') {
        donnees = {
            titre: document.getElementById('f-titre').value,
            contenu: document.getElementById('f-contenu').value,
            auteur: document.getElementById('f-auteur').value,
            date_publication: document.getElementById('f-date').value,
            image: document.getElementById('f-image').value || null,
            publie: document.getElementById('f-publie').checked ? 1 : 0
        };
        path = 'articles';
    } else if (type === 'selection') {
        donnees = {
            titre_manga: document.getElementById('f-titre-manga').value,
            auteur: document.getElementById('f-auteur').value,
            reviewer: document.getElementById('f-reviewer').value,
            note: parseInt(document.getElementById('f-note').value),
            image: document.getElementById('f-image').value || null,
            commentaire: document.getElementById('f-commentaire').value || null
        };
        path = 'selection';
    } else if (type === 'quiz') {
        donnees = {
            titre: document.getElementById('f-titre-quiz').value,
            description: document.getElementById('f-description-quiz').value || null,
            actif: document.getElementById('f-actif').checked ? 1 : 0
        };
        path = 'quiz';
    } else if (type === 'client') {
        donnees = {
            prenom:    document.getElementById('f-prenom').value,
            nom:       document.getElementById('f-nom').value,
            email:     document.getElementById('f-email').value,
            telephone: document.getElementById('f-telephone').value || null
        };
        // Appel API différent (fichier client.php)
        const resClient = await fetchAPI('../api/client.php?action=admin_creer', 'POST', donnees);
        if (btn) btn.disabled = false;
        if (resClient.success) {
            fermerModalFormulaire();
            chargerTableauClients();
            // Afficher le lien d'activation
            afficherModalActivation(resClient.data, resClient.data.activation_url);
        } else {
            afficherToast(resClient.message || 'Erreur', 'erreur');
        }
        return;
    } else if (type === 'agenda') {
        donnees = {
            titre:          document.getElementById('f-titre').value,
            date_evenement: document.getElementById('f-date').value,
            lieu:           document.getElementById('f-lieu').value || null,
            description:    document.getElementById('f-description').value || null,
            image:          document.getElementById('f-image').value || null,
            lien:           document.getElementById('f-lien').value || null
        };
        if (idEnCoursEdition) donnees.id = idEnCoursEdition;
        const aAct = idEnCoursEdition ? 'edit' : 'add';
        const resA = await fetchAPI(`../api/contenu.php?type=agenda&action=${aAct}`, 'POST', donnees);
        if (btn) btn.disabled = false;
        if (resA.success) {
            afficherToast(resA.message || 'Succès !', 'succes');
            fermerModalFormulaire();
            chargerTableauAgenda();
        } else {
            afficherToast(resA.message || 'Erreur', 'erreur');
        }
        return;
    } else if (type === 'galerie') {
        donnees = {
            url_image: document.getElementById('f-url-image').value,
            legende:   document.getElementById('f-legende').value || null,
            ordre:     parseInt(document.getElementById('f-ordre').value) || 0
        };
        const resG = await fetchAPI('../api/contenu.php?type=galerie&action=add', 'POST', donnees);
        if (btn) btn.disabled = false;
        if (resG.success) {
            afficherToast(resG.message || 'Succès !', 'succes');
            fermerModalFormulaire();
            chargerTableauGalerie();
        } else {
            afficherToast(resG.message || 'Erreur', 'erreur');
        }
        return;
    } else if (type === 'instagram') {
        donnees = {
            url_image: document.getElementById('f-url-image').value,
            url_post:  document.getElementById('f-url-post').value || null,
            legende:   document.getElementById('f-legende').value || null,
            ordre:     parseInt(document.getElementById('f-ordre').value) || 0
        };
        const resI = await fetchAPI('../api/contenu.php?type=instagram&action=add', 'POST', donnees);
        if (btn) btn.disabled = false;
        if (resI.success) {
            afficherToast(resI.message || 'Succès !', 'succes');
            fermerModalFormulaire();
            chargerTableauInstagram();
        } else {
            afficherToast(resI.message || 'Erreur', 'erreur');
        }
        return;
    }

    // Ajouter l'ID si on édite (types classiques via api/index.php)
    if (idEnCoursEdition) {
        donnees.id = idEnCoursEdition;
        action = 'edit';
    } else {
        action = 'add';
    }

    const res = await appelAPI(`${path}&action=${action}`, 'POST', donnees);

    if (btn) btn.disabled = false;

    if (res.success) {
        afficherToast(res.message || 'Succès !', 'succes');
        fermerModalFormulaire();

        // Recharger le tableau correspondant
        const recharge = {
            sorties: chargerTableauSorties,
            articles: chargerTableauArticles,
            selection: chargerTableauSelection,
            quiz: chargerTableauQuiz
        };
        if (recharge[path]) recharge[path]();
    } else {
        afficherToast(res.message || 'Une erreur est survenue', 'erreur');
    }
}

// Confirmation et suppression
function confirmerSuppression(type, id, nom) {
    if (!confirm(`Supprimer "${nom}" ? Cette action est irréversible.`)) return;
    supprimerElement(type, id);
}

async function supprimerElement(type, id) {
    const chemins = { sortie: 'sorties', article: 'articles', selection: 'selection', quiz: 'quiz' };
    const path = chemins[type];

    const res = await appelAPI(`${path}&action=delete`, 'POST', { id });

    if (res.success) {
        afficherToast('Élément supprimé', 'succes');
        const recharge = {
            sorties: chargerTableauSorties,
            articles: chargerTableauArticles,
            selection: chargerTableauSelection,
            quiz: chargerTableauQuiz
        };
        if (recharge[path]) recharge[path]();
    } else {
        afficherToast(res.message || 'Erreur lors de la suppression', 'erreur');
    }
}

// ============================================================
// GESTION : ARTICLES
// ============================================================

async function chargerTableauArticles() {
    // Récupérer TOUS les articles (publiés + brouillons) via l'API admin
    // Note : l'API publique ne retourne que les publiés,
    // donc on récupère tous et on affiche le statut
    const res = await appelAPI('articles');

    if (!res.success || res.data.length === 0) {
        document.getElementById('tableau-articles').innerHTML = `
            <div class="tableau-chargement">
                <p>📰 Aucun article. <button class="btn btn-primaire btn-sm" onclick="ouvrirModalAjout('article')">+ Rédiger</button></p>
            </div>`;
        return;
    }

    const lignes = res.data.map(a => `
        <tr>
            <td>${a.titre}</td>
            <td>${a.auteur}</td>
            <td>${formaterDate(a.date_publication)}</td>
            <td>
                <span class="badge ${a.publie ? 'badge-bleu' : 'badge-rose'}">
                    ${a.publie ? '✅ Publié' : '📝 Brouillon'}
                </span>
            </td>
            <td>
                <div class="td-actions">
                    <button class="btn btn-secondaire btn-sm" onclick='ouvrirModalEdition("article", ${JSON.stringify(a)})'>✏️</button>
                    <button class="btn btn-danger btn-sm" onclick="confirmerSuppression('article', ${a.id}, '${a.titre.replace(/'/g, "\\'")}')">🗑️</button>
                </div>
            </td>
        </tr>
    `).join('');

    document.getElementById('tableau-articles').innerHTML = `
        <table>
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Auteur</th>
                    <th>Date</th>
                    <th>Statut</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>${lignes}</tbody>
        </table>`;
}

// ============================================================
// GESTION : SÉLECTION ÉQUIPE
// ============================================================

async function chargerTableauSelection() {
    const res = await appelAPI('selection');

    if (!res.success || res.data.length === 0) {
        document.getElementById('tableau-selection').innerHTML = `
            <div class="tableau-chargement">
                <p>⭐ Aucun coup de cœur. <button class="btn btn-primaire btn-sm" onclick="ouvrirModalAjout('selection')">+ Ajouter</button></p>
            </div>`;
        return;
    }

    const etoilesHtml = (note) => '★'.repeat(note) + '<span style="opacity:0.3">★</span>'.repeat(5 - note);

    const lignes = res.data.map(s => `
        <tr>
            <td>${s.titre_manga}</td>
            <td>${s.auteur}</td>
            <td>${s.reviewer}</td>
            <td style="color:var(--or)">${etoilesHtml(s.note)}</td>
            <td>
                <div class="td-actions">
                    <button class="btn btn-secondaire btn-sm" onclick='ouvrirModalEdition("selection", ${JSON.stringify(s)})'>✏️</button>
                    <button class="btn btn-danger btn-sm" onclick="confirmerSuppression('selection', ${s.id}, '${s.titre_manga.replace(/'/g, "\\'")}')">🗑️</button>
                </div>
            </td>
        </tr>
    `).join('');

    document.getElementById('tableau-selection').innerHTML = `
        <table>
            <thead>
                <tr>
                    <th>Manga</th>
                    <th>Auteur</th>
                    <th>Recommandé par</th>
                    <th>Note</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>${lignes}</tbody>
        </table>`;
}

// ============================================================
// GESTION : QUIZ
// ============================================================

async function chargerTableauQuiz() {
    const res = await appelAPI('quiz');

    // L'API retourne le quiz actif avec questions, on a besoin de tous les quiz
    // Pour le dashboard admin, on va récupérer les stats directement
    const statsRes = await appelAPI('stats');

    document.getElementById('tableau-quiz').innerHTML = `
        <div style="padding:1.5rem">
            <p style="color:var(--texte-gris); margin-bottom:1rem">
                ${statsRes.success ? statsRes.data.quiz + ' quiz créé(s) au total.' : 'Chargement...'}
                ${res.success && res.data ? '<span class="badge badge-bleu" style="margin-left:0.5rem">✅ Quiz actif : ' + res.data.titre + '</span>' : ''}
            </p>
            <p style="color:var(--texte-gris); font-size:0.9rem">
                💡 Pour gérer les quiz, utilisez phpMyAdmin ou les fonctions ci-dessous.
            </p>
            <div style="margin-top:1.5rem; display:flex; gap:1rem; flex-wrap:wrap;">
                <button class="btn btn-primaire btn-sm" onclick="ouvrirModalAjout('quiz')">
                    + Créer un quiz
                </button>
                ${res.success && res.data ? `
                <button class="btn btn-secondaire btn-sm" onclick="ouvrirGestionQuestions(${res.data.id}, '${res.data.titre.replace(/'/g, "\\'")}')">
                    ❓ Gérer les questions (quiz actif)
                </button>
                ` : ''}
            </div>
        </div>`;
}

// Ouvrir la gestion des questions d'un quiz
async function ouvrirGestionQuestions(idQuiz, titreQuiz) {
    idQuizQuestions = idQuiz;
    document.getElementById('modal-questions-titre').textContent = `❓ Questions : ${titreQuiz}`;
    document.getElementById('modal-questions').classList.add('visible');
    chargerQuestions(idQuiz);
}

async function chargerQuestions(idQuiz) {
    const res = await appelAPI('quiz');
    const questions = (res.success && res.data && res.data.id == idQuiz) ? res.data.questions : [];

    const listeHtml = questions.length === 0
        ? '<p style="color:var(--texte-gris); margin-bottom:1.5rem">Aucune question pour ce quiz.</p>'
        : questions.map((q, i) => `
            <div style="background:rgba(255,255,255,0.04); border-radius:8px; padding:1rem; margin-bottom:0.8rem; border:1px solid rgba(255,64,129,0.15);">
                <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                    <p style="color:var(--texte-blanc); font-weight:700; margin-bottom:0.5rem">${i+1}. ${q.question}</p>
                    <button class="btn btn-danger btn-sm" onclick="supprimerQuestion(${q.id})">🗑️</button>
                </div>
                <p style="color:var(--texte-gris); font-size:0.85rem">
                    A: ${q.reponse_a} · B: ${q.reponse_b}
                    ${q.reponse_c ? '· C: ' + q.reponse_c : ''}
                    ${q.reponse_d ? '· D: ' + q.reponse_d : ''}
                </p>
                <p style="color:var(--rose-clair); font-size:0.82rem; margin-top:0.3rem">
                    ✅ Bonne réponse : ${q.bonne_reponse}
                </p>
            </div>
        `).join('');

    document.getElementById('modal-questions-corps').innerHTML = `
        ${listeHtml}
        <div style="border-top:1px solid rgba(255,255,255,0.08); padding-top:1.5rem; margin-top:1rem">
            <h3 style="font-size:1.2rem; color:var(--texte-blanc); margin-bottom:1rem">+ Ajouter une question</h3>
            <form class="formulaire" onsubmit="ajouterQuestion(event)">
                <div class="champ">
                    <label>Question *</label>
                    <input type="text" id="q-question" placeholder="Ex: Quel est le vrai nom de Naruto ?" required>
                </div>
                <div class="champs-ligne">
                    <div class="champ">
                        <label>Réponse A *</label>
                        <input type="text" id="q-rep-a" placeholder="Option A" required>
                    </div>
                    <div class="champ">
                        <label>Réponse B *</label>
                        <input type="text" id="q-rep-b" placeholder="Option B" required>
                    </div>
                </div>
                <div class="champs-ligne">
                    <div class="champ">
                        <label>Réponse C (optionnel)</label>
                        <input type="text" id="q-rep-c" placeholder="Option C">
                    </div>
                    <div class="champ">
                        <label>Réponse D (optionnel)</label>
                        <input type="text" id="q-rep-d" placeholder="Option D">
                    </div>
                </div>
                <div class="champ">
                    <label>Bonne réponse *</label>
                    <select id="q-bonne" required>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primaire btn-block">+ Ajouter la question</button>
            </form>
        </div>`;
}

async function ajouterQuestion(event) {
    event.preventDefault();
    const btn = event.target.querySelector('button[type="submit"]');
    if (btn) btn.disabled = true;

    const donnees = {
        id_quiz: idQuizQuestions,
        question: document.getElementById('q-question').value,
        reponse_a: document.getElementById('q-rep-a').value,
        reponse_b: document.getElementById('q-rep-b').value,
        reponse_c: document.getElementById('q-rep-c').value || null,
        reponse_d: document.getElementById('q-rep-d').value || null,
        bonne_reponse: document.getElementById('q-bonne').value
    };

    const res = await appelAPI('quiz&action=add_question', 'POST', donnees);

    if (btn) btn.disabled = false;

    if (res.success) {
        afficherToast('Question ajoutée !', 'succes');
        chargerQuestions(idQuizQuestions);
    } else {
        afficherToast(res.message || 'Erreur', 'erreur');
    }
}

async function supprimerQuestion(id) {
    if (!confirm('Supprimer cette question ?')) return;
    const res = await appelAPI('quiz&action=delete_question', 'POST', { id });
    if (res.success) {
        afficherToast('Question supprimée', 'succes');
        chargerQuestions(idQuizQuestions);
    } else {
        afficherToast('Erreur lors de la suppression', 'erreur');
    }
}

// ============================================================
// SÉLECTEUR D'ÉTOILES
// ============================================================

function initialiserEtoiles(noteInitiale) {
    // Mettre les étoiles à jour après que le DOM est rendu
    setTimeout(() => {
        selectionnerEtoile(noteInitiale || 5);
    }, 50);
}

function selectionnerEtoile(note) {
    document.getElementById('f-note').value = note;
    document.querySelectorAll('.etoile-btn').forEach(btn => {
        const n = parseInt(btn.dataset.note);
        btn.classList.toggle('active', n <= note);
    });
}

// ============================================================
// HELPER : appel API vers fichiers séparés (client.php, etc.)
// ============================================================

async function fetchAPI(url, methode = 'GET', donnees = null) {
    try {
        const options = {
            method: methode,
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include'
        };
        if (donnees && methode !== 'GET') {
            options.body = JSON.stringify(donnees);
        }
        const res = await fetch(url, options);
        return await res.json();
    } catch (e) {
        return { success: false, message: 'Erreur réseau' };
    }
}

// ============================================================
// GESTION : CLIENTS
// ============================================================

async function chargerTableauClients() {
    document.getElementById('tableau-clients').innerHTML = `
        <div class="tableau-chargement"><div class="loader-spinner" style="margin:0 auto 1rem"></div><p>Chargement...</p></div>`;

    const res = await fetchAPI('../api/client.php?action=admin_liste');

    if (!res.success || res.data.length === 0) {
        document.getElementById('tableau-clients').innerHTML = `
            <div class="tableau-chargement">
                <p>👥 Aucun client. <button class="btn btn-primaire btn-sm" onclick="ouvrirModalAjout('client')">+ Créer un compte</button></p>
            </div>`;
        return;
    }

    const lignes = res.data.map(c => `
        <tr>
            <td>
                <strong style="color:var(--texte-blanc)">${c.prenom} ${c.nom}</strong><br>
                <span style="font-size:0.82rem; color:var(--texte-gris)">${c.email}</span>
            </td>
            <td>${c.telephone || '—'}</td>
            <td>
                <span class="badge ${c.actif ? 'badge-bleu' : 'badge-rose'}">
                    ${c.actif ? '✅ Actif' : '⏳ En attente'}
                </span>
            </td>
            <td>${c.nb_reservations_actives}</td>
            <td>
                <div style="display:flex; align-items:center; gap:0.5rem">
                    <span style="font-family:'Bebas Neue'; font-size:1.4rem; color:var(--rose)">${c.points_fidelite}</span>
                    <div style="display:flex; flex-direction:column; gap:0.25rem">
                        <button class="btn btn-secondaire btn-sm" style="padding:0.2rem 0.5rem; font-size:0.75rem" onclick="modifierPoints(${c.id}, 'add', 1)">+1</button>
                        <button class="btn btn-danger btn-sm" style="padding:0.2rem 0.5rem; font-size:0.75rem" onclick="modifierPoints(${c.id}, 'sub', 1)">-1</button>
                    </div>
                </div>
            </td>
            <td>
                <div class="td-actions">
                    <button class="btn btn-secondaire btn-sm" onclick="ouvrirModalPoints(${c.id}, '${c.prenom} ${c.nom}', ${c.points_fidelite})">🎁 Points</button>
                </div>
            </td>
        </tr>
    `).join('');

    document.getElementById('tableau-clients').innerHTML = `
        <table>
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Téléphone</th>
                    <th>Statut</th>
                    <th>Réservations</th>
                    <th>Points fidélité</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>${lignes}</tbody>
        </table>`;
}

async function modifierPoints(idClient, operation, nb) {
    const res = await fetchAPI('../api/client.php?action=admin_points', 'POST', { id: idClient, operation, points: nb });
    if (res.success) {
        afficherToast(`Points mis à jour : ${res.data.points} pts`, 'succes');
        chargerTableauClients();
    } else {
        afficherToast(res.message || 'Erreur', 'erreur');
    }
}

function ouvrirModalPoints(id, nom, pointsActuels) {
    document.getElementById('modal-formulaire-titre').textContent = `🎁 Points fidélité — ${nom}`;
    document.getElementById('modal-formulaire-corps').innerHTML = `
        <p style="color:var(--texte-gris); margin-bottom:1.5rem">Points actuels : <strong style="color:var(--rose); font-size:1.4rem">${pointsActuels}</strong></p>
        <div class="champs-ligne" style="margin-bottom:1.2rem">
            <button class="btn btn-primaire" onclick="modifierPoints(${id}, 'add', 5); fermerModalFormulaire()">+5 points</button>
            <button class="btn btn-primaire" onclick="modifierPoints(${id}, 'add', 10); fermerModalFormulaire()">+10 points</button>
        </div>
        <div class="champs-ligne" style="margin-bottom:1.2rem">
            <button class="btn btn-danger" onclick="modifierPoints(${id}, 'sub', 5); fermerModalFormulaire()">-5 points</button>
            <button class="btn btn-danger" onclick="modifierPoints(${id}, 'sub', 10); fermerModalFormulaire()">-10 points</button>
        </div>
        <hr style="border-color:rgba(255,255,255,0.08); margin:1.5rem 0">
        <div class="champ">
            <label>Définir un montant précis</label>
            <div style="display:flex; gap:0.8rem">
                <input type="number" id="pts-custom" value="${pointsActuels}" min="0" style="flex:1">
                <button class="btn btn-secondaire" onclick="modifierPoints(${id}, 'set', parseInt(document.getElementById('pts-custom').value)); fermerModalFormulaire()">Appliquer</button>
            </div>
        </div>`;
    idEnCoursEdition = null;
    document.getElementById('modal-formulaire').classList.add('visible');
}

function afficherModalActivation(data, url) {
    document.getElementById('modal-activation-corps').innerHTML = `
        <p style="color:var(--texte-gris); margin-bottom:1.5rem">
            Le compte a été créé. Partagez ce lien avec le client (valable 7 jours) :
        </p>
        <div style="background:rgba(255,255,255,0.05); border:1px solid var(--border); border-radius:8px; padding:1rem; word-break:break-all; font-family:monospace; font-size:0.85rem; color:var(--rose-clair); margin-bottom:1.2rem">
            ${url}
        </div>
        <button class="btn btn-primaire btn-block" onclick="navigator.clipboard.writeText('${url.replace(/'/g, "\\'")}').then(() => afficherToast('Lien copié !', 'succes'))">
            📋 Copier le lien
        </button>
        <p style="color:var(--texte-gris); font-size:0.82rem; margin-top:1rem">
            ⏰ Expire le ${new Date(data.expiry).toLocaleDateString('fr-FR')}
        </p>`;
    document.getElementById('modal-activation').classList.add('visible');
}

// ============================================================
// GESTION : RÉSERVATIONS
// ============================================================

let toutesLesResas = [];

async function chargerTableauReservations() {
    document.getElementById('tableau-reservations').innerHTML = `
        <div class="tableau-chargement"><div class="loader-spinner" style="margin:0 auto 1rem"></div><p>Chargement...</p></div>`;

    const res = await fetchAPI('../api/reservations.php?action=admin_liste');

    if (!res.success) {
        document.getElementById('tableau-reservations').innerHTML = `<div class="tableau-chargement"><p>❌ ${res.message}</p></div>`;
        return;
    }

    toutesLesResas = res.data;
    afficherResasFiltrees(document.querySelector('.filtre-resa.actif')?.dataset?.filtre || 'tous');
}

function filtrerResa(filtre, btn) {
    document.querySelectorAll('.filtre-resa').forEach(b => b.classList.remove('actif'));
    if (btn) { btn.classList.add('actif'); btn.dataset.filtre = filtre; }
    afficherResasFiltrees(filtre);
}

function afficherResasFiltrees(filtre) {
    const data = filtre === 'tous' ? toutesLesResas : toutesLesResas.filter(r => r.statut === filtre);

    if (data.length === 0) {
        document.getElementById('tableau-reservations').innerHTML = `<div class="tableau-chargement"><p>Aucune réservation pour ce filtre.</p></div>`;
        return;
    }

    const aujourd = new Date().toISOString().split('T')[0];
    const demain  = new Date(Date.now() + 86400000).toISOString().split('T')[0];

    const lignes = data.map(r => {
        const urgence = r.statut === 'en_attente' && r.date_limite <= demain ? ' style="background:rgba(255,64,129,0.08)"' : '';
        const statutBadge = {
            en_attente: '<span class="badge statut-en_attente">En attente</span>',
            prete:      '<span class="badge statut-prete">Prête</span>',
            recuperee:  '<span class="badge statut-recuperee">Récupérée</span>',
            annulee:    '<span class="badge statut-annulee">Annulée</span>',
            expiree:    '<span class="badge statut-expiree">Expirée</span>'
        }[r.statut] || r.statut;

        return `
        <tr${urgence}>
            <td>${r.prenom} ${r.nom}<br><span style="font-size:0.8rem;color:var(--texte-gris)">${r.email}</span></td>
            <td>
                <strong>${r.titre_manga}</strong>
                ${r.tome ? '<br><span style="font-size:0.8rem;color:var(--texte-gris)">T.' + r.tome + '</span>' : ''}
                ${r.auteur ? '<br><span style="font-size:0.8rem;color:var(--texte-gris)">' + r.auteur + '</span>' : ''}
            </td>
            <td>${statutBadge}</td>
            <td style="${r.date_limite <= aujourd && r.statut === 'en_attente' ? 'color:var(--rose)' : ''}">${formaterDate(r.date_limite)}</td>
            <td>
                <select class="select-statut" onchange="changerStatutResa(${r.id}, this.value)" style="background:var(--fond-card); color:var(--texte-creme); border:1px solid var(--border); border-radius:6px; padding:0.3rem 0.5rem; font-size:0.82rem">
                    <option value="en_attente" ${r.statut==='en_attente'?'selected':''}>En attente</option>
                    <option value="prete"      ${r.statut==='prete'?'selected':''}>Prête</option>
                    <option value="recuperee"  ${r.statut==='recuperee'?'selected':''}>Récupérée</option>
                    <option value="annulee"    ${r.statut==='annulee'?'selected':''}>Annulée</option>
                    <option value="expiree"    ${r.statut==='expiree'?'selected':''}>Expirée</option>
                </select>
            </td>
        </tr>`;
    }).join('');

    document.getElementById('tableau-reservations').innerHTML = `
        <table>
            <thead>
                <tr>
                    <th>Client</th>
                    <th>Manga</th>
                    <th>Statut</th>
                    <th>Limite</th>
                    <th>Changer statut</th>
                </tr>
            </thead>
            <tbody>${lignes}</tbody>
        </table>`;
}

async function changerStatutResa(id, statut) {
    const res = await fetchAPI('../api/reservations.php?action=admin_statut', 'POST', { id, statut });
    if (res.success) {
        afficherToast('Statut mis à jour', 'succes');
        // Mettre à jour localement sans recharger
        const idx = toutesLesResas.findIndex(r => r.id == id);
        if (idx >= 0) toutesLesResas[idx].statut = statut;
    } else {
        afficherToast(res.message || 'Erreur', 'erreur');
        chargerTableauReservations();
    }
}

// ============================================================
// GESTION : MESSAGES CONTACT
// ============================================================

async function chargerMessages() {
    document.getElementById('tableau-messages').innerHTML = `
        <div class="tableau-chargement"><div class="loader-spinner" style="margin:0 auto 1rem"></div><p>Chargement...</p></div>`;

    const res = await fetchAPI('../api/contact.php?action=admin_liste');

    if (!res.success || res.data.length === 0) {
        document.getElementById('tableau-messages').innerHTML = `<div class="tableau-chargement"><p>✉️ Aucun message reçu.</p></div>`;
        return;
    }

    const lignes = res.data.map(m => `
        <tr style="${!m.lu ? 'font-weight:700' : 'opacity:0.7'}">
            <td>
                ${!m.lu ? '<span style="color:var(--rose); margin-right:0.4rem">●</span>' : ''}
                ${m.prenom || ''} <strong>${m.nom}</strong>
            </td>
            <td>${m.email}</td>
            <td>${m.sujet || '—'}</td>
            <td>${formaterDate(m.created_at)}</td>
            <td>
                <div class="td-actions">
                    <button class="btn btn-secondaire btn-sm" onclick="voirMessage(${JSON.stringify(m).replace(/"/g, '&quot;')})">👁️ Voir</button>
                    ${!m.lu ? `<button class="btn btn-secondaire btn-sm" onclick="marquerLu(${m.id}, this)">✓ Lu</button>` : ''}
                </div>
            </td>
        </tr>
    `).join('');

    document.getElementById('tableau-messages').innerHTML = `
        <table>
            <thead>
                <tr>
                    <th>Expéditeur</th>
                    <th>Email</th>
                    <th>Sujet</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>${lignes}</tbody>
        </table>`;
}

function voirMessage(m) {
    document.getElementById('modal-message-titre').textContent = m.sujet || 'Message de ' + m.nom;
    document.getElementById('modal-message-corps').innerHTML = `
        <p style="color:var(--texte-gris); font-size:0.88rem; margin-bottom:1.5rem">
            De : <strong style="color:var(--texte-blanc)">${m.prenom || ''} ${m.nom}</strong>
            &lt;<a href="mailto:${m.email}" style="color:var(--rose)">${m.email}</a>&gt;
            · ${formaterDate(m.created_at)}
        </p>
        <div style="background:rgba(255,255,255,0.04); border-radius:8px; padding:1.2rem; border:1px solid var(--border); white-space:pre-wrap; line-height:1.7; color:var(--texte-creme)">
            ${m.message}
        </div>
        ${!m.lu ? `<button class="btn btn-secondaire btn-block" style="margin-top:1rem" onclick="marquerLu(${m.id}); fermerModal('modal-message')">✓ Marquer comme lu</button>` : ''}`;
    document.getElementById('modal-message').classList.add('visible');
    if (!m.lu) marquerLu(m.id);
}

async function marquerLu(id, btn) {
    const res = await fetchAPI('../api/contact.php?action=admin_lu', 'POST', { id });
    if (res.success) {
        afficherToast('Marqué comme lu', 'succes');
        chargerMessages();
    }
}

// ============================================================
// GESTION : AGENDA
// ============================================================

async function chargerTableauAgenda() {
    document.getElementById('tableau-agenda').innerHTML = `
        <div class="tableau-chargement"><div class="loader-spinner" style="margin:0 auto 1rem"></div><p>Chargement...</p></div>`;

    const res = await fetchAPI('../api/contenu.php?type=agenda&action=get');

    if (!res.success || res.data.length === 0) {
        document.getElementById('tableau-agenda').innerHTML = `
            <div class="tableau-chargement">
                <p>📆 Aucun événement. <button class="btn btn-primaire btn-sm" onclick="ouvrirModalAjout('agenda')">+ Ajouter</button></p>
            </div>`;
        return;
    }

    const lignes = res.data.map(e => `
        <tr>
            <td>${formaterDateHeure(e.date_evenement)}</td>
            <td><strong>${e.titre}</strong></td>
            <td style="font-size:0.85rem; color:var(--texte-gris)">${e.lieu || '—'}</td>
            <td style="font-size:0.85rem; color:var(--texte-gris); max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap">${e.description || '—'}</td>
            <td>
                <div class="td-actions">
                    <button class="btn btn-secondaire btn-sm" onclick='ouvrirModalEdition("agenda", ${JSON.stringify(e)})'>✏️</button>
                    <button class="btn btn-danger btn-sm" onclick="supprimerContenu('agenda', ${e.id}, '${e.titre.replace(/'/g, "\\'")}')">🗑️</button>
                </div>
            </td>
        </tr>
    `).join('');

    document.getElementById('tableau-agenda').innerHTML = `
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Événement</th>
                    <th>Lieu</th>
                    <th>Description</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>${lignes}</tbody>
        </table>`;
}

function formaterDateHeure(dateStr) {
    if (!dateStr) return '—';
    return new Date(dateStr).toLocaleString('fr-FR', { day:'2-digit', month:'2-digit', year:'numeric', hour:'2-digit', minute:'2-digit' });
}

// ============================================================
// GESTION : GALERIE
// ============================================================

async function chargerTableauGalerie() {
    document.getElementById('tableau-galerie').innerHTML = `
        <div class="tableau-chargement"><div class="loader-spinner" style="margin:0 auto 1rem"></div><p>Chargement...</p></div>`;

    const res = await fetchAPI('../api/contenu.php?type=galerie&action=get');

    if (!res.success || res.data.length === 0) {
        document.getElementById('tableau-galerie').innerHTML = `
            <div class="tableau-chargement">
                <p>🖼️ Aucune photo. <button class="btn btn-primaire btn-sm" onclick="ouvrirModalAjout('galerie')">+ Ajouter</button></p>
            </div>`;
        return;
    }

    const lignes = res.data.map(g => `
        <tr>
            <td>
                <img src="${g.url_image}" alt="${g.legende || ''}" style="width:64px; height:48px; object-fit:cover; border-radius:6px; border:1px solid var(--border)" onerror="this.style.display='none'">
            </td>
            <td style="font-size:0.85rem; max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap">
                <a href="${g.url_image}" target="_blank" style="color:var(--rose-clair); font-size:0.75rem">${g.url_image.substring(0,50)}...</a>
            </td>
            <td>${g.legende || '—'}</td>
            <td>${g.ordre}</td>
            <td>
                <button class="btn btn-danger btn-sm" onclick="supprimerContenu('galerie', ${g.id}, 'cette photo')">🗑️</button>
            </td>
        </tr>
    `).join('');

    document.getElementById('tableau-galerie').innerHTML = `
        <table>
            <thead>
                <tr>
                    <th>Aperçu</th>
                    <th>URL</th>
                    <th>Légende</th>
                    <th>Ordre</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>${lignes}</tbody>
        </table>`;
}

// ============================================================
// GESTION : INSTAGRAM
// ============================================================

async function chargerTableauInstagram() {
    document.getElementById('tableau-instagram').innerHTML = `
        <div class="tableau-chargement"><div class="loader-spinner" style="margin:0 auto 1rem"></div><p>Chargement...</p></div>`;

    const res = await fetchAPI('../api/contenu.php?type=instagram&action=get');

    if (!res.success || res.data.length === 0) {
        document.getElementById('tableau-instagram').innerHTML = `
            <div class="tableau-chargement">
                <p>📸 Aucun post. <button class="btn btn-primaire btn-sm" onclick="ouvrirModalAjout('instagram')">+ Ajouter</button></p>
            </div>`;
        return;
    }

    const lignes = res.data.map(p => `
        <tr>
            <td>
                <img src="${p.url_image}" alt="${p.legende || ''}" style="width:64px; height:64px; object-fit:cover; border-radius:6px; border:1px solid var(--border)" onerror="this.style.display='none'">
            </td>
            <td style="font-size:0.82rem; color:var(--texte-gris)">${p.legende || '—'}</td>
            <td>
                ${p.url_post ? `<a href="${p.url_post}" target="_blank" class="btn btn-secondaire btn-sm">↗ Post</a>` : '—'}
            </td>
            <td>${p.ordre}</td>
            <td>
                <button class="btn btn-danger btn-sm" onclick="supprimerContenu('instagram', ${p.id}, 'ce post')">🗑️</button>
            </td>
        </tr>
    `).join('');

    document.getElementById('tableau-instagram').innerHTML = `
        <table>
            <thead>
                <tr>
                    <th>Image</th>
                    <th>Légende</th>
                    <th>Lien post</th>
                    <th>Ordre</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>${lignes}</tbody>
        </table>`;
}

// Suppression générique pour les contenus (agenda, galerie, instagram)
async function supprimerContenu(type, id, nom) {
    if (!confirm(`Supprimer "${nom}" ? Cette action est irréversible.`)) return;

    const res = await fetchAPI(`../api/contenu.php?type=${type}&action=delete`, 'POST', { id });

    if (res.success) {
        afficherToast('Supprimé', 'succes');
        const recharge = { agenda: chargerTableauAgenda, galerie: chargerTableauGalerie, instagram: chargerTableauInstagram };
        if (recharge[type]) recharge[type]();
    } else {
        afficherToast(res.message || 'Erreur', 'erreur');
    }
}

// ============================================================
// DÉCONNEXION
// ============================================================

async function seDeconnecter() {
    await fetch(`${API_URL}?path=logout`, { method: 'POST', credentials: 'include' });
    window.location.href = '../index.html';
}
</script>

</body>
</html>
