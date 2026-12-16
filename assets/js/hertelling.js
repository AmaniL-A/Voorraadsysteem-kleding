(async () => {
  if (!await start('hertelling')) return;

  const startscherm = document.querySelector('[data-startscherm]');
  const telscherm   = document.querySelector('[data-telscherm]');
  const startform   = document.querySelector('[data-startform]');
  const telform     = document.querySelector('[data-telform]');
  const afrondform  = document.querySelector('[data-afrondform]');
  const bericht     = document.querySelector('[data-telbericht]');
  const vulling     = document.querySelector('[data-voortgang]');
  const scopeCat    = document.querySelector('[data-scopecategorie]');

  const getoond = { waarde: 0 };
  let totaal = 0;
  let scope = 'alles';

  const boom = await api.haal('api/lijsten.php');
  scopeCat.insertAdjacentHTML('beforeend', boom.categorieen.map((c) =>
    `<option value="${c.id}" data-afdeling="${c.afdeling}">${esc(`${AFDELINGEN[c.afdeling]} · ${c.naam}`)}</option>`).join(''));

  async function laad() {
    const d = await api.haal('api/hertelling.php');

    startscherm.hidden = Boolean(d.lopend);
    telscherm.hidden = !d.lopend;
    tekenVorige(d.vorige);

    if (!d.lopend) {
      startform.hidden = !d.magStarten;
      document.querySelector('[data-geenrechten]').hidden = d.magStarten;
      animeerKop();
      return;
    }

    document.querySelector('[data-scope]').textContent = scopeTekst(d.lopend);
    document.querySelector('[data-gestart]').textContent =
      `Gestart door ${d.lopend.door || 'onbekend'} · ${tijd(d.lopend.gestart_op)}`;
    afrondform.hidden = !d.magStarten;

    totaal = d.regels.length;
    document.querySelector('[data-totaal]').textContent = totaal;
    getoond.waarde = d.regels.filter((r) => Number(r.geteld)).length;
    document.querySelector('[data-geteld]').textContent = getoond.waarde;

    tekenRegels(d.regels);
    zetVoortgang(getoond.waarde, false);
    animeerKop();
  }

  function tekenVorige(vorige) {
    const vak = document.querySelector('[data-vorige]');
    vak.querySelectorAll('.rij, .leeg').forEach((el) => el.remove());
    vak.insertAdjacentHTML('beforeend', vorige.length ? vorige.map((h) => `
      <div class="rij">
        <span class="rij__tekst"><span class="rij__item">${esc(`${nlDatum(h.afgerond_op)} · ${scopeTekst(h)}`)}</span></span>
        <span class="${Number(h.vermist) ? 'accent' : ''} rij__meta">${Number(h.vermist) ? esc(h.vermist + ' vermist') : 'alles gevonden'}</span>
      </div>`).join('') : '<p class="leeg">Nog geen hertelling gedaan.</p>');
  }

  function tekenRegels(regels) {
    const open   = regels.filter((r) => !Number(r.geteld));
    const geteld = regels.filter((r) => Number(r.geteld));
    const vak    = document.querySelector('[data-openlijst]');

    totaal = regels.length;
    document.querySelector('[data-totaal]').textContent = totaal;
    document.querySelector('[data-openaantal]').textContent = open.length;
    document.querySelector('[data-geteldaantal]').textContent = geteld.length;
    document.querySelector('[data-open]').textContent = open.length;

    vak.querySelectorAll('.telrij, .leeg').forEach((el) => el.remove());
    vak.insertAdjacentHTML('beforeend', open.length ? open.map((r) => `
      <div class="telrij">
        <span class="telrij__code">${esc(r.code)}</span>
        <span class="telrij__tekst">${esc(`${r.item} · ${r.maat} · Wk.${r.week}`)}</span>
        <button type="button" class="knop-klein" data-tel="${esc(r.code)}">Gevonden</button>
      </div>`).join('') : '<p class="leeg">Alles is gevonden.</p>');

    document.querySelector('[data-geteldlijst]').innerHTML = geteld.map((r) =>
      `<button type="button" class="chip" data-ongedaan="${esc(r.code)}" data-icoon="vink"> ${esc(r.code)}</button>`).join('');

    vulIconen(document.querySelector('[data-geteldlijst]'));

    vak.querySelectorAll('[data-tel]').forEach((knop) => {
      knop.addEventListener('click', () => tel(knop.dataset.tel, 'tellen'));
    });
    document.querySelectorAll('[data-ongedaan]').forEach((knop) => {
      knop.addEventListener('click', () => tel(knop.dataset.ongedaan, 'ongedaan'));
    });
  }

  function zetVoortgang(geteld, metAnimatie) {
    const breedte = totaal ? (geteld / totaal) * 100 + '%' : '0%';
    if (metAnimatie && beweegt()) gsap.to(vulling, { width: breedte, duration: 0.3, ease: 'power2.out' });
    else vulling.style.width = breedte;
  }

  function zetTeller(nieuw) {
    const el = document.querySelector('[data-geteld]');
    if (beweegt()) {
      gsap.to(getoond, {
        waarde: nieuw, duration: 0.3, ease: 'power2.out',
        onUpdate: () => { el.textContent = Math.round(getoond.waarde); },
      });
    } else {
      el.textContent = nieuw;
      getoond.waarde = nieuw;
    }
  }

  function toonBericht(tekst, fout) {
    bericht.hidden = false;
    bericht.textContent = tekst;
    bericht.classList.toggle('telbericht--fout', fout);
  }

  async function tel(code, actie) {
    try {
      const r = await api.stuur('api/hertelling.php', { actie, code });
      toonBericht(r.gevonden
        ? `${r.code} stond op vermist en is teruggevonden. Het staat weer in de winkel.`
        : actie === 'tellen'
        ? `${r.code} geteld: ${r.item}, maat ${r.maat}.`
        : `${r.code} staat weer op nog te vinden.`, false);
      tekenRegels(r.regels);
      const nu = r.regels.filter((x) => Number(x.geteld)).length;
      zetTeller(nu);
      zetVoortgang(nu, true);
    } catch (e) {
      if (e.message === 'niet ingelogd' || e.message === 'geen toegang') return;
      toonBericht(e.message, true);
      if (e.regels) tekenRegels(e.regels);
    }
  }

  document.querySelectorAll('[data-scopeknop]').forEach((knop) => {
    knop.addEventListener('click', () => {
      scope = knop.dataset.scopeknop;
      document.querySelectorAll('[data-scopeknop]').forEach((k) => {
        k.setAttribute('aria-pressed', String(k === knop));
      });
      [...scopeCat.options].forEach((optie) => {
        optie.hidden = Boolean(optie.dataset.afdeling) && scope !== 'alles' && optie.dataset.afdeling !== scope;
      });
      if (scopeCat.selectedOptions[0]?.hidden) scopeCat.value = '';
    });
  });

  startform.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    try {
      await api.stuur('api/hertelling.php', { actie: 'starten', scope, categorie: scopeCat.value });
      toonFlash({ type: 'ok', tekst: 'Telling gestart.' });
      await laad();
    } catch (e) { meldFout(e); }
  });

  telform.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const code = telform.code.value.trim();
    if (!code) return;
    telform.reset();
    telform.code.focus();
    await tel(code, 'tellen');
  });

  afrondform.querySelector('[data-annuleer]').addEventListener('click', async () => {
    if (!confirm('Telling annuleren? Er gaat niets op Vermist en wat je hebt geteld vervalt.')) return;
    try {
      await api.stuur('api/hertelling.php', { actie: 'annuleren' });
      toonFlash({ type: 'ok', tekst: 'Telling geannuleerd. De voorraad is niet veranderd.' });
      await laad();
    } catch (e) { meldFout(e); }
  });

  afrondform.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const open = Number(document.querySelector('[data-open]').textContent) || 0;
    if (!confirm(open
      ? `Telling afronden? ${open} ${open === 1 ? 'stuk is' : 'stukken zijn'} niet gevonden en ${open === 1 ? 'gaat' : 'gaan'} op Vermist.`
      : 'Telling afronden? Alles is gevonden.')) return;
    const knop = afrondform.querySelector('[type="submit"]');
    knop.disabled = true;
    try {
      const r = await api.stuur('api/hertelling.php', { actie: 'afronden' });
      toonFlash({
        type: 'ok',
        tekst: r.vermist.length
          ? `Afgerond. ${r.vermist.length} stuks staan nu op Vermist: ${r.vermist.join(', ')}.`
          : 'Alles is gevonden. Niets op Vermist.',
      });
      await laad();
    } catch (e) { meldFout(e); } finally { knop.disabled = false; }
  });

  await laad();
})().catch(meldFout);
