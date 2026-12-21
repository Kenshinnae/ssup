// The original PHP form stays usable without JS. Only the draft belongs to the dialog.
export function filterDialog(region, mobile, formUrl, navigate) {
    let dialog, saved, preview, debounce, version = 0;
    const launch = () => region().querySelector('#finder-toggle');

    function close(restore = true) {
        if (!dialog) return;
        clearTimeout(debounce);
        preview?.abort();
        version++;
        const sidebar = dialog.querySelector('.finder-sidebar');
        dialog.close();
        dialog.replaceWith(restore ? saved : sidebar);
        dialog = null;
        document.documentElement.classList.remove('finder-modal-open');
        launch().setAttribute('aria-expanded', 'false');
        launch().focus({ preventScroll: true });
    }
    function cancel() {
        close();
        if (history.state?.finderDialog) history.back();
    }
    function open(anchor) {
        if (dialog || !mobile.matches || !window.HTMLDialogElement?.prototype.showModal) return;
        const sidebar = region().querySelector('.finder-sidebar');
        saved = sidebar.cloneNode(true);
        dialog = document.createElement('dialog');
        dialog.className = 'filter-dialog';
        dialog.setAttribute('aria-labelledby', 'finder-title');
        sidebar.replaceWith(dialog);
        dialog.append(sidebar);
        sidebar.querySelectorAll('details').forEach((item, index) => {
            item.open = index < 2 || !!item.querySelector('input:checked') || item.contains(anchor || null);
        });
        dialog.addEventListener('cancel', e => { e.preventDefault(); cancel(); });
        dialog.addEventListener('click', e => {
            if (e.target.closest('.filter-close')) cancel();
            if (e.target.closest('.filter-clear')) {
                sidebar.querySelectorAll('input:checked').forEach(el => { el.checked = false; });
                update();
            }
        });
        launch().setAttribute('aria-expanded', 'true');
        document.documentElement.classList.add('finder-modal-open');
        if (!history.state?.finderDialog) history.pushState({finderDialog: true}, '', location.href);
        dialog.showModal();
        if (anchor) anchor.closest('details').scrollIntoView({behavior:'instant'});
    }
    function update() {
        clearTimeout(debounce);
        preview?.abort();
        const ticket = ++version;
        const count = dialog.querySelector('output');
        const form = dialog.querySelector('form');
        count.textContent = '…';
        debounce = setTimeout(async () => {
            preview = new AbortController();
            const url = formUrl(form);
            url.searchParams.set('ssup_fragment', 'finder');
            try {
                const response = await fetch(url, {signal: preview.signal});
                if (!response.ok) throw Error();
                const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
                if (ticket !== version) return;
                count.textContent = doc.querySelector('#ingredient-finder').dataset.resultCount;
                form.querySelectorAll('.facet-count').forEach(label => {
                    const input = label.closest('label').querySelector('input');
                    const next = doc.getElementById(input.id);
                    if (!next) return;
                    input.disabled = next.disabled && !input.checked;
                    label.closest('label').classList.toggle('is-disabled', input.disabled);
                    label.textContent = next.closest('label').querySelector('.facet-count')?.textContent || '';
                });
            } catch {
                if (ticket === version) count.textContent = '';
            }
        }, 140);
    }
    function apply() {
        const url = formUrl(dialog.querySelector('form'));
        const changed = url.href !== region().dataset.canonicalUrl;
        close(false);
        if (changed) {
            // Use the temporary dialog history entry for the applied filter URL.
            history.replaceState(null, '', url.href);
            navigate(url, {push:false, focusResults:true});
        } else {
            if (history.state?.finderDialog) history.back();
            document.getElementById('results-heading').scrollIntoView({block:'start'});
        }
    }
    mobile.addEventListener('change', () => { if (dialog) cancel(); });
    window.addEventListener('pagehide', () => { if (dialog) close(); });
    return { open, update, apply, close, active: () => !!dialog };
}
