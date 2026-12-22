/** Read-only checks of the sample journey, searchable controls and AJAX sorts. */
const assert = require('node:assert/strict');
const {chromium, webkit} = require('playwright-core');
const site = process.env.SSUP_TEST_SITE || 'http://ssup.local';

async function check(browser, width) {
    const mobile = width < 700;
    const page = await browser.newPage({
        viewport:{width, height:mobile ? 812 : 940}, isMobile:mobile, hasTouch:mobile,
        reducedMotion:'reduce',
    });
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.setDefaultTimeout(8500);
    await page.route('**/*', route => {
        const request = route.request();
        return new URL(request.url()).origin === site && request.method() === 'GET' ? route.continue() : route.abort();
    });
    const click = target => mobile ? target.tap() : target.click();
    const menu = page.locator('.ss-select-menu');
    const input = menu.getByRole('combobox');
    async function open(field, query) {
        await field.evaluate(el => el.scrollIntoView({block:'center', behavior:'instant'}));
        await click(field);
        const control = query ? input : menu.getByRole('listbox');
        await control.waitFor();
        assert(await control.evaluate(el => document.activeElement === el));
        const bounds = await menu.boundingBox();
        assert(bounds.x >= 0 && bounds.x + bounds.width <= width && bounds.y >= 0 &&
            bounds.y + bounds.height <= page.viewportSize().height, 'Menu outside viewport');
        if (query) await input.fill(query);
        else {
            assert.equal(await menu.locator('input').count(), 0);
            assert.equal(await menu.getByRole('option').count(), 2);
        }
    }
    async function checkConsent(form) {
        const label = form.locator('.ff_tc_label');
        await label.waitFor();
        for (const checked of [false, true]) {
            const checkbox = label.locator('input[type=checkbox]');
            await checkbox.setChecked(checked);
            const offset = await label.evaluate(el => {
                const center = node => {
                    const {top, height} = node.getBoundingClientRect();
                    return top + height / 2;
                };
                return center(el.querySelector('input')) - center(el.querySelector('.ff_t_c'));
            });
            assert(Math.abs(offset) <= 1, 'Consent checkbox vertical offset: ' + offset);
        }
        await label.locator('input[type=checkbox]').uncheck();
    }
    await page.goto(site + '/');
    const link = page.locator('.ss-functions .ss-chips a').first();
    assert.equal(await link.evaluate(el => getComputedStyle(el).textDecorationLine), 'underline');
    assert.match(await link.getAttribute('href'), /function=/);
    const card = page.locator('.ingredient-card').filter({hasText:'BioFerment'}).first();
    const request = card.locator('.card-footer .ss-text');
    const destination = await card.locator('.card-footer .button').getAttribute('href');
    assert.equal(await request.getAttribute('href'), destination + '#request-sample');
    await click(request);
    const dialog = page.locator('dialog#sales-panel');
    await dialog.waitFor();
    assert.equal(page.url(),destination);
    const subject = await dialog.locator('input[name=request_subject]').inputValue();
    assert.match(subject, /Request Sample - .*BioFerment/);
    assert.equal(await dialog.locator('h2').innerText(),subject);
    const role = dialog.locator('select[name=role]');
    await open(role,'formul');
    await click(menu.getByRole('option').first());
    assert.match(await role.inputValue(),/formul/i);
    await open(role,'xyzxyz');
    await menu.getByRole('status').waitFor();
    await page.keyboard.press('Escape');
    await menu.waitFor({state:'hidden'});
    assert(await dialog.isVisible());
    await click(dialog.locator('header button'));
    await dialog.waitFor({state:'hidden'});
    await page.reload();
    assert(!await dialog.isVisible());
    await page.goto(site + '/contact-us/');
    const sample = page.locator('#enquiry [data-kind=sample]');
    const ingredient = sample.locator('[name=ingredient]');
    await open(ingredient, 'pdrn');
    assert.equal(await menu.getByRole('option').count(), 1);
    await input.press('Enter');
    assert.match(await sample.locator('.sample-subject').innerText(),/Request Sample - .*PDRN/);
    assert.equal(await sample.locator('[name=request_subject]').inputValue(),await sample.locator('.sample-subject').innerText());
    const country = sample.locator('select[name=country]');
    await open(country, 'thailand');
    await click(menu.getByRole('option').first());
    assert.match(await country.locator('option:checked').innerText(), /Thailand/);
    for (const kind of ['sample', 'visit', 'partnership', 'general']) {
        await click(page.locator('[data-open-form="' + kind + '"]'));
        await checkConsent(page.locator('#enquiry [data-kind="' + kind + '"]'));
    }
    await checkConsent(page.locator('footer .ss-news-form'));
    await page.goto(site + '/ingredient-finder/');
    const finder = page.locator('#finder-order');
    await open(finder);
    await page.keyboard.press('ArrowDown');
    await page.keyboard.press('Enter');
    await page.waitForURL(/sort=desc/);
    await open(finder);
    await click(menu.getByRole('option').first());
    await page.waitForURL(site + '/ingredient-finder/');
    await page.goto(site + '/news-insight/');
    const order = page.locator('.news-sort select');
    await open(order);
    await page.keyboard.press('Escape');
    await menu.waitFor({state:'hidden'});
    assert.equal(await order.inputValue(), 'newest');
    await open(order);
    await click(menu.getByRole('option', {name:'Oldest'}));
    await page.waitForURL(/order_by=oldest/);
    assert.deepEqual(errors, []);
    console.log(browser.browserType().name(), width, 'PASS: sample, search, consent alignment, compact Finder and News sorts');
    await page.close();
}

(async () => {
    for (const engine of [chromium, webkit]) {
        const browser = await engine.launch();
        try {
            for (const width of [1440,375]) await check(browser,width);
        } finally { await browser.close(); }
    }
})().catch(error => { console.error(error); process.exitCode = 1; });
