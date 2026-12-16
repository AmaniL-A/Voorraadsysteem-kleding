// Datums, namen en teksten. Deed PHP eerst, nu de browser.
const DAGEN_KORT = ['ma', 'di', 'wo', 'do', 'vr', 'za', 'zo'];
const DAGEN = ['Ma', 'Di', 'Wo', 'Do', 'Vr', 'Za', 'Zo'];
const MAANDEN = ['jan', 'feb', 'mrt', 'apr', 'mei', 'jun', 'jul', 'aug', 'sep', 'okt', 'nov', 'dec'];

// MySQL geeft "2026-12-15 10:30:00", Safari wil daar een T in.
function datum(waarde) {
  return waarde ? new Date(String(waarde).replace(' ', 'T')) : null;
}

function isoWeek(d = new Date()) {
  const t = new Date(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()));
  t.setUTCDate(t.getUTCDate() + 4 - (t.getUTCDay() || 7));
  const begin = new Date(Date.UTC(t.getUTCFullYear(), 0, 1));
  return Math.ceil(((t - begin) / 86400000 + 1) / 7);
}

function dagIndex(d) {
  return (d.getDay() + 6) % 7;
}

// "Ma 24 nov"
function nlDatum(waarde) {
  const d = datum(waarde);
  if (!d) return '';
  return `${DAGEN[dagIndex(d)]} ${d.getDate()} ${MAANDEN[d.getMonth()]}`;
}

// "Vandaag", "Gisteren" of "8 dec"
function laatstIn(waarde) {
  const d = datum(waarde);
  if (!d) return 'Nog niet';

  const dag = (x) => `${x.getFullYear()}-${x.getMonth()}-${x.getDate()}`;
  const vandaag = new Date();
  const gisteren = new Date(Date.now() - 86400000);

  if (dag(d) === dag(vandaag)) return 'Vandaag';
  if (dag(d) === dag(gisteren)) return 'Gisteren';
  return `${d.getDate()} ${MAANDEN[d.getMonth()]}`;
}

function tijd(waarde) {
  const d = datum(waarde);
  return d ? d.toTimeString().slice(0, 5) : '';
}

function begroeting(voornaam) {
  const uur = new Date().getHours();
  const groet = uur < 12 ? 'Goedemorgen' : (uur < 18 ? 'Goedemiddag' : 'Goedenavond');
  return `${groet}, ${voornaam}`;
}

function volledigeNaam(g) {
  return `${g.voornaam} ${g.achternaam}`.trim();
}

function rolTekst(g) {
  if (g.rol === 'student') return g.klas ? `Student · ${g.klas}` : 'Student';
  return g.rol === 'docent' ? 'Docent' : 'Admin';
}

// "Hele winkel", "Dames" of "Dames · Blazers"
function scopeTekst(h) {
  if (h.scope_categorie) return `${AFDELINGEN[h.scope_cat_afdeling]} · ${h.scope_categorie}`;
  if (h.scope_afdeling) return AFDELINGEN[h.scope_afdeling];
  return 'Hele winkel';
}
