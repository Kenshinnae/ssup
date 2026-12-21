(() => {
    'use strict';
    function enhance(scope = document) {
        scope.querySelectorAll('.ssup-taxonomy-card:not(.is-enhanced)').forEach(card => {
            const search = card.querySelector('.ssup-picker-search');
            const list = card.querySelector('.acf-checkbox-list');
            const count = card.querySelector('.ssup-picked-count');
            if (!search || !list || !count) return;
            card.classList.add('is-enhanced');
            const empty = document.createElement('p');
            empty.className = 'ssup-no-matches'; empty.textContent = 'No matching options'; empty.hidden = true;
            list.after(empty);
            const updateCount = () => {
                const selected = list.querySelectorAll('input[type="checkbox"]:checked').length;
                const total = list.querySelectorAll('input[type="checkbox"]').length;
                count.textContent = `${selected}/${total}`;
                count.setAttribute('aria-label', `${selected} of ${total} selected`);
            };
            search.addEventListener('input', () => {
                const query = search.value.trim().toLocaleLowerCase();
                const terms = [...list.querySelectorAll('li[data-ssup-label]')];
                const visible = new Set();
                terms.forEach(term => {
                    if (!query || term.dataset.ssupLabel.toLocaleLowerCase().includes(query)) {
                        visible.add(term);
                        // Keep the context of matching descendants and parents intact.
                        term.querySelectorAll('li[data-ssup-label]').forEach(child => visible.add(child));
                        let parent = term.parentElement.closest('li[data-ssup-label]');
                        while (parent) { visible.add(parent); parent = parent.parentElement.closest('li[data-ssup-label]'); }
                    }
                });
                terms.forEach(term => { term.hidden = !visible.has(term); });
                empty.hidden = !query || visible.size > 0;
            });
            card.addEventListener('change', event => { if (event.target.matches('input[type="checkbox"]')) updateCount(); });
            updateCount();
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => enhance());
    else enhance();
    if (window.acf) {
        window.acf.addAction('ready', () => enhance());
        window.acf.addAction('append', $element => {
            const root = $element?.[0];
            if (root?.parentElement) enhance(root.parentElement);
        });
    }
})();
