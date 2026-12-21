/** Read-only responsive regression checks against the Feedback frames on ssup.local. */
const {chromium, webkit} = require('playwright-core');
const {readFileSync} = require('node:fs');
const {resolve} = require('node:path');
const assert = require('node:assert/strict');
const review = readFileSync(resolve(__dirname,'../docs/feedback/index.html'),'utf8');
const pages = [...review.matchAll(/<option value="([a-z-]+)" data-url="([^"]*)"/g)]
    .filter(([,name]) => !['visit','general','partnership','sample','tech-sales','cta-sales','filters','formula-filters'].includes(name));
const epsilon = (val,ref,label) => assert(Math.abs(val-ref)<1.1,label+' expected '+ref+', got '+val);
const widths = process.argv.length > 2 ? process.argv.slice(2).map(Number) : [1440,375,820,320];
const web = process.env.SSUP_WEBKIT;
async function checkSelects(scope, where) {
    const issues = await scope.locator('select:not([multiple], [size]:not([size="1"])):visible').evaluateAll(selects => {
        const measure = document.createElement('canvas').getContext('2d');
        return selects.flatMap(select => {
            const css = getComputedStyle(select);
            const name = select.name || select.className;
            if (css.appearance !== 'none' || css.backgroundImage === 'none' ||
                !css.backgroundPositionX.includes('12px') || parseFloat(css.paddingRight) < 40) {
                return [name + ' missing inset chevron'];
            }
            measure.font = [css.fontWeight, css.fontSize, css.fontFamily].join(' ');
            const available = select.clientWidth - parseFloat(css.paddingLeft) - parseFloat(css.paddingRight);
            const text = select.selectedOptions[0]?.text || '';
            return measure.measureText(text).width > available + 1 ? [name + ' clipped: ' + text] : [];
        });
    });
    assert.deepEqual(issues, [], where);
}
(async () => {
    const browser = await (web ? webkit : chromium).launch({executablePath:web || process.env.SSUP_CHROMIUM});
    const errors = [];
    try {
        for (const width of widths) {
            const mobile = width < 600;
            const page = await browser.newPage({
                viewport:{width,height:width===320 ? 520 : 850}, isMobile:mobile, hasTouch:mobile, reducedMotion:'reduce',
                ...(mobile ? {userAgent:'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Mobile/15E148 Safari/604.1'} : {})
            });
            page.setDefaultTimeout(12000);
            await page.route('**/*',r=>new URL(r.request().url()).hostname==='ssup.local'?r.continue():r.abort());
            page.on('pageerror',error => errors.push(error.message));
            for (const [,name,path] of pages) {
                const res = await page.goto('http://ssup.local/'+path);
                const where = name+' '+width;
                assert.equal(res.status(),200,where);
                await page.evaluate(async () => {
                    await document.fonts.ready;
                    await Promise.all([...document.images].map(img=>{img.loading='eager';return img.decode().catch(()=>{});}));
                });
                const issues = await page.evaluate(() => [
                    ...[...document.images].filter(i=>i.offsetWidth && !i.naturalWidth).map(i=>i.src),
                    ...[...document.querySelectorAll('main h1,main h2,main h3,main button,main .ss-button')].filter(x=>x.clientWidth && x.scrollWidth>x.clientWidth+2).map(x=>x.innerText)
                ]);
                assert.deepEqual(issues,[],where);
                await checkSelects(page, where);
                assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth),width,where);
                assert.equal(await page.locator('footer .ss-news-form form.frm-fluent-form [type=email]').count(),1,where);
                assert.equal(await page.locator('footer .ss-news-form').getByRole('textbox',{name:/email/i}).count(),1,where+' newsletter email label');
                const panel = page.locator('.sales-panel');
                const detail=['ingredient','platform','phytosync'].includes(name);
                assert.equal(await panel.count(),detail?1:0,where);
                assert.equal(await page.locator('.ss-contact .ss-white').getAttribute('href'),'http://ssup.local/contact-us/?enquiry=general#enquiry',where);
                assert.equal(await page.locator('.ss-contact .ss-white.js-sales').count(),0,where);
                const triggers = page.locator('a.js-sales');
                assert.equal(await triggers.count(),detail?2:0,where);
                for (const trigger of await triggers.all()) {
                    const url = page.url();
                    await trigger.click();
                    await panel.locator('form.frm-fluent-form').waitFor();
                    const source=await panel.locator('[name=source_page]').inputValue();
                    const subject='Request Sample - '+source;
                    assert(source && Number(await panel.locator('[name=source_id]').inputValue())>0,where);
                    assert.equal(await panel.locator('#sales-title').innerText(),subject,where);
                    assert.equal(await panel.locator('[name=request_subject]').inputValue(),subject,where);
                    await checkSelects(panel, where + ' sales');
                    assert.equal(page.url(),url);
                    assert.equal(await panel.locator('.ff-el-form-control').count(),4,where);
                    const box = await panel.boundingBox();
                    epsilon(box.width,Math.min(440,width),where+' panel width');
                    const title=await panel.locator('#sales-title').boundingBox();
                    epsilon(box.height,Math.min(width===320?488:818,536+title.height),where+' panel height');
                    assert(await panel.locator('.sales-body').evaluate(el=>el.scrollWidth<=el.clientWidth),where+' modal overflow');
                    assert(box.x>=0 && box.y>=0 && box.y+box.height<=850,where);
                    for (const field of await panel.locator('.ff-el-form-control').all()) {
                        const bounds=await field.boundingBox();
                        epsilon(bounds.height,46,where+' field height');
                        assert(bounds.x>=0 && bounds.x+bounds.width<=width,where);
                    }
                    if (mobile) await panel.locator('header button').tap();
                    else await page.keyboard.press('Escape');
                    await panel.waitFor({state:'hidden'});
                    if (!mobile && !web) assert(await trigger.evaluate(el=>document.activeElement===el),where+' focus return');
                }
                if (name==='contact') {
                    const map = page.locator('.contact-info iframe.contact-map');
                    const src = new URL(await map.getAttribute('src'));
                    assert.equal(src.origin+src.pathname,'https://www.google.com/maps/embed');
                    assert(src.searchParams.get('pb').includes('0xec32657614d7638d'), 'Entrance pin');
                    assert.equal(await page.locator('.contact-row').first().getAttribute('href'),'https://www.google.com/maps?cid=17019777499616732045');
                    const bounds = await map.boundingBox();
                    if (width===1440 || width===375) epsilon(bounds.width,330,'Map width');
                    epsilon(bounds.height,bounds.width*435/330,'Map aspect ratio');
                    assert(bounds.x>=0 && bounds.x+bounds.width<=width,where+' map overflow');
                    for (const type of ['sample','visit','partnership','general']) {
                        await page.locator('[data-open-form="'+type+'"]').click();
                        const form=page.locator('.request-form:visible form.frm-fluent-form');
                        assert.equal(await form.count(),1);
                        await checkSelects(form, where + ' ' + type);
                        assert.equal(await form.locator('[name=consent]').count(),1);
                        if(type==='sample' && [375,1440].includes(width)){
                            const first=await form.locator('.field-role').boundingBox();
                            const second=await form.locator('.field-volume').boundingBox();
                            epsilon(first.width,mobile?295:390,'contact input width');
                            epsilon(second.y-first.y,mobile?92:0,'contact columns');
                            const select=form.locator('[name=ingredient]');
                            for(const index of [1,2]) {
                                await select.selectOption({index});
                                const expected='Request Sample - '+await select.locator('option:checked').innerText();
                                assert.equal(await page.locator('.sample-subject').innerText(),expected);
                                assert.equal(await form.locator('[name=request_subject]').inputValue(),expected);
                            }
                        }
                        assert.equal(await form.evaluate(el=>el.scrollWidth>el.clientWidth+1),false,where+' '+type);
                    }
                }
            }
            console.log(width,pages.length,'routes, selects, sales modal, tabs, newsletter, images and overflow passed');
            await page.close();
        }
        assert.deepEqual(errors,[]);
    } finally { await browser.close(); }
})();
