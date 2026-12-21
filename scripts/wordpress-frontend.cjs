/** Check the deployed WordPress theme through Local, including a deliberately slow first selection. */
const { chromium, webkit } = require('playwright-core');
const assert = require('node:assert/strict');
const site = 'http://ssup.local';
const finder = site + '/ingredient-finder/';
const engine = process.env.SSUP_WEBKIT ? webkit : chromium;

(async () => {
  const browser = await engine.launch({
    executablePath: process.env.SSUP_WEBKIT || process.env.SSUP_CHROMIUM,
  });
  try {
    const plain = await browser.newPage({ javaScriptEnabled: false });
    const response = await plain.goto(finder);
    assert(!response.headers()['x-ssup-frontend']);
    assert(!/\/_next\/|:3127\b/.test(await plain.content()));
    await plain.locator('#ssup_function [value=brightening]').check();
    await plain.locator('.apply-filters').click();
    await plain.waitForURL(url => url.search.includes('brightening'));
    assert.equal(plain.url(), finder + '?function=brightening');
    assert.equal(await plain.locator('.active-chip').count(), 1);
    await plain.locator('#ssup_function [value=anti-aging]').check();
    await plain.locator('#finder-order').selectOption('desc');
    await plain.locator('.apply-filters').click();
    await plain.waitForURL(finder + '?function=brightening,anti-aging&sort=desc');
    assert.equal(await plain.locator('.active-chip').first().getAttribute('href'),finder+'?function=anti-aging&sort=desc');
    await plain.locator('.clear-all').click();
    assert.equal(await plain.locator('.active-chip').count(), 0);
    await plain.goto(site + '/?s=Orchid');
    await plain.locator('main article h1 a').first().click();
    assert.equal(await plain.locator('main h1').count(), 1);
    await plain.goto(site + '/?s=ssup-search-no-match-9876543');
    assert.equal(await plain.locator('main h1').innerText(), 'No results found');
    await plain.close();
    console.log('WordPress GET filtering and search passed without JavaScript');

    const page = await browser.newPage({ reducedMotion: 'reduce' });
    let resumeFirst;
    const holdFirst = new Promise(resolve => { resumeFirst = resolve; });
    const errors = [], documents = [], fragments = [];
    page.setDefaultTimeout(8000);
    page.on('pageerror', e => errors.push(e.message));
    page.on('request', req => {
      if (req.isNavigationRequest() && req.frame() === page.mainFrame()) documents.push(req.url());
      if (/\/_next\/|:3127\b|\/ssup\/v1\/frontend\//.test(req.url())) errors.push(req.url());
    });
    page.on('response', res => { if (res.status() >= 400) errors.push(res.status()+' '+res.url()); });
    await page.route('**/*', async route => {
      const url = new URL(route.request().url());
      if (url.hostname !== 'ssup.local') return route.abort();
      if (url.searchParams.has('ssup_fragment')) {
        fragments.push(url.href);
        if (fragments.length === 1) await holdFirst;
      }
      await route.continue();
    });
    await page.goto(site + '/');
    await page.waitForSelector('.ss-header.enhanced');
    assert.equal(await page.locator('#ssup-finder-js').count(),0);
    await page.locator('#ingredients .ingredient-card .button').first().click();
    await page.waitForSelector('.catalog-summary');
    await page.locator('.ss-footer a[href$="/ingredient-finder/"]').first().click();
    await page.waitForSelector('.finder-enhanced');
    assert.equal(await page.locator('#ssup-showcase-js').count(),0);
    assert.equal(await page.locator('#wp-element-js').count(),1);
    const initial = documents.length;
    const term = name => page.locator('#ssup_function [value='+name+']');
    const grid = page.locator('.finder-items');
    const height = await grid.evaluate(el => el.offsetHeight);
    const count = await grid.locator('.ingredient-card').count();
    await term('brightening').check();
    await page.waitForSelector('#ingredient-finder[aria-busy=true] .active-chip');
    await page.waitForSelector('.finder-skeleton[aria-hidden=true]');
    assert.equal(await grid.locator('.skeleton-card').count(), count);
    assert.equal(await grid.evaluate(el => el.offsetHeight),height);
    assert.equal(await grid.locator('.ingredient-card:visible').count(),0);
    assert.equal(await grid.locator('.skeleton-card').first().evaluate(el=>getComputedStyle(el,'::after').animationName),'none');
    await term('anti-aging').check();
    resumeFirst();
    await page.waitForFunction(() => location.search.includes('brightening') && location.search.includes('anti-aging') &&
      document.querySelector('#ingredient-finder[aria-busy=false]'));
    assert.equal(await page.locator('.active-chip').count(),2);
    assert.equal(page.url(),finder+'?function=brightening,anti-aging');
    assert.equal(await page.locator('.finder-skeleton').count(),0);
    assert.equal(await page.locator('.active-chip').first().getAttribute('href'),finder+'?function=anti-aging');
    assert(!page.url().includes('ssup_fragment'));
    const expected = await page.evaluate(async () => {
      const html = await (await fetch(location.href)).text();
      const doc = new DOMParser().parseFromString(html, 'text/html');
      return [...doc.querySelectorAll('.ingredient-grid h3')].map(el=>el.textContent);
    });
    assert.deepEqual(await page.locator('.ingredient-grid h3').allTextContents(),expected);
    await page.locator('.active-chip').first().click();
    await page.waitForFunction(()=>document.querySelectorAll('.active-chip').length===1 && !location.search.includes('brightening'));
    await page.locator('.clear-all').click();
    await page.waitForURL(finder);
    await page.goBack();
    await page.waitForFunction(()=>document.querySelectorAll('.active-chip').length===1);
    await page.goForward();
    await page.waitForFunction(()=>!document.querySelector('.active-chip'));
    assert.equal(documents.length,initial);
    assert(fragments.length>=5);
    const partial = await page.request.get(fragments[1]);
    const html = await partial.text();
    assert(html.includes('id="ingredient-finder"') && !/<html|<header|<footer|<script/i.test(html));
    assert.match(partial.headers()['x-robots-tag'], /noindex/);
    await page.locator('.ss-brand').click();
    await page.waitForSelector('#ingredients .swiper-initialized');
    assert.equal(await page.locator('.ss-rotation').count(),1);
    assert.deepEqual(errors,[]);
    console.log(engine.name(),'WordPress, compact URLs, skeleton, rapid filters, history and PHP parity passed');
  } finally { await browser.close(); }
})().catch(error=>{ console.error(error);process.exitCode=1; });
