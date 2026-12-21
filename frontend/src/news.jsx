import {revealTab} from './tabs.js';
import './news.css';

// Keep the server-rendered links, form and results usable without React.
const section = document.getElementById('latest');
const {createElement, Fragment, createRoot, createPortal, useLayoutEffect} = window.wp?.element || {};
if (section && createRoot && createPortal && window.fetch && window.AbortController) {
    mountNews(section);
} else if (section) {
    section.querySelector('.news-sort select').addEventListener('change', event => event.target.form.requestSubmit());
    section.querySelectorAll('.tab-strip [aria-current]').forEach(link => revealTab(link));
}

function mountNews(section) {
    const tools = section.querySelector('.news-tools');
    const body = section.querySelector('.news-body');
    const loading = section.querySelector('#news-loading');
    const status = section.querySelector('#news-status');
    const heading = section.querySelector('h2');
    const motion = matchMedia('(prefers-reduced-motion: reduce)');
    let results = section.querySelector('#news-results');
    let current = new URL(results.dataset.url);
    let pending;
    let timer;
    let skeleton = false;

    // Categories, their order and the page permalink come from WordPress.
    const action = tools.querySelector('form').action;
    const tabs = [...tools.querySelectorAll('.tab-strip a')].map(link => ({
        title: link.textContent, topic: new URL(link.href).searchParams.get('topic') || ''
    }));
    const root = createRoot(tools);
    function filterUrl(topic, order) {
        const url = new URL(action);
        if (topic) url.searchParams.set('topic', topic);
        if (order === 'oldest') url.searchParams.set('order_by', order);
        return url;
    }

    function Toolbar({topic, order, placeholders}) {
        useLayoutEffect(() => {
            const selected = tools.querySelector('[aria-current]');
            if (selected) revealTab(selected, pending && !motion.matches ? 'smooth' : 'instant');
        }, [topic]);
        return <>
            <nav className="tab-strip" aria-label="Article categories">
                {tabs.map(tab => <a key={tab.topic} href={filterUrl(tab.topic, order).href}
                    aria-current={tab.topic === topic ? 'page' : undefined}
                    onClick={followLink}>{tab.title}</a>)}
            </nav>
            <form method="get" action={action} className="news-sort"
                onSubmit={event => { event.preventDefault(); navigate(filterUrl(topic, order)); }}>
                {topic && <input type="hidden" name="topic" value={topic}/>}
                <label>Sort by : <select name="order_by" value={order}
                    onChange={event => navigate(filterUrl(topic, event.target.value))}>
                    <option value="newest">Newest</option>
                    <option value="oldest">Oldest</option>
                </select></label>
            </form>
            {placeholders && createPortal(<NewsSkeleton count={results.querySelectorAll('.news-story').length}/>, loading)}
        </>;
    }

    function render() {
        const params = (pending?.url || current).searchParams;
        root.render(<Toolbar topic={params.get('topic') || ''}
            order={params.get('order_by') === 'oldest' ? 'oldest' : 'newest'} placeholders={skeleton}/>);
    }

    function followLink(event) {
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest('a');
        if (!link || link.target === '_blank' || link.origin !== location.origin) return;
        event.preventDefault();
        const jump = !tools.contains(link);
        if (jump) {
            heading.focus({preventScroll: true});
            section.scrollIntoView({block:'start', behavior:motion.matches ? 'instant' : 'smooth'});
        }
        navigate(new URL(link.href));
    }

    function finish() {
        clearTimeout(timer);
        timer = null;
        pending = null;
        skeleton = false;
        body.setAttribute('aria-busy', 'false');
        render();
    }

    async function navigate(url, fromHistory = false) {
        pending?.controller.abort();
        status.className = 'screen-reader-text';
        if (url.search === current.search) {
            status.textContent = '';
            finish();
            return;
        }
        const controller = new AbortController();
        pending = {url, controller};
        body.setAttribute('aria-busy', 'true');
        status.textContent = 'Updating articles…';
        render();
        // Keep the same delay across rapid choices. Fast responses never flash a skeleton.
        timer ??= setTimeout(() => { skeleton = true; render(); }, 250);
        try {
            const request = new URL(url);
            request.hash = '';
            request.searchParams.set('ssup_fragment', 'news');
            const response = await fetch(request, {signal:controller.signal, mode:'same-origin'});
            if (!response.ok) throw new Error('News request failed');
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (controller.signal.aborted) return;
            const next = doc.querySelector('#news-results[data-url]');
            if (!next?.querySelector('.story-grid')) throw new Error('Missing articles');
            const canonical = new URL(next.dataset.url);
            if (canonical.origin !== location.origin) throw new Error('Unexpected news URL');
            if (!fromHistory && canonical.href !== location.href) history.pushState(null, '', canonical);
            current = canonical;
            results.replaceWith(next);
            results = next;
            body.dispatchEvent(new CustomEvent('ssup:news-updated'));
            status.textContent = next.dataset.total === '1' ? '1 article found.' : next.dataset.total + ' articles found.';
        } catch {
            if (controller.signal.aborted) return;
            if (fromHistory) history.replaceState(history.state, '', current);
            status.className = 'news-error';
            status.textContent = 'Could not update the articles. Please try again.';
        } finally {
            if (!controller.signal.aborted) finish();
        }
    }

    body.addEventListener('click', event => {
        if (event.target.closest('.pagination a')) followLink(event);
    });
    document.querySelector('#events .ss-actions a')?.addEventListener('click', followLink);
    window.addEventListener('popstate', () => navigate(new URL(location.href), true));
    render();
}

function NewsSkeleton({count}) {
    return <div className="story-grid news-skeleton">
        {Array.from({length:count || 3}, (_, index) =>
            <div key={index}>
                <div className="ss-story-image"/>
                <span className="news-placeholder-tag"/>
                <span className="news-placeholder-title"/>
                <span className="news-placeholder-line"/>
                <span className="news-placeholder-date"/>
            </div>)}
    </div>;
}
