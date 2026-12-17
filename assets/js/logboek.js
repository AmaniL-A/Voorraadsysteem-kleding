// Wat er in het logboek kan staan, en hoe het in gewoon Nederlands heet.
const HANDELINGEN = {
  invoeren:        { label: 'Ingevoerd',        zin: (r) => `voerde ${r.code} in` },
  reserveren:      { label: 'Gereserveerd',     zin: (r) => `reserveerde ${r.code}${r.betrof_naam ? ` voor ${r.betrof_naam}` : ''}` },
  reservering_weg: { label: 'Reservering weg',  zin: (r) => `haalde de reservering van ${r.code} weg` },
  uitgeven:        { label: 'Uitgegeven',       zin: (r) => `gaf ${r.code} uit${r.betrof_naam ? ` aan ${r.betrof_naam}` : ''}` },
  terugzetten:     { label: 'Teruggezet',       zin: (r) => `zette ${r.code} terug in de winkel` },
  gevonden:        { label: 'Teruggevonden',    zin: (r) => `vond ${r.code} terug` },
  verwijderd:      { label: 'Verwijderd',       zin: (r) => `verwijderde ${r.code} uit de voorraad` },
  classificatie_weg: { label: 'Classificatie weg', zin: (r) => `verwijderde ${r.item}` },
  vermist:         { label: 'Vermist',          zin: (r) => `zette ${r.code} op vermist na een hertelling` },
};

(async () => {
  if (!await start('logboek', ['admin'])) return;

  const kop        = document.querySelector('[data-kop]');
  const lijst      = document.querySelector('[data-lijst]');
  const filters    = document.querySelector('[data-filters]');
  const actieVak   = filters.querySelector('[data-actiegroep]');
  const persoon    = filters.querySelector('[data-persoon]');
  const dagen      = filters.querySelector('[data-dagen]');
  const zoekveld   = filters.querySelector('#zoek');
  const zoekknop   = filters.querySelector('[data-zoekknop]');

  function vraag() {
    const p = urlParams();
    const q = new URLSearchParams();
    ['actie', 'persoon', 'zoek', 'pagina'].forEach((naam) => {
      if (p.get(naam)) q.set(naam, p.get(naam));
    });
    q.set('dagen', p.get('dagen') ?? '30');
    return q;
  }

  function zet(naam, waarde, resetPagina = true) {
    const p = urlParams();
    if (waarde === null || waarde === '') p.delete(naam);
    else p.set(naam, waarde);
    if (resetPagina) p.delete('pagina');
    zetUrl(p);
    laad();
  }

  // "Vandaag 14:05" leest prettiger dan een volledige datum bij alles.
  function wanneer(moment) {
    return `${laatstIn(moment)} ${tijd(moment)}`;
  }

  async function laad() {
    const d = await api.haal(`api/logboek.php?${vraag()}`);
    const p = urlParams();

    kop.textContent = d.totaal === 0
      ? 'Nog niets vastgelegd in deze periode.'
      : `${d.totaal} ${d.totaal === 1 ? 'handeling' : 'handelingen'} in deze periode.`;

    // Filterknoppen per handeling, met hoe vaak ze voorkomen.
    const huidig = p.get('actie') || 'alle';
    const alle = d.tellers.reduce((som, t) => som + Number(t.aantal), 0);
    actieVak.querySelectorAll('.filterknop').forEach((el) => el.remove());
    actieVak.insertAdjacentHTML('beforeend', [['alle', 'Alles', alle]]
      .concat(d.tellers.map((t) => [t.actie, HANDELINGEN[t.actie]?.label || t.actie, Number(t.aantal)]))
      .map(([sleutel, label, aantal]) => `
        <button type="button" class="filterknop" data-actie="${esc(sleutel)}" aria-current="${sleutel === huidig}">
          <span>${esc(label)}</span>
          <span class="filterknop__aantal">${aantal}</span>
        </button>`).join(''));
    actieVak.querySelectorAll('[data-actie]').forEach((knop) => {
      knop.addEventListener('click', () => zet('actie', knop.dataset.actie === 'alle' ? null : knop.dataset.actie));
    });

    persoon.innerHTML = '<option value="">Iedereen</option>' + d.personen
      .map((pp) => `<option value="${pp.id}">${esc(pp.naam)}</option>`).join('');
    persoon.value = p.get('persoon') || '';
    dagen.value = p.get('dagen') ?? '30';

    lijst.innerHTML = d.regels.length ? `
      <div class="logboek">${d.regels.map((r) => {
        const soort = HANDELINGEN[r.actie];
        return `
        <div class="logregel">
          <div class="logregel__tijd">${esc(wanneer(r.moment))}</div>
          <div class="logregel__wat">
            <p class="logregel__zin"><strong>${esc(r.door_naam)}</strong>
              ${esc(soort ? soort.zin(r) : `${r.actie} ${r.code || ''}`)}</p>
            ${r.item ? `<p class="logregel__item">${esc(r.item)}</p>` : ''}
          </div>
          <div class="logregel__labels">
            <span class="rollabel${r.door_rol !== 'student' ? ' rollabel--zwart' : ''}">${esc(r.door_rol)}</span>
            <span class="statuslabel statuslabel--${esc(r.actie === 'uitgeven' ? 'uitgegeven' : (r.actie === 'reserveren' ? 'gereserveerd' : 'in_winkel'))}">${esc(soort ? soort.label : r.actie)}</span>
          </div>
        </div>`;
      }).join('')}</div>
      ${d.paginas > 1 ? `
      <nav class="paginering" aria-label="Pagina's">
        ${d.pagina > 1 ? `<button type="button" class="knop-klein" data-pagina="${d.pagina - 1}">Vorige</button>` : ''}
        <span class="paginering__tekst">Pagina ${d.pagina} van ${d.paginas}</span>
        ${d.pagina < d.paginas ? `<button type="button" class="knop-klein" data-pagina="${d.pagina + 1}">Volgende</button>` : ''}
      </nav>` : ''}`
      : '<p class="leeg">Niets gevonden met deze filters.</p>';

    verschijn('.logregel', { y: 8, stagger: 0.02, duration: 0.3 });

    lijst.querySelectorAll('[data-pagina]').forEach((knop) => {
      knop.addEventListener('click', () => zet('pagina', knop.dataset.pagina, false));
    });
  }

  let zoektimer;
  zoekveld.value = urlParams().get('zoek') || '';
  zoekveld.addEventListener('input', () => {
    clearTimeout(zoektimer);
    zoektimer = setTimeout(() => zet('zoek', zoekveld.value.trim()), 300);
  });
  zoekknop.addEventListener('click', () => zet('zoek', zoekveld.value.trim()));
  filters.addEventListener('submit', (ev) => { ev.preventDefault(); zet('zoek', zoekveld.value.trim()); });

  persoon.addEventListener('change', () => zet('persoon', persoon.value));
  dagen.addEventListener('change', () => zet('dagen', dagen.value));

  await laad();
})().catch(meldFout);
