
const EMOJIS = {
  "Tomates": "🍅", "Pommes de terre": "🥔", "Carottes": "🥕", "Poivrons": "🫑",
  "Aubergines": "🍆", "Oignons": "🧅", "Concombres": "🥒", "Ail": "🧄",
  "Laitue": "🥬", "Maïs": "🌽", "Piments": "🌶️",
  "Oranges": "🍊", "Citrons": "🍋", "Fraises": "🍓", "Pommes": "🍎",
  "Bananes": "🍌", "Raisins": "🍇", "Pastèque": "🍉", "Melon": "🍈", "Pêches": "🍑",
  "Poires": "🍐", "Cerises": "🍒", "Ananas": "🍍", "Mangues": "🥭",
  "Kiwis": "🥝", "Avocats": "🥑"
};

const PAS = 50; 

function emoji(nom) { return EMOJIS[nom] || "🌱"; }


function dt(x) { return (Math.round(x * 1000) / 1000).toFixed(3); }


function formatQte(g) {
  g = Math.round(g);
  if (g < 1000) return g + " g";
  return parseFloat((g / 1000).toFixed(3)) + " kg";
}


function prixPour(prixKg, g) { return prixKg * g / 1000; }


function getPanier() { return JSON.parse(localStorage.getItem("panier") || "[]"); }

function savePanier(panier) {
  localStorage.setItem("panier", JSON.stringify(panier));
  majCompteur();
}

function majCompteur() {
  const c = document.getElementById("compteur");
  if (c) c.textContent = getPanier().length;
}

function esc(t) {
  return String(t ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
}

function afficherToast(message) {
  let t = document.getElementById("toast");
  if (!t) {
    t = document.createElement("div");
    t.id = "toast";
    t.className = "toast";
    document.body.appendChild(t);
  }
  t.textContent = message;
  t.classList.add("visible");
  clearTimeout(t.minuteur);
  t.minuteur = setTimeout(() => t.classList.remove("visible"), 2200);
}

majCompteur();
document.addEventListener("click", e => {
  const a = e.target.closest("a[href]");
  if (!a) return;
  const href = a.getAttribute("href");
  if (!href || href.startsWith("#") || a.target === "_blank" || e.ctrlKey || e.metaKey || e.shiftKey) return;
  if (/^(https?:|mailto:|tel:)/.test(href)) return;

  e.preventDefault();
  document.body.classList.add("sortie");
  setTimeout(() => { window.location.href = href; }, 250);
});
window.addEventListener("pageshow", e => {
  if (e.persisted) document.body.classList.remove("sortie");
});
document.addEventListener("pointerdown", e => {
  const b = e.target.closest("button:not(:disabled), .btn");
  if (!b) return;

  const r = b.getBoundingClientRect();
  const taille = Math.max(r.width, r.height);
  const onde = document.createElement("span");
  onde.className = "ondulation";
  onde.style.width = onde.style.height = taille + "px";
  onde.style.left = (e.clientX - r.left - taille / 2) + "px";
  onde.style.top = (e.clientY - r.top - taille / 2) + "px";
  b.appendChild(onde);
  setTimeout(() => onde.remove(), 600);
});
document.addEventListener("click", e => {
  const bouton = e.target.closest(".btn-plus");
  if (!bouton || bouton.disabled) return;

  const source = bouton.closest(".carte")?.querySelector(".emoji");
  const cible = document.getElementById("compteur");
  if (!source || !cible) return;

  const s = source.getBoundingClientRect();
  const t = cible.getBoundingClientRect();
  const x0 = s.left + s.width / 2, y0 = s.top + s.height / 2;
  const dx = (t.left + t.width / 2) - x0;
  const dy = (t.top + t.height / 2) - y0;

  const vol = document.createElement("div");
  vol.className = "vol";
  vol.textContent = source.textContent;
  vol.style.left = x0 + "px";
  vol.style.top = y0 + "px";
  document.body.appendChild(vol);

  vol.animate([
    { transform: "translate(-50%, -50%) scale(1)", opacity: 1 },
    { transform: `translate(calc(-50% + ${dx * 0.5}px), calc(-50% + ${dy * 0.5 - 90}px)) scale(.8)`, opacity: 1, offset: 0.5 },
    { transform: `translate(calc(-50% + ${dx}px), calc(-50% + ${dy}px)) scale(.2)`, opacity: 0.4 }
  ], { duration: 800, easing: "ease-in-out" }).onfinish = () => {
    vol.remove();
    cible.classList.remove("rebond");
    void cible.offsetWidth;
    cible.classList.add("rebond");
  };
});