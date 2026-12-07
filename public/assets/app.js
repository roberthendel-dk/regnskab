// Små forbedringer. Alt virker også uden JavaScript.
document.addEventListener('DOMContentLoaded', () => {
  // Årsvælger o.l.: send formularen, når valget ændres
  document.querySelectorAll('form.js-autosubmit select').forEach(s => s.addEventListener('change', () => s.form.submit()));

  // Vælg alle
  document.querySelectorAll('input[data-vaelg-alle]').forEach(boks => boks.addEventListener('change', () => {
    document.querySelectorAll(`input[name="${boks.dataset.vaelgAlle}"]`).forEach(c => { c.checked = boks.checked; });
  }));

  // Sammensat postering: tilføj linje og vis løbende balance
  const linjer = document.querySelector('[data-linjer]');
  if (linjer) {
    const tal = v => { v = (v || '').trim().replace(/\./g, '').replace(',', '.'); const n = parseFloat(v); return isNaN(n) ? 0 : Math.round(n * 100); };
    const vis = o => (o / 100).toLocaleString('da-DK', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const opdater = () => {
      let d = 0, k = 0;
      linjer.querySelectorAll('input[name="linje_debet[]"]').forEach(i => { d += tal(i.value); });
      linjer.querySelectorAll('input[name="linje_kredit[]"]').forEach(i => { k += tal(i.value); });
      const ud = document.querySelector('[data-balance]');
      if (ud) { ud.textContent = d === k ? `Balancerer: ${vis(d)} kr.` : `Forskel: ${vis(d - k)} kr.`; ud.className = d === k && d > 0 ? 'bdg ok' : 'bdg warn'; }
    };
    linjer.addEventListener('input', opdater);
    document.querySelector('[data-ny-linje]')?.addEventListener('click', e => {
      e.preventDefault();
      const r = linjer.querySelector('tr:last-child').cloneNode(true);
      r.querySelectorAll('input').forEach(i => { i.value = ''; });
      r.querySelector('select').selectedIndex = 0;
      linjer.appendChild(r);
    });
    opdater();
  }

  // Bilagsvisning: zoom, rotation og fuldskærm for billeder
  document.querySelectorAll('[data-viewer]').forEach(v => {
    const img = v.querySelector('img');
    let rot = 0, zoom = 1;
    const saet = () => { if (img) img.style.transform = `rotate(${rot}deg) scale(${zoom})`; };
    v.querySelector('[data-rotér]')?.addEventListener('click', () => { rot = (rot + 90) % 360; saet(); });
    v.querySelector('[data-zoom-ind]')?.addEventListener('click', () => { zoom = Math.min(4, zoom + 0.25); saet(); });
    v.querySelector('[data-zoom-ud]')?.addEventListener('click', () => { zoom = Math.max(0.5, zoom - 0.25); saet(); });
    v.querySelector('[data-fuldskærm]')?.addEventListener('click', () => v.requestFullscreen?.());
  });

  // Bekræft handlinger, der ikke kan fortrydes
  document.querySelectorAll('form[data-bekraeft]').forEach(f => f.addEventListener('submit', e => {
    if (!window.confirm(f.dataset.bekraeft)) e.preventDefault();
  }));
});
