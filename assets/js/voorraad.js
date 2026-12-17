const KNOPPEN = {
  in_winkel:    [['uitgeven', 'Uitgeven', true], ['reserveren', 'Reserveren', false]],
  gereserveerd: [['uitgeven', 'Uitgeven', true], ['reservering_weg', 'Reservering weg', false]],
  uitgegeven:   [['terugzetten', 'Terugzetten', false]],
  vermist:      [['gevonden', 'Gevonden', false]],
};

const MELDINGEN = {
  uitgeven:        (r) => `${r.code} uitgegeven: ${r.item}, maat ${r.maat}`
                          + (r.aan ? ` · meegegeven aan ${r.aan}.` : '.'),
  reserveren:      (r) => `${r.code} hangt apart voor ${r.voor}, tot ${nlDatum(r.tot)}.`,
  reservering_weg: (r) => `${r.code} staat weer in de winkel.`,
  terugzetten:     (r) => `${r.code} staat weer in de winkel.`,
  gevonden:        (r) => `${r.code} is weer gevonden en staat in de winkel.`,
  verwijderen:     (r) => `${r.code} (${r.item}, maat ${r.maat}) is uit de voorraad verwijderd.`,
};

(async () => {
  const ik = await start('voorraad');
  if (!ik) return;

  // Een docent of admin mag voor iemand anders reserveren en de duur kiezen.
  const staf = ik.rol === 'docent' || ik.rol === 'admin';

  const kop         = document.querySelector('[data-kop]');
  const lijst       = document.querySelector('[data-lijst]');
  const filters     = document.querySelector('[data-filters]');
  const statusVak   = document.querySelector('[data-statusgroep]');
  const specialKnop = document.querySelector('[data-special]');
  const categorie   = filters.querySelector('[data-categorie]');
  const maattype    = filters.querySelector('[data-maattype]');
  const week        = filters.querySelector('[data-week]');
  const snelform    = document.querySelector('[data-snelform]');
  const venster     = document.querySelector('[data-detail]');
  const vensterVak  = document.querySelector('[data-detailinhoud]');
  const zoekveld    = filters.querySelector('[data-zoek], #zoek');
  const zoekknop    = filters.querySelector('[data-zoekknop]');

  const resVenster  = document.querySelector('[data-reserveervenster]');
  const resForm     = document.querySelector('[data-reserveerform]');
  const resStuk     = document.querySelector('[data-reserveerstuk]');
  const resUitleg   = document.querySelector('[data-reserveeruitleg]');
  const voorVeld    = document.querySelector('[data-voorveld]');
  const voorKeuze   = document.querySelector('[data-reserveervoor]');
  const dagenVeld   = document.querySelector('[data-dagenveld]');
  const dagenKeuze  = document.querySelector('[data-reserveerdagen]');

  const uitVenster  = document.querySelector('[data-uitgeefvenster]');
  const uitForm     = document.querySelector('[data-uitgeefform]');
  const uitStuk     = document.querySelector('[data-uitgeefstuk]');
  const uitUitleg   = document.querySelector('[data-uitgeefuitleg]');
  const aanVeld     = document.querySelector('[data-aanveld]');
  const aanKeuze    = document.querySelector('[data-uitgeefaan]');

  // Een student ziet bij andermans reservering geen knoppen: die mag hij niet gebruiken.
  const knoppenVoor = (k) => (k.status === 'gereserveerd' && !staf && Number(k.gereserveerd_voor) !== ik.id)
    ? [] : (KNOPPEN[k.status] || []);

  const boom = await api.haal('api/lijsten.php');
  categorie.insertAdjacentHTML('beforeend', boom.categorieen.map((c) =>
    `<option value="${c.id}">${esc(`${AFDELINGEN[c.afdeling]} · ${c.naam}`)}</option>`).join(''));
  maattype.insertAdjacentHTML('beforeend', Object.entries(MAATTYPES).map(([s, info]) =>
    `<option value="${s}">${esc(info.label)}</option>`).join(''));

  function vraag() {
    const p = urlParams();
    const q = new URLSearchParams();
    if (p.get('status')) q.set('status', p.get('status'));
    p.getAll('afdeling').forEach((a) => q.append('afdeling[]', a));
    ['categorie', 'maattype', 'week', 'special', 'pagina', 'zoek'].forEach((naam) => {
      if (p.get(naam)) q.set(naam, p.get(naam));
    });
    return q;
  }

  function zet(naam, waarde, resetPagina = true) {
    const p = urlParams();
    if (waarde === null || waarde === '' || waarde === false) p.delete(naam);
    else p.set(naam, waarde);
    if (resetPagina) p.delete('pagina');
    zetUrl(p);
    laad().catch(meldFout);
  }

  async function laad() {
    const d = await api.haal(`api/voorraad.php?${vraag()}`);
    const p = urlParams();

    kop.innerHTML = `${d.totaal.in_winkel} in de winkel · ${d.totaal.gereserveerd} gereserveerd<br>
      ${d.totaal.uitgegeven} uitgegeven · <span class="accent">${d.totaal.vermist} vermist</span> · ${d.totaal.specials} bijzonder`;

    const tellers = { alle: 0, in_winkel: 0, gereserveerd: 0, uitgegeven: 0, vermist: 0 };
    d.tellers.forEach((t) => { tellers[t.status] = Number(t.aantal); tellers.alle += Number(t.aantal); });

    const status = p.get('status') || 'alle';
    statusVak.querySelectorAll('.filterknop').forEach((el) => el.remove());
    statusVak.insertAdjacentHTML('beforeend', Object.entries({ alle: 'Alle', ...STATUSSEN }).map(([sleutel, label]) => `
      <button type="button" class="filterknop" data-status="${sleutel}" aria-current="${sleutel === status}">
        <span>${esc(label)}</span>
        <span class="filterknop__aantal">${tellers[sleutel]}</span>
      </button>`).join(''));
    statusVak.querySelectorAll('[data-status]').forEach((knop) => {
      knop.addEventListener('click', () => zet('status', knop.dataset.status === 'alle' ? null : knop.dataset.status));
    });

    specialKnop.setAttribute('aria-pressed', String(p.get('special') === '1'));
    week.innerHTML = '<option value="">Alle weken</option>' + d.weken.map((w) => `<option value="${w}">Week ${w}</option>`).join('');

    categorie.value = p.get('categorie') || '';
    maattype.value = p.get('maattype') || '';
    week.value = p.get('week') || '';
    const afdelingen = p.getAll('afdeling');
    filters.querySelectorAll('input[name="afdeling"]').forEach((vak) => { vak.checked = afdelingen.includes(vak.value); });
    const actief = ['status', 'special', 'categorie', 'maattype', 'week'].filter((s) => p.get(s)).length + afdelingen.length;
    filters.querySelector('[data-filteraantal]').textContent = actief ? `(${actief})` : '';

    lijst.innerHTML = d.rijen.length ? `
      <div class="kaarten">${d.rijen.map((k) => `
        <article class="kaartje${k.status === 'uitgegeven' ? ' kaartje--uit' : ''}">
          <div class="kaartje__body">
            <div class="kaartje__kop">
              <button type="button" class="kaartje__code" data-detailcode="${esc(k.code)}">${esc(k.code)}</button>
              <span class="weekchip">WK.${k.week}</span>
            </div>
            <p class="kaartje__item">${esc(k.item)}</p>
            <p class="kaartje__pad">${esc(`${AFDELINGEN[k.afdeling]} · ${k.categorie}`)}</p>
            ${k.status === 'gereserveerd' && k.voor_naam ? `
              <p class="kaartje__reservering">Voor ${esc(k.voor_naam)}<br>
                <span>tot ${esc(nlDatum(k.reservering_tot))}</span></p>` : ''}
            <div class="kaartje__labels">
              <span class="maatchip">${esc(k.maat)}</span>
              <span class="statuslabel statuslabel--${k.status}">${esc(STATUSSEN[k.status])}</span>
              ${Number(k.special) ? '<span class="special" data-ster></span>' : ''}
            </div>
          </div>
          <div class="kaartje__acties">${knoppenVoor(k).map(([actie, label, zwart]) => `
            <button type="button" class="kaartknop${zwart ? ' kaartknop--zwart' : ''}" data-code="${esc(k.code)}" data-actie="${actie}">${esc(label)}</button>`).join('')}
          </div>
        </article>`).join('')}</div>
      ${d.paginas > 1 ? `
      <nav class="paginering" aria-label="Pagina's">
        ${d.pagina > 1 ? `<button type="button" class="knop-klein" data-pagina="${d.pagina - 1}">Vorige</button>` : ''}
        <span class="paginering__tekst">Pagina ${d.pagina} van ${d.paginas}</span>
        ${d.pagina < d.paginas ? `<button type="button" class="knop-klein" data-pagina="${d.pagina + 1}">Volgende</button>` : ''}
      </nav>` : ''}`
      : '<p class="leeg">Geen kledingstukken met deze filters.</p>';

    lijst.querySelectorAll('[data-ster]').forEach((el) => {
      el.innerHTML = icoonSter() + ' Bijzonder';
      el.removeAttribute('data-ster');
    });
    verschijn('.kaartje', { y: 12, stagger: 0.03 });

    lijst.querySelectorAll('[data-actie]').forEach((knop) => {
      knop.addEventListener('click', () => startActie(knop.dataset.code, knop.dataset.actie));
    });
    lijst.querySelectorAll('[data-pagina]').forEach((knop) => {
      knop.addEventListener('click', () => zet('pagina', knop.dataset.pagina, false));
    });
    lijst.querySelectorAll('[data-detailcode]').forEach((knop) => {
      knop.addEventListener('click', () => toonDetail(knop.dataset.detailcode));
    });
  }

  // Datum plus tijd, bijv. "Ma 24 nov 10:30".
  function wanneer(waarde) {
    return waarde ? `${nlDatum(waarde)} ${tijd(waarde)}` : '';
  }

  function maatTekst(d) {
    const soort = MAATTYPES[d.maattype];
    return soort ? `${d.maat} · ${soort.label.toLowerCase()}` : d.maat;
  }

  function detailHtml(d) {
    const regels = [
      ['Soort', d.item],
      ['Categorie', `${AFDELINGEN[d.afdeling]} · ${d.categorie}`],
      ['Maat', maatTekst(d)],
      ['Kleur', d.kleur],
      ['Staat', d.staat],
      ['Merk', d.merk],
      ['Ophangweek', `Week ${d.week} · ${d.jaar}`],
      ['Ingevoerd door', `${d.ingevoerd_door || 'Onbekend'} · ${wanneer(d.ingevoerd_op)}`],
    ];
    if (d.gereserveerd_op) {
      regels.push(['Gereserveerd voor', d.voor_naam || 'Onbekend']);
      regels.push(['Hangt apart tot', nlDatum(d.reservering_tot)]);
      regels.push(['Vastgelegd door', `${d.gereserveerd_door || 'Onbekend'} · ${wanneer(d.gereserveerd_op)}`]);
    }
    if (d.uitgegeven_op) {
      regels.push(['Meegegeven aan', d.aan_naam || 'Niet genoteerd']);
      regels.push(['Uitgegeven door', `${d.uitgegeven_door || 'Onbekend'} · ${wanneer(d.uitgegeven_op)}`]);
    }

    return `
      <div class="detail__kop">
        <span class="detail__code" id="detailcode">${esc(d.code)}</span>
        <span class="weekchip">WK.${esc(d.week)}</span>
      </div>
      <p class="detail__item">${esc(d.item)}</p>
      <p class="detail__pad">${esc(`${AFDELINGEN[d.afdeling]} · ${d.categorie}`)}</p>
      <div class="detail__labels">
        <span class="statuslabel statuslabel--${esc(d.status)}">${esc(STATUSSEN[d.status])}</span>
        ${Number(d.special) ? `<span class="special">${icoonSter()} Bijzonder</span>` : ''}
      </div>
      <dl class="detail__lijst">
        ${regels.filter(([, waarde]) => waarde).map(([naam, waarde]) => `
          <div class="detail__rij">
            <dt>${esc(naam)}</dt>
            <dd>${esc(waarde)}</dd>
          </div>`).join('')}
      </dl>
      ${d.opmerking ? `
        <div class="detail__opmerking">
          <span class="detail__opmerkingkop">Opmerking</span>
          <p>${esc(d.opmerking)}</p>
        </div>` : ''}
      <div class="detail__acties">${knoppenVoor(d).map(([actie, label, zwart]) => `
        <button type="button" class="kaartknop${zwart ? ' kaartknop--zwart' : ''}" data-code="${esc(d.code)}" data-actie="${actie}">${esc(label)}</button>`).join('')}
      </div>
      ${ik.rol === 'admin' ? `
        <button type="button" class="detail__verwijder" data-verwijder="${esc(d.code)}"
          data-omschrijving="${esc(`${d.item}, maat ${d.maat}`)}">${icoon('verwijderen')} Verwijderen uit voorraad</button>` : ''}`;
  }

  async function toonDetail(code) {
    try {
      const d = await api.haal(`api/voorraad.php?detail=${encodeURIComponent(code)}`);
      vensterVak.innerHTML = detailHtml(d);
      vensterVak.querySelectorAll('[data-actie]').forEach((knop) => {
        knop.addEventListener('click', async () => {
          venster.close();
          await startActie(knop.dataset.code, knop.dataset.actie);
        });
      });
      vensterVak.querySelector('[data-verwijder]')?.addEventListener('click', async (ev) => {
        const knop = ev.currentTarget;
        if (!confirm(`${knop.dataset.verwijder} (${knop.dataset.omschrijving}) definitief verwijderen?\n\n`
                   + 'Dit kan niet ongedaan worden. Het blijft wel zichtbaar in het logboek.')) return;
        venster.close();
        await wijzig(knop.dataset.verwijder, 'verwijderen');
      });
      venster.showModal();
      if (beweegt()) {
        gsap.fromTo(venster, { y: 16, opacity: 0 }, { y: 0, opacity: 1, duration: 0.25, ease: 'power2.out', overwrite: true });
      }
    } catch (e) {
      meldFout(e);
    }
  }

  async function wijzig(code, actie, extra = {}) {
    try {
      const r = await api.stuur('api/voorraad.php', { code, actie, ...extra });
      toonFlash({ type: 'ok', tekst: MELDINGEN[actie](r) });
    } catch (e) {
      if (e.message === 'niet ingelogd' || e.message === 'geen toegang') return;
      toonFlash({ type: 'fout', tekst: e.message });
    }
    await laad().catch(meldFout);
  }

  // Reserveren en uitgeven gaan via een venster, de rest direct.
  function startActie(code, actie) {
    if (actie === 'reserveren') return vraagReservering(code);
    if (actie === 'uitgeven') return vraagUitgifte(code);
    return wijzig(code, actie);
  }

  // De namenlijst halen we één keer op en bewaren we.
  let personen = null;
  async function haalPersonen() {
    if (!personen) personen = (await api.haal('api/voorraad.php?personen=1')).personen;
    return personen;
  }

  // Keuzemenu met jezelf bovenaan, daarna studenten en docenten apart.
  function vulPersonen(keuze, lijst, leeg = '') {
    const groep = (rol) => lijst.filter((p) => p.rol === rol && p.id !== ik.id)
      .map((p) => `<option value="${p.id}">${esc(p.naam)}${p.klas ? esc(` · ${p.klas}`) : ''}</option>`).join('');

    keuze.innerHTML = `${leeg ? `<option value="">${esc(leeg)}</option>` : ''}
      <option value="${ik.id}">Voor mijzelf · ${esc(volledigeNaam(ik))}</option>
      <optgroup label="Studenten">${groep('student')}</optgroup>
      <optgroup label="Docenten">${groep('docent')}</optgroup>`;
  }

  function stukRegel(d) {
    return `<span class="venster__code">${esc(d.code)}</span> ${esc(d.item)} · maat ${esc(d.maat)} · ${esc(d.kleur)}`;
  }

  // Laat zien tot welke dag het blijft hangen, terwijl je kiest.
  function werkResUitlegBij() {
    const dagen = Number(dagenKeuze.value || RESERVERING_DAGEN);
    const tot = new Date(Date.now() + dagen * 86400000);
    resUitleg.textContent = `Blijft apart hangen tot ${nlDatum(tot)}. Daarna hangt het vanzelf weer in de winkel.`;
  }

  async function vraagReservering(code) {
    try {
      const d = await api.haal(`api/voorraad.php?detail=${encodeURIComponent(code)}`);
      resStuk.innerHTML = stukRegel(d);
      resForm.dataset.code = d.code;

      if (staf) {
        vulPersonen(voorKeuze, await haalPersonen());
        dagenKeuze.innerHTML = [1, 2, 3, 5, 7, 10, 14].map((n) =>
          `<option value="${n}"${n === RESERVERING_DAGEN ? ' selected' : ''}>${n} ${n === 1 ? 'dag' : 'dagen'}</option>`).join('');
        voorVeld.hidden = false;
        dagenVeld.hidden = false;
      }

      werkResUitlegBij();
      resVenster.showModal();
      (staf ? voorKeuze : resForm.querySelector('[type="submit"]')).focus();
    } catch (e) {
      meldFout(e);
    }
  }

  async function vraagUitgifte(code) {
    try {
      const d = await api.haal(`api/voorraad.php?detail=${encodeURIComponent(code)}`);

      // Meteen zeggen dat het niet kan, in plaats van een venster dat toch faalt.
      if (d.status !== 'in_winkel' && d.status !== 'gereserveerd') {
        toonFlash({ type: 'fout', tekst: `${d.code} staat op ${STATUSSEN[d.status].toLowerCase()}. Uitgeven kan niet.` });
        return;
      }
      if (d.status === 'gereserveerd' && !staf && Number(d.gereserveerd_voor) !== ik.id) {
        toonFlash({ type: 'fout', tekst: `${d.code} is gereserveerd voor ${d.voor_naam || 'iemand anders'}.` });
        return;
      }

      uitStuk.innerHTML = stukRegel(d);
      uitForm.dataset.code = d.code;

      // Hing het al apart, dan ligt de ontvanger vast.
      if (d.status === 'gereserveerd' && d.gereserveerd_voor) {
        aanVeld.hidden = true;
        uitUitleg.textContent = `Dit stuk is gereserveerd voor ${d.voor_naam}. Het gaat naar die persoon.`;
      } else if (staf) {
        vulPersonen(aanKeuze, await haalPersonen(), 'Kies wie het meekrijgt');
        aanVeld.hidden = false;
        uitUitleg.textContent = 'Wie het meekrijgt wordt bij het kledingstuk genoteerd.';
      } else {
        aanVeld.hidden = true;
        uitUitleg.textContent = 'Dit stuk komt op jouw naam te staan.';
      }

      uitVenster.showModal();
      (aanVeld.hidden ? uitForm.querySelector('[type="submit"]') : aanKeuze).focus();
    } catch (e) {
      meldFout(e);
    }
  }

  dagenKeuze.addEventListener('change', werkResUitlegBij);

  resForm.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const extra = staf ? { voor: Number(voorKeuze.value), dagen: Number(dagenKeuze.value) } : {};
    resVenster.close();
    await wijzig(resForm.dataset.code, 'reserveren', extra);
  });

  uitForm.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    if (!aanVeld.hidden && !aanKeuze.value) { aanKeuze.focus(); return; }
    const extra = (!aanVeld.hidden) ? { aan: Number(aanKeuze.value) } : {};
    uitVenster.close();
    await wijzig(uitForm.dataset.code, 'uitgeven', extra);
  });

  document.querySelectorAll('[data-sluit]').forEach((knop) => {
    knop.addEventListener('click', () => {
      (knop.dataset.sluit === 'reserveer' ? resVenster : uitVenster).close();
    });
  });

  [resVenster, uitVenster].forEach((v) => {
    v.addEventListener('click', (ev) => { if (ev.target === v) v.close(); });
  });

  document.querySelector('[data-detailsluit]').addEventListener('click', () => venster.close());
  // Klikken op de donkere achtergrond sluit ook.
  venster.addEventListener('click', (ev) => { if (ev.target === venster) venster.close(); });

  // Zoeken: tijdens het typen, maar pas als je even stilvalt.
  let zoektimer;
  zoekveld.value = urlParams().get('zoek') || '';
  zoekveld.addEventListener('input', () => {
    clearTimeout(zoektimer);
    zoektimer = setTimeout(() => zet('zoek', zoekveld.value.trim()), 300);
  });
  zoekknop.addEventListener('click', () => zet('zoek', zoekveld.value.trim()));
  filters.addEventListener('submit', (ev) => {
    ev.preventDefault();
    zet('zoek', zoekveld.value.trim());
  });

  const filterknop = filters.querySelector('[data-filterknop]');
  filterknop.addEventListener('click', () => {
    const open = !filters.classList.contains('filters--open');
    filters.classList.toggle('filters--open', open);
    filterknop.setAttribute('aria-expanded', String(open));
  });

  specialKnop.addEventListener('click', () => zet('special', urlParams().get('special') === '1' ? null : '1'));
  categorie.addEventListener('change', () => zet('categorie', categorie.value));
  maattype.addEventListener('change', () => zet('maattype', maattype.value));
  week.addEventListener('change', () => zet('week', week.value));

  filters.querySelectorAll('input[name="afdeling"]').forEach((vak) => {
    vak.addEventListener('change', () => {
      const p = urlParams();
      p.delete('afdeling');
      filters.querySelectorAll('input[name="afdeling"]:checked').forEach((v) => p.append('afdeling', v.value));
      p.delete('pagina');
      zetUrl(p);
      laad().catch(meldFout);
    });
  });

  snelform.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const code = snelform.code.value.trim();
    if (!code) return;
    snelform.reset();
    await vraagUitgifte(code);
  });

  await laad();
})().catch(meldFout);
