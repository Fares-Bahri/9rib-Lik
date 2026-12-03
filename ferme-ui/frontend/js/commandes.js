const zone = document.getElementById("liste-commandes");
const champTel = document.getElementById("tel");
const ETAPES = ["Confirmée", "En préparation", "Prête", "Récupérée"];
const PAIEMENTS = { especes: "💵 Espèces à la livraison", carte: "💳 Carte bancaire" };

champTel.value = localStorage.getItem("telephone") || "";
if (champTel.value) charger();

function charger() {
  const tel = champTel.value.trim();
  if (tel === "") {
    zone.innerHTML = "<p>Entrez le numéro utilisé lors de votre commande.</p>";
    return;
  }
  localStorage.setItem("telephone", tel);

  fetch("../backend/historique.php?telephone=" + encodeURIComponent(tel))
    .then(r => r.json())
    .then(afficher)
    .catch(err => {
      console.error("ERREUR :", err);
      zone.innerHTML = "<p class='message-erreur'>Impossible de charger les commandes.</p>";
    });
}


function etapeActuelle(minutes) {
  if (minutes < 1) return 0;
  if (minutes < 3) return 1;
  if (minutes < 6) return 2;
  return 3;
}

function afficher(commandes) {
  if (commandes.length === 0) {
    zone.innerHTML = "<div class='boite'><p>Aucune commande trouvée pour ce numéro.</p></div>";
    return;
  }

  zone.innerHTML = commandes.map(c => {
    const date = new Date(c.date_commande.replace(" ", "T")).toLocaleString("fr-FR", {
      day: "numeric", month: "long", year: "numeric", hour: "2-digit", minute: "2-digit"
    });
    const etape = etapeActuelle(parseInt(c.minutes));
    const frais = parseFloat(c.frais || 0);
    const total = parseFloat(c.total);
    const sousTotal = total - frais;

    const suivi = ETAPES.map((e, i) =>
      `<div class="${i <= etape ? "actif" : ""}">${e}</div>`).join("");

    
    const articles = c.articles.map(a => {
      const kg = parseFloat(a.quantite);
      return `
      <div class="cmd-article">
        <div class="mini-emoji">${emoji(a.nom)}</div>
        <div class="cmd-nom">${esc(a.nom)}<small>${formatQte(kg * 1000)} × ${parseFloat(a.prix).toFixed(2)} DT/kg</small></div>
        <div class="cmd-prix">${dt(a.prix * kg)} DT</div>
      </div>`;
    }).join("");

    const nomComplet = esc(((c.prenom || "") + " " + (c.nom_client || "")).trim()) || "—";

    return `
      <div class="cmd">
        <div class="cmd-haut">
          <div>
            <h3>Commande n° ${c.id}</h3>
            <span class="cmd-date">${date}</span>
          </div>
          <span class="cmd-statut ${etape === 3 ? "fini" : ""}">${ETAPES[etape]}</span>
        </div>

        <div class="suivi">${suivi}</div>

        <div class="infos-client">
          <div><small>Client</small><strong>${nomComplet}</strong></div>
          <div><small>Téléphone</small><strong>${esc(c.telephone)}</strong></div>
          <div><small>Email</small><strong>${esc(c.email) || "—"}</strong></div>
          <div><small>Adresse de livraison</small><strong>${esc(c.adresse) || "—"}</strong></div>
          <div><small>Paiement</small><strong>${PAIEMENTS[c.paiement] || PAIEMENTS.especes}</strong></div>
          ${c.note ? `<div><small>Note</small><strong>${esc(c.note)}</strong></div>` : ""}
        </div>

        ${articles}

        <div class="resume-ligne"><span>Sous-total</span><span>${dt(sousTotal)} DT</span></div>
        <div class="resume-ligne"><span>Livraison</span><span>${frais > 0 ? dt(frais) + " DT" : "Gratuite"}</span></div>
        <div class="cmd-bas">
          <div><small>Total</small><br><strong>${dt(total)} DT</strong></div>
          <button class="btn-clair" onclick='recommander(${JSON.stringify(c.articles)})'>Commander à nouveau</button>
        </div>
      </div>`;
  }).join("");
}

function recommander(articles) {
  fetch("../backend/produits.php")
    .then(r => r.json())
    .then(produits => {
      const panier = getPanier();
      let ajoutes = 0;

      articles.forEach(a => {
        const p = produits.find(x => parseInt(x.id) === parseInt(a.id));
        if (!p) return;
        const stock = parseFloat(p.quantite_stock);
        if (stock <= 0) return;

        const stockG = Math.floor(stock * 1000);
        const grammes = Math.round(parseFloat(a.quantite) * 1000);
        const id = parseInt(p.id);
        const existant = panier.find(i => i.id === id);

        if (existant) {
          existant.quantite = Math.min(existant.quantite + grammes, stockG);
          existant.stock = stock;
        } else {
          panier.push({ id, nom: p.nom, prix: parseFloat(p.prix), stock, quantite: Math.min(grammes, stockG) });
        }
        ajoutes++;
      });

      savePanier(panier);
      afficherToast(ajoutes > 0 ? "✓ Articles ajoutés au panier" : "Produits indisponibles");
      if (ajoutes > 0) setTimeout(() => window.location.href = "commande.html", 900);
    });
}