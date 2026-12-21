// Keep every award readable when scripts are unavailable.
function awards(button, {mobile, listen}) {
  const grid = document.getElementById(button.getAttribute('aria-controls'));
  const items = [...grid.children];
  let revealed = 0;
  const batch = () => mobile.matches ? 3 : 6;
  function render() {
    // A change of screen size should never hide awards the visitor requested.
    const limit = Math.max(batch(), revealed);
    items.forEach((item, index) => { item.hidden = index >= limit; });
    button.hidden = limit >= items.length;
  }
  listen(button, 'click', () => {
    const first = items.findIndex(item => item.hidden);
    if (first === -1) return;
    revealed = first + batch();
    render();
    items[first].tabIndex = -1;
    items[first].focus({preventScroll: true});
  });
  listen(mobile, 'change', render);
  render();
}

function teams(grid, {mobile, listen, motion}) {
  const mouse = matchMedia('(hover:hover) and (pointer:fine)');
  grid.querySelectorAll('article').forEach((card, index) => {
    listen(card, 'pointermove', event => {
      if (motion.matches || !mouse.matches) return;
      const rect = card.getBoundingClientRect();
      card.style.setProperty('--x', event.clientX - rect.left + 'px');
      card.style.setProperty('--y', event.clientY - rect.top + 'px');
    });
    const toggle = card.querySelector('button');
    if (!toggle) return;
    const panel = card.querySelector('.team-description');
    const label = toggle.previousElementSibling;
    let expanded = index === 0;
    function display() {
      const open = !mobile.matches || expanded;
      toggle.hidden = !mobile.matches;
      label.setAttribute('aria-hidden', String(mobile.matches));
      toggle.setAttribute('aria-expanded', String(open));
      panel.toggleAttribute('inert', !open);
      card.classList.toggle('is-open', mobile.matches && open);
    }
    listen(toggle, 'click', () => { expanded = !expanded; display(); });
    listen(mobile, 'change', display);
    display();
  });
}

function history(track, {listen, motion, dispose}) {
  const section = track.closest('.about-history');
  const watermark = section.querySelector('.history-year');
  const initial = watermark?.textContent;
  const vertical = matchMedia('(max-width: 1200px)');
  const steps = [...track.children];
  if (!steps.length) return;

  function showYear(value) {
    if (!watermark || watermark.textContent === value || vertical.matches) return;
    watermark.textContent = value;
    // Date ranges need more room than the original four-digit watermark.
    const scale = value === initial ? 1 : Math.min(1, section.clientWidth * .96 / watermark.offsetWidth);
    watermark.style.setProperty('--year-scale', scale);
    if (!motion.matches) watermark.animate([{opacity: 0, translate: '0 20px'}, {opacity: 1, translate: '0 0'}], {duration: 420, easing: 'ease-out'});
  }
  for (const item of steps) {
    const year = item.querySelector('.history-caption strong').textContent;
    listen(item, 'pointerenter', () => showYear(year));
  }
  listen(track, 'pointerleave', () => showYear(initial));

  // The story uses the page's own scroll position. No pinned panels or inner scroll.
  let frame, centers = [];
  function paint() {
    frame = 0;
    if (!vertical.matches || motion.matches) return;
    const progress = innerHeight * .58 - track.getBoundingClientRect().top;
    const length = centers[centers.length - 1] - centers[0];
    const fill = Math.max(0, Math.min(length, progress - centers[0]));
    track.style.setProperty('--filled', fill + 'px');
    steps.forEach((item, i) => item.classList.toggle('reached', centers[i] <= progress));
  }
  function measure() {
    if (watermark) {
      watermark.textContent = initial;
      watermark.style.removeProperty('--year-scale');
    }
    if (!vertical.matches) return;
    centers = steps.map(item => item.offsetTop + item.offsetHeight / 2);
    track.style.setProperty('--start', centers[0] + 'px');
    track.style.setProperty('--length', centers[centers.length - 1] - centers[0] + 'px');
    paint();
  }
  listen(window, 'scroll', () => {
    if (!frame && vertical.matches && !motion.matches) frame = requestAnimationFrame(paint);
  });
  listen(window, 'resize', measure);
  listen(motion, 'change', measure);
  if ('ResizeObserver' in window) {
    const resize = new ResizeObserver(measure);
    resize.observe(track);
    dispose.push(() => resize.disconnect());
  }
  dispose.push(() => cancelAnimationFrame(frame));
  measure();
}

export function mountAbout(root, context) {
  root.querySelectorAll('.about-awards-more').forEach(el => awards(el, context));
  root.querySelectorAll('.team-grid').forEach(el => teams(el, context));
  root.querySelectorAll('.history-track').forEach(el => history(el, context));
}
