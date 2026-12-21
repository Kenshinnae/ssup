(() => {
  const header = document.querySelector('.ss-header');
  if (!header) return;
  const menu = header.querySelector('.ss-toggle');
  const nav = header.querySelector('.ss-nav');
  const mobile = matchMedia('(max-width: 960px)');
  const triggers = [...nav.querySelectorAll('.ss-disclosure')];
  const panel = button => button.nextElementSibling;
  let current = null;
  let hoverTimer;
  let menuTop = null;
  const shadow = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
  shadow();
  window.addEventListener('scroll', shadow, {passive:true});

  const search = header.querySelector('form.ss-search');
  if (search) {
    const input = search.querySelector('input');
    // A tap on plain content in iOS WebKit can end without a click or a focus change.
    document.addEventListener('pointerup', event => {
      if (mobile.matches && event.pointerType === 'touch' && document.activeElement === input && !search.contains(event.target)) {
        input.blur();
      }
    });
    // Safari can blur the field before the submit button gets its click.
    search.querySelector('button').addEventListener('mousedown', event => event.preventDefault());
    search.addEventListener('keydown', event => {
      if (event.key !== 'Escape' || event.isComposing) return;
      event.preventDefault();
      event.stopPropagation();
      search.reset();
      event.target.blur();
    });
  }

  function select(button) {
    clearTimeout(hoverTimer);
    current = button;
    triggers.forEach(trigger => {
      const expanded = button === trigger;
      trigger.setAttribute('aria-expanded', String(expanded));
      trigger.parentElement.classList.toggle('is-open', expanded);
      panel(trigger).inert = !expanded;
    });
  }

  function setMenu(open, restorePosition = true) {
    if (open && menuTop === null) menuTop = window.scrollY;
    select(null);
    menu.setAttribute('aria-expanded', String(open));
    menu.setAttribute('aria-label', open ? 'Close menu' : 'Menu');
    header.classList.toggle('is-open', open);
    document.documentElement.classList.toggle('ss-menu-open', open);
    nav.inert = mobile.matches && !open;
    if (open) {
      nav.scrollTop = 0;
    } else if (menuTop !== null) {
      // WebKit sometimes rounds the document offset as the scroll lock is removed.
      if (restorePosition && mobile.matches) window.scrollTo({top: menuTop, behavior: 'instant'});
      menuTop = null;
    }
  }

  menu.addEventListener('click', () => setMenu(!header.classList.contains('is-open')));
  for (const trigger of triggers) {
    const item = trigger.parentElement;
    const parentLink = item.querySelector('a');
    trigger.addEventListener('click', () => select(current === trigger ? null : trigger));
    // The title is a link on desktop. On a phone the entire row is the disclosure.
    if (!parentLink.hasAttribute('href')) {
      parentLink.addEventListener('click', () => trigger.click());
    }
    item.addEventListener('pointerenter', event => {
      if (mobile.matches || event.pointerType !== 'mouse') return;
      clearTimeout(hoverTimer);
      if (current !== trigger) hoverTimer = setTimeout(() => select(trigger), 120);
    });
    item.addEventListener('pointerleave', event => {
      if (mobile.matches || event.pointerType !== 'mouse') return;
      clearTimeout(hoverTimer);
      if (current && !current.parentElement.querySelector(':focus-visible')) {
        hoverTimer = setTimeout(() => select(null), 160);
      }
    });
    item.addEventListener('keydown', event => {
      if (event.key !== 'ArrowDown' || panel(trigger).contains(event.target)) return;
      event.preventDefault();
      select(trigger);
      panel(trigger).querySelector('a[href]')?.focus();
    });
  }

  document.addEventListener('keydown', event => {
    const open = header.classList.contains('is-open');
    if (event.key === 'Escape' && (open || current)) {
      const target = open ? menu : current;
      const restore = open || header.contains(document.activeElement);
      setMenu(false);
      if (restore) target.focus({preventScroll:true});
    }
    if (!open || event.key !== 'Tab') return;
    const focusable = [...header.querySelectorAll('a[href], button, input')]
      .filter(el => !el.closest('[inert]') && el.getClientRects().length);
    const first = focusable[0], last = focusable.at(-1);
    if (event.shiftKey && document.activeElement === first || !event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      (event.shiftKey ? last : first).focus();
    }
  });
  document.addEventListener('focusin', e => {
    if (!mobile.matches && current && !current.parentElement.contains(e.target)) select(null);
  });
  document.addEventListener('click', e => {
    if (!current && !header.classList.contains('is-open') && !header.contains(e.target)) return;
    if (e.target.closest('a[href]')) setMenu(false, false);
    else if (!header.contains(e.target)) setMenu(false);
    else if (!mobile.matches && current && !current.parentElement.contains(e.target)) select(null);
  });
  window.addEventListener('pageshow', () => setMenu(false));
  mobile.addEventListener('change', () => setMenu(false));
  setMenu(false);
  header.classList.add('enhanced');
})();
