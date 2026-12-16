(async () => {
  const mij = await api.haal('api/mij.php');
  if (!mij.ingelogd) {
    location.replace('index.html');
    return;
  }
  api.csrf = mij.csrf;

  const form = document.querySelector('[data-wwform]');
  const fout = document.querySelector('[data-fout]');
  const knop = form.querySelector('button[type="submit"]');

  // Zelf wijzigen via het menu: dan eerst je huidige wachtwoord.
  const tijdelijk = mij.gebruiker.moet_wijzigen;
  if (!tijdelijk) {
    document.querySelector('[data-uitleg]').textContent = 'Kies een nieuw wachtwoord van minstens 8 tekens.';
    document.querySelector('[data-huidigveld]').hidden = false;
    form.huidig.required = true;
    document.querySelector('[data-terug]').hidden = false;
  }

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    fout.hidden = true;
    knop.disabled = true;
    try {
      const r = await api.stuur('api/sessie.php', {
        actie: 'wachtwoord',
        huidig: form.huidig.value,
        nieuw: form.nieuw.value,
        herhaal: form.herhaal.value,
      });
      if (!tijdelijk) zetFlash('ok', 'Je wachtwoord is gewijzigd.');
      location.replace(r.naar);
    } catch (e) {
      fout.textContent = e.message;
      fout.hidden = false;
      knop.disabled = false;
    }
  });
})().catch((e) => {
  const fout = document.querySelector('[data-fout]');
  fout.textContent = e.message;
  fout.hidden = false;
});
