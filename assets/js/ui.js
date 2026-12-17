// Gedeelde GSAP-animaties en de melding rechtsonder.
// Werkt iemand met het toetsenbord? Alleen dan zetten we zelf de focus ergens
// neer; met de muis zou je anders steeds een focusrand zien verschijnen.
let viaToetsenbord = false;
addEventListener('keydown', (ev) => {
  if (ev.key === 'Tab' || ev.key === 'Enter' || ev.key === ' ' || ev.key.startsWith('Arrow')) viaToetsenbord = true;
}, true);
addEventListener('pointerdown', () => { viaToetsenbord = false; }, true);

const beweegt = () => Boolean(window.gsap) && matchMedia('(prefers-reduced-motion: no-preference)').matches;

// Altijd fromTo met een vaste eindwaarde. Met gsap.from wordt de waarde van
// dat moment het eindpunt: start je hem twee keer, dan blijft de tekst half
// doorzichtig (grijs) staan.
function animeerKop() {
  const kop = document.querySelector('.paginakop, .kop');
  if (kop && beweegt()) {
    gsap.fromTo(kop, { y: 10, opacity: 0 }, { y: 0, opacity: 1, duration: 0.35, ease: 'power2.out', overwrite: true });
  }
}

function verschijn(selector, { y = 12, stagger = 0.04, duration = 0.35 } = {}) {
  const items = document.querySelectorAll(selector);
  if (items.length && beweegt()) {
    gsap.fromTo(items, { y, opacity: 0 }, { y: 0, opacity: 1, duration, stagger, ease: 'power2.out', overwrite: true });
  }
}

// Cijfers tellen op van 0 naar hun data-waarde.
function telOp(wortel = document) {
  wortel.querySelectorAll('[data-waarde]').forEach((element) => {
    const eind = Number(element.dataset.waarde);
    if (!Number.isFinite(eind)) return;

    if (!beweegt()) { element.textContent = eind; return; }

    const teller = { waarde: 0 };
    element.textContent = '0';
    gsap.to(teller, {
      waarde: eind,
      duration: 0.8,
      ease: 'power2.out',
      onUpdate: () => { element.textContent = Math.round(teller.waarde); },
    });
  });
}

function toonToast({ kop = 'Opgeslagen', code = '', details = '', tekst = '', link = null }) {
  document.querySelector('.toast')?.remove();

  const toast = document.createElement('div');
  toast.className = 'toast';
  toast.setAttribute('role', 'status');
  toast.innerHTML = `
    <div class="toast__kop">
      <span class="toast__vink">${icoon('vink')}</span>
      <span class="toast__koptekst"></span>
      <button type="button" class="toast__sluiten" aria-label="Melding sluiten">&times;</button>
    </div>
    <div class="toast__body">
      ${code ? '<p class="toast__code"></p>' : ''}
      ${details ? '<p class="toast__details"></p>' : ''}
      <p class="toast__regel">${tekst}</p>
      ${link ? `<a class="toast__link" href="${link.href}"><span></span>${icoon('pijl')}</a>` : ''}
    </div>`;

  toast.querySelector('.toast__koptekst').textContent = kop;
  if (code) toast.querySelector('.toast__code').textContent = code;
  if (details) toast.querySelector('.toast__details').textContent = details;
  if (link) toast.querySelector('.toast__link span').textContent = link.label;
  document.body.appendChild(toast);

  const weg = () => {
    if (!beweegt()) { toast.remove(); return; }
    gsap.to(toast, { y: 16, opacity: 0, duration: 0.25, ease: 'power2.in', onComplete: () => toast.remove() });
  };

  if (beweegt()) gsap.fromTo(toast, { y: 24, opacity: 0 }, { y: 0, opacity: 1, duration: 0.4, ease: 'back.out(1.4)' });

  let timer = setTimeout(weg, 7000);
  toast.addEventListener('mouseenter', () => clearTimeout(timer));
  toast.addEventListener('focusin', () => clearTimeout(timer));
  toast.addEventListener('mouseleave', () => { timer = setTimeout(weg, 2500); });
  toast.querySelector('.toast__sluiten').addEventListener('click', weg);
}

// Eén plek voor foutmeldingen uit de api.
function meldFout(error) {
  if (!error || error.message === 'niet ingelogd' || error.message === 'geen toegang') return;
  toonFlash({ type: 'fout', tekst: error.message });
}

// Kopieerknop: <button data-kopieer="#veld"> kopieert de waarde of tekst van #veld.
// Op een server zonder https bestaat navigator.clipboard niet, dan de oude manier.
async function kopieer(tekst, plek = document.body) {
  if (navigator.clipboard && window.isSecureContext) {
    try {
      await navigator.clipboard.writeText(tekst);
      return;
    } catch {
      // Geweigerd door de browser: dan de oude manier hieronder.
    }
  }
  const vak = document.createElement('textarea');
  vak.value = tekst;
  vak.setAttribute('readonly', '');
  vak.style.position = 'fixed';
  vak.style.opacity = '0';
  // In een open venster is alles daarbuiten geblokkeerd, dus het vak moet erin.
  plek.appendChild(vak);
  vak.select();
  const gelukt = document.execCommand('copy');
  vak.remove();
  if (!gelukt) throw new Error('Kopiëren lukt niet in deze browser. Selecteer het wachtwoord en kopieer het zelf.');
}

function zetKopieerKnoppen(wortel = document) {
  wortel.querySelectorAll('[data-kopieer]').forEach((knop) => {
    knop.innerHTML = icoon('kopieer');
    knop.addEventListener('click', async () => {
      const doel = document.querySelector(knop.dataset.kopieer);
      const tekst = (doel.value ?? doel.textContent).trim();
      if (!tekst) return;
      try {
        await kopieer(tekst, knop.closest('dialog') || document.body);
        knop.innerHTML = icoon('vink');
        knop.classList.add('kopieerknop--klaar');
        knop.setAttribute('aria-label', 'Gekopieerd');
        setTimeout(() => {
          knop.innerHTML = icoon('kopieer');
          knop.classList.remove('kopieerknop--klaar');
          knop.setAttribute('aria-label', 'Wachtwoord kopiëren');
        }, 1600);
      } catch (e) {
        meldFout(e);
      }
    });
  });
}
