// Alle gegevens komen via deze twee functies uit api/.
const api = {
  csrf: '',

  async haal(pad) {
    return verwerk(await verbind(pad, { headers: { Accept: 'application/json' } }), false);
  },

  async stuur(pad, gegevens) {
    return verwerk(await verbind(pad, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF': api.csrf },
      body: JSON.stringify(gegevens),
    }), true);
  },
};

// Ligt de server eruit of is de wifi weg, dan zeggen we dat in gewone taal.
async function verbind(pad, opties) {
  try {
    return await fetch(pad, opties);
  } catch {
    throw new Error('De server is niet bereikbaar. Controleer de verbinding en probeer het opnieuw.');
  }
}

async function verwerk(antwoord, isActie) {
  const data = await antwoord.json().catch(() => ({}));

  if (antwoord.status === 401) {
    location.replace('index.html');
    throw new Error('niet ingelogd');
  }
  if (antwoord.status === 403 && data.naar) {
    location.replace(data.naar);
    throw new Error('geen toegang');
  }
  // Een knop die je niet mag gebruiken: melding tonen en op de pagina blijven.
  if (antwoord.status === 403 && isActie) {
    throw new Error(data.fout || 'Dat mag je niet doen.');
  }
  if (antwoord.status === 403) {
    zetFlash('fout', data.fout || 'Je hebt geen toegang tot die pagina.');
    location.replace('overzicht.html');
    throw new Error('geen toegang');
  }
  if (!antwoord.ok) {
    // De rest van het antwoord blijft beschikbaar, bijv. e.regels bij hertelling.
    throw Object.assign(new Error(data.fout || 'Er ging iets mis. Probeer het opnieuw.'), data);
  }
  return data;
}

function zetFlash(type, tekst) {
  sessionStorage.setItem('flash', JSON.stringify({ type, tekst }));
}

function zetToast(toast) {
  sessionStorage.setItem('toast', JSON.stringify(toast));
}

// Leest de filters uit de adresbalk, zodat ze bewaard blijven bij herladen.
function urlParams() {
  return new URLSearchParams(location.search);
}

function zetUrl(params) {
  const vraag = params.toString();
  history.replaceState(null, '', vraag ? `?${vraag}` : location.pathname);
}

// Alles wat in HTML belandt gaat hier doorheen.
function esc(waarde) {
  const tekens = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
  return String(waarde ?? '').replace(/[&<>"']/g, (c) => tekens[c]);
}
