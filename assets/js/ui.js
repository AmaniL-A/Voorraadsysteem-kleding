// Gedeelde GSAP-animaties en de melding rechtsonder.
const beweegt = () => Boolean(window.gsap) && matchMedia('(prefers-reduced-motion: no-preference)').matches;

function animeerKop() {
  const kop = document.querySelector('.paginakop, .kop');
  if (kop && beweegt()) gsap.from(kop, { y: 10, opacity: 0, duration: 0.35, ease: 'power2.out' });
}

function verschijn(selector, { y = 12, stagger = 0.04, duration = 0.35 } = {}) {
  const items = document.querySelectorAll(selector);
  if (items.length && beweegt()) {
    gsap.from(items, { y, opacity: 0, duration, stagger, ease: 'power2.out' });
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

  if (beweegt()) gsap.from(toast, { y: 24, opacity: 0, duration: 0.4, ease: 'back.out(1.4)' });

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
