/** Capture the local pages and the states listed in the offline feedback viewer. */
const {chromium} = require('playwright-core');
const {readFileSync} = require('node:fs');
const {resolve} = require('node:path');
const sharp = require('sharp');
const assert = require('node:assert/strict');
const dest = resolve(__dirname,'../docs/feedback');
const review = readFileSync(resolve(dest,'index.html'),'utf8');
// Public routes only. Draft Formulation previews stay offline until launch.
const views = [...review.matchAll(/<option value="([a-z-]+)" data-url="([^"]*)"/g)];
const errors = [];
(async () => {
    const browser = await chromium.launch({executablePath:process.env.SSUP_CHROMIUM});
    try {
        for (const width of [375,1440]) {
            const mobile = width===375;
            const page = await browser.newPage({
                viewport:{width,height:mobile?812:900},isMobile:mobile,hasTouch:mobile,reducedMotion:'reduce',
                ...(mobile ? {userAgent:'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Mobile/15E148 Safari/604.1'} : {})
            });
            page.setDefaultTimeout(7000);
            page.on('pageerror', e=>errors.push(e.message));
            for (const [,name,route] of views) {
                if (process.argv.length>2 && !process.argv.slice(2).includes(name)) continue;
                const response = await page.goto('http://ssup.local/'+route.split('#')[0]);
                assert.equal(response.status(),200,route);
                await page.evaluate(async () => {
                    await document.fonts.ready;
                    const images = [...document.images];
                    images.forEach(img => {img.loading='eager';img.decoding='sync';});
                    // Responsive image selection can change after removing sizes="auto" lazy-loading.
                    await new Promise(done=>requestAnimationFrame(()=>requestAnimationFrame(done)));
                    await Promise.all(images.filter(img => img.currentSrc || img.src).map(img => img.decode()));
                });
                assert.equal(await page.evaluate(()=>document.body.scrollWidth),width,name);
                // Keep the live map on screen until capture. Chromium can drop the
                // cross-origin frame from a mobile screenshot once scrolled off screen.
                const map = page.locator('iframe.contact-map');
                const original = page.viewportSize();
                if (name!=='cta-sales' && await map.count()) {
                    const box = await map.boundingBox();
                    await page.setViewportSize({width,height:Math.max(original.height,Math.ceil(box.y+box.height+24))});
                    const frame = map.contentFrame();
                    await frame.locator('a[href*="maps"]').first().waitFor({timeout:15000});
                    await frame.locator('body').evaluate(async () => {
                        await Promise.all([...document.images].map(i=>i.decode().catch(()=>{})));
                    });
                    await page.waitForLoadState('networkidle');
                }
                let fullPage = true;
                if (name.endsWith('filters')) {
                    if (mobile) {
                        await page.locator('#finder-toggle').click();
                        await page.locator('.filter-dialog[open]').waitFor();
                    } else {
                        await page.locator('.finder-layout').scrollIntoViewIfNeeded();
                        await page.locator('.finder-layout').evaluate(el=>el.scrollIntoView({block:'start',behavior:'instant'}));
                    }
                    fullPage=false;
                }
                if (name==='sample' || name==='tech-sales' || name==='cta-sales') {
                    await page.locator(name==='cta-sales' ? '.ss-contact .ss-outline' : '.catalog-sales').click();
                    await page.locator('.sales-panel[open]').waitFor();
                    fullPage=false;
                }
                await page.evaluate(()=>new Promise(done=>requestAnimationFrame(()=>requestAnimationFrame(done))));
                const shot = await page.screenshot({fullPage,animations:'disabled'});
                if (page.viewportSize().height!==original.height) await page.setViewportSize(original);
                await sharp(shot).webp({quality:88}).toFile(resolve(dest,name+'-'+width+'.webp'));
            }
            await page.close();
            console.log('Captured',width);
        }
        assert.deepEqual(errors,[]);
    } finally { await browser.close(); }
})();
