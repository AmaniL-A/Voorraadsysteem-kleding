(async () => {
  if (!await start('accounts', ['admin'])) return;

  const lijst     = document.querySelector('[data-lijst]');
  const cijfers   = document.querySelector('[data-cijfers]');
  const zoekform  = document.querySelector('[data-zoekform]');
  const gVenster  = document.querySelector('[data-gegevensvenster]');
  const gKop      = document.querySelector('[data-gegevenskop]');
  const form      = document.querySelector('[data-accountform]');
  const knoptekst = form.querySelector('[data-knoptekst]');

  let rolFilter = urlParams().get('rol') || 'alle';
  let zoek = urlParams().get('zoek') || '';
  let rol = 'student';


  // Het wachtwoord in een venster, niet in een melding bovenaan de pagina.
  // Anders staat het buiten beeld zodra je in een lange lijst naar beneden bent.
  function toonGegevens(kop, r) {
    gKop.textContent = kop;
    gVenster.querySelector('[data-gnaam]').textContent = r.naam;
    gVenster.querySelector('[data-ginlog]').textContent = r.inlognaam;
    gVenster.querySelector('[data-gww]').textContent = r.wachtwoord;
    gVenster.showModal();
  }

  zetKopieerKnoppen();

  document.querySelectorAll('[data-gegevenssluit]').forEach((knop) => {
    knop.addEventListener('click', () => gVenster.close());
  });
  gVenster.addEventListener('click', (ev) => { if (ev.target === gVenster) gVenster.close(); });

  async function laad() {
    const p = new URLSearchParams();
    if (rolFilter !== 'alle') p.set('rol', rolFilter);
    if (zoek) p.set('zoek', zoek);
    zetUrl(p);

    const d = await api.haal(`api/accounts.php?${p}`);

    zoekform.zoek.value = zoek;
    document.querySelectorAll('[data-rolfilter]').forEach((k) => {
      k.setAttribute('aria-current', String(k.dataset.rolfilter === rolFilter));
    });

    cijfers.innerHTML = `
      <div class="cijfer"><span class="cijfer__waarde" data-waarde="${Number(d.cijfers.studenten)}">0</span><span class="cijfer__label">Studenten</span></div>
      <div class="cijfer"><span class="cijfer__waarde" data-waarde="${Number(d.cijfers.docenten)}">0</span><span class="cijfer__label">Docenten</span></div>
      <div class="cijfer"><span class="cijfer__waarde" data-waarde="${Number(d.cijfers.actief)}">0</span><span class="cijfer__label">Actief deze week</span></div>
      <div class="cijfer cijfer--zwart"><span class="cijfer__waarde" data-waarde="1">0</span><span class="cijfer__label">Admin</span></div>`;
    telOp(cijfers);

    if (!form.wachtwoord.value) form.wachtwoord.value = d.wachtwoord;

    lijst.innerHTML = d.lijst.length ? d.lijst.map((g) => {
      const naam = `${g.voornaam} ${g.achternaam}`;
      return `
      <div class="accountrij">
        <div class="accountrij__naam">
          <strong>${esc(naam)}</strong>
          <span>${esc(g.gebruikersnaam)}${g.klas ? esc(` · klas ${g.klas}`) : ''}</span>
        </div>
        <div><span class="rollabel${g.rol === 'docent' ? ' rollabel--zwart' : ''}">${esc(g.rol[0].toUpperCase() + g.rol.slice(1))}</span></div>
        <div class="accountrij__laatst">
          <span class="accountrij__koptekst">Laatst in</span>
          ${esc(laatstIn(g.laatst_ingelogd))}
        </div>
        <div class="accountrij__acties">
          <button type="button" class="knop-klein" data-reset="${g.id}" data-naam="${esc(naam)}">Nieuw wachtwoord</button>
          <button type="button" class="knop-icoon" aria-label="Verwijderen" data-verwijder="${g.id}" data-naam="${esc(naam)}" data-icoon="verwijderen"></button>
        </div>
      </div>`;
    }).join('') : '<p class="leeg">Geen accounts gevonden.</p>';

    vulIconen(lijst);
    verschijn('.accountrij', { y: 10, stagger: 0.04, duration: 0.3 });

    lijst.querySelectorAll('[data-reset]').forEach((knop) => {
      knop.addEventListener('click', async () => {
        // Het huidige wachtwoord vervalt hierdoor, dus eerst even vragen.
        if (!confirm(`Nieuw wachtwoord voor ${knop.dataset.naam}?\n\n`
                   + 'Het wachtwoord dat die persoon nu heeft werkt daarna niet meer.')) return;
        try {
          const r = await api.stuur('api/accounts.php', { actie: 'reset', id: Number(knop.dataset.reset) });
          await laad();
          toonGegevens('Nieuw wachtwoord', r);
        } catch (e) { meldFout(e); }
      });
    });

    lijst.querySelectorAll('[data-verwijder]').forEach((knop) => {
      knop.addEventListener('click', async () => {
        if (!confirm(`Account van ${knop.dataset.naam} verwijderen?`)) return;
        try {
          await api.stuur('api/accounts.php', { actie: 'verwijderen', id: Number(knop.dataset.verwijder) });
          toonFlash({ type: 'ok', tekst: 'Account verwijderd.' });
          await laad();
        } catch (e) { meldFout(e); }
      });
    });
  }

  function zetRol(nieuw) {
    rol = nieuw;
    form.querySelectorAll('[data-rolknop]').forEach((k) => {
      k.setAttribute('aria-pressed', String(k.dataset.rolknop === rol));
    });
    knoptekst.textContent = rol === 'student' ? 'Student-account aanmaken' : 'Docent-account aanmaken';
  }

  form.querySelectorAll('[data-rolknop]').forEach((knop) => {
    knop.addEventListener('click', () => zetRol(knop.dataset.rolknop));
  });

  form.querySelector('[data-nieuwww]').addEventListener('click', async () => {
    const d = await api.haal('api/accounts.php?nieuw_wachtwoord=1');
    form.wachtwoord.value = d.wachtwoord;
  });

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    try {
      const r = await api.stuur('api/accounts.php', {
        actie: 'aanmaken',
        rol,
        voornaam: form.voornaam.value,
        achternaam: form.achternaam.value,
        wachtwoord: form.wachtwoord.value,
        moet_wijzigen: form.moet_wijzigen.checked,
      });
      form.voornaam.value = form.achternaam.value = '';
      const nieuw = await api.haal('api/accounts.php?nieuw_wachtwoord=1');
      form.wachtwoord.value = nieuw.wachtwoord;
      await laad();
      toonGegevens(r.rol === 'docent' ? 'Docent-account aangemaakt' : 'Student-account aangemaakt', r);
    } catch (e) { meldFout(e); }
  });

  document.querySelectorAll('[data-rolfilter]').forEach((knop) => {
    knop.addEventListener('click', () => { rolFilter = knop.dataset.rolfilter; laad(); });
  });
  zoekform.addEventListener('submit', (ev) => {
    ev.preventDefault();
    zoek = zoekform.zoek.value.trim();
    laad();
  });

  zetRol('student');
  await laad();
})().catch(meldFout);
