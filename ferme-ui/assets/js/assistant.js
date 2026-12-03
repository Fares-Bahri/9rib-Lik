
(function () {
  var widget = document.querySelector('[data-assistant]');
  if (!widget) return;

  var toggle = widget.querySelector('.assistant-toggle');
  var panel = widget.querySelector('.assistant-panel');
  var fermer = widget.querySelector('.assistant-fermer');
  var form = widget.querySelector('#assistant-form');
  var input = widget.querySelector('#assistant-input');
  var messages = widget.querySelector('#assistant-messages');

  function ouvrir(ouverture) {
    panel.hidden = !ouverture;
    toggle.setAttribute('aria-expanded', ouverture ? 'true' : 'false');
    if (ouverture) input.focus();
  }

  toggle.addEventListener('click', function () { ouvrir(panel.hidden); });
  fermer.addEventListener('click', function () { ouvrir(false); toggle.focus(); });

  function ajouter(texte, role) {
    var bulle = document.createElement('div');
    bulle.className = 'assistant-msg ' + role;
    bulle.textContent = texte;
    messages.appendChild(bulle);
    messages.scrollTop = messages.scrollHeight;
    return bulle;
  }

  form.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var texte = input.value.trim();
    if (!texte) return;

    ajouter(texte, 'user');
    input.value = '';
    var bouton = form.querySelector('button');
    bouton.disabled = true;
    var attente = ajouter('…', 'bot attente');

    var donnees = new URLSearchParams();
    donnees.set('message', texte);

    fetch('index.php?action=assistant', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
      body: donnees.toString(),
      credentials: 'same-origin'
    })
      .then(function (reponse) {
        if (!reponse.ok) throw new Error('http');
        return reponse.json();
      })
      .then(function (data) {
        attente.remove();
        ajouter(data && data.reply ? String(data.reply) : "Je n'ai pas de réponse.", 'bot');
        if (data && Array.isArray(data.links)) {
          var zone = document.createElement('div');
          zone.className = 'assistant-liens';
          data.links.forEach(function (lien) {
            if (!lien || typeof lien.url !== 'string' || typeof lien.label !== 'string') return;
            var a = document.createElement('a');
            a.href = lien.url;
            a.textContent = lien.label;
            zone.appendChild(a);
          });
          if (zone.children.length) messages.appendChild(zone);
        }
        messages.scrollTop = messages.scrollHeight;
      })
      .catch(function () {
        attente.remove();
        ajouter('Connexion impossible. Réessayez dans un instant.', 'bot');
      })
      .finally(function () {
        bouton.disabled = false;
        input.focus();
      });
  });
})();
