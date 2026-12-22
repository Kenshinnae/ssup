import './select-search.css';

// Delegate to the field itself. Finder replaces its form and News owns its select in React.
const selector = 'select:not([multiple], [size]:not([size="1"]), :disabled, .select2-hidden-accessible, [aria-hidden="true"])';
const searchThreshold = 4;
if (typeof HTMLElement.prototype.showPopover === 'function') {
    document.addEventListener('mousedown', event => {
        if (event.button === 0 && event.target.matches(selector)) event.preventDefault();
    });
    document.addEventListener('click', event => {
        if (event.defaultPrevented || !event.target.matches(selector)) return;
        event.preventDefault();
        openSearch(event.target);
    });
    document.addEventListener('keydown', event => {
        if (!event.target.matches(selector) || event.defaultPrevented || event.isComposing ||
            event.ctrlKey || event.metaKey || event.altKey) return;
        const type = event.key.length === 1 && event.key !== ' ';
        if (!type && ![' ', 'Enter', 'ArrowDown', 'ArrowUp', 'F4'].includes(event.key)) return;
        event.preventDefault();
        openSearch(event.target, type ? event.key : '');
    });
}

let active;
function openSearch(select, initial = '') {
    active?.hidePopover();
    // Count usable choices each time. A placeholder or reset row must not change the mode.
    const options = [...select.options].filter(option =>
        !option.closest('[hidden]') && !option.matches(':disabled') && (option.value || select.value));
    const searchable = options.filter(option => option.value !== '').length >= searchThreshold;
    const popup = document.createElement('div');
    popup.popover = 'auto';
    popup.className = 'ss-select-menu';
    popup.innerHTML = `
        <input type="search" role="combobox" autocomplete="off" placeholder="Search…"
               aria-expanded="true" aria-autocomplete="list" aria-controls="ss-select-results">
        <div role="listbox" id="ss-select-results"></div>
        <p role="status" hidden>No results found</p>`;
    const [search, list, empty] = popup.children;
    const label = select.getAttribute('aria-label') || select.labels[0]?.firstChild?.textContent.trim() || select.name;
    list.setAttribute('aria-label', label);
    if (searchable) {
        search.setAttribute('aria-label', 'Search ' + label);
        search.value = initial;
        search.addEventListener('input', filter);
    } else {
        search.remove();
        list.tabIndex = -1;
    }
    const control = searchable ? search : list;
    let current;
    function highlight(item) {
        current?.classList.remove('is-active');
        current = item;
        if (!item) return control.removeAttribute('aria-activedescendant');
        item.classList.add('is-active');
        control.setAttribute('aria-activedescendant', item.id);
        const top = item.offsetTop;
        const bottom = top + item.offsetHeight;
        if (top < list.scrollTop) list.scrollTop = top;
        else if (bottom > list.scrollTop + list.clientHeight) list.scrollTop = bottom - list.clientHeight;
    }
    function filter() {
        const query = searchable ? search.value.trim().toLowerCase() : '';
        const results = query ? options.filter(option => option.label.toLowerCase().includes(query)) : options;
        list.replaceChildren(...results.map(option => {
            const row = document.createElement('div');
            row.id = 'ss-option-' + option.index;
            row.dataset.index = option.index;
            row.setAttribute('role', 'option');
            row.setAttribute('aria-selected', option.selected);
            row.textContent = option.label;
            return row;
        }));
        empty.hidden = results.length > 0;
        list.scrollTop = 0;
        position();
        highlight((!query && list.querySelector('[aria-selected=true]')) || list.firstElementChild);
    }
    function choose(item) {
        const index = Number(item.dataset.index);
        popup.hidePopover();
        select.focus({preventScroll:true});
        if (select.selectedIndex === index) return;
        select.selectedIndex = index;
        select.dispatchEvent(new Event('input', {bubbles:true}));
        select.dispatchEvent(new Event('change', {bubbles:true}));
    }

    // Keep the list above the software keyboard and outside clipping/scrolling ancestors.
    const viewport = window.visualViewport;
    function position() {
        const rect = select.getBoundingClientRect();
        const top = (viewport?.offsetTop || 0) + 8;
        const bottom = top + (viewport?.height || innerHeight) - 16;
        if (!rect.width || rect.bottom < top || rect.top > bottom) return popup.hidePopover();
        const width = Math.min(Math.max(220, rect.width), document.documentElement.clientWidth - 16);
        const before = rect.top - top - 6;
        const after = bottom - rect.bottom - 6;
        const above = after < 220 && before > after;
        const height = Math.min(320, bottom - top, Math.max(154, above ? before : after));
        popup.style.width = width + 'px';
        popup.style.maxHeight = height + 'px';
        popup.style.left = Math.max(8, Math.min(rect.left, document.documentElement.clientWidth - width - 8)) + 'px';
        const actual = popup.offsetHeight;
        const preferred = above ? rect.top - 6 - actual : rect.bottom + 6;
        popup.style.top = Math.max(top, Math.min(bottom - actual, preferred)) + 'px';
    }

    function jumpToLetter(letter) {
        const row = [...list.children].find(item => item.textContent.trim().toLowerCase().startsWith(letter.toLowerCase()));
        if (row) highlight(row);
    }
    control.addEventListener('keydown', event => {
        if (event.isComposing) return;
        if (event.key === 'Tab' || event.key === 'Escape') {
            if (event.key === 'Escape') {
                event.preventDefault();
                event.stopPropagation();
            }
            popup.hidePopover();
            select.focus({preventScroll:true});
        } else if (event.key === 'Enter' || (!searchable && event.key === ' ')) {
            event.preventDefault();
            if (current) choose(current);
        } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            highlight(event.key === 'ArrowDown' ? current?.nextElementSibling || list.firstElementChild
                : current?.previousElementSibling || list.lastElementChild);
        } else if (!searchable && (event.key === 'Home' || event.key === 'End')) {
            event.preventDefault();
            highlight(event.key === 'Home' ? list.firstElementChild : list.lastElementChild);
        } else if (!searchable && event.key.length === 1 && !event.metaKey && !event.ctrlKey && !event.altKey) {
            jumpToLetter(event.key);
        }
    });
    list.addEventListener('mousedown', event => event.preventDefault());
    list.addEventListener('click', event => {
        if (event.target.matches('[role=option]')) choose(event.target);
    });

    const dialog = select.closest('dialog');
    const events = new AbortController();
    const {signal} = events;
    const close = () => popup.hidePopover();
    dialog?.addEventListener('close', close, {signal});
    window.addEventListener('pagehide', close, {signal});
    window.addEventListener('resize', position, {signal});
    window.addEventListener('scroll', e => { if (!popup.contains(e.target)) position(); }, {capture:true, signal});
    viewport?.addEventListener('resize', position, {signal});
    viewport?.addEventListener('scroll', position, {signal});
    popup.addEventListener('beforetoggle', event => {
        if (event.newState !== 'closed') return;
        events.abort();
        active = null;
        popup.remove();
    });
    (dialog || document.body).append(popup);
    active = popup;
    popup.showPopover();
    filter();
    if (!searchable && initial) jumpToLetter(initial);
    control.focus({preventScroll:true});
}
