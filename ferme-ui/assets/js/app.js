document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
  function synchroniser() {
    var sombre = document.documentElement.getAttribute('data-theme') === 'dark';
    btn.setAttribute('aria-pressed', sombre ? 'true' : 'false');
    btn.title = sombre ? 'Passer en mode clair' : 'Passer en mode sombre';
  }
  btn.addEventListener('click', function () {
    var suivant = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', suivant);
    try { localStorage.setItem('theme', suivant); } catch (e) {}
    synchroniser();
  });
  synchroniser();
});


document.querySelectorAll('form[data-confirm]').forEach(function (form) {
  form.addEventListener('submit', function (ev) {
    if (!window.confirm(form.dataset.confirm)) { ev.preventDefault(); }
  });
});


document.querySelectorAll('input[type=file][data-autosubmit]').forEach(function (input) {
  input.addEventListener('change', function () {
    if (!input.files || !input.files.length) return;
    var fichier = input.files[0];
    if (fichier.size > 2 * 1024 * 1024) {
      window.alert('La photo ne doit pas dépasser 2 Mo.');
      input.value = '';
      return;
    }
    input.form.submit();
  });
});


if (document.querySelector('nav.nav')) {

  
  document.addEventListener('click', function (e) {
    var lien = e.target.closest('a[href]');
    if (!lien) return;
    var href = lien.getAttribute('href') || '';
    if (!href || href.startsWith('#') || lien.target === '_blank' || e.ctrlKey || e.metaKey || e.shiftKey) return;
    if (/^(https?:|mailto:|tel:)/.test(href)) return;

    e.preventDefault();
    document.body.classList.add('sortie');
    setTimeout(function () { window.location.href = href; }, 250);
  });

  
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) document.body.classList.remove('sortie');
  });

  
  document.addEventListener('pointerdown', function (e) {
    var bouton = e.target.closest('button:not(:disabled), .btn');
    if (!bouton) return;

    var rect = bouton.getBoundingClientRect();
    var taille = Math.max(rect.width, rect.height);
    var onde = document.createElement('span');
    onde.className = 'ondulation';
    onde.style.width = onde.style.height = taille + 'px';
    onde.style.left = (e.clientX - rect.left - taille / 2) + 'px';
    onde.style.top = (e.clientY - rect.top - taille / 2) + 'px';
    bouton.appendChild(onde);
    setTimeout(function () { onde.remove(); }, 600);
  });
}
