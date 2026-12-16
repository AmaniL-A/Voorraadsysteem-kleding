// Vaste lijsten uit de bouwspec. Stonden eerst in PHP.
const AFDELINGEN = { D: 'Dames', H: 'Heren' };

const STATUSSEN = {
  in_winkel: 'In winkel',
  gereserveerd: 'Gereserveerd',
  uitgegeven: 'Uitgegeven',
  vermist: 'Vermist',
};

const MAATTYPES = {
  volw:   { label: 'Volwassen', hint: 'van XXS tot 4XL',                            standaard: 'M' },
  kind:   { label: 'Kind',      hint: 'kindermaten in cm, van 50 tot 176',           standaard: '116' },
  schoen: { label: 'Schoen',    hint: 'EU-schoenmaten, van 20 tot 48',               standaard: '40' },
  one:    { label: 'One size',  hint: 'voor tassen, sjaals en andere accessoires',   standaard: 'One size' },
};

const KLEUREN = ['Zwart', 'Wit', 'Grijs', 'Beige', 'Bruin', 'Blauw', 'Denim', 'Groen',
                 'Rood', 'Roze', 'Paars', 'Geel', 'Oranje', 'Print / multicolor'];

const STATEN = ['Nieuw met label', 'Zo goed als nieuw', 'Goed', 'Zichtbaar gedragen'];

const KLASSEN = ['IBF-1A', 'IBF-1B', 'IBF-1C', 'IBF-2A', 'IBF-2B', 'IBF-3B'];

// Moet gelijk blijven aan RESERVERING_DAGEN in api/start.php.
const RESERVERING_DAGEN = 7;

function reeks(van, tot, stap) {
  const uit = [];
  for (let n = van; n <= tot; n += stap) uit.push(String(n));
  return uit;
}

function maten(maattype) {
  if (maattype === 'volw') return ['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', '4XL'];
  if (maattype === 'kind') return reeks(50, 176, 6);
  if (maattype === 'schoen') return reeks(20, 48, 1);
  return ['One size'];
}
