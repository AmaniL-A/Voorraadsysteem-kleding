// Sidebar en meldingen. Elke pagina begint met start().
const MENU = [
  { sleutel: 'overzicht',  label: 'Overzicht',  link: 'overzicht.html',  icoon: 'overzicht' },
  { sleutel: 'invoeren',   label: 'Invoeren',   link: 'invoeren.html',   icoon: 'plus' },
  { sleutel: 'voorraad',   label: 'Voorraad',   link: 'voorraad.html',   icoon: 'uitgeven' },
  { sleutel: 'hertelling', label: 'Hertelling', link: 'hertelling.html', icoon: 'hertelling' },
  { sleutel: 'events',     label: 'Events',     link: 'events.html',     icoon: 'events' },
];

async function start(pagina, rollen) {
  const mij = await api.haal('api/mij.php');

  if (!mij.ingelogd) {
    location.replace('index.html');
    return null;
  }
  api.csrf = mij.csrf;

  if (mij.gebruiker.moet_wijzigen) {
    location.replace('wachtwoord-wijzigen.html');
    return null;
  }

  if (rollen && !rollen.includes(mij.gebruiker.rol)) {
    zetFlash('fout', 'Je hebt geen toegang tot die pagina.');
    location.replace('overzicht.html');
    return null;
  }

  vulIconen();
  bouwSidebar(mij.gebruiker, pagina);
  toonFlash();
  toonBewaardeToast();
  animeerKop();

  return mij.gebruiker;
}

function bouwSidebar(gebruiker, pagina) {
  const menu = [...MENU];
  if (gebruiker.rol === 'docent' || gebruiker.rol === 'admin') {
    menu.push({ groep: 'Alleen docent' });
    menu.push({ sleutel: 'classificaties', label: 'Classificaties', link: 'classificaties.html', icoon: 'classificaties' });
  }
  if (gebruiker.rol === 'admin') {
    menu.push({ groep: 'Alleen admin' });
    menu.push({ sleutel: 'accounts', label: 'Accounts', link: 'accounts.html', icoon: 'accounts' });
    menu.push({ sleutel: 'logboek', label: 'Logboek', link: 'logboek.html', icoon: 'hertelling' });
  }

  const regels = menu.map((item) => item.groep
    ? `<p class="menu__groep">${item.groep}</p>`
    : `<a class="menu__link" href="${item.link}"${item.sleutel === pagina ? ' aria-current="page"' : ''}>${icoon(item.icoon)}${item.label}</a>`
  ).join('');

  const sidebar = document.querySelector('[data-sidebar]');
  sidebar.innerHTML = `
    <div class="sidebar__balk">
      <a class="merk merk--klein" href="overzicht.html" aria-label="This is Free Fashion en Zadkine, naar overzicht">
        <span class="merk__woord">
          <span class="merk__regel merk__regel--1">This is</span>
          <span class="merk__regel merk__regel--2">Free</span>
          <span class="merk__regel merk__regel--3">
            <span>Fashion</span>
            <img class="merk__logo" src="assets/img/zadkine-logo.jpg" alt="">
          </span>
        </span>
        <span class="merk__sub">Shop · Voorraad</span>
      </a>
      <button type="button" class="sidebar__knop" aria-expanded="false" aria-controls="lade">
        <span data-menuicoon>${icoon('menu')}</span><span data-menutekst>Menu</span>
      </button>
    </div>
    <div class="sidebar__lade" id="lade">
      <nav class="menu" aria-label="Hoofdmenu">${regels}</nav>
      <div class="zijvoet">
        <p class="zijvoet__persoon"><strong></strong><br><span></span></p>
        <a class="zijvoet__wachtwoord" href="wachtwoord-wijzigen.html">Wachtwoord wijzigen</a>
        <button type="button" class="zijvoet__uitloggen" data-uitloggen>Uitloggen</button>
        <p class="zijvoet__opleiding">International Business &amp; Fashion</p>
      </div>
    </div>`;

  // Op een telefoon is de sidebar een balk bovenaan met een menuknop.
  const knop = sidebar.querySelector('.sidebar__knop');
  const zetOpen = (open) => {
    sidebar.classList.toggle('sidebar--open', open);
    knop.setAttribute('aria-expanded', String(open));
    knop.querySelector('[data-menuicoon]').innerHTML = icoon(open ? 'kruis' : 'menu');
    knop.querySelector('[data-menutekst]').textContent = open ? 'Sluiten' : 'Menu';
  };
  knop.addEventListener('click', () => zetOpen(!sidebar.classList.contains('sidebar--open')));
  document.addEventListener('keydown', (ev) => {
    if (ev.key === 'Escape' && sidebar.classList.contains('sidebar--open')) { zetOpen(false); knop.focus(); }
  });

  const persoon = document.querySelector('.zijvoet__persoon');
  persoon.querySelector('strong').textContent = volledigeNaam(gebruiker);
  persoon.querySelector('span').textContent = rolTekst(gebruiker);

  document.querySelector('[data-uitloggen]').addEventListener('click', async () => {
    const r = await api.stuur('api/sessie.php', { actie: 'uitloggen' });
    location.replace(r.naar);
  });
}

function toonFlash(direct) {
  const bron = direct || JSON.parse(sessionStorage.getItem('flash') || 'null');
  sessionStorage.removeItem('flash');
  if (!bron) return;

  const vak = document.querySelector('[data-flash]');
  if (!vak) return;

  const regel = document.createElement('p');
  regel.className = bron.type === 'fout' ? 'bericht bericht--fout' : 'bericht';
  regel.setAttribute('role', 'status');
  regel.textContent = bron.tekst;

  vak.replaceChildren(regel);
  vak.hidden = false;
}

function toonBewaardeToast() {
  const bewaard = JSON.parse(sessionStorage.getItem('toast') || 'null');
  sessionStorage.removeItem('toast');
  if (bewaard) toonToast(bewaard);
}

// Zet de svg-iconen in alles met data-icoon of data-ster.
function vulIconen(wortel = document) {
  wortel.querySelectorAll('[data-icoon]').forEach((el) => {
    el.insertAdjacentHTML('afterbegin', icoon(el.dataset.icoon));
    el.removeAttribute('data-icoon');
  });
  wortel.querySelectorAll('[data-ster]').forEach((el) => {
    el.innerHTML = icoonSter();
    el.removeAttribute('data-ster');
  });
}
