<?php
// ============================================================
// TSUNDOKU TOULON - Script de diagnostic et setup
// Accès : http://localhost/tsundoku-toulon/setup.php
// IMPORTANT : Supprimer ce fichier après utilisation !
// ============================================================

// Affichage HTML propre
header('Content-Type: text/html; charset=UTF-8');

$resultat_connexion = null;
$erreur_connexion   = null;
$message_action     = null;
$pdo                = null;

// Paramètres de connexion (doit correspondre à connect.php)
$host    = 'localhost';
$dbname  = 'tsundoku_toulon';
$user    = 'root';
$pass    = '';

// --- 1. Tester la connexion PDO ---
try {
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $resultat_connexion = 'OK';
} catch (PDOException $e) {
    $erreur_connexion = $e->getMessage();
}

// --- 2. Action : reset du mot de passe admin ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] === 'reset_mdp' && $pdo) {
        $nouveauMdp  = trim($_POST['nouveau_mdp'] ?? '');
        $email       = trim($_POST['email'] ?? 'admin@tsundoku.fr');

        if (strlen($nouveauMdp) < 6) {
            $message_action = ['type' => 'erreur', 'texte' => 'Le mot de passe doit faire au moins 6 caractères.'];
        } else {
            $hash = password_hash($nouveauMdp, PASSWORD_BCRYPT);

            // Vérifier si l'utilisateur existe déjà
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $existe = $stmt->fetch();

            if ($existe) {
                // Mettre à jour le mot de passe
                $stmt = $pdo->prepare("UPDATE users SET mdpasse = ? WHERE email = ?");
                $stmt->execute([$hash, $email]);
                $message_action = ['type' => 'succes', 'texte' => "Mot de passe mis à jour pour $email. Hash : $hash"];
            } else {
                // Créer le compte admin
                $stmt = $pdo->prepare("INSERT INTO users (email, nom, prenom, mdpasse, role) VALUES (?, 'Admin', 'Tsundoku', ?, 'admin')");
                $stmt->execute([$email, $hash]);
                $message_action = ['type' => 'succes', 'texte' => "Compte admin créé pour $email. Hash : $hash"];
            }
        }
    }

    if ($_POST['action'] === 'creer_tables' && $pdo) {
        // Lire et exécuter le schema.sql
        $sqlPath = __DIR__ . '/database/schema.sql';
        if (file_exists($sqlPath)) {
            $sql = file_get_contents($sqlPath);
            // Exécuter chaque requête séparément
            $requetes = array_filter(
                array_map('trim', explode(';', $sql)),
                fn($r) => !empty($r)
            );
            $nb = 0;
            foreach ($requetes as $req) {
                try {
                    $pdo->exec($req);
                    $nb++;
                } catch (PDOException $e) {
                    // Ignorer les "table already exists"
                }
            }
            $message_action = ['type' => 'succes', 'texte' => "$nb requêtes exécutées depuis schema.sql."];
        } else {
            $message_action = ['type' => 'erreur', 'texte' => 'Fichier schema.sql introuvable.'];
        }
    }
}

// --- 3. Info : hash du mot de passe actuel en BDD ---
$hash_actuel = null;
$version_mysql = null;
if ($pdo) {
    try {
        $stmt = $pdo->query("SELECT mdpasse, email FROM users WHERE role = 'admin' LIMIT 1");
        $hash_actuel = $stmt->fetch();
    } catch (PDOException $e) {
        // Table inexistante, pas grave
    }
    try {
        $stmt = $pdo->query("SELECT VERSION() as v");
        $version_mysql = $stmt->fetch()['v'];
    } catch (PDOException $e) {}
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup - Tsundoku Toulon</title>
    <style>
        body { font-family: monospace; background: #0F0A14; color: #FFF8F0; padding: 2rem; max-width: 750px; margin: 0 auto; }
        h1 { color: #FF4081; margin-bottom: 0.3rem; }
        h2 { color: #FF6B9D; margin: 1.5rem 0 0.5rem; border-bottom: 1px solid rgba(255,64,129,0.3); padding-bottom: 0.3rem; }
        .ok  { color: #4CAF50; font-weight: bold; }
        .err { color: #f44336; font-weight: bold; }
        .box { background: #1E1530; border: 1px solid rgba(255,64,129,0.3); border-radius: 8px; padding: 1rem; margin: 0.5rem 0; font-size: 0.9rem; word-break: break-all; }
        .alerte-succes { background: rgba(76,175,80,0.15); border: 1px solid #4CAF50; border-radius: 8px; padding: 1rem; margin: 1rem 0; color: #81c784; }
        .alerte-erreur { background: rgba(244,67,54,0.15); border: 1px solid #f44336; border-radius: 8px; padding: 1rem; margin: 1rem 0; color: #ef9a9a; }
        form { background: #1E1530; border: 1px solid rgba(255,64,129,0.2); border-radius: 8px; padding: 1.5rem; margin: 1rem 0; }
        label { display: block; color: #A090B0; font-size: 0.85rem; margin-bottom: 0.3rem; }
        input[type=text], input[type=password], input[type=email] {
            width: 100%; padding: 0.6rem; background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,64,129,0.3); border-radius: 6px;
            color: white; font-family: monospace; box-sizing: border-box; margin-bottom: 0.8rem;
        }
        button {
            background: linear-gradient(135deg, #FF4081, #0047FF);
            color: white; border: none; padding: 0.6rem 1.5rem;
            border-radius: 20px; cursor: pointer; font-size: 0.9rem;
        }
        .danger { background: rgba(244,67,54,0.6); }
        .warn { background: rgba(255,152,0,0.2); border: 1px solid orange; border-radius: 8px; padding: 1rem; margin: 1rem 0; color: orange; }
    </style>
</head>
<body>

<h1>🛠️ Tsundoku Toulon — Setup & Diagnostic</h1>
<p class="warn">⚠️ Supprimer ce fichier après utilisation : <code>setup.php</code></p>

<?php if ($message_action): ?>
    <div class="alerte-<?= $message_action['type'] ?>">
        <?= htmlspecialchars($message_action['texte'], ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<!-- ====== STATUT CONNEXION ====== -->
<h2>1. Connexion à la base de données</h2>

<?php if ($resultat_connexion === 'OK'): ?>
    <p>✅ <span class="ok">Connexion réussie</span> à <code><?= "$user@$host/$dbname" ?></code></p>
    <?php if ($version_mysql): ?>
        <p>📦 Version MySQL/MariaDB : <strong><?= htmlspecialchars($version_mysql) ?></strong></p>
    <?php endif; ?>
<?php else: ?>
    <p>❌ <span class="err">Connexion échouée</span></p>
    <div class="box"><?= htmlspecialchars($erreur_connexion) ?></div>
    <p style="color:#A090B0">Causes possibles :</p>
    <ul style="color:#A090B0; line-height:2">
        <li>Apache/MySQL pas démarrés dans le panneau XAMPP</li>
        <li>La base <code>tsundoku_toulon</code> n'existe pas encore → importer <code>schema.sql</code> dans phpMyAdmin</li>
        <li>Mot de passe MySQL root ≠ vide → modifier <code>database/connect.php</code></li>
        <li>Port MySQL personnalisé → ajouter <code>;port=3307</code> dans le DSN</li>
    </ul>
<?php endif; ?>

<!-- ====== TABLES ====== -->
<?php if ($pdo): ?>
<h2>2. Tables en base de données</h2>
<?php
$tables_attendues = ['users','sorties','articles','selection_equipe','quiz','quiz_questions','quiz_scores','avis_boutiques','avis_details'];
$tables_existantes = [];
$stmt = $pdo->query("SHOW TABLES");
while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    $tables_existantes[] = $row[0];
}
foreach ($tables_attendues as $t):
    $ok = in_array($t, $tables_existantes);
?>
    <p><?= $ok ? '✅' : '❌' ?> <code><?= $t ?></code> <?= $ok ? '' : '<span class="err">— manquante</span>' ?></p>
<?php endforeach; ?>

<?php if (count(array_diff($tables_attendues, $tables_existantes)) > 0): ?>
<form method="POST">
    <input type="hidden" name="action" value="creer_tables">
    <p style="color:#A090B0; margin-bottom:0.8rem">Des tables sont manquantes. Cliquer pour importer <code>schema.sql</code> :</p>
    <button type="submit">🗄️ Créer les tables depuis schema.sql</button>
</form>
<?php endif; ?>

<!-- ====== COMPTE ADMIN ====== -->
<h2>3. Compte administrateur</h2>
<?php if ($hash_actuel): ?>
    <p>✅ Compte trouvé : <code><?= htmlspecialchars($hash_actuel['email']) ?></code></p>
    <p style="color:#A090B0; font-size:0.85rem">Hash en BDD :</p>
    <div class="box"><?= htmlspecialchars($hash_actuel['mdpasse']) ?></div>

    <p style="color:#A090B0; margin-top:1rem">Test <code>password_verify('admin123', hash)</code> :
        <?php if (password_verify('admin123', $hash_actuel['mdpasse'])): ?>
            <span class="ok">✅ Correct — le mot de passe "admin123" fonctionne</span>
        <?php else: ?>
            <span class="err">❌ Incorrect — le hash ne correspond pas à "admin123" → utilise le formulaire ci-dessous</span>
        <?php endif; ?>
    </p>
<?php else: ?>
    <p class="err">❌ Aucun compte admin trouvé dans la table <code>users</code>.</p>
<?php endif; ?>

<!-- Formulaire reset mot de passe -->
<form method="POST" style="margin-top:1.5rem">
    <input type="hidden" name="action" value="reset_mdp">
    <label>Email admin</label>
    <input type="email" name="email" value="admin@tsundoku.fr">
    <label>Nouveau mot de passe</label>
    <input type="password" name="nouveau_mdp" placeholder="admin123" value="">
    <button type="submit">🔑 Créer / Reset le compte admin</button>
</form>

<?php endif; // fin if $pdo ?>

<!-- ====== INFOS PHP ====== -->
<h2>4. Environnement PHP</h2>
<p>PHP : <strong><?= PHP_VERSION ?></strong></p>
<p>Extension PDO MySQL : <?= extension_loaded('pdo_mysql') ? '<span class="ok">✅ Chargée</span>' : '<span class="err">❌ Manquante (activer dans php.ini)</span>' ?></p>
<p>Sessions : <?= function_exists('session_start') ? '<span class="ok">✅ OK</span>' : '<span class="err">❌ Indisponibles</span>' ?></p>

<br>
<p style="color:#A090B0; font-size:0.85rem">⚠️ Penser à supprimer <code>setup.php</code> une fois le problème résolu.</p>

</body>
</html>
