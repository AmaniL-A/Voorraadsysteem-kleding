(async () => {
  if (!await start('invoeren')) return;

  const boom    = await api.haal('api/lijsten.php');
  const form    = document.querySelector('[data-invoerformulier]');
  const panelen = [...document.querySelectorAll('[data-paneel]')];
  const stappen = [...document.querySelectorAll('.stap')];
  const teller  = document.querySelector('[data-stapteller]');

  const keuze = { afdeling: null, categorie: null, item: null, maattype: null, maat: null, special: false };

  document.querySelector('[data-week]').textContent = `WK.${isoWeek()}`;
  document.querySelector('[data-kleur]').innerHTML = KLEUREN.map((k) => `<option>${esc(k)}</option>`).join('');
  document.querySelector('[data-staat]').innerHTML = STATEN.map((s) => `<option>${esc(s)}</option>`).join('');
  document.querySelector('[data-maattypes]').innerHTML = Object.entries(MAATTYPES).map(([sleutel, info]) =>
    `<button type="button" class="toggle" data-maattype="${sleutel}" aria-pressed="false">${esc(info.label)}</button>`).join('');

  function toonStap(nieuw) {
    if (nieuw === 2 && keuze.afdeling) tekenCategorieen();
    if (nieuw === 3 && keuze.categorie) tekenItems();

    panelen.forEach((p) => { p.hidden = Number(p.dataset.paneel) !== nieuw; });
    teller.textContent = `Stap ${nieuw} van 4`;

    stappen.forEach((knop, i) => {
      knop.classList.toggle('stap--nu', i + 1 === nieuw);
      knop.classList.toggle('stap--klaar', i + 1 < nieuw);
      knop.disabled = i + 1 > nieuw;
    });

    const paneel = panelen.find((p) => Number(p.dataset.paneel) === nieuw);
    if (beweegt()) {
      gsap.fromTo(paneel, { x: 24, opacity: 0 },
        { x: 0, opacity: 1, duration: 0.3, ease: 'power2.out', overwrite: true, clearProps: 'transform' });
    }
    if (viaToetsenbord) paneel.querySelector('button, select, input')?.focus({ preventScroll: true });
  }

  function tegel(letter, naam, bijKlik, gekozen) {
    const knop = document.createElement('button');
    knop.type = 'button';
    knop.className = 'tegel';
    knop.setAttribute('aria-pressed', String(Boolean(gekozen)));
    knop.innerHTML = '<span class="tegel__letter"></span><span class="tegel__naam"></span>';
    knop.querySelector('.tegel__letter').textContent = letter;
    knop.querySelector('.tegel__naam').textContent = naam;
    knop.addEventListener('click', bijKlik);
    return knop;
  }

  function tekenCategorieen() {
    document.querySelector('[data-categorieen]').replaceChildren(...boom.categorieen
      .filter((c) => c.afdeling === keuze.afdeling)
      .map((c) => tegel(c.letter, c.naam, () => kiesCategorie(c), keuze.categorie?.id === c.id)));
  }

  function tekenItems() {
    document.querySelector('[data-items]').replaceChildren(...boom.items
      .filter((i) => Number(i.categorie_id) === Number(keuze.categorie.id))
      .map((i) => tegel(i.letter, i.naam, () => kiesItem(i), keuze.item?.id === i.id)));
  }

  function kiesAfdeling(letter) {
    if (keuze.afdeling !== letter) { keuze.categorie = keuze.item = null; }
    keuze.afdeling = letter;
    document.querySelectorAll('[data-afdeling]').forEach((k) => {
      k.setAttribute('aria-pressed', String(k.dataset.afdeling === letter));
    });
    werkZijkantBij();
    toonStap(2);
  }

  function kiesCategorie(c) {
    if (keuze.categorie?.id !== c.id) keuze.item = null;
    keuze.categorie = c;
    werkZijkantBij();
    toonStap(3);
  }

  function kiesItem(i) {
    keuze.item = i;
    zetMaattype(i.maattype || keuze.categorie.maattype);
    werkZijkantBij();
    haalVolgendeCode();
    toonStap(4);
  }

  function zetMaattype(type) {
    keuze.maattype = type;
    document.querySelectorAll('[data-maattype]').forEach((k) => {
      k.setAttribute('aria-pressed', String(k.dataset.maattype === type));
    });
    document.querySelector('[data-maathint]').textContent = MAATTYPES[type].hint;
    tekenMaten(MAATTYPES[type].standaard);
  }

  function tekenMaten(gekozen) {
    document.querySelector('[data-maten]').replaceChildren(...maten(keuze.maattype).map((maat) => {
      const knop = document.createElement('button');
      knop.type = 'button';
      knop.className = 'maatpil';
      knop.textContent = maat;
      knop.addEventListener('click', () => kiesMaat(maat));
      return knop;
    }));
    kiesMaat(gekozen);
  }

  function kiesMaat(maat) {
    keuze.maat = maat;
    document.querySelectorAll('.maatpil').forEach((k) => {
      k.setAttribute('aria-pressed', String(k.textContent === maat));
    });
    werkZijkantBij();
  }

  function werkZijkantBij() {
    const toon = (sleutel, waarde) => {
      document.querySelector(`[data-keuze="${sleutel}"]`).textContent = waarde || 'Nog kiezen';
    };
    toon('afdeling', keuze.afdeling ? AFDELINGEN[keuze.afdeling] : '');
    toon('categorie', keuze.categorie?.naam);
    toon('item', keuze.item?.naam);
    toon('maat', keuze.maat);
    toon('special', keuze.item ? (keuze.special ? 'Ja' : 'Nee') : '');

    document.querySelector('[data-codespecial]').hidden = !keuze.special;
    document.querySelector('[data-specialblok]').classList.toggle('specialblok--aan', keuze.special);

    if (!keuze.item) tekenCode();
  }

  function tekenCode(volledig) {
    const vak = document.querySelector('[data-codepreview]');
    if (volledig) { vak.textContent = volledig; return; }
    const delen = [keuze.afdeling, keuze.categorie?.letter, keuze.item?.letter].filter(Boolean);
    vak.textContent = delen.length ? delen.join('') + '·' : '···';
  }

  async function haalVolgendeCode() {
    const prefix = keuze.afdeling + keuze.categorie.letter + keuze.item.letter;
    tekenCode(prefix + '·');
    try {
      const r = await api.haal(`api/invoeren.php?volgende=${encodeURIComponent(prefix)}`);
      if (keuze.item) tekenCode(r.code);
    } catch { tekenCode(prefix + '·'); }
  }

  document.querySelectorAll('[data-afdeling]').forEach((knop) => {
    knop.addEventListener('click', () => kiesAfdeling(knop.dataset.afdeling));
  });
  document.querySelectorAll('[data-maattype]').forEach((knop) => {
    knop.addEventListener('click', () => { zetMaattype(knop.dataset.maattype); werkZijkantBij(); });
  });
  document.querySelector('[data-specialknop]').addEventListener('click', (ev) => {
    keuze.special = !keuze.special;
    ev.currentTarget.setAttribute('aria-pressed', String(keuze.special));
    document.querySelector('[data-specialtekst]').textContent = keuze.special ? 'Bijzonder: aan' : 'Markeer als bijzonder';
    werkZijkantBij();
  });
  document.querySelectorAll('[data-terug]').forEach((knop) => {
    knop.addEventListener('click', () => toonStap(Number(knop.dataset.terug)));
  });
  stappen.forEach((knop) => {
    knop.addEventListener('click', () => { if (!knop.disabled) toonStap(Number(knop.dataset.naar)); });
  });

  const opslaanKnop = form.querySelector('[type="submit"]');
  let bezig = false;

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    // Dubbelklikken mag geen tweede kledingstuk opleveren.
    if (bezig) return;
    if (!keuze.item) { toonFlash({ type: 'fout', tekst: 'Kies eerst een item.' }); return; }

    bezig = true;
    opslaanKnop.disabled = true;
    try {
      const r = await api.stuur('api/invoeren.php', {
        item_id: keuze.item.id,
        maattype: keuze.maattype,
        maat: keuze.maat,
        kleur: form.kleur.value,
        staat: form.staat.value,
        merk: form.merk.value,
        special: keuze.special,
      });

      toonToast({
        code: r.code,
        details: [AFDELINGEN[keuze.afdeling], keuze.item.naam, keuze.maat, form.kleur.value].filter(Boolean).join(' · '),
        tekst: 'Staat nu in de voorraad als <strong>In winkel</strong>.',
        link: { href: 'voorraad.html', label: 'Bekijk in voorraad' },
      });

      keuze.afdeling = keuze.categorie = keuze.item = keuze.maat = null;
      keuze.special = false;
      document.querySelectorAll('[data-afdeling]').forEach((k) => k.setAttribute('aria-pressed', 'false'));
      document.querySelector('[data-specialknop]').setAttribute('aria-pressed', 'false');
      document.querySelector('[data-specialtekst]').textContent = 'Markeer als bijzonder';
      form.merk.value = '';
      form.kleur.selectedIndex = 0;
      form.staat.selectedIndex = 0;
      werkZijkantBij();
      toonStap(1);
    } catch (e) {
      meldFout(e);
    } finally {
      bezig = false;
      opslaanKnop.disabled = false;
    }
  });

  toonStap(1);
  const beginAfdeling = urlParams().get('afdeling');
  if (beginAfdeling === 'D' || beginAfdeling === 'H') kiesAfdeling(beginAfdeling);
})().catch(meldFout);
