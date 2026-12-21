/** Local Feedback fixtures. Read-only navigation, preview, history and layout checks. */
const {chromium, webkit} = require('playwright-core');
const assert = require('node:assert/strict');
const site = 'http://ssup.local/';

async function checkDialog(page, slug) {
    const url = site + slug + '/';
    await page.goto(url);
    const toggle = page.locator('#finder-toggle');
    const dialog = page.locator('dialog.filter-dialog');
    const checked = page.locator('#finder-form input:checked');
    await toggle.tap();
    await dialog.waitFor();
    const {width,height,x,y} = await dialog.boundingBox();
    assert.deepEqual({width,height,x,y}, {width:375,height:730,x:0,y:0});
    const choice = page.locator('#ssup_function input:enabled').first();
    const initial = await dialog.locator('output').textContent();
    await choice.check();
    await page.waitForFunction(original => {
        const text = document.querySelector('dialog output').textContent;
        return /^[0-9]+$/.test(text) && text !== original;
    }, initial);
    await page.locator('#finder-form').evaluate(el => el.scrollTop = el.scrollHeight);
    const bar = await dialog.locator('.filter-apply').boundingBox();
    assert.equal(bar.y + bar.height,730);
    assert.equal(page.url(),url);
    await page.locator('.filter-close').tap();
    await page.waitForFunction(() => !history.state?.finderDialog);
    assert.equal(await checked.count(),0);
    await toggle.tap();
    await choice.check();
    await page.locator('.filter-apply').tap();
    await page.waitForFunction(() => document.querySelector('.active-chip') && !document.querySelector('[aria-busy=true]'));
    assert.equal(await checked.count(),1);
    assert.equal(new URL(page.url()).search,'?function=brightening');
    await toggle.tap();
    await page.locator('.filter-clear').tap();
    await page.keyboard.press('Escape');
    await page.waitForFunction(() => !history.state?.finderDialog);
    assert.equal(await checked.count(),1);
    await toggle.tap();
    await page.goBack();
    await dialog.waitFor({state:'hidden'});
    await page.goForward();
    await dialog.waitFor();
    await page.goBack();
    await dialog.waitFor({state:'hidden'});
    await page.goBack();
    await page.waitForFunction(() => !document.querySelector('.active-chip'));
    await toggle.tap();
    await page.setViewportSize({width:1024,height:768});
    await dialog.waitFor({state:'hidden'});
    assert(await page.locator('#finder-form').isVisible());
    await page.setViewportSize({width:375,height:730});
    console.log('Full screen, preview, cancel, apply and history passed',slug);
}

async function checkPages(page) {
    const load = async slug => {
        const res = await page.goto(site+slug+'/');
        assert.equal(res.status(),200);
        assert(await page.locator('main h1').first().isVisible());
        assert(await page.evaluate(() => document.body.scrollWidth <= innerWidth));
    };
    await load('sustainability');
    assert.equal(await page.locator('.catalog-prizes article').count(),4);
    assert.equal(await page.locator('.framework article').count(),3);
    await load('news-insight');
    assert.equal(await page.locator('.ss-events article').count(),2);
    await page.locator('a[href*="topic=trend-article"]').first().click();
    await page.waitForURL(/topic=trend-article/);
    assert.equal(await page.locator('.news-story').count(),1);
    await page.locator('[name=order_by]').selectOption('oldest');
    await page.waitForURL(/order_by=oldest/);
    await page.locator('.news-story a').first().click();
    await page.waitForSelector('.article-body');
    assert.equal(await page.locator('.share-story a').count(),3);
    assert(await page.locator('.more-stories .swiper-slide').count()>0);
    // Formulation Concepts is a draft. Even a guessed context must not list its recipes.
    for (const path of ['formulation-concepts/', '?page_id=1117&preview=true',
        'formulation-concepts/?ssup_fragment=finder', '?page_id=1117&preview=true&ssup_fragment=finder']) {
        const unavailable = await page.goto(site+path);
        assert.equal(unavailable.status(),404,path);
        assert.equal(await page.locator('.formula-card').count(),0);
    }
    await page.goto(site+'contact-us/?enquiry=general&formula=1118');
    assert.equal(await page.locator('a[href*="formulation-concepts"]').count(),0);
    assert.equal(await page.locator('.field-subject select').inputValue(),'');
    assert.doesNotMatch(await page.locator('.field-subject select').textContent(),/Crystal Clear Longevity Serum|Biome-Restore Barrier Cream/);
    for (const type of ['sample','visit','partnership','general']) {
        await page.locator('[data-open-form="'+type+'"]').click();
        assert(await page.locator('.request-form[data-kind="'+type+'"]').isVisible());
        assert.equal(await page.locator('.request-form:visible').count(),1);
        assert.equal(new URL(page.url()).searchParams.get('enquiry'),type);
    }
    await load('ingredient-finder');
    await page.locator('.ingredient-card .ss-text').first().click();
    await page.waitForURL(/contact-us.*ingredient=/);
    assert.equal(await page.locator('.field-ingredient select').inputValue(),new URL(page.url()).searchParams.get('ingredient'));
    await load('our-ingredients/oriental-orchid-pdrn');
    await page.locator('.catalog-sales').click();
    await page.locator('.sales-panel').waitFor();
    await page.keyboard.press('Escape');
    await page.locator('.sales-panel').waitFor({state:'hidden'});
    console.log('Pages, articles, contact tabs, sample links and hidden formulation page passed',page.viewportSize().width);
}

(async () => {
    const safari = process.env.SSUP_WEBKIT;
    const browser = await (safari ? webkit : chromium).launch({executablePath:safari || process.env.SSUP_CHROMIUM});
    const errors = [];
    try {
        for (const width of [375,1440]) {
            const page = await browser.newPage({viewport:{width,height:730},isMobile:width<760,hasTouch:width<760,reducedMotion:'reduce'});
            page.on('pageerror', e => errors.push(e.message));
            page.setDefaultTimeout(6000);
            if (width === 375) {
                await checkDialog(page,'ingredient-finder');
            }
            await checkPages(page);
            await page.close();
        }
        const basic = await browser.newPage({javaScriptEnabled:false,viewport:{width:375,height:730}});
        basic.setDefaultTimeout(6000);
        await basic.goto(site+'ingredient-finder/');
        await basic.locator('#ssup_function [value=brightening]').check();
        await basic.locator('.apply-filters').click();
        await basic.waitForURL(/function=brightening/);
        assert(await basic.locator('.ingredient-card').count()>0);
        assert.deepEqual(errors,[]);
        console.log('No-JS GET passed');
    } finally { await browser.close(); }
})();
