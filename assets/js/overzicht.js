const ACTIES = [
  { titel: 'Kleding invoeren',   uitleg: 'Nieuw binnengekomen kleding een code geven', icoon: 'plus',       vak: 'zwart', link: 'invoeren.html' },
  { titel: 'Kleding uitgeven',   uitleg: 'Code scannen als iemand iets meeneemt',      icoon: 'uitgeven',   vak: 'wit',   link: 'voorraad.html' },
  { titel: 'Hertelling starten', uitleg: 'Rek langslopen en tellen wat er echt hangt', icoon: 'hertelling', vak: 'wit',   link: 'hertelling.html' },
  { titel: 'Events',             uitleg: null,                                         icoon: 'events',     vak: 'wit',   link: 'events.html' },
];

(async () => {
  const ik = await start('overzicht');
  if (!ik) return;

  const d = await api.haal('api/overzicht.php');

  document.querySelector('[data-begroeting]').textContent = begroeting(ik.voornaam);
  document.querySelector('[data-week]').textContent = `Week ${isoWeek()}`;

  const cijfers = [
    { waarde: d.cijfers.in_winkel,  label: 'In de winkel' },
    { waarde: d.cijfers.ingevoerd,  label: 'Ingevoerd deze week' },
    { waarde: d.cijfers.uitgegeven, label: 'Uitgegeven deze week' },
    { waarde: d.cijfers.vermist,    label: 'Vermist', accent: true },
  ];
  document.querySelector('[data-cijfers]').innerHTML = cijfers.map((c) => `
    <div class="cijfer${c.accent ? ' cijfer--accent' : ''}">
      <span class="cijfer__waarde" data-waarde="${Number(c.waarde)}">0</span>
      <span class="cijfer__label">${esc(c.label)}</span>
    </div>`).join('');

  const eventTekst = d.event
    ? `Volgende: ${d.event.naam}, ${nlDatum(d.event.datum)}`
    : 'Nog geen events gepland';

  document.querySelector('[data-acties]').insertAdjacentHTML('beforeend', ACTIES.map((a) => `
    <a class="actie" href="${a.link}">
      <span class="actie__vak actie__vak--${a.vak}" data-icoon="${a.icoon}"></span>
      <span class="actie__tekst">
        <span class="actie__titel">${esc(a.titel)}</span>
        <span class="actie__uitleg">${esc(a.uitleg ?? eventTekst)}</span>
      </span>
      <span class="actie__pijl" data-icoon="pijl"></span>
    </a>`).join(''));

  document.querySelector('[data-netbinnen]').insertAdjacentHTML('beforeend', d.netBinnen.length
    ? d.netBinnen.map((r) => `
      <div class="rij">
        <span class="rij__code">${esc(r.code)}</span>
        <span class="rij__tekst">
          <span class="rij__item">${esc(`${r.item} · ${r.maat}`)}</span>
          <span class="rij__meta">${esc(`${r.door || 'Onbekend'} · ${tijd(r.ingevoerd_op)}`)}</span>
        </span>
      </div>`).join('')
    : '<p class="leeg">Nog niets ingevoerd.</p>');

  const vak = document.querySelector('[data-hertelling]');
  if (d.hertelling) {
    const aantal = Number(d.hertelling.vermist);
    vak.innerHTML = `${esc(`${nlDatum(d.hertelling.afgerond_op)}, ${scopeTekst(d.hertelling).toLowerCase()}`)}.
      <strong>${aantal} ${aantal === 1 ? 'stuk' : 'stuks'}</strong> niet gevonden.`;
  } else {
    vak.textContent = 'Nog geen hertelling gedaan.';
  }

  vulIconen();
  telOp();
  verschijn('.actie', { y: 16, stagger: 0.06, duration: 0.4 });
})().catch(meldFout);
