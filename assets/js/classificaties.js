const ALFABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('');

(async () => {
  const ik = await start('classificaties', ['docent', 'admin']);
  if (!ik) return;
  const admin = ik.rol === 'admin';

  const form       = document.querySelector('[data-classificatieform]');
  const catlijst   = document.querySelector('[data-catlijst]');
  const afdeling   = form.querySelector('[data-fafdeling]');
  const catVeld    = form.querySelector('[data-fcategorie]');
  const catWrapper = form.querySelector('[data-categorieveld]');
  const maatWrap   = form.querySelector('[data-maattypeveld]');
  const maattype   = form.querySelector('[data-fmaattype]');
  const naam       = form.querySelector('[data-fnaam]');
  const letter     = form.querySelector('[data-fletter]');
  const status     = form.querySelector('[data-letterstatus]');
  const voorbeeld  = form.querySelector('[data-voorbeeld]');

  const soort = () => form.querySelector('[data-soortknop][aria-pressed="true"]').dataset.soortknop;

  let boom = { categorieen: [], items: [] };
  let open = 0;
  let gekozenAfdeling = urlParams().get('afdeling') === 'H' ? 'H' : 'D';

  maattype.innerHTML = Object.entries(MAATTYPES).map(([s, info]) =>
    `<option value="${s}">${esc(info.label)}</option>`).join('');

  // Letters die binnen een afdeling of categorie al bezet zijn, met de namen erbij.
  function bezet() {
    const genomen = {};
    if (soort() === 'categorie') {
      boom.categorieen.filter((c) => c.afdeling === afdeling.value)
        .forEach((c) => { (genomen[c.letter] ||= []).push(c.naam); });
    } else {
      boom.items.filter((i) => String(i.categorie_id) === String(catVeld.value))
        .forEach((i) => { (genomen[i.letter] ||= []).push(i.naam); });
    }
    return genomen;
  }

  function tel(lijst, sleutel) {
    const uit = {};
    lijst.forEach((x) => { uit[x[sleutel]] = (uit[x[sleutel]] || 0) + 1; });
    return uit;
  }

  async function laad() {
    boom = await api.haal('api/lijsten.php');

    document.querySelectorAll('[data-afdelingknop]').forEach((k) => {
      k.setAttribute('aria-current', String(k.dataset.afdelingknop === gekozenAfdeling));
    });
    afdeling.value = gekozenAfdeling;

    catVeld.innerHTML = boom.categorieen.map((c) =>
      `<option value="${c.id}" data-afdeling="${c.afdeling}">${esc(`${AFDELINGEN[c.afdeling]} · ${c.naam}`)}</option>`).join('');

    const vanAfdeling = boom.categorieen.filter((c) => c.afdeling === gekozenAfdeling);
    const catLetters = tel(vanAfdeling, 'letter');

    catlijst.innerHTML = vanAfdeling.map((c) => {
      const items = boom.items.filter((i) => String(i.categorie_id) === String(c.id));
      const itemLetters = tel(items, 'letter');
      const isOpen = Number(c.id) === open;

      return `
      <div class="catrij">
        <div class="catrij__kop">
          <button type="button" class="catrij__knop" data-open="${c.id}" aria-expanded="${isOpen}">
            <span class="catrij__badge${catLetters[c.letter] > 1 ? ' catrij__badge--dubbel' : ''}">${esc(c.letter)}</span>
            <span class="catrij__naam">${esc(c.naam)}</span>
            <span class="catrij__aantal">${items.length} ${items.length === 1 ? 'item' : 'items'}</span>
            <span class="catrij__chevron" data-icoon="${isOpen ? 'chevron-op' : 'chevron-neer'}"></span>
          </button>
          ${admin ? `<button type="button" class="catrij__weg" data-wegcat="${c.id}" data-naam="${esc(c.naam)}" data-aantal="${items.length}"
            aria-label="Categorie ${esc(c.naam)} verwijderen" title="Categorie verwijderen" data-icoon="verwijderen"></button>` : ''}
        </div>
        ${isOpen ? `<div class="itemchips">${items.map((i) => `
          <span class="itemchip">${esc(i.naam)}<b class="${itemLetters[i.letter] > 1 ? 'itemchip__dubbel' : ''}">${esc(i.letter)}</b>${admin ? `
            <button type="button" class="itemchip__weg" data-wegitem="${i.id}" data-naam="${esc(i.naam)}"
              aria-label="Item ${esc(i.naam)} verwijderen" title="Item verwijderen">&times;</button>` : ''}</span>`).join('')}</div>` : ''}
      </div>`;
    }).join('');

    vulIconen(catlijst);
    verschijn('.catrij', { y: 10, stagger: 0.02, duration: 0.3 });

    catlijst.querySelectorAll('[data-open]').forEach((knop) => {
      knop.addEventListener('click', () => {
        open = Number(knop.dataset.open) === open ? 0 : Number(knop.dataset.open);
        laad();
      });
    });

    catlijst.querySelectorAll('[data-wegcat]').forEach((knop) => {
      knop.addEventListener('click', () => {
        const n = Number(knop.dataset.aantal);
        const vraag = `Categorie ${knop.dataset.naam} verwijderen?`
          + (n ? `\n\nDe ${n} ${n === 1 ? 'item' : 'items'} erin ${n === 1 ? 'gaat' : 'gaan'} ook weg.` : '');
        verwijder('categorie', knop.dataset.wegcat, vraag);
      });
    });
    catlijst.querySelectorAll('[data-wegitem]').forEach((knop) => {
      knop.addEventListener('click', () => verwijder('item', knop.dataset.wegitem, `Item ${knop.dataset.naam} verwijderen?`));
    });

    filterCategorieen();
    toonStatus();
  }

  async function verwijder(wat, id, vraag) {
    if (!confirm(vraag)) return;
    try {
      const r = await api.stuur('api/classificaties.php', { actie: 'verwijderen', soort: wat, id: Number(id) });
      toonFlash({ type: 'ok', tekst: `Verwijderd: ${r.wat}.` });
      if (wat === 'categorie' && Number(id) === open) open = 0;
      await laad();
      letter.value = stelVoor();
      toonStatus();
    } catch (e) { meldFout(e); }
  }

  function stelVoor() {
    const genomen = bezet();
    const eerste = (naam.value.trim()[0] || '').toUpperCase();
    if (eerste && /[A-Z]/.test(eerste) && !genomen[eerste]) return eerste;
    return ALFABET.find((l) => !genomen[l]) || '';
  }

  function toonStatus() {
    const genomen = bezet();
    const waarde = letter.value.toUpperCase();
    status.className = 'letterstatus';

    if (!waarde) {
      status.textContent = 'Typ een naam, dan stellen we een vrije letter voor.';
      status.classList.add('letterstatus--grijs');
    } else if (genomen[waarde]) {
      status.textContent = `${waarde} is al van ${genomen[waarde].join(', ')}.`;
      status.classList.add('letterstatus--bezet');
    } else {
      status.textContent = `${waarde} is vrij.`;
      status.classList.add('letterstatus--vrij');
    }
    toonVoorbeeld();
  }

  function toonVoorbeeld() {
    const l = (letter.value || 'P').toUpperCase();
    let prefix;
    if (soort() === 'categorie') {
      prefix = afdeling.value + l + 'X';
    } else {
      const cat = boom.categorieen.find((c) => String(c.id) === String(catVeld.value));
      prefix = cat ? cat.afdeling + cat.letter + l : 'D' + l + 'X';
    }
    voorbeeld.textContent = [1, 2, 3].map((n) => prefix + n).join(', ');
  }

  function filterCategorieen() {
    [...catVeld.options].forEach((optie) => { optie.hidden = optie.dataset.afdeling !== afdeling.value; });
    if (catVeld.selectedOptions[0]?.hidden) {
      const eerste = [...catVeld.options].find((o) => !o.hidden);
      if (eerste) catVeld.value = eerste.value;
    }
  }

  function zetSoort(nieuw) {
    form.querySelectorAll('[data-soortknop]').forEach((k) => {
      k.setAttribute('aria-pressed', String(k.dataset.soortknop === nieuw));
    });
    catWrapper.hidden = nieuw !== 'item';
    maatWrap.hidden = nieuw !== 'categorie';
    naam.placeholder = nieuw === 'categorie' ? 'Bijv. Kinderkleding' : 'Bijv. Petten';
    letter.value = stelVoor();
    toonStatus();
  }

  document.querySelectorAll('[data-afdelingknop]').forEach((knop) => {
    knop.addEventListener('click', () => {
      gekozenAfdeling = knop.dataset.afdelingknop;
      open = 0;
      const p = urlParams();
      p.set('afdeling', gekozenAfdeling);
      zetUrl(p);
      laad();
    });
  });

  form.querySelectorAll('[data-soortknop]').forEach((knop) => {
    knop.addEventListener('click', () => zetSoort(knop.dataset.soortknop));
  });
  naam.addEventListener('input', () => { letter.value = stelVoor(); toonStatus(); });
  letter.addEventListener('input', () => { letter.value = letter.value.toUpperCase(); toonStatus(); });
  afdeling.addEventListener('change', () => { filterCategorieen(); letter.value = stelVoor(); toonStatus(); });
  catVeld.addEventListener('change', () => { letter.value = stelVoor(); toonStatus(); });

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    try {
      const r = await api.stuur('api/classificaties.php', {
        soort: soort(),
        afdeling: afdeling.value,
        categorie: catVeld.value,
        naam: naam.value,
        letter: letter.value,
        maattype: maattype.value,
      });
      toonFlash({
        type: 'ok',
        tekst: `${r.soort === 'categorie' ? 'Categorie' : 'Item'} ${r.naam} (${r.letter}) is toegevoegd.`,
      });
      naam.value = '';
      open = Number(r.id);
      await laad();
      letter.value = stelVoor();
      toonStatus();
    } catch (e) { meldFout(e); }
  });

  await laad();
  zetSoort('categorie');
})().catch(meldFout);
