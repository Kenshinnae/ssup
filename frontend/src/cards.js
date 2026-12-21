import '@assets/home.css';
import './sections.css';
import './gallery.js';
(() => {
  // Delegate to the document so filters can replace the entire Finder results grid.
  let active, preview, timer, frame;
  const header = document.querySelector('.ss-header');
  const closest = target => target.closest('details.badge-overflow');

  function position() {
    if (!active?.open) return;
    if (!active.isConnected) {
      active = preview = null;
      return;
    }
    const trigger = active.querySelector('summary').getBoundingClientRect();
    const panel = active.querySelector('.badge-popover');
    const center = trigger.left + trigger.width / 2;
    const fixed = panel.hasAttribute('popover');
    const bounds = active.parentElement.getBoundingClientRect();
    // Prefer the same left and right edges as the photo, including on the last card.
    if (fixed) panel.style.maxWidth = Math.min(272, bounds.width, document.documentElement.clientWidth - 24) + 'px';
    const leftEdge = fixed ? Math.max(12, bounds.left) : bounds.left;
    const rightEdge = fixed ? Math.min(document.documentElement.clientWidth - 12, bounds.right) : bounds.right;
    const x = Math.max(leftEdge, Math.min(center - panel.offsetWidth / 2, rightEdge - panel.offsetWidth));
    panel.style.left = (fixed ? x : x - bounds.left) + 'px';
    panel.style.setProperty('--tip-x', (center - x) + 'px');
    if (!fixed) return;

    const topEdge = Math.max(0, header?.getBoundingClientRect().bottom || 0);
    const above = trigger.top - topEdge - 20;
    const below = innerHeight - trigger.bottom - 20;
    if (trigger.bottom < topEdge || trigger.top > innerHeight) {
      active.open = false;
      return;
    }
    const down = above < Math.min(224, panel.querySelector('ul').scrollHeight) && below > above;
    panel.classList.toggle('below', down);
    panel.style.setProperty('--tip-height', Math.max(48, down ? below : above) + 'px');
    panel.style.top = (down ? trigger.bottom + 10 : trigger.top - panel.offsetHeight - 10) + 'px';
  }

  function schedule() {
    if (!active || frame) return;
    frame = requestAnimationFrame(() => { frame = 0; position(); });
  }
  window.addEventListener('resize', schedule);
  window.addEventListener('scroll', schedule, {passive:true});
  document.addEventListener('transitionend', event => {
    if (active && event.target.contains(active)) schedule();
  });

  document.addEventListener('toggle', event => {
    const item = event.target;
    if (!item.matches('details.badge-overflow')) return;
    const panel = item.querySelector('.badge-popover');
    if (!item.open) {
      if (active === item) active = null;
      if (preview === item) preview = null;
      if (panel.hasAttribute('popover')) panel.hidePopover();
      return;
    }
    if (active && active !== item) active.open = false;
    active = item;
    // The top layer avoids clipping by the Swiper viewport. Native details work without JS.
    if (panel.showPopover) {
      panel.setAttribute('popover', 'manual');
      panel.showPopover();
    }
    panel.querySelector('ul').scrollTop = 0;
    position();
  }, true);

  document.addEventListener('pointerover', event => {
    if (event.pointerType !== 'mouse') return;
    const item = closest(event.target);
    if (!item || item.contains(event.relatedTarget)) return;
    clearTimeout(timer);
    if (preview && preview !== item) preview.open = false;
    if (item.open) return;
    timer = setTimeout(() => {
      if (!item.isConnected || item.closest('[inert]')) return;
      preview = item;
      item.open = true;
    }, 90);
  });
  document.addEventListener('pointerout', event => {
    if (event.pointerType !== 'mouse') return;
    const item = closest(event.target);
    if (!item || item.contains(event.relatedTarget)) return;
    clearTimeout(timer);
    if (preview === item) timer = setTimeout(() => { item.open = false; }, 150);
  });
  document.addEventListener('click', event => {
    clearTimeout(timer);
    // First click keeps an already visible mouse preview open. A second click closes it.
    if (preview?.open && event.target.closest('summary') === preview.querySelector('summary')) {
      event.preventDefault();
      preview = null;
    } else dismissOutside(event);
  });
  function dismissOutside(event) {
    if (active && !active.contains(event.target)) active.open = false;
  }
  document.addEventListener('focusin', dismissOutside);
  document.addEventListener('pointerdown', dismissOutside, true);
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    clearTimeout(timer);
    if (!active?.open) return;
    if (active.contains(document.activeElement)) active.querySelector('summary').focus({preventScroll:true});
    active.open = false;
  });
})();
