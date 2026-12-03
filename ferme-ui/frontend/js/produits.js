const liste = document.getElementById("liste-produits");
const champRecherche = document.getElementById("recherche");
const filtreCat = document.getElementById("filtre-cat");
const filtreStock = document.getElementById("filtre-stock");
const STOCK_REFERENCE = 50;
let tousLesProduits = [];

fetch("../backend/produits.php")
  .then(r => r.json())
  .then(produits => { tousLesProduits = produits; afficher(); })
  .catch(err => {
    console.error("ERREUR :", err);
    liste.innerHTML = "<p class='message-erreur'>Impossible de charger les produits.</p>";
  });

champRecherche.addEventListener("input", afficher);
filtreCat.addEventListener("change", afficher);
filtreStock.addEventListener("change", afficher);

function afficher() {
  const texte = champRecherche.value.toLowerCase().trim();
  const cat = filtreCat.value;
  const filtre = filtreStock.value;
  liste.innerHTML = "";

  const resultats = tousLesProduits.filter(p => {
    const stock = parseFloat(p.quantite_stock);
    if (!p.nom.toLowerCase().includes(texte)) return false;
    if (cat !== "tous" && p.categorie !== cat) return false;
    if (filtre === "stock" && stock <= 0) return false;
    if (filtre === "rupture" && stock > 0) return false;
    return true;
  });

  if (resultats.length === 0) {
    liste.innerHTML = "<p>Aucun produit trouvé.</p>";
    return;
  }

  resultats.forEach(p => {
    const stock = parseFloat(p.quantite_stock);       
    const prix = parseFloat(p.prix);
    const enStock = stock > 0;
    const pourcent = Math.min(100, Math.round(stock / STOCK_REFERENCE * 100));
    
    const max = Math.min(1000, Math.floor(stock * 1000 / PAS) * PAS);
    const depart = Math.min(250, max);

    const carte = document.createElement("div");
    carte.className = "carte";
    carte.innerHTML = `
      <div class="carte-img ${enStock ? "" : "grise"}"><span class="emoji">${emoji(p.nom)}</span></div>
      <div class="carte-haut">
        <span class="tag">${p.categorie}</span>
        <span class="statut ${enStock ? "ouverte" : "fermee"}">${enStock ? "En stock" : "Rupture"}</span>
      </div>
      <h3>${p.nom}</h3>
      <div class="barre"><div class="barre-remplie" style="width:${pourcent}%"></div></div>
      <p class="stock-texte"><strong>${parseFloat(stock.toFixed(2))}</strong> kg disponibles</p>

      <div class="grammage ${enStock ? "" : "desactive"}">
        <div class="gram-haut"><span>Quantité</span><strong class="gram-val">${formatQte(depart)}</strong></div>
        <input type="range" class="gram-range" min="0" max="${max}" step="${PAS}" value="${depart}" ${enStock ? "" : "disabled"}>
        <div class="gram-echelle"><span>0 g</span><span>1 kg</span></div>
        <div class="gram-prix">≈ <span class="gram-total">${dt(prixPour(prix, depart))}</span> DT</div>
      </div>

      <div class="prix-ligne">
        <span class="prix">${prix.toFixed(2)} DT <small>/kg</small></span>
        <button class="btn-plus" ${enStock ? "" : "disabled"} title="Ajouter au panier">+</button>
      </div>`;

    const curseur = carte.querySelector(".gram-range");
    curseur.addEventListener("input", () => {
      const g = parseInt(curseur.value);
      carte.querySelector(".gram-val").textContent = formatQte(g);
      carte.querySelector(".gram-total").textContent = dt(prixPour(prix, g));
    });

    carte.querySelector("button").addEventListener("click", () => {
      ajouter(p, stock, parseInt(curseur.value));
    });
    liste.appendChild(carte);
  });
}

function ajouter(p, stock, grammes) {
  if (grammes <= 0) {
    afficherToast("Choisissez un grammage avec le curseur");
    return;
  }

  const panier = getPanier();
  const id = parseInt(p.id);
  const stockG = Math.floor(stock * 1000);
  const existant = panier.find(i => i.id === id);

  if (existant) {
    if (existant.quantite >= stockG) {
      afficherToast("Stock maximum atteint pour " + p.nom);
      return;
    }
    existant.quantite = Math.min(existant.quantite + grammes, stockG);
    existant.stock = stock;
  } else {
    panier.push({ id, nom: p.nom, prix: parseFloat(p.prix), stock, quantite: Math.min(grammes, stockG) });
  }

  savePanier(panier);
  afficherToast("✓ " + formatQte(grammes) + " de " + p.nom + " ajouté");
}