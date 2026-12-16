(async () => {
  const mij = await api.haal('api/mij.php');
  api.csrf = mij.csrf;

  if (mij.ingelogd) {
    location.replace(mij.gebruiker.moet_wijzigen ? 'wachtwoord-wijzigen.html' : 'overzicht.html');
    return;
  }

  const form = document.querySelector('[data-loginform]');
  const fout = document.querySelector('[data-fout]');

  const knop = form.querySelector('button[type="submit"]');

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    fout.hidden = true;
    // Uit, anders telt dubbelklikken als twee pogingen.
    if (knop) knop.disabled = true;
    try {
      const r = await api.stuur('api/sessie.php', {
        actie: 'inloggen',
        voornaam: form.voornaam.value,
        achternaam: form.achternaam.value,
        wachtwoord: form.wachtwoord.value,
      });
      location.replace(r.naar);
    } catch (e) {
      fout.textContent = e.message;
      fout.hidden = false;
    } finally {
      if (knop) knop.disabled = false;
    }
  });
})().catch((e) => {
  const fout = document.querySelector('[data-fout]');
  fout.textContent = e.message;
  fout.hidden = false;
});
