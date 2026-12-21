/** Check actual navigation and the shared award template on ssup.local. */
const {chromium, webkit} = require('playwright-core');
const assert = require('node:assert/strict');
const path = require('node:path');
const engine = process.env.SSUP_WEBKIT ? webkit : chromium;
const preview = process.argv[2];

async function check(browser, width) {
  const page = await browser.newPage({
    viewport: {width, height: 940}, isMobile: width < 700, hasTouch: width < 700,
    reducedMotion: 'no-preference'
  });
  const errors = [];
  page.on('pageerror', error => errors.push(error.message));
  page.setDefaultTimeout(5000);
  await page.route('**/*', route => new URL(route.request().url()).hostname === 'ssup.local' ? route.continue() : route.abort());
  await page.addInitScript(() => {
    window.entrance = [];
    addEventListener('animationend', e => {
      if (e.animationName !== 'ss-page-in' || !e.elapsedTime) return;
      entrance.push(e.target.id === 'main-content' ? 'entry' : 'crossfade');
    });
    addEventListener('pagehide', () => { entrance.length = 0; });
  });
  async function visit(action) {
    // App Router preserves the document. Measure each navigation independently.
    await page.evaluate(() => { window.entrance = []; });
    await action();
    await page.waitForFunction(() => window.entrance?.length);
    await page.locator('main').evaluate(main=>Promise.allSettled(main.getAnimations().map(a=>a.finished)));
    const effects = await page.evaluate(() => window.entrance);
    assert.equal(effects.length, 1, 'Avoid double page entrances');
    assert.equal(await page.evaluate(() => document.documentElement.scrollWidth), width);
    return effects[0];
  }
  const catalog = 'http://ssup.local/our-ingredients/';
  const effects = [await visit(() => page.goto(catalog))];
  const logos = page.locator('.prize-logo img');
  const widths = await logos.evaluateAll(images => images.map(img => img.clientWidth / img.parentElement.clientWidth));
  assert(widths.length > 1 && widths.every(w => Math.abs(w - .8) < .01));
  effects.push(await visit(() => page.locator('.catalog-finder-link').click()));
  effects.push(await visit(() => page.locator('.ingredient-grid .card-image-link').first().click()));
  const awards = page.locator('.ss-profile .catalog-awards');
  if (await awards.locator('article:only-child .prize-logo').count()) {
    await awards.evaluate(el => el.scrollIntoView({block:'center', behavior:'instant'}));
    await awards.locator('img').evaluateAll(images => Promise.all(images.map(img => img.decode())));
    const logo = await awards.locator('.prize-logo').boundingBox();
    assert(Math.abs(logo.x + logo.width / 2 - width / 2) < 1);
    assert.equal(await logos.first().evaluate(el => getComputedStyle(el).objectFit), 'scale-down');
    if (preview) {
      await awards.screenshot({path:path.join(preview, 'ssup-single-award-' + width + '.jpg'),quality:94,animations:'disabled'});
    }
  }
  effects.push(await visit(() => page.goBack()));
  effects.push(await visit(() => page.goForward()));
  await page.emulateMedia({reducedMotion:'reduce'});
  await page.evaluate(() => { window.entrance = []; });
  await page.locator('.ss-brand').click();
  await page.waitForURL('http://ssup.local/');
  assert.equal(await page.locator('main').evaluate(el => getComputedStyle(el).animationName), 'none');
  assert.deepEqual(await page.evaluate(() => window.entrance), []);
  assert.deepEqual(errors, []);
  console.log(engine.name(), width, effects.join(' → '), '→ reduced motion');
  await page.close();
}

(async () => {
  const browser = await engine.launch({headless:true, executablePath:process.env.SSUP_WEBKIT || process.env.SSUP_CHROMIUM});
  try {
    for (const width of [1440, 375]) await check(browser, width);
  } finally { await browser.close(); }
})().catch(error => { console.error(error); process.exitCode = 1; });
