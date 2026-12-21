import './site.css';
import './navigation.js';
import './forms.css';

const panel = document.getElementById('sales-panel');
if (panel?.showModal && panel.querySelector('form')) {
    let opener;
    for (const button of document.querySelectorAll('.js-sales')) {
        button.setAttribute('aria-haspopup','dialog');
        button.setAttribute('aria-controls',panel.id);
        button.addEventListener('click',event => {
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            opener = button;
            panel.showModal();
            panel.querySelector('.sales-body').scrollTop = 0;
        });
    }
    panel.addEventListener('click', event => {
        if (event.target === panel || event.target.closest('[data-close-sales]')) panel.close();
    });
    panel.addEventListener('close', () => opener?.focus({preventScroll:true}));
    window.addEventListener('pagehide', () => panel.close());
}
