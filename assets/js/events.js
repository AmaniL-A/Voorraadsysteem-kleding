(async () => {
  if (!await start('events')) return;
  // Een datum in het verleden kan niet: zo'n event zou nergens te zien zijn.
  const vandaag = new Date();
  document.querySelector('#datum').min = new Date(vandaag.getTime() - vandaag.getTimezoneOffset() * 60000).toISOString().slice(0, 10);

  const lijst = document.querySelector('[data-lijst]');
  const form  = document.querySelector('[data-eventform]');
  let magBeheren = false;

  async function laad() {
    const d = await api.haal('api/events.php');
    magBeheren = d.magBeheren;
    form.hidden = !magBeheren;
    document.querySelector('[data-aantal]').textContent = d.events.length;

    lijst.querySelectorAll('.event, .leeg').forEach((el) => el.remove());

    if (!d.events.length) {
      lijst.insertAdjacentHTML('beforeend', '<p class="leeg">Nog geen events gepland.</p>');
      return;
    }

    lijst.insertAdjacentHTML('beforeend', d.events.map((ev) => {
      const d1 = datum(ev.datum);
      const wanneer = [
        ev.start_tijd ? ev.start_tijd.slice(0, 5) + (ev.eind_tijd ? ' tot ' + ev.eind_tijd.slice(0, 5) : '') : '',
        ev.locatie || '',
      ].filter(Boolean).join(' · ');

      return `
      <article class="event">
        <div class="event__datum">
          <span class="event__dag">${DAGEN_KORT[dagIndex(d1)]}</span>
          <span class="event__nummer">${d1.getDate()}</span>
          <span class="event__maand">${MAANDEN[d1.getMonth()]} ${String(d1.getFullYear()).slice(2)}</span>
        </div>
        <div class="event__tekst">
          <h3 class="event__naam">${esc(ev.naam)}</h3>
          ${wanneer ? `<p class="event__wanneer">${esc(wanneer)}</p>` : ''}
          ${ev.omschrijving ? `<p class="event__uitleg">${esc(ev.omschrijving)}</p>` : ''}
        </div>
        ${magBeheren ? `<button type="button" class="knop-klein" data-verwijder="${ev.id}" data-icoon="verwijderen"> Verwijderen</button>` : ''}
      </article>`;
    }).join(''));

    vulIconen(lijst);
    verschijn('.event', { y: 14, stagger: 0.05 });

    lijst.querySelectorAll('[data-verwijder]').forEach((knop) => {
      knop.addEventListener('click', async () => {
        if (!confirm('Dit event verwijderen?')) return;
        try {
          await api.stuur('api/events.php', { actie: 'verwijderen', id: Number(knop.dataset.verwijder) });
          toonFlash({ type: 'ok', tekst: 'Event verwijderd.' });
          await laad();
        } catch (e) { meldFout(e); }
      });
    });
  }

  form.addEventListener('submit', async (ev) => {
    ev.preventDefault();
    const velden = Object.fromEntries(new FormData(form));
    if (velden.start_tijd && velden.eind_tijd && velden.eind_tijd <= velden.start_tijd) {
      toonFlash({ type: 'fout', tekst: 'De eindtijd moet na de begintijd liggen.' });
      return;
    }
    try {
      await api.stuur('api/events.php', velden);
      toonFlash({ type: 'ok', tekst: 'Event opgeslagen.' });
      form.reset();
      await laad();
    } catch (e) { meldFout(e); }
  });

  await laad();
})().catch(meldFout);
