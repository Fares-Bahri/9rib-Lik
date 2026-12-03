const FRAIS_LIVRAISON = 3;   
const SEUIL_GRATUIT = 45;    
let sousTotal = 0;

const champs = ["prenom", "nom", "telephone", "email", "adresse"];
champs.forEach(c => document.getElementById(c).value = localStorage.getItem("client_" + c) || "");


function paiementChoisi() {
  return document.querySelector("input[name='paiement']:checked").value;
}

document.querySelectorAll("input[name='paiement']").forEach(r => r.addEventListener("change", majPaiement));

function majPaiement() {
  const carte = paiementChoisi() === "carte";
  document.getElementById("bloc-carte").style.display = carte ? "block" : "none";
  document.getElementById("bloc-especes").style.display = carte ? "none" : "block";

  if (carte) {
    const ce = document.getElementById("carte-email");
    if (!ce.value) ce.value = document.getElementById("email").value.trim();
    const cn = document.getElementById("carte-nom");
    if (!cn.value) cn.value = (document.getElementById("prenom").value + " " + document.getElementById("nom").value).trim();
  }
}


const inNum = document.getElementById("carte-numero");
const inExp = document.getElementById("carte-exp");
const inCvv = document.getElementById("carte-cvv");

inNum.addEventListener("input", () => {
  inNum.value = inNum.value.replace(/\D/g, "").slice(0, 16).replace(/(.{4})/g, "$1 ").trim();
});
inExp.addEventListener("input", () => {
  const d = inExp.value.replace(/\D/g, "").slice(0, 4);
  inExp.value = d.length > 2 ? d.slice(0, 2) + "/" + d.slice(2) : d;
});
inCvv.addEventListener("input", () => {
  inCvv.value = inCvv.value.replace(/\D/g, "").slice(0, 4);
});

function verifierCarte() {
  const v = id => document.getElementById(id).value.trim();

  if (!/^\d{16}$/.test(v("carte-numero").replace(/\s/g, ""))) return "Numéro de carte invalide (16 chiffres).";

  const m = v("carte-exp").match(/^(\d{2})\/(\d{2})$/);
  if (!m) return "Date d'expiration invalide (format MM/AA).";
  const mois = parseInt(m[1]), annee = 2000 + parseInt(m[2]);
  if (mois < 1 || mois > 12) return "Mois d'expiration invalide.";
  const now = new Date();
  if (annee < now.getFullYear() || (annee === now.getFullYear() && mois < now.getMonth() + 1)) return "Cette carte est expirée.";

  if (!/^\d{3,4}$/.test(v("carte-cvv"))) return "Code de sûreté invalide (3 ou 4 chiffres).";
  if (v("carte-nom").split(/\s+/).filter(Boolean).length < 2) return "Indiquez le nom et le prénom du titulaire de la carte.";
  if (!/^\S+@\S+\.\S+$/.test(v("carte-email"))) return "Email invalide.";
  return "";
}


function fraisLivraison() {
  return sousTotal >= SEUIL_GRATUIT ? 0 : FRAIS_LIVRAISON;
}

function afficherPanier() {
  const panier = getPanier();
  const zone = document.getElementById("articles");

  if (panier.length === 0) {
    zone.innerHTML = "<p>Votre panier est vide.</p><br><a class='btn' href='produits.html'>Voir les produits</a>";
    document.getElementById("resume").style.display = "none";
    document.getElementById("offre").style.display = "none";
    return;
  }
  document.getElementById("resume").style.display = "block";
  document.getElementById("offre").style.display = "block";

  sousTotal = 0;
  zone.innerHTML = panier.map(i => {
    const st = prixPour(i.prix, i.quantite);
    sousTotal += st;
    return `
      <div class="ligne-panier">
        <div class="mini-emoji">${emoji(i.nom)}</div>
        <div class="ligne-info">
          <strong>${i.nom}</strong>
          <small>${i.prix.toFixed(2)} DT/kg</small>
        </div>
        <div class="stepper">
          <button onclick="changer(${i.id}, -${PAS})">−</button>
          <span>${formatQte(i.quantite)}</span>
          <button onclick="changer(${i.id}, ${PAS})">+</button>
        </div>
        <div class="ligne-prix">${dt(st)} DT</div>
        <button class="btn-x" onclick="retirer(${i.id})" title="Retirer">✕</button>
      </div>`;
  }).join("");

  sousTotal = Math.round(sousTotal * 1000) / 1000;
  majTotaux();
}

function majTotaux() {
  const frais = fraisLivraison();
  const total = sousTotal + frais;

  document.getElementById("sous-total").textContent = dt(sousTotal) + " DT";
  document.getElementById("frais").textContent = frais === 0 ? "Gratuite 🎉" : dt(frais) + " DT";
  document.getElementById("total").textContent = dt(total) + " DT";
  document.getElementById("montant-especes").textContent = dt(total) + " DT";

  const offre = document.getElementById("offre");
  if (sousTotal >= SEUIL_GRATUIT) {
    offre.className = "offre gagnee";
    offre.innerHTML = "<p>🎉 Livraison gratuite pour votre commande !</p>";
  } else {
    const reste = SEUIL_GRATUIT - sousTotal;
    const pct = Math.round(sousTotal / SEUIL_GRATUIT * 100);
    offre.className = "offre";
    offre.innerHTML = `<p>🚚 Plus que <strong>${dt(reste)} DT</strong> pour la livraison gratuite (dès ${SEUIL_GRATUIT} DT)</p>
      <div class="offre-barre"><div style="width:${pct}%"></div></div>`;
  }
}

function changer(id, delta) {
  const panier = getPanier();
  const item = panier.find(i => i.id === id);
  if (!item) return;

  const nouvelle = item.quantite + delta;
  if (nouvelle < PAS) { retirer(id); return; }
  if (nouvelle > Math.floor(item.stock * 1000)) { afficherToast("Stock maximum atteint"); return; }

  item.quantite = nouvelle;
  savePanier(panier);
  afficherPanier();
}

function retirer(id) {
  savePanier(getPanier().filter(i => i.id !== id));
  afficherPanier();
}


function confirmerCommande() {
  const v = id => document.getElementById(id).value.trim();
  const erreur = document.getElementById("erreur");
  const panier = getPanier();
  const paiement = paiementChoisi();

  if (!v("prenom") || !v("nom") || !v("telephone") || !v("email") || !v("adresse")) {
    erreur.textContent = "Veuillez remplir tous les champs obligatoires (*).";
    return;
  }

  let email = v("email");
  if (paiement === "carte") {
    const msg = verifierCarte();
    if (msg) { erreur.textContent = msg; return; }
    email = v("carte-email");
  }
  erreur.textContent = "";

  const frais = fraisLivraison();

  
  fetch("../backend/commande.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      prenom: v("prenom"), nom: v("nom"), telephone: v("telephone"),
      email: email, adresse: v("adresse"), note: v("note"), paiement: paiement,
      panier: panier.map(i => ({ id: i.id, quantite: i.quantite }))  
    })
  })
    .then(r => r.json())
    .then(rep => {
      if (rep.succes) {
        champs.forEach(c => localStorage.setItem("client_" + c, v(c)));
        localStorage.setItem("telephone", v("telephone"));
        localStorage.setItem("derniere_commande", JSON.stringify({
          id: rep.id_commande, total: rep.total, frais: frais, paiement: paiement,
          nom: v("prenom"), articles: panier
        }));
        localStorage.removeItem("panier");
        window.location.href = "confirmation.html";
      } else {
        erreur.textContent = rep.message;
      }
    })
    .catch(() => { erreur.textContent = "Erreur de connexion au serveur."; });
}

afficherPanier();