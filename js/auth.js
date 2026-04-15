// ============================================================
// TSUNDOKU TOULON — Gestion session client (visiteurs)
// Distinct de l'authentification admin (admin/index.php)
// ============================================================

const ClientAuth = {
    // Données du client connecté (null si non connecté)
    client: null,

    // Vérifier la session au chargement de la page
    async verifier() {
        try {
            const res = await fetch('/tsundoku-toulon/api/client.php?action=verifier_session', {
                credentials: 'include'
            });
            const json = await res.json();
            if (json.success && json.data.connecte) {
                this.client = json.data;
            } else {
                this.client = null;
            }
        } catch (e) {
            this.client = null;
        }
        this.mettreAJourNav();
        return this.client;
    },

    // Connexion client
    async connecter(email, password) {
        const res = await fetch('/tsundoku-toulon/api/client.php?action=connexion', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'include',
            body: JSON.stringify({ email, password })
        });
        const json = await res.json();
        if (json.success) {
            this.client = json.data;
            this.mettreAJourNav();
        }
        return json;
    },

    // Déconnexion
    async deconnecter() {
        await fetch('/tsundoku-toulon/api/client.php?action=deconnexion', {
            method: 'POST',
            credentials: 'include'
        });
        this.client = null;
        this.mettreAJourNav();
        afficherToast('À bientôt !', 'info');
        afficherSection('accueil');
    },

    // Adapter le bouton de nav selon l'état de connexion
    mettreAJourNav() {
        const btn = document.getElementById('btn-mon-espace');
        if (!btn) return;
        if (this.client) {
            btn.textContent = `👤 ${this.client.prenom}`;
            btn.title = 'Mon espace personnel';
        } else {
            btn.innerHTML = '👤 Mon Espace';
            btn.title = 'Se connecter';
        }
    },

    estConnecte() {
        return this.client !== null;
    }
};
