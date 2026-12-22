import './site.css';
import './navigation.js';
import './forms.css';
import './select-search.js';

const panel = document.getElementById('sales-panel');
if (panel?.showModal && panel.querySelector('form')) {
    let opener;
    function openSales(button) {
        opener = button;
        panel.showModal();
        panel.querySelector('.sales-body').scrollTop = 0;
    }
    function openFromCard() {
        if (location.hash !== '#request-sample') return;
        // Consume the request so refresh and history restoration don't reopen it.
        history.replaceState(history.state, '', location.pathname + location.search);
        openSales(document.querySelector('.catalog-sales.js-sales'));
    }
    for (const button of document.querySelectorAll('.js-sales')) {
        button.setAttribute('aria-haspopup','dialog');
        button.setAttribute('aria-controls',panel.id);
        button.addEventListener('click',event => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            openSales(button);
        });
    }
    panel.addEventListener('click', event => {
        if (event.target === panel || event.target.closest('[data-close-sales]')) panel.close();
    });
    panel.addEventListener('close', () => opener?.focus({preventScroll:true}));
    window.addEventListener('pagehide', () => panel.close());
    window.addEventListener('hashchange', openFromCard);
    openFromCard();
}
