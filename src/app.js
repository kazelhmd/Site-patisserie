'use strict';

// L'API tourne sur le port 31001 de la même machine que le front (voir docker-compose.yml).
const API = `${location.protocol}//${location.hostname}:31001`;
const QUANTITE_MAX = 20; // même limite que CommandeValidator côté serveur

const euros = new Intl.NumberFormat('fr-FR', { style: 'currency', currency: 'EUR' });
const $ = (sel) => document.querySelector(sel);
const esc = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);

let recettes = [];
// Panier : [{ idRecette, quantite, idCommande? }]. idCommande est gardé si la commande est créée mais pas encore payée,
// pour la repayer au lieu d'en créer une nouvelle après un refus de carte.
let panier = JSON.parse(localStorage.getItem('panier') || '[]');

async function appelApi(chemin, options = {}) {
    const reponse = await fetch(API + chemin, {
        ...options,
        headers: { 'Content-Type': 'application/json' },
    });
    const donnees = await reponse.json().catch(() => ({}));
    if (!reponse.ok) {
        throw new Error(donnees.message || `Erreur ${reponse.status}`);
    }
    return donnees;
}

// ---------- Boutique ----------

async function chargerBoutique() {
    const message = $('#messageBoutique');
    try {
        const donnees = await appelApi('/recettes');
        recettes = donnees.recettes.map((r) => r.recette);
        message.hidden = true;
        afficherBoutique();
        majPanier();
    } catch {
        message.textContent = 'La boutique est momentanément indisponible. Réessayez dans quelques instants.';
    }
}

function afficherBoutique() {
    $('#grilleProduits').innerHTML = recettes.map((r) => `
        <article class="produit">
            <button class="imageProduit" data-detail="${r.id}" aria-label="Voir ${esc(r.nom)}">
                <img src="${esc(r.image)}" alt="${esc(r.nom)}" loading="lazy">
            </button>
            <p class="categorie">${esc(r.categorie)}</p>
            <h3>${esc(r.nom)}</h3>
            <p class="temps">${r.preparation + r.cuisson} min de préparation</p>
            <div class="basProduit">
                <span class="prix">${euros.format(r.prix)}</span>
                <button class="ajouter" data-ajouter="${r.id}">Ajouter</button>
            </div>
        </article>`).join('');
}

async function afficherRecette(id) {
    const fenetre = $('#fenetreRecette');
    const contenu = $('#contenuRecette');
    contenu.innerHTML = '<p class="message">Chargement…</p>';
    fenetre.showModal();
    try {
        const { recette: r } = await appelApi(`/recettes/${id}`);
        contenu.innerHTML = `
            <img class="imageDetail" src="${esc(r.image)}" alt="${esc(r.nom)}">
            <p class="categorie">${esc(r.categorie)}</p>
            <h2 id="titreRecette">${esc(r.nom)}</h2>
            <p class="temps">Préparation ${r.preparation} min · Cuisson ${r.cuisson} min</p>
            <h4>Ingrédients</h4>
            <ul>${r.ingredients.map((i) => `<li>${esc(i.nom)} : ${i.quantite} ${esc(i.unite)}</li>`).join('')}</ul>
            <h4>Étapes</h4>
            <ol>${r.etapes.map((e) => `<li>${esc(e)}</li>`).join('')}</ol>
            <div class="basProduit">
                <span class="prix">${euros.format(r.prix)}</span>
                <button class="ajouter" data-ajouter="${r.id}">Ajouter au panier</button>
            </div>`;
    } catch (e) {
        contenu.innerHTML = `<p class="erreur">${esc(e.message)}</p>`;
    }
}

// ---------- Panier ----------

function sauverPanier() {
    localStorage.setItem('panier', JSON.stringify(panier));
    majPanier();
}

function ajouter(idRecette) {
    const ligne = panier.find((l) => l.idRecette === idRecette);
    if (ligne) {
        ligne.quantite = Math.min(ligne.quantite + 1, QUANTITE_MAX);
        delete ligne.idCommande; // la quantité change : l'ancienne commande non payée ne correspond plus
    } else {
        panier.push({ idRecette, quantite: 1 });
    }
    sauverPanier();
    const bouton = $('#boutonPanier');
    bouton.classList.remove('secoue');
    void bouton.offsetWidth; // relance l'animation
    bouton.classList.add('secoue');
}

function changerQuantite(idRecette, quantite) {
    const ligne = panier.find((l) => l.idRecette === idRecette);
    if (!ligne) return;
    if (quantite < 1) {
        panier = panier.filter((l) => l !== ligne);
    } else {
        ligne.quantite = Math.min(quantite, QUANTITE_MAX);
        delete ligne.idCommande;
    }
    sauverPanier();
}

const recette = (id) => recettes.find((r) => r.id === id);
const total = () => panier.reduce((s, l) => s + (recette(l.idRecette)?.prix ?? 0) * l.quantite, 0);

function majPanier() {
    // Une recette retirée du catalogue disparaît du panier.
    if (recettes.length) panier = panier.filter((l) => recette(l.idRecette));
    $('#nbArticles').textContent = panier.reduce((s, l) => s + l.quantite, 0);
    $('#totalPanier').textContent = euros.format(total());
    $('#allerPaiement').disabled = panier.length === 0;
    $('#lignesPanier').innerHTML = panier.length === 0
        ? '<p class="message">Votre panier est vide.</p>'
        : panier.map((l) => {
            const r = recette(l.idRecette);
            if (!r) return '';
            return `
            <div class="lignePanier">
                <img src="${esc(r.image)}" alt="">
                <div class="infosLigne">
                    <p>${esc(r.nom)}</p>
                    <p class="prix">${euros.format(r.prix * l.quantite)}</p>
                </div>
                <div class="quantite">
                    <button data-moins="${r.id}" aria-label="Retirer un ${esc(r.nom)}">−</button>
                    <span>${l.quantite}</span>
                    <button data-plus="${r.id}" aria-label="Ajouter un ${esc(r.nom)}" ${l.quantite >= QUANTITE_MAX ? 'disabled' : ''}>+</button>
                </div>
            </div>`;
        }).join('');
}

// ---------- Commande et paiement ----------

// L'API prend une recette par commande : chaque ligne du panier devient une commande payée avec la même carte.
async function payer(evenement) {
    evenement.preventDefault();
    const form = evenement.target;
    const champs = Object.fromEntries(new FormData(form));
    const erreur = $('#erreurPaiement');
    const bouton = form.querySelector('button[type=submit]');
    erreur.textContent = '';
    bouton.disabled = true;

    const payees = [];
    try {
        for (const ligne of [...panier]) {
            if (!ligne.idCommande) {
                const { commande } = await appelApi('/commandes', {
                    method: 'POST',
                    body: JSON.stringify({ idRecette: ligne.idRecette, nomClient: champs.nomClient, quantite: ligne.quantite }),
                });
                ligne.idCommande = commande.id;
                sauverPanier();
            }
            const { commande } = await appelApi(`/commandes/${ligne.idCommande}/paiement`, {
                method: 'POST',
                body: JSON.stringify({ numeroCarte: champs.numeroCarte, dateExpiration: champs.dateExpiration, code: champs.code }),
            });
            payees.push(commande);
            panier = panier.filter((l) => l !== ligne);
            sauverPanier();
        }
        afficherConfirmation(payees);
    } catch (e) {
        erreur.textContent = payees.length
            ? `${e.message} (${payees.length} commande(s) déjà payée(s), le reste est toujours dans votre panier.)`
            : e.message;
        $('#montantPaiement').textContent = euros.format(total());
    } finally {
        bouton.disabled = false;
    }
}

function afficherConfirmation(commandes) {
    $('#formPaiement').hidden = true;
    const conf = $('#confirmation');
    conf.hidden = false;
    conf.innerHTML = `
        <p class="succes">Merci ${esc(commandes[0]?.nomClient)}, votre commande est confirmée !</p>
        <p>À récupérer le samedi. Gardez vos numéros de commande :</p>
        <ul class="numeros">${commandes.map((c) => `
            <li>${esc(recette(c.idRecette)?.nom)} × ${c.quantite} — ${euros.format(c.montant)}<br>
                <small>N° ${esc(c.id)}</small></li>`).join('')}
        </ul>
        <button class="boutonPrincipal" data-fermer>Fermer</button>`;
}

function ouvrirPaiement() {
    $('#fenetrePanier').close();
    $('#formPaiement').hidden = false;
    $('#confirmation').hidden = true;
    $('#erreurPaiement').textContent = '';
    $('#montantPaiement').textContent = euros.format(total());
    $('#fenetrePaiement').showModal();
}

// ---------- Événements ----------

document.addEventListener('click', (e) => {
    const cible = e.target.closest('button');
    if (e.target.tagName === 'DIALOG') { // clic sur le fond, hors du cadre de la fenêtre
        const r = e.target.getBoundingClientRect();
        if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) e.target.close();
    }
    if (!cible) return;
    const d = cible.dataset;
    if (d.ajouter) ajouter(Number(d.ajouter));
    else if (d.detail) afficherRecette(Number(d.detail));
    else if (d.plus) changerQuantite(Number(d.plus), panier.find((l) => l.idRecette === Number(d.plus)).quantite + 1);
    else if (d.moins) changerQuantite(Number(d.moins), panier.find((l) => l.idRecette === Number(d.moins)).quantite - 1);
    else if (cible.classList.contains('fermer') || 'fermer' in d) cible.closest('dialog').close();
});

$('#boutonPanier').addEventListener('click', () => $('#fenetrePanier').showModal());
$('#voirBoutique').addEventListener('click', () => $('#Boutique').scrollIntoView({ behavior: 'smooth' }));
$('#allerPaiement').addEventListener('click', ouvrirPaiement);
$('#formPaiement').addEventListener('submit', payer);

majPanier();
chargerBoutique();
