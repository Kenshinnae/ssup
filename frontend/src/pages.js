import './pages.css';
import {revealTab} from './tabs.js';

const enquiry = document.getElementById('enquiry');
enquiry?.querySelectorAll('.tab-strip [aria-current]').forEach(link => revealTab(link));
const sample = enquiry?.querySelector('[data-kind="sample"]');
const ingredient = sample?.querySelector('select[name="ingredient"]');
const subject = sample?.querySelector('[data-request-label]');
if (ingredient && subject) {
    const hidden = sample.querySelector('input[name="request_subject"]');
    function updateSubject() {
        const title = ingredient.value && ingredient.selectedOptions[0]?.text.trim();
        const label = subject.dataset.requestLabel;
        subject.hidden = !title;
        subject.textContent = title ? label + ' - ' + title : '';
        if (hidden) hidden.value = subject.textContent || label;
    }
    ingredient.addEventListener('change', updateSubject);
    ingredient.form?.addEventListener('reset', () => requestAnimationFrame(updateSubject));
    window.addEventListener('pageshow', updateSubject);
    updateSubject();
}
// The same control can use different font sizes with a touch pointer.
const application = enquiry?.querySelector('.field-application select');
const prompt = application?.querySelector('option[value=""]');
if (prompt?.text === 'Serum / Cream / Mask / Toner / Hair care / other' && 'ResizeObserver' in window) {
    const examples = prompt.text;
    const measure = document.createElement('canvas').getContext('2d');
    const updatePrompt = () => {
        const css = getComputedStyle(application);
        const available = application.clientWidth - parseFloat(css.paddingLeft) - parseFloat(css.paddingRight);
        if (measure) measure.font = [css.fontWeight, css.fontSize, css.fontFamily].join(' ');
        const needed = measure ? measure.measureText(examples).width : 22 * parseFloat(css.fontSize);
        const label = available < needed + 4 ? 'Select application' : examples;
        if (prompt.text !== label) prompt.text = label;
    };
    new ResizeObserver(updatePrompt).observe(application);
    document.fonts.ready.then(updatePrompt);
}

enquiry?.addEventListener('click', event => {
    const link = event.target.closest('[data-open-form]');
    if (!link || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    enquiry.querySelector('[aria-current]')?.removeAttribute('aria-current');
    link.setAttribute('aria-current', 'page');
    enquiry.querySelectorAll('.request-form').forEach(form => { form.hidden = form.dataset.kind !== link.dataset.openForm; });
    revealTab(link, matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth');
    const url = new URL(location.href);
    url.searchParams.set('enquiry',link.dataset.openForm);
    url.hash = 'enquiry';
    history.replaceState(history.state, '', url);
});
