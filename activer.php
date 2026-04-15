<?php
// ============================================================
// TSUNDOKU TOULON — Activation de compte client
// URL : activer.php?token=XXXX (envoyé par l'équipe en boutique)
// ============================================================

session_start();
require_once __DIR__ . '/database/connect.php';

$token  = trim($_GET['token'] ?? '');
$erreur = null;
$succes = false;
$client = null;

// --- Vérifier le token ---
if (empty($token)) {
    $erreur = 'Lien d\'activation invalide ou manquant.';
} else {
    $stmt = $pdo->prepare("SELECT * FROM clients WHERE token_activation = ? LIMIT 1");
    $stmt->execute([$token]);
    $client = $stmt->fetch();

    if (!$client) {
        $erreur = 'Ce lien d\'activation est invalide. Il a peut-être déjà été utilisé.';
    } elseif ($client['actif']) {
        $erreur = 'Ce compte est déjà activé. Connectez-vous depuis votre espace personnel.';
    } elseif ($client['token_expiry'] && new DateTime() > new DateTime($client['token_expiry'])) {
        $erreur = 'Ce lien a expiré. Contactez l\'équipe Tsundoku en boutique pour obtenir un nouveau lien.';
    }
}

// --- Traitement du formulaire (définir le mot de passe) ---
$erreurForm = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $client && !$erreur) {
    $mdp         = $_POST['mdpasse']         ?? '';
    $mdpConfirm  = $_POST['mdpasse_confirm'] ?? '';

    if (strlen($mdp) < 8) {
        $erreurForm = 'Le mot de passe doit contenir au moins 8 caractères.';
    } elseif ($mdp !== $mdpConfirm) {
        $erreurForm = 'Les mots de passe ne correspondent pas.';
    } else {
        // Activer le compte et définir le mot de passe
        $hash = password_hash($mdp, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("
            UPDATE clients
            SET mdpasse = ?, token_activation = NULL, token_expiry = NULL, actif = 1
            WHERE id = ?
        ");
        $stmt->execute([$hash, $client['id']]);
        $succes = true;
    }
}

$prenom = $client ? htmlspecialchars($client['prenom'], ENT_QUOTES, 'UTF-8') : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activation de compte — Tsundoku Toulon</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Zen+Kaku+Gothic+New:wght@400;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --rose: #FF4081;
            --bleu: #0047FF;
            --fond: #0F0A14;
            --card: rgba(255,255,255,0.04);
            --border: rgba(255,255,255,0.08);
            --text: #F8F4FF;
            --muted: #9E90BC;
            --radius: 8px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Zen Kaku Gothic New', sans-serif;
            background: var(--fond);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .carte {
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 2.5rem;
            max-width: 440px;
            width: 100%;
            text-align: center;
        }
        .logo {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 1.6rem;
            letter-spacing: 3px;
            background: linear-gradient(135deg, var(--rose), var(--bleu));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.3rem;
        }
        .sous-logo { color: var(--muted); font-size: 0.85rem; margin-bottom: 2rem; }
        h1 { font-family: 'Bebas Neue', sans-serif; font-size: 1.8rem; margin-bottom: 0.5rem; }
        p { color: var(--muted); font-size: 0.9rem; line-height: 1.6; margin-bottom: 1rem; }
        .alerte-erreur {
            background: rgba(244,67,54,0.1);
            border: 1px solid rgba(244,67,54,0.3);
            border-radius: var(--radius);
            padding: 1rem;
            color: #ef9a9a;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }
        .alerte-succes {
            background: rgba(76,175,80,0.1);
            border: 1px solid rgba(76,175,80,0.3);
            border-radius: var(--radius);
            padding: 1rem;
            color: #81c784;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
        }
        .form-group { text-align: left; margin-bottom: 1.2rem; }
        label { display: block; font-size: 0.85rem; color: var(--muted); margin-bottom: 0.4rem; }
        input[type=password] {
            width: 100%;
            background: rgba(255,255,255,0.05);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            color: var(--text);
            padding: 0.75rem 1rem;
            font-family: inherit;
            font-size: 0.95rem;
            transition: border-color 150ms ease;
        }
        input[type=password]:focus {
            outline: none;
            border-color: var(--rose);
            box-shadow: 0 0 0 3px rgba(255,64,129,0.12);
        }
        .btn {
            width: 100%;
            padding: 0.8rem;
            background: linear-gradient(135deg, var(--rose), var(--bleu));
            color: white;
            border: none;
            border-radius: var(--radius);
            font-family: inherit;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: opacity 150ms ease;
            margin-top: 0.5rem;
        }
        .btn:hover { opacity: 0.9; }
        .lien-retour {
            display: inline-block;
            margin-top: 1.5rem;
            color: var(--rose);
            text-decoration: none;
            font-size: 0.9rem;
        }
        .icone { font-size: 3rem; display: block; margin-bottom: 1rem; }
        .exigences { font-size: 0.8rem; color: var(--muted); margin-top: 0.5rem; }
    </style>
</head>
<body>
<div class="carte">
    <div class="logo">TSUNDOKU TOULON</div>
    <p class="sous-logo">Librairie manga indépendante</p>

    <?php if ($succes): ?>
        <!-- ===== COMPTE ACTIVÉ ===== -->
        <span class="icone">🎉</span>
        <h1>Compte activé !</h1>
        <div class="alerte-succes">
            Bienvenue <?= $prenom ?> ! Votre compte est maintenant actif. Vous pouvez vous connecter.
        </div>
        <a href="index.html#mon-espace" class="btn" style="text-decoration:none; display:block; text-align:center; padding:0.8rem;">
            Accéder à mon espace →
        </a>

    <?php elseif ($erreur): ?>
        <!-- ===== ERREUR TOKEN ===== -->
        <span class="icone">❌</span>
        <h1>Lien invalide</h1>
        <div class="alerte-erreur"><?= htmlspecialchars($erreur, ENT_QUOTES, 'UTF-8') ?></div>
        <a href="index.html" class="lien-retour">← Retour au site</a>

    <?php else: ?>
        <!-- ===== FORMULAIRE CRÉATION MOT DE PASSE ===== -->
        <span class="icone">🔐</span>
        <h1>Bienvenue <?= $prenom ?> !</h1>
        <p>Choisissez un mot de passe pour activer votre compte Tsundoku Toulon.</p>

        <?php if ($erreurForm): ?>
            <div class="alerte-erreur"><?= htmlspecialchars($erreurForm, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" action="activer.php?token=<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <div class="form-group">
                <label for="mdpasse">Nouveau mot de passe</label>
                <input type="password" id="mdpasse" name="mdpasse" placeholder="Minimum 8 caractères" required>
            </div>
            <div class="form-group">
                <label for="mdpasse_confirm">Confirmer le mot de passe</label>
                <input type="password" id="mdpasse_confirm" name="mdpasse_confirm" placeholder="Répétez le mot de passe" required>
                <p class="exigences">⚠️ Minimum 8 caractères. Choisissez un mot de passe sécurisé.</p>
            </div>
            <button type="submit" class="btn">Activer mon compte →</button>
        </form>
        <a href="index.html" class="lien-retour">← Retour au site</a>
    <?php endif; ?>
</div>
</body>
</html>
