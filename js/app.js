// ============================================================
// TSUNDOKU TOULON — Application JS principale
// Navigation SPA + chargement dynamique + toutes les sections
// ============================================================

const BASE = '/tsundoku-toulon';
const API  = BASE + '/api';

// ============================================================
// INITIALISATION
// ============================================================

document.addEventListener('DOMContentLoaded', async () => {
    // Vérifier la session client
    await ClientAuth.verifier();

    // Initialiser le menu burger
    const burger = document.getElementById('nav-burger');
    const liens  = document.getElementById('nav-liens');
    burger?.addEventListener('click', () => {
        burger.classList.toggle('ouvert');
        liens.classList.toggle('ouvert');
    });

    // Fermer le menu mobile en cliquant dehors
    document.addEventListener('click', (e) => {
        if (!burger?.contains(e.target) && !liens?.contains(e.target)) {
            burger?.classList.remove('ouvert');
            liens?.classList.remove('ouvert');
        }
    });

    // Navigation via hash URL
    const hash = location.hash.replace('#', '') || 'accueil';
    afficherSection(hash);

    // Observer pour les animations au scroll
    initReveal();

    // Message d'activation de compte (venant de activer.php)
    const params = new URLSearchParams(location.search);
    if (params.get('activated') === '1') {
        setTimeout(() => afficherToast('Compte activé ! Connectez-vous. 🎉', 'ok'), 500);
    }
});

// ============================================================
// NAVIGATION SPA
// ============================================================

function afficherSection(nom) {
    // Cacher toutes les sections
    document.querySelectorAll('.section-spa').forEach(s => s.classList.remove('active'));

    // Activer la bonne
    const section = document.getElementById('sec-' + nom);
    if (!section) { afficherSection('accueil'); return; }
    section.classList.add('active');

    // Mettre à jour les liens actifs
    document.querySelectorAll('.nav-liens a[data-sec]').forEach(a => {
        a.classList.toggle('actif', a.dataset.sec === nom);
    });

    location.hash = nom;
    window.scrollTo({ top: 0, behavior: 'smooth' });

    // Fermer le menu mobile
    document.getElementById('nav-burger')?.classList.remove('ouvert');
    document.getElementById('nav-liens')?.classList.remove('ouvert');

    // Charger le contenu dynamique selon la section
    switch (nom) {
        case 'accueil':    chargerAccueil();    break;
        case 'sorties':    chargerSorties();    break;
        case 'reservation': chargerReservation(); break;
        case 'quiz':       chargerQuiz();       break;
        case 'contact':    initContact();       break;
        case 'mon-espace': chargerMonEspace();  break;
    }
}

// ============================================================
// UTILITAIRES
// ============================================================

// Toast de notification
function afficherToast(msg, type = 'info') {
    let wrap = document.getElementById('toast-wrap');
    if (!wrap) {
        wrap = document.createElement('div');
        wrap.id = 'toast-wrap';
        wrap.className = 'toast-wrap';
        document.body.appendChild(wrap);
    }
    const t = document.createElement('div');
    const ic = { ok: '✅', err: '❌', info: 'ℹ️' };
    t.className = `toast toast-${type}`;
    t.innerHTML = `<span>${ic[type] || 'ℹ️'}</span> ${msg}`;
    wrap.appendChild(t);
    setTimeout(() => { t.style.opacity = '0'; t.style.transform = 'translateX(20px)'; t.style.transition = '0.25s ease'; setTimeout(() => t.remove(), 280); }, 3500);
}

// Appel API générique
async function api(url, methode = 'GET', body = null) {
    try {
        const opts = { method: methode, credentials: 'include', headers: { 'Content-Type': 'application/json' } };
        if (body && methode !== 'GET') opts.body = JSON.stringify(body);
        const r = await fetch(url, opts);
        return await r.json();
    } catch (e) {
        return { success: false, message: 'Erreur réseau' };
    }
}

// Formater une date en français
function fmtDate(str) {
    if (!str) return '—';
    return new Date(str).toLocaleDateString('fr-FR', { day: 'numeric', month: 'long', year: 'numeric' });
}

// Formater date courte
function fmtDateCourte(str) {
    if (!str) return '—';
    return new Date(str).toLocaleDateString('fr-FR', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

// Générer les étoiles HTML
function etoiles(note) {
    let h = '<span class="etoiles">';
    for (let i = 1; i <= 5; i++) h += i <= note ? '★' : '<span class="etoile-vide">★</span>';
    return h + '</span>';
}

// Loader HTML
function loaderHTML() {
    return `<div class="loader"><div class="loader-spin"></div><p>Chargement...</p></div>`;
}

// Message vide
function videHTML(icone, titre, texte) {
    return `<div class="msg-vide"><span class="icone">${icone}</span><h3>${titre}</h3><p>${texte}</p></div>`;
}

// Partage social
function partager(type, titre, url) {
    const fullUrl = encodeURIComponent(window.location.origin + BASE + '/#' + url);
    const texte   = encodeURIComponent('🎌 ' + titre + ' — Tsundoku Toulon');
    if (type === 'twitter')  window.open(`https://twitter.com/intent/tweet?text=${texte}&url=${fullUrl}`, '_blank', 'width=550,height=420');
    if (type === 'facebook') window.open(`https://www.facebook.com/sharer/sharer.php?u=${fullUrl}`, '_blank', 'width=580,height=400');
    if (type === 'copy') {
        navigator.clipboard.writeText(window.location.origin + BASE + '/#' + url);
        afficherToast('Lien copié !', 'ok');
    }
}

// HTML boutons partage
function shareBtns(titre, hash) {
    return `
        <div class="share-btns">
            <button class="share-btn twitter" onclick="partager('twitter','${titre.replace(/'/g,"\\'")}','${hash}')" title="Partager sur X/Twitter">𝕏</button>
            <button class="share-btn facebook" onclick="partager('facebook','${titre.replace(/'/g,"\\'")}','${hash}')" title="Partager sur Facebook">f</button>
            <button class="share-btn copy" onclick="partager('copy','${titre.replace(/'/g,"\\'")}','${hash}')" title="Copier le lien">🔗</button>
        </div>`;
}

// Observer pour révéler les éléments au scroll
function initReveal() {
    const obs = new IntersectionObserver((entries) => {
        entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); } });
    }, { threshold: 0.08 });
    document.querySelectorAll('.reveal').forEach(el => obs.observe(el));
}

// ============================================================
// SECTION ACCUEIL — Chargement de toutes les sous-sections
// ============================================================

let accueilCharge = false;

async function chargerAccueil() {
    if (accueilCharge) return;
    accueilCharge = true;

    // Charger en parallèle toutes les données de la home
    await Promise.all([
        chargerAgenda(),
        chargerGalerie(),
        chargerInstagram(),
        chargerSelectionHome(),
        chargerArticlesHome(),
        chargerAvis()
    ]);

    chargerFAQ();
    initReveal();
}

// --- AGENDA (3 prochains événements) ---
async function chargerAgenda() {
    const zone = document.getElementById('home-agenda');
    if (!zone) return;
    zone.innerHTML = loaderHTML();

    const r = await api(`${API}/contenu.php?type=agenda&action=get`);
    if (!r.success || !r.data.length) {
        zone.innerHTML = videHTML('📅', 'Aucun événement', 'Revenez bientôt pour découvrir nos prochains événements !');
        return;
    }

    const events = r.data.slice(0, 3);
    zone.innerHTML = `<div class="grid-agenda">${events.map(e => cardAgenda(e)).join('')}</div>`;
}

function cardAgenda(e) {
    const d    = new Date(e.date_evenement);
    const jour = d.getDate().toString().padStart(2, '0');
    const mois = d.toLocaleDateString('fr-FR', { month: 'short' }).toUpperCase();
    const heure= d.toLocaleTimeString('fr-FR', { hour: '2-digit', minute: '2-digit' });
    const lien = e.lien ? `href="${e.lien}" target="_blank"` : 'href="#"';
    return `
        <a class="card-agenda" ${lien}>
            <div class="agenda-date">
                <div class="agenda-jour">${jour}</div>
                <div class="agenda-mois">${mois}</div>
            </div>
            <div class="agenda-infos">
                <div class="agenda-titre">${e.titre}</div>
                <div class="agenda-lieu">📍 ${e.lieu} · ${heure}</div>
                ${e.description ? `<div class="agenda-desc">${e.description}</div>` : ''}
            </div>
        </a>`;
}

// --- GALERIE ---
async function chargerGalerie() {
    const zone = document.getElementById('home-galerie');
    if (!zone) return;
    zone.innerHTML = loaderHTML();

    const r = await api(`${API}/contenu.php?type=galerie&action=get`);
    if (!r.success || !r.data.length) {
        zone.innerHTML = videHTML('📷', 'Galerie vide', 'Des photos de la boutique seront ajoutées bientôt.');
        return;
    }

    zone.innerHTML = `
        <div class="galerie-grid">
            ${r.data.map(p => `
                <div class="galerie-item">
                    <img src="${p.url_image}" alt="${p.legende || 'Photo boutique'}" loading="lazy">
                    <div class="galerie-overlay">
                        <p class="galerie-legende">${p.legende || ''}</p>
                    </div>
                </div>
            `).join('')}
        </div>`;
}

// --- INSTAGRAM ---
async function chargerInstagram() {
    const zone = document.getElementById('home-instagram');
    if (!zone) return;
    zone.innerHTML = loaderHTML();

    const r = await api(`${API}/contenu.php?type=instagram&action=get`);
    if (!r.success || !r.data.length) {
        zone.innerHTML = `
            <div class="msg-vide">
                <span class="icone">📱</span>
                <h3>Retrouvez-nous sur Instagram</h3>
                <p>Suivez <strong>@tsundokutoulon</strong> pour les dernières actualités manga !</p>
                <a href="https://instagram.com/tsundokutoulon" target="_blank" class="btn btn-outline" style="margin-top:1rem">
                    Voir notre Instagram →
                </a>
            </div>`;
        return;
    }

    zone.innerHTML = `
        <div class="instagram-grid">
            ${r.data.map(p => `
                <div class="insta-item">
                    <a href="${p.url_post || 'https://instagram.com/tsundokutoulon'}" target="_blank" rel="noopener">
                        <img src="${p.url_image}" alt="${p.legende || 'Post Instagram'}" loading="lazy">
                        <div class="insta-overlay">📸</div>
                    </a>
                </div>
            `).join('')}
        </div>`;
}

// --- SÉLECTION ÉQUIPE (4 premiers pour la home) ---
async function chargerSelectionHome() {
    const zone = document.getElementById('home-selection');
    if (!zone) return;
    zone.innerHTML = loaderHTML();

    const r = await api(`${API}/index.php?path=selection`);
    if (!r.success || !r.data.length) {
        zone.innerHTML = videHTML('⭐', 'Aucun coup de cœur', 'L\'équipe partage bientôt ses recommandations !');
        return;
    }

    const items = r.data.slice(0, 4);
    zone.innerHTML = `
        <div class="grid-selection">
            ${items.map(s => `
                <div class="card-selection">
                    ${s.image
                        ? `<img src="${s.image}" class="card-selection-img" alt="${s.titre_manga}" loading="lazy">`
                        : `<div class="card-selection-ph">📖</div>`}
                    <div class="card-selection-infos">
                        <div class="card-selection-titre">${s.titre_manga}</div>
                        <div class="card-selection-auteur">✏️ ${s.auteur}</div>
                        <div class="card-selection-reviewer">👤 ${s.reviewer}</div>
                        ${etoiles(s.note)}
                        ${s.commentaire ? `<div class="card-selection-comment">"${s.commentaire}"</div>` : ''}
                    </div>
                    ${shareBtns(s.titre_manga, 'selection')}
                </div>
            `).join('')}
        </div>`;
}

// --- ARTICLES (3 derniers pour la home) ---
async function chargerArticlesHome() {
    const zone = document.getElementById('home-articles');
    if (!zone) return;
    zone.innerHTML = loaderHTML();

    const r = await api(`${API}/index.php?path=articles`);
    if (!r.success || !r.data.length) {
        zone.innerHTML = videHTML('📰', 'Aucun article', 'Des articles manga arrivent bientôt.');
        return;
    }

    const arts = r.data.slice(0, 3);
    zone.innerHTML = `
        <div class="grid-articles">
            ${arts.map(a => `
                <div class="card-article">
                    ${a.image
                        ? `<img src="${a.image}" class="card-article-img" alt="${a.titre}" loading="lazy">`
                        : `<div class="card-article-img-ph">📰</div>`}
                    <div class="card-article-body">
                        <div class="card-article-meta">
                            <span>👤 ${a.auteur}</span>
                            <span>📅 ${fmtDate(a.date_publication)}</span>
                        </div>
                        <div class="card-article-titre">${a.titre}</div>
                        <div class="card-article-extrait">${a.contenu}</div>
                    </div>
                </div>
            `).join('')}
        </div>`;
}

// --- AVIS ---
async function chargerAvis() {
    const zone = document.getElementById('home-avis');
    if (!zone) return;
    zone.innerHTML = loaderHTML();

    const r = await api(`${API}/index.php?path=avis`);
    if (!r.success || !r.data.length) {
        zone.innerHTML = videHTML('💬', 'Aucun avis', 'Soyez le premier à nous laisser un avis !');
        return;
    }

    // Prendre tous les avis détaillés de toutes les boutiques
    const tousAvis = [];
    r.data.forEach(b => b.avis.forEach(a => tousAvis.push(a)));

    zone.innerHTML = `
        <div class="avis-liste">
            ${tousAvis.slice(0, 5).map(a => `
                <div class="card-avis">
                    <div class="avis-head">
                        <div>
                            <div class="avis-auteur">${a.auteur}</div>
                            ${etoiles(a.note)}
                        </div>
                        <div class="avis-date">${fmtDate(a.date_avis)}</div>
                    </div>
                    <div class="avis-txt">"${a.commentaire}"</div>
                </div>
            `).join('')}
        </div>`;
}

// --- FAQ (statique, pas de BDD) ---
const FAQ_DATA = [
    {
        q: "Comment créer un compte ?",
        r: "Les comptes sont créés exclusivement en boutique lors de votre première visite. L'équipe Tsundoku enregistre votre profil. Vous recevrez ensuite un lien par mail ou SMS pour définir votre mot de passe et activer votre espace personnel."
    },
    {
        q: "Comment fonctionne la réservation de manga ?",
        r: "Depuis votre espace personnel, vous pouvez réserver jusqu'à 5 mangas simultanément. Indiquez le titre, le tome et l'auteur si possible. L'équipe met les ouvrages de côté. Vous avez ensuite 7 jours pour passer en boutique récupérer votre commande."
    },
    {
        q: "Que se passe-t-il si je ne récupère pas dans les 7 jours ?",
        r: "La réservation peut être annulée après 7 jours. Si vous savez à l'avance que vous ne pourrez pas venir dans ce délai, contactez-nous directement en boutique ou via le formulaire de contact pour trouver un arrangement."
    },
    {
        q: "Comment fonctionne la carte de fidélité ?",
        r: "Chaque achat en boutique est enregistré par l'équipe. Vous pouvez consulter votre solde de points depuis votre espace personnel. Des avantages sont débloqués selon votre niveau de fidélité — demandez les détails à l'équipe !"
    },
    {
        q: "Quels modes de paiement acceptez-vous ?",
        r: "Nous acceptons les espèces et les cartes bancaires (CB, Visa, Mastercard). Aucun paiement en ligne n'est disponible. La réservation sur le site ne vaut pas un achat — vous payez uniquement lors du retrait en boutique."
    },
    {
        q: "Puis-je commander un manga non disponible en stock ?",
        r: "Oui ! Parlez directement à l'équipe en boutique ou contactez-nous via le formulaire. Nous pouvons passer des commandes spéciales pour la grande majorité des titres disponibles chez nos distributeurs."
    },
    {
        q: "Proposez-vous des mangas d'occasion ?",
        r: "Oui, nous disposons d'un espace dédié aux mangas d'occasion. Le stock varie selon les arrivages. N'hésitez pas à nous appeler avant de vous déplacer si vous cherchez un titre précis."
    },
    {
        q: "Organisez-vous des événements ?",
        r: "Oui ! Dédicaces, tournois, soirées thématiques, concours... Consultez notre agenda sur le site et suivez-nous sur Instagram pour ne rien manquer. L'entrée est souvent libre !"
    },
    {
        q: "J'ai oublié mon mot de passe, que faire ?",
        r: "En cas d'oubli, contactez l'équipe en boutique ou via le formulaire de contact. Un nouveau lien d'activation vous sera généré. Nous n'avons pas de fonction de réinitialisation automatique pour l'instant."
    },
    {
        q: "Comment supprimer mon compte ?",
        r: "Contactez-nous via le formulaire de contact ou directement en boutique. Nous procéderons à la suppression de votre compte et de vos données personnelles conformément au RGPD dans les meilleurs délais."
    }
];

function chargerFAQ() {
    const zone = document.getElementById('home-faq');
    if (!zone) return;

    zone.innerHTML = `
        <div class="accordion">
            ${FAQ_DATA.map((item, i) => `
                <div class="accordion-item" id="faq-${i}">
                    <button class="accordion-trigger" onclick="toggleFaq(${i})">
                        <span>${item.q}</span>
                        <span class="accordion-icon">+</span>
                    </button>
                    <div class="accordion-body">${item.r}</div>
                </div>
            `).join('')}
        </div>`;
}

function toggleFaq(i) {
    const item = document.getElementById('faq-' + i);
    const estOuvert = item.classList.contains('open');
    // Fermer tous les items ouverts
    document.querySelectorAll('.accordion-item.open').forEach(el => el.classList.remove('open'));
    // Ouvrir celui cliqué (si pas déjà ouvert)
    if (!estOuvert) item.classList.add('open');
}

// ============================================================
// SECTION SORTIES
// ============================================================

async function chargerSorties() {
    const zone = document.getElementById('liste-sorties');
    if (!zone) return;
    zone.innerHTML = loaderHTML();

    const r = await api(`${API}/index.php?path=sorties`);
    if (!r.success || !r.data.length) {
        zone.innerHTML = videHTML('📚', 'Aucune sortie', 'Aucune sortie manga n\'est prévue pour le moment. Revenez bientôt !');
        return;
    }

    zone.innerHTML = `
        <div class="grid-manga">
            ${r.data.map(s => `
                <div class="card-manga reveal">
                    ${s.image
                        ? `<img src="${s.image}" class="card-manga-img" alt="${s.titre}" loading="lazy">`
                        : `<div class="card-manga-placeholder">📚</div>`}
                    <div class="card-manga-body">
                        <div class="card-manga-date">📅 ${fmtDate(s.date_sortie)}</div>
                        <div class="card-manga-titre">${s.titre}</div>
                        <div class="card-manga-auteur">${s.auteur}</div>
                        ${s.prix ? `<div class="card-manga-prix">💰 ${parseFloat(s.prix).toFixed(2)} €</div>` : ''}
                        ${s.description ? `<div class="card-manga-desc">${s.description}</div>` : ''}
                        <div style="margin-top:0.75rem">${shareBtns(s.titre, 'sorties')}</div>
                    </div>
                </div>
            `).join('')}
        </div>`;

    initReveal();
}

// ============================================================
// SECTION QUIZ
// ============================================================

let quizData = null;
let quizIndex = 0;
let quizReponses = [];
let quizNom = '';

async function chargerQuiz() {
    const zone = document.getElementById('zone-quiz');
    if (!zone) return;
    zone.innerHTML = loaderHTML();

    const r = await api(`${API}/index.php?path=quiz`);
    if (!r.success || !r.data) {
        zone.innerHTML = videHTML('🎯', 'Aucun quiz actif', 'Pas de quiz disponible pour le moment — revenez bientôt !');
        return;
    }

    quizData    = r.data;
    quizIndex   = 0;
    quizReponses = [];

    if (!quizData.questions || quizData.questions.length === 0) {
        zone.innerHTML = videHTML('❓', 'Quiz sans questions', 'Ce quiz est en cours de préparation, revenez bientôt !');
        return;
    }

    afficherIntroQuiz();
}

function afficherIntroQuiz() {
    document.getElementById('zone-quiz').innerHTML = `
        <div class="quiz-teaser-page">
            <span style="font-size:3.5rem;display:block;margin-bottom:1.25rem">🎯</span>
            <h2 style="font-size:2.2rem;margin-bottom:0.5rem">${quizData.titre}</h2>
            ${quizData.description ? `<p style="color:var(--muted);margin-bottom:1.5rem">${quizData.description}</p>` : ''}
            <p style="color:var(--muted);font-size:0.9rem;margin-bottom:2rem">${quizData.questions.length} question${quizData.questions.length > 1 ? 's' : ''}</p>

            <div class="quiz-card" style="text-align:left">
                <div class="form" style="max-width:340px;margin:0 auto">
                    <div class="field">
                        <label>Ton prénom (pour le classement)</label>
                        <input type="text" id="quiz-prenom" placeholder="Ex : Yuki" maxlength="50">
                    </div>
                    <button class="btn btn-primary btn-block btn-lg" onclick="demarrerQuiz()">
                        Commencer 🚀
                    </button>
                </div>
            </div>
        </div>`;
}

function demarrerQuiz() {
    const nom = document.getElementById('quiz-prenom')?.value.trim();
    if (!nom) { afficherToast('Entre ton prénom pour commencer !', 'err'); return; }
    quizNom = nom;
    afficherQuestion(0);
}

function afficherQuestion(idx) {
    const q     = quizData.questions[idx];
    const total = quizData.questions.length;
    const pct   = (idx / total) * 100;

    const reps  = ['A','B','C','D'].map((l, i) => ({ l, r: [q.reponse_a, q.reponse_b, q.reponse_c, q.reponse_d][i] })).filter(x => x.r);

    document.getElementById('zone-quiz').innerHTML = `
        <div class="quiz-card">
            <div class="quiz-progress-bar"><div class="quiz-progress-fill" style="width:${pct}%"></div></div>
            <div class="quiz-num">${idx + 1} / ${total}</div>
            <div class="quiz-question">${q.question}</div>
            <div class="quiz-options">
                ${reps.map(({ l, r }) => `
                    <button class="quiz-opt" onclick="repondre('${l}', '${q.bonne_reponse}', this)" data-lettre="${l}">
                        <span class="opt-lettre">${l}</span>
                        <span>${r}</span>
                    </button>`).join('')}
            </div>
        </div>`;
}

function repondre(lettre, bonne, btn) {
    // Bloquer tous les boutons
    document.querySelectorAll('.quiz-opt').forEach(b => b.disabled = true);
    btn.classList.add('choisie');

    const correct = lettre === bonne;
    quizReponses.push(correct);

    if (correct) {
        btn.classList.add('correct');
    } else {
        btn.classList.add('fausse');
        // Montrer la bonne réponse
        document.querySelectorAll('.quiz-opt').forEach(b => {
            if (b.dataset.lettre === bonne) b.classList.add('correct');
        });
    }

    setTimeout(() => {
        quizIndex++;
        if (quizIndex < quizData.questions.length) {
            afficherQuestion(quizIndex);
        } else {
            afficherResultatQuiz();
        }
    }, 1400);
}

async function afficherResultatQuiz() {
    const score = quizReponses.filter(Boolean).length;
    const total = quizData.questions.length;
    const pct   = Math.round((score / total) * 100);

    let msg, sous;
    if (pct === 100) { msg = '🏆 Parfait !';           sous = 'Tu es un expert manga !'; }
    else if (pct >= 70) { msg = '🎉 Excellent !';      sous = 'Tu connais bien le monde du manga !'; }
    else if (pct >= 50) { msg = '👍 Pas mal !';        sous = 'Continue à explorer l\'univers manga !'; }
    else                { msg = '📚 Continue !';        sous = 'L\'aventure manga ne fait que commencer !'; }

    // Sauvegarder le score
    await api(`${API}/index.php?path=quiz_score`, 'POST', { id_quiz: quizData.id, nom_utilisateur: quizNom, score });

    document.getElementById('zone-quiz').innerHTML = `
        <div class="quiz-card">
            <div class="quiz-resultat">
                <div class="quiz-score-big">${score}/${total}</div>
                <div class="quiz-msg">${msg}</div>
                <div class="quiz-sous">${sous}</div>
                <p style="color:var(--muted);font-size:0.88rem;margin-bottom:2rem">
                    Score de <strong style="color:var(--rose)">${quizNom}</strong> : ${pct}%
                </p>
                <div style="display:flex;gap:0.75rem;justify-content:center;flex-wrap:wrap">
                    <button class="btn btn-primary" onclick="chargerQuiz()">🔄 Rejouer</button>
                    ${shareBtns(`J'ai fait ${score}/${total} au quiz "${quizData.titre}"`, 'quiz')}
                </div>
            </div>
        </div>`;
}

// ============================================================
// SECTION CONTACT
// ============================================================

function initContact() {
    const form = document.getElementById('form-contact');
    if (!form || form.dataset.init) return;
    form.dataset.init = 'true';

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = form.querySelector('button[type=submit]');
        btn.disabled = true;
        btn.textContent = 'Envoi...';

        const r = await api(`${API}/contact.php?action=envoyer`, 'POST', {
            nom:     document.getElementById('c-nom').value,
            email:   document.getElementById('c-email').value,
            sujet:   document.getElementById('c-sujet').value,
            message: document.getElementById('c-message').value
        });

        btn.disabled = false;
        btn.textContent = 'Envoyer le message';

        if (r.success) {
            afficherToast(r.message, 'ok');
            form.reset();
        } else {
            afficherToast(r.message || 'Erreur lors de l\'envoi', 'err');
        }
    });
}

// ============================================================
// SECTION RÉSERVATION
// ============================================================

async function chargerReservation() {
    // Vérifier la connexion client
    if (!ClientAuth.estConnecte()) {
        document.getElementById('resa-connecte').style.display = 'none';
        document.getElementById('resa-deconnecte').style.display = 'block';
        return;
    }

    document.getElementById('resa-deconnecte').style.display = 'none';
    document.getElementById('resa-connecte').style.display   = 'block';

    // Charger le quota global et les réservations du client
    await Promise.all([chargerQuotaResa(), chargerListeResa()]);

    // Initialiser le formulaire
    const form = document.getElementById('form-resa');
    if (form && !form.dataset.init) {
        form.dataset.init = 'true';
        form.addEventListener('submit', soumettreResa);
    }
}

async function chargerQuotaResa() {
    const r = await api(`${BASE}/api/reservations.php?action=count_total`);
    if (!r.success) return;
    const d = r.data;
    const pct = Math.round((d.total / d.max) * 100);
    const el = document.getElementById('quota-fill');
    const lbl = document.getElementById('quota-label');
    if (el) el.style.width = pct + '%';
    if (lbl) lbl.textContent = `${d.total} / ${d.max} réservations utilisées`;
}

async function chargerListeResa() {
    const zone = document.getElementById('liste-reservations');
    if (!zone) return;
    zone.innerHTML = loaderHTML();

    const r = await api(`${BASE}/api/reservations.php?action=mes_reservations`);
    if (!r.success) { zone.innerHTML = videHTML('⚠️', 'Erreur', r.message); return; }

    const actives  = r.data.filter(x => ['en_attente','prete'].includes(x.statut));
    const passees  = r.data.filter(x => !['en_attente','prete'].includes(x.statut));

    // Mettre à jour le compteur
    const cpt = document.getElementById('cpt-resa');
    if (cpt) cpt.textContent = `${actives.length} / 5`;

    if (!r.data.length) {
        zone.innerHTML = videHTML('📚', 'Aucune réservation', 'Vous n\'avez pas encore de réservation. Utilisez le formulaire pour réserver un manga !');
        return;
    }

    zone.innerHTML = `
        ${actives.length ? `
            <h4 style="font-size:1rem;margin-bottom:0.75rem;color:var(--muted)">Réservations actives</h4>
            <div style="display:flex;flex-direction:column;gap:0.6rem;margin-bottom:1.5rem">
                ${actives.map(r => cardResa(r)).join('')}
            </div>` : ''}
        ${passees.length ? `
            <h4 style="font-size:1rem;margin-bottom:0.75rem;color:var(--muted)">Historique</h4>
            <div style="display:flex;flex-direction:column;gap:0.6rem;opacity:0.6">
                ${passees.map(r => cardResa(r)).join('')}
            </div>` : ''}`;
}

function cardResa(r) {
    let deadlineClass = 'ok', deadlineTxt = '';
    if (r.jours_restants !== null) {
        if (r.jours_restants < 0)     { deadlineClass = 'late'; deadlineTxt = `⚠️ Expirée depuis ${Math.abs(r.jours_restants)}j`; }
        else if (r.jours_restants <= 2) { deadlineClass = 'warn'; deadlineTxt = `⏰ Plus que ${r.jours_restants}j !`; }
        else { deadlineTxt = `✅ À récupérer avant le ${fmtDateCourte(r.date_limite)}`; }
    }

    const statutLabel = { en_attente:'En attente', prete:'Prête !', recuperee:'Récupérée', annulee:'Annulée', expiree:'Expirée' };

    return `
        <div class="resa-card ${r.jours_restants !== null && r.jours_restants <= 2 ? 'urgente' : ''}">
            <div class="resa-infos">
                <div class="resa-titre">${r.titre_manga}${r.tome ? ' — Tome ' + r.tome : ''}</div>
                <div class="resa-sous">${r.auteur || ''} · Réservé le ${fmtDateCourte(r.date_reservation)}</div>
                ${deadlineTxt ? `<div class="resa-deadline ${deadlineClass}">${deadlineTxt}</div>` : ''}
            </div>
            <div style="display:flex;flex-direction:column;gap:0.4rem;align-items:flex-end">
                <span class="badge statut-${r.statut}">${statutLabel[r.statut] || r.statut}</span>
                ${r.statut === 'en_attente' ? `<button class="btn btn-danger btn-sm" onclick="annulerResa(${r.id})">Annuler</button>` : ''}
            </div>
        </div>`;
}

async function soumettreResa(e) {
    e.preventDefault();
    const btn = e.target.querySelector('button[type=submit]');
    btn.disabled = true;

    const r = await api(`${BASE}/api/reservations.php?action=creer`, 'POST', {
        titre_manga: document.getElementById('resa-titre').value,
        tome:        document.getElementById('resa-tome').value || null,
        auteur:      document.getElementById('resa-auteur').value || null
    });

    btn.disabled = false;

    if (r.success) {
        afficherToast(r.message, 'ok');
        e.target.reset();
        await chargerListeResa();
        await chargerQuotaResa();
    } else {
        afficherToast(r.message || 'Erreur', 'err');
    }
}

async function annulerResa(id) {
    if (!confirm('Annuler cette réservation ?')) return;
    const r = await api(`${BASE}/api/reservations.php?action=annuler`, 'POST', { id });
    if (r.success) { afficherToast('Réservation annulée', 'ok'); chargerListeResa(); chargerQuotaResa(); }
    else afficherToast(r.message || 'Erreur', 'err');
}

// ============================================================
// SECTION MON ESPACE
// ============================================================

async function chargerMonEspace() {
    const zoneConnecte    = document.getElementById('espace-connecte');
    const zoneDeconnecte  = document.getElementById('espace-deconnecte');

    if (!ClientAuth.estConnecte()) {
        zoneConnecte?.style.setProperty('display', 'none');
        if (zoneDeconnecte) zoneDeconnecte.style.display = 'block';

        // Initialiser le formulaire de connexion
        const form = document.getElementById('form-connexion');
        if (form && !form.dataset.init) {
            form.dataset.init = 'true';
            form.addEventListener('submit', async (e) => {
                e.preventDefault();
                const btn = form.querySelector('button[type=submit]');
                btn.disabled = true;
                const r = await ClientAuth.connecter(
                    document.getElementById('conn-email').value,
                    document.getElementById('conn-mdp').value
                );
                btn.disabled = false;
                if (r.success) {
                    afficherToast(`Bienvenue ${r.data.prenom} ! 🎌`, 'ok');
                    chargerMonEspace();
                } else {
                    afficherToast(r.message || 'Identifiants incorrects', 'err');
                }
            });
        }
        return;
    }

    // Client connecté
    if (zoneDeconnecte) zoneDeconnecte.style.display = 'none';
    if (zoneConnecte)   zoneConnecte.style.display   = 'block';

    // Charger le profil complet
    const r = await api(`${BASE}/api/client.php?action=profil`);
    if (r.success) {
        const c = r.data;
        const nom = document.getElementById('espace-nom');
        const email = document.getElementById('espace-email-val');
        const points = document.getElementById('espace-points');
        const resaActives = document.getElementById('espace-resa-actives');

        if (nom) nom.textContent = c.prenom + ' ' + c.nom;
        if (email) email.textContent = c.email;
        if (points) points.textContent = c.points_fidelite;
        if (resaActives) resaActives.textContent = c.reservations_actives + ' / 5';
    }
}

function basculerEspacePanneau(nom) {
    document.querySelectorAll('.espace-panneau').forEach(p => p.classList.remove('actif'));
    document.querySelectorAll('.espace-nav-item').forEach(b => b.classList.remove('actif'));
    document.getElementById('espace-pan-' + nom)?.classList.add('actif');
    event.currentTarget.classList.add('actif');

    if (nom === 'reservations') chargerListeResa();
}

// ============================================================
// GESTION MODALE DE CONNEXION (nav)
// ============================================================

function ouvrirModaleConnexion() {
    afficherSection('mon-espace');
}
