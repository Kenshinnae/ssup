/** Isolated local regression checks. SSUP_CHROMIUM must support H.264. */
const { chromium } = require('playwright-core');
const assert = require('node:assert/strict');
(async () => {
    const browser = await chromium.launch({ executablePath:process.env.SSUP_CHROMIUM, headless:true });
    try {
        const page = await browser.newPage({viewport:{width:1440,height:900},reducedMotion:'no-preference'});
        const errors = [];
        page.on('pageerror',e=>errors.push(e.message));
        await page.route('**/*',route=>new URL(route.request().url()).hostname==='ssup.local'?route.continue():route.abort());
        await page.goto('http://ssup.local/');
        page.setDefaultTimeout(6000);
        const video = page.locator('[data-background]');
        await page.waitForFunction(()=>document.querySelector('[data-background]').currentTime>.3);
        console.log('Hero',await video.evaluate(el=>[el.videoWidth,el.videoHeight,el.duration,el.muted,el.loop]));
        assert(await video.evaluate(el=>el.videoWidth===1920 && el.muted && el.loop && !el.paused));
        await page.locator('.ss-hero .ss-motion').click();
        assert(await video.evaluate(el=>el.paused));
        await page.locator('.ss-hero .ss-motion').click();
        await page.locator('.ss-science').scrollIntoViewIfNeeded();
        await page.waitForFunction(()=>document.querySelector('[data-background]').paused);
        for (const name of ['science','banner','updates']) {
            const slider=page.locator('[data-slider='+name+']');
            await slider.scrollIntoViewIfNeeded();
            if (name === 'science') {
                await slider.locator('[data-next]').click();
            } else {
                assert.equal(await slider.locator('[data-next],[data-prev]').count(),0);
                const dots=slider.locator('.swiper-pagination-bullet:visible');
                assert.equal(await dots.count(),3);
                await dots.nth(1).click();
            }
            await page.waitForFunction(name=>{
                const el=document.querySelector('[data-slider='+name+']');
                return el.swiper.activeIndex===1 && !el.swiper.animating;
            }, name);
            console.log(name,'next slide passed');
        }
        const banner=page.locator('[data-slider=banner]');
        await banner.scrollIntoViewIfNeeded();
        await page.waitForFunction(()=>document.querySelector('[data-slider=banner]').swiper.activeIndex===2);
        await banner.locator('.ss-rotation').click();
        assert.equal(await banner.locator('.ss-rotation').getAttribute('aria-label'),'Play slideshow');
        console.log('Automatic banner cycle and pause passed');
        const award=page.locator('.ss-honours li').first();
        await award.hover();
        const decoration=await award.evaluate(el=>{
            const plus=getComputedStyle(el,'::before');
            const rule=getComputedStyle(el,'::after');
            return [plus.backgroundColor,plus.transform,rule.backgroundColor,rule.width];
        });
        assert.deepEqual(decoration,['rgb(39, 153, 137)','none','rgb(196, 196, 196)','574px']);
        await page.locator('.ss-player button').click();
        await page.waitForFunction(()=>document.querySelector('.ss-player video')?.currentTime>.1);
        await page.locator('.ss-player video').evaluate(v=>v.pause());
        await page.locator('.ss-faq summary').first().click();
        await page.locator('.ss-faq summary').nth(1).click();
        assert.equal(await page.locator('.ss-faq details[open]').count(),1);
        await page.emulateMedia({reducedMotion:'reduce'});
        await page.setViewportSize({width:375,height:800});
        await page.goto('http://ssup.local/');
        assert(await video.evaluate(el=>el.paused && !el.src));
        await page.locator('.ss-toggle').click();
        assert(await page.locator('.ss-nav').isVisible());
        await page.keyboard.press('Escape');
        assert(!await page.locator('.ss-nav').isVisible());
        await page.locator('[data-slider=ingredients]').press('ArrowRight');
        assert.equal(await page.locator('.ss-ingredients .swiper-slide-active h3').innerText(),'Oriental Orchid PDRN™');
        const news=page.locator('[data-slider=updates]');
        assert.equal(await news.locator('time:visible').count(),0);
        for(let i=0;i<5;i++) {
            assert.equal(await news.locator('.swiper-pagination-bullet:visible').count(),3);
            assert.equal(await news.locator('.swiper-pagination-bullet-active:visible').count(),1);
            assert.equal(await news.evaluate(el=>el.swiper.realIndex),i);
            await news.press('ArrowRight');
        }
        assert.equal(await news.evaluate(el=>el.swiper.realIndex),0);
        await news.evaluate(el=>el.scrollIntoView({block:'center'}));
        const box=await news.boundingBox();
        await page.mouse.move(box.x+box.width*.85,box.y+85);
        await page.mouse.down();
        await page.mouse.move(box.x+box.width*.15,box.y+85,{steps:14});
        await page.mouse.up();
        assert.equal(await news.evaluate(el=>el.swiper.realIndex),1);
        assert.deepEqual(errors,[]);
        console.log('Research, FAQ, mobile menu, reduced motion and ingredient slider passed');
    } finally { await browser.close(); }
})().catch(e=>{console.error(e);process.exitCode=1;});
