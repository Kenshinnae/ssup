import { filterDialog } from './filter-dialog.js';
import './finder.css';

// The fieldsets carry the same public keys as PHP. Changing a filter always resets the page.
function formUrl(form, selected = form.querySelectorAll('input:checked'), omit = null) {
    const url = new URL(form.action, location.href);
    const groups = new Map();
    for (const input of selected) {
        if (input === omit) continue;
        const key = input.closest('[data-filter-key]').dataset.filterKey;
        if (!groups.has(key)) groups.set(key, []);
        groups.get(key).push(input.value);
    }
    for (const [key, values] of groups) url.searchParams.set(key, values.join(','));
    if (form.elements.namedItem('ingredient_order').value === 'desc') url.searchParams.set('sort', 'desc');
    url.search = url.search.replace(/%2C/gi, ',');
    return url;
}

// PHP owns the form and results. The existing WordPress React root also renders the loading layer.
function mountFinderUI(container) {
    const {createElement, Fragment, createRoot, createPortal} = window.wp?.element || {};
    if (!createRoot || !createPortal) return null;
    const root = createRoot(container);

    function Skeleton({count}) {
        return <div className="ingredient-grid finder-skeleton" aria-hidden="true">
            {Array.from({length: count || 3}, (_, index) =>
                <div key={index} className="skeleton-card">
                    <span className="skeleton-image"/>
                    <span className="skeleton-title"/>
                    <span className="skeleton-line"/><span className="skeleton-line"/>
                    <div className="skeleton-tags"><span/><span/></div>
                    <div className="skeleton-actions"><span/><span/></div>
                </div>
            )}
        </div>;
    }

    function ActiveFilters({selection, reset}) {
        return <>
            <span className="active-label">Active Filters</span>
            {selection.map(({id, name, remove}) =>
                <a className="active-chip" data-finder-link="" data-input-id={id} key={id} href={remove}
                    aria-label={`Remove ${name} filter`}>{name}<span aria-hidden="true">×</span></a>
            )}
            {selection.length
                ? <a className="clear-all" data-finder-link="" href={reset}>Clear all</a>
                : <span className="no-filters">{container.closest('.ss-formulations') ? 'All formulations' : 'All ingredients'}</span>}
        </>;
    }

    return function refresh(region) {
        const form = region.querySelector('#finder-form');
        const selected = [...form.querySelectorAll('input:checked')];
        const selection = selected.map(input => ({
            id: input.id, name: input.dataset.label, remove: formUrl(form, selected, input).href
        }));
        const items = region.querySelector('.finder-items');
        root.render(<>
            <ActiveFilters selection={selection} reset={form.action}/>
            {region.classList.contains('finder-loading') &&
                createPortal(<Skeleton count={items.querySelectorAll('.ingredient-card,.formula-card').length}/>, items)}
        </>);
    };
}

(() => {
    'use strict';
    let controller;
    let loadingTimer;
    let requestNumber = 0;
    const region = () => document.getElementById('ingredient-finder');
    if (!region() || !window.fetch || !window.AbortController) return;
    const chips = region().querySelector('.active-filters');
    const refresh = mountFinderUI(chips);
    refresh?.(region());
    if (window.HTMLDialogElement?.prototype.showModal) document.documentElement.classList.add('finder-enhanced');

    // Keep mobile filters compact, with the currently selected sections visible.
    const mobile = window.matchMedia('(max-width: 760px)');
    const modal = filterDialog(region, mobile, formUrl, navigate);
    const initial = new URL(region().dataset.canonicalUrl, location.href);
    const category = document.getElementById(location.hash.slice(1));
    if (category?.matches('#finder-form fieldset')) {
        initial.hash = category.id;
        category.closest('details').open = true;
        if (!mobile.matches) requestAnimationFrame(() => category.closest('details').scrollIntoView({behavior:'instant'}));
    }
    // Avoid updating history during navigation when the incoming URL is already canonical.
    if (initial.href !== location.href) history.replaceState(history.state, '', initial.href);
    if (initial.hash && mobile.matches) modal.open(category);

    async function navigate(url, { push = true, focusResults = false } = {}) {
        const old = region();
        if (!old) return;
        const target = new URL(url, location.href);
        if (target.origin !== location.origin) return;
        if (controller) controller.abort();
        controller = new AbortController();
        const ticket = ++requestNumber;
        old.setAttribute('aria-busy', 'true');
        document.getElementById('finder-status').textContent = 'Updating results…';
        // Keep one delay across rapid selections so aborted requests never flash a placeholder.
        if (refresh && !loadingTimer) {
            loadingTimer = setTimeout(() => {
                old.classList.add('finder-loading');
                old.querySelectorAll('.badge-overflow[open]').forEach(item => { item.open = false; });
                refresh(old);
            }, 250);
        }
        try {
            const request = new URL(target);
            request.searchParams.set('ssup_fragment', 'finder');
            const response = await fetch(request, { signal: controller.signal, credentials: 'same-origin' });
            if (!response.ok) throw new Error('Unable to load ingredients');
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = doc.getElementById('ingredient-finder');
            if (!next) throw new Error('Ingredient results are missing');
            if (ticket !== requestNumber) return;
            const openGroups = new Map([...old.querySelectorAll('.filter-group')].map(item => [item.id, item.open]));
            const focusId = old.contains(document.activeElement) ? document.activeElement.id : '';
            next.querySelectorAll('.filter-group').forEach(item => {
                if (openGroups.has(item.id)) item.open = openGroups.get(item.id);
            });
            if (modal.active()) modal.close();
            if (refresh) next.querySelector('.active-filters').replaceWith(chips);
            old.replaceWith(next);
            refresh?.(next);
            const canonical = new URL(next.dataset.canonicalUrl, location.href);
            if (!push && document.getElementById(target.hash.slice(1))?.matches('#finder-form fieldset')) {
                canonical.hash = target.hash;
            }
            if (push && canonical.href !== location.href) history.pushState(null, '', canonical.href);
            else if (!push) history.replaceState(null, '', canonical.href);
            document.getElementById('finder-status').textContent = `${next.dataset.resultCount} results found.`;
            if (focusResults) {
                const heading = document.getElementById('results-heading');
                heading.focus({ preventScroll: true });
                heading.scrollIntoView({ block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
            } else if (focusId) {
                const restored = document.getElementById(focusId);
                if (restored && !restored.disabled) restored.focus({ preventScroll: true });
            }
        } catch (error) {
            if (error.name === 'AbortError' || ticket !== requestNumber) return;
            // The same URL is a complete server-rendered GET page.
            location.assign(target.href);
        } finally {
            if (ticket === requestNumber) {
                clearTimeout(loadingTimer);
                loadingTimer = null;
                if (old.isConnected) {
                    old.classList.remove('finder-loading');
                    old.setAttribute('aria-busy', 'false');
                    refresh?.(old);
                }
            }
        }
    }

    document.addEventListener('change', event => {
        if (event.target.matches('#finder-form input[type="checkbox"], #finder-order')) {
            if (modal.active()) return modal.update();
            refresh?.(region());
            navigate(formUrl(event.target.form));
        }
    });
    document.addEventListener('submit', event => {
        if (event.target.id !== 'finder-form') return;
        event.preventDefault();
        if (modal.active()) return modal.apply();
        navigate(formUrl(event.target), { focusResults: true });
    });
    document.addEventListener('click', event => {
        if (event.target.closest('#finder-toggle')) {
            if (region().getAttribute('aria-busy') !== 'true') modal.open();
            return;
        }
        const link = event.target.closest('a[data-finder-link]');
        if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey && event.button === 0) {
            event.preventDefault();
            // Keep the next click based on the latest selection, even if a response is pending.
            const input = link.dataset.inputId && document.getElementById(link.dataset.inputId);
            if (input) {
                input.checked = false;
                refresh?.(region());
            } else if (link.matches('.clear-all,.reset-link,.empty-state a')) {
                region().querySelectorAll('#finder-form input:checked').forEach(input => { input.checked = false; });
                document.getElementById('finder-order').value = 'asc';
                refresh?.(region());
            }
            navigate(link.href, { focusResults: !link.classList.contains('reset-link') });
        }
    });
    window.addEventListener('popstate', event => {
        if (modal.active()) modal.close();
        if (event.state?.finderDialog) { modal.open(); return; }
        const here = new URL(location.href);
        here.hash = '';
        if (region().dataset.canonicalUrl !== here.href) navigate(location.href, {push:false});
    });
})();
