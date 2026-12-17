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
    sessionStorage.removeItem('ik');
    location.replace('index.html');
    return null;
  }
  api.csrf = mij.csrf;
  sessionStorage.setItem('ik', JSON.stringify(mij.gebruiker));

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
  // Meestal staat de sidebar er al (uit het geheugen, zie onderaan). Alleen
  // opnieuw bouwen als de gebruiker of zijn rol intussen anders is.
  if (sidebarVoor !== sidebarSleutel(mij.gebruiker, pagina)) bouwSidebar(mij.gebruiker, pagina);
  toonFlash();
  toonBewaardeToast();
  animeerKop();

  return mij.gebruiker;
}

let sidebarVoor = null;
const sidebarSleutel = (g, pagina) => [g.id, g.rol, g.voornaam, g.achternaam, g.klas, pagina].join('|');

function bouwSidebar(gebruiker, pagina) {
  sidebarVoor = sidebarSleutel(gebruiker, pagina);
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
  knop.addEventListener('click', () => {
    zetOpen(!sidebar.classList.contains('sidebar--open'));
    // In een dichte lade heeft niets een maat, dus nu pas het blok plaatsen.
    plaatsMarkering(sidebar.querySelector('.menu__link[aria-current="page"]'), false);
  });
  sidebar.onkeydown = (ev) => {
    if (ev.key === 'Escape' && sidebar.classList.contains('sidebar--open')) { zetOpen(false); knop.focus(); }
  };

  // Het magenta blok achter de actieve pagina is een los element, zodat het
  // naar een andere pagina kan schuiven in plaats van te verspringen.
  const menuNav = sidebar.querySelector('.menu');
  menuNav.insertAdjacentHTML('afterbegin', '<span class="menu__markering" aria-hidden="true"></span>');
  menuNav.classList.add('menu--markering');
  plaatsMarkering(menuNav.querySelector('.menu__link[aria-current="page"]'), false);

  const persoon = document.querySelector('.zijvoet__persoon');
  persoon.querySelector('strong').textContent = volledigeNaam(gebruiker);
  persoon.querySelector('span').textContent = rolTekst(gebruiker);

  document.querySelector('[data-uitloggen]').addEventListener('click', async () => {
    sessionStorage.removeItem('ik');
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

// ===== Wisselen tussen pagina's ==========================================

function plaatsMarkering(link, animeer) {
  const blok = document.querySelector('.menu__markering');
  if (!blok) return;
  if (!link || !link.offsetHeight) { blok.style.opacity = '0'; return; }
  const doel = { y: link.offsetTop, height: link.offsetHeight, opacity: 1 };
  if (animeer && beweegt()) gsap.to(blok, { ...doel, duration: 0.32, ease: 'power3.inOut' });
  else if (window.gsap) gsap.set(blok, doel);
  else Object.assign(blok.style, { transform: `translateY(${doel.y}px)`, height: `${doel.height}px`, opacity: '1' });
}

// Haal de volgende pagina alvast op zodra je erboven hangt: dan staat hij er meteen.
const alOpgehaald = new Set();
function haalAlvast(href) {
  if (alOpgehaald.has(href)) return;
  alOpgehaald.add(href);
  const link = document.createElement('link');
  link.rel = 'prefetch';
  link.href = href;
  document.head.appendChild(link);
}

function interneLink(a, ev) {
  if (!a || a.target || a.hasAttribute('download')) return false;
  if (ev && (ev.button !== 0 || ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey)) return false;
  const url = new URL(a.href, location.href);
  return url.origin === location.origin && url.pathname.endsWith('.html') && url.pathname !== location.pathname;
}

// Klik op een link naar een andere pagina: het blok schuift naar het nieuwe
// menu-item, de inhoud vervaagt, en dan pas laadt de nieuwe pagina.
document.addEventListener('click', (ev) => {
  const a = ev.target.closest('a[href]');
  if (!interneLink(a, ev) || !beweegt()) return;
  ev.preventDefault();

  const pad = new URL(a.href, location.href).pathname.split('/').pop();
  const menuLink = [...document.querySelectorAll('.menu__link')].find((l) => l.getAttribute('href') === pad);
  if (menuLink) {
    document.querySelectorAll('.menu__link[aria-current]').forEach((l) => l.removeAttribute('aria-current'));
    menuLink.setAttribute('aria-current', 'page');
    plaatsMarkering(menuLink, true);
  }

  // Valt de animatie stil (bijv. tabblad op de achtergrond), dan toch door.
  let weg = false;
  const ga = () => { if (!weg) { weg = true; location.href = a.href; } };
  setTimeout(ga, 450);

  const main = document.querySelector('.main');
  gsap.to(main || document.body, {
    opacity: 0, y: 6, duration: 0.22, ease: 'power2.in',
    delay: menuLink ? 0.1 : 0,
    onComplete: ga,
  });
});

['pointerover', 'focusin', 'touchstart'].forEach((soort) => {
  document.addEventListener(soort, (ev) => {
    const a = ev.target.closest?.('a[href]');
    if (interneLink(a)) haalAlvast(a.href);
  }, { passive: true });
});

// Terug met de knop van de browser: de pagina komt uit het geheugen, nog vervaagd.
window.addEventListener('pageshow', (ev) => {
  if (!ev.persisted) return;
  const main = document.querySelector('.main');
  if (window.gsap && main) gsap.set(main, { clearProps: 'opacity,transform' });
  const pagina = location.pathname.split('/').pop();
  document.querySelectorAll('.menu__link').forEach((l) => {
    if (l.getAttribute('href') === pagina) l.setAttribute('aria-current', 'page');
    else l.removeAttribute('aria-current');
  });
  plaatsMarkering(document.querySelector('.menu__link[aria-current="page"]'), false);
});

window.addEventListener('resize', () => {
  plaatsMarkering(document.querySelector('.menu__link[aria-current="page"]'), false);
});

// De sidebar meteen tekenen met wie er de vorige pagina ingelogd was, zonder
// op de server te wachten. start() controleert het daarna alsnog.
(() => {
  const ik = JSON.parse(sessionStorage.getItem('ik') || 'null');
  if (!ik || !document.querySelector('[data-sidebar]')) return;
  bouwSidebar(ik, location.pathname.split('/').pop().replace('.html', ''));
  document.fonts?.ready.then(() => {
    plaatsMarkering(document.querySelector('.menu__link[aria-current="page"]'), false);
  });
})();
