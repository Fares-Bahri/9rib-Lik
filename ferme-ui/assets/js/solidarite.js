
document.querySelectorAll('form[data-don-form]').forEach(function (form) {
  var bloc = form.querySelector('[data-champ-montant]');
  if (!bloc) return;

  var input = bloc.querySelector('input[name="montant"]');
  var radios = form.querySelectorAll('input[name="type_don"]');

  function maj() {
    var choisi = form.querySelector('input[name="type_don"]:checked');
    var financier = !!choisi && choisi.value === 'financier';
    bloc.hidden = !financier;
    if (input) input.required = financier;
  }

  radios.forEach(function (radio) {
    radio.addEventListener('change', maj);
  });
  maj();
});
