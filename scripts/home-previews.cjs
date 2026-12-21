/** Build ACF reference thumbnails from the local, rendered theme. Requires playwright-core and sharp. */
const { chromium } = require('playwright-core');
const sharp = require('sharp');
const path = require('node:path');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const previews = path.resolve(__dirname,'../app/public/wp-content/themes/ssup-innovation/assets/examples');
const docs = path.resolve(__dirname,'../docs');
const sizes = [1440,1280,1024,768,390,375,320];
(async () => {
    const renderer = await chromium.launch({ executablePath:process.env.SSUP_CHROMIUM, headless:true });
    try {
        const page = await renderer.newPage({reducedMotion:'reduce'});
        const errors = [];
        page.on('pageerror', e=>errors.push(e.message));
        page.on('response', r=>{if(r.status()>=400)errors.push(r.status()+' '+r.url())});
        await page.route('**/*', route=>new URL(route.request().url()).hostname==='ssup.local' ? route.continue() : route.abort());
        for(const width of sizes) {
            await page.setViewportSize({width,height:900});
            await page.goto('http://ssup.local/',{waitUntil:'load'});
            await page.evaluate(async()=>{
                await document.fonts.ready;
                document.querySelectorAll('img').forEach(img=>{img.loading='eager';img.decoding='sync';});
                await new Promise(ok=>requestAnimationFrame(()=>requestAnimationFrame(ok)));
                await Promise.all([...document.images].map(img=>{img.loading='eager';return img.decode();}));
            });
            await page.waitForLoadState('networkidle');
            const data = await page.evaluate(()=>({
                width:document.body.scrollWidth, height:document.body.scrollHeight,
                sections:[...document.querySelectorAll('[data-section]')].map(section=>[section.dataset.section,section.offsetHeight]),
                sliders: document.querySelectorAll('.swiper-initialized').length,
                // Carousels bleed beyond the grid on purpose. Check their viewport and text separately.
                bad:[...document.querySelectorAll('.ss-carousel, .ss-title, .card-title-row, .ss-main-menu, .ss-stat-grid, .ss-newsletter, .ss-science-info, .ss-footer-content')].filter(el=>{
                    if (!el.classList.contains('ss-carousel')) return el.scrollWidth>el.clientWidth+2;
                    const rect=el.getBoundingClientRect();
                    return rect.left < -1 || rect.right > innerWidth+1;
                }).map(el=>(el.parentNode.className+' '+el.className+' '+(el.scrollWidth-el.clientWidth)))
            }));
            console.log(width,data.width,data.height,data.sliders,data.bad);
            assert.equal(width,data.width);
            assert.equal(data.sliders,4);
            assert.deepEqual(data.bad,[]);
            if(width===1440 || width===375) {
                const file=path.join(docs,'ssup-home-'+width+'.jpg');
                await page.screenshot({path:file,fullPage:true,quality:86,animations:'disabled'});
                console.log(data.sections.map(([key,h])=>key+' '+h).join(' '));
                if(width===1440) {
                    fs.mkdirSync(previews,{recursive:true});
                    const done=new Set();
                    for(const [name] of data.sections) {
                        if (done.has(name)) continue;
                        done.add(name);
                        const node=page.locator('[data-section="'+name+'"]').first();
                        const clip=await node.boundingBox();
                        const input=await page.screenshot({clip,fullPage:true,animations:'disabled'});
                        await sharp(input).resize({width:960}).webp({quality:83}).toFile(path.join(previews,name+'.webp'));
                    }
                }
            }
        }
        assert.deepEqual(errors,[]);
    } finally {
        await renderer.close();
    }
})().catch(e=>{ console.error(e);process.exitCode=1; });
