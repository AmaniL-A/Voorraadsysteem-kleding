const ICONEN = {
  overzicht:      'M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z',
  plus:           'M12 4v16M4 12h16',
  uitgeven:       'M6 18L18 6M9 6h9v9',
  hertelling:     'M20 12a8 8 0 1 1-2.4-5.7M20 4v5h-5',
  events:         'M4 6h16v14H4zM4 10h16M8 3v5M16 3v5',
  classificaties: 'M4 6h10M4 12h16M4 18h12M18 4v4M16 6h4',
  accounts:       'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM2 21v-1a6 6 0 0 1 12 0v1M16 11h6M19 8v6',
  pijl:           'M4 12h15M13 6l6 6-6 6',
  'pijl-terug':   'M20 12H5M11 6l-6 6 6 6',
  vink:           'M5 12.5l4.5 4.5L19 7',
  verwijderen:    'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13',
  'chevron-neer': 'M6 9l6 6 6-6',
  'chevron-op':   'M6 15l6-6 6 6',
  menu:           'M4 6h16M4 12h16M4 18h16',
  kruis:          'M6 6l12 12M18 6L6 18',
  kopieer:        'M9 9h11v11H9zM5 15H4V4h11v1',
  zoeken:         'M11 4a7 7 0 1 0 0 14 7 7 0 0 0 0-14zM20 20l-4-4',
};

function icoon(naam) {
  const pad = ICONEN[naam];
  if (!pad) return '';
  return `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="square" aria-hidden="true"><path d="${pad}"></path></svg>`;
}

function icoonSter() {
  return '<svg viewBox="0 0 24 24" fill="currentColor" stroke="none" aria-hidden="true"><path d="M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"></path></svg>';
}
