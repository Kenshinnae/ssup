/** Read-only News & Insight checks with the local seven-post fixture. */
const { chromium, webkit } = require('playwright-core');
const assert = require('node:assert/strict');

const site = 'http://ssup.local/news-insight/';
const phone = { viewport:{width:375,height:812}, isMobile:true, hasTouch:true,
    userAgent:'Mozilla/5.0 (iPhone; CPU iPhone OS 17_4 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.4 Mobile/15E148 Safari/604.1' };
const fragment = url => url.searchParams.get('ssup_fragment') === 'news';

async function check(browser, mobile) {
    const page = await browser.newPage({ ...(mobile ? phone : {viewport:{width:1440,height:900}}), reducedMotion:'reduce' });
    const errors = [], documents = [], requests = [];
    page.setDefaultTimeout(6500);
    page.on('pageerror', e => errors.push(e.message));
    page.on('request', r => {
        if (r.isNavigationRequest() && r.frame() === page.mainFrame()) documents.push(r.url());
        if (fragment(new URL(r.url()))) requests.push(r.url());
    });
    await page.goto(site + '#latest');
    // Some WebKit builds issue multiple requests for the initial navigation.
    documents.length = 0;
    const click = locator => mobile ? locator.tap() : locator.click();
    const list = page.locator('#news-results');
    const sort = page.locator('.news-sort select');
    const tab = title => page.locator('.news-tools').getByText(title,{exact:true});
    const storyCount = mobile ? 6 : 7;
    async function ready(query, count, active, order='newest') {
        await page.waitForURL(site + query + '#latest');
        await page.locator('.news-body[aria-busy=false]').waitFor();
        await page.locator('.news-tools a[aria-current=page]').filter({hasText:active}).waitFor();
        assert.equal(await sort.inputValue(), order);
        assert.equal(await list.locator('.news-story').count(), count);
        assert.equal(await page.locator('.news-skeleton').count(),0);
        assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth),page.viewportSize().width);
        assert.deepEqual(documents,[],'unexpected document navigation ' + documents.join(', '));
        assert(!page.url().includes('ssup_fragment'));
    }
    await ready('',storyCount,'All');
    // Feedback frames 92:37969 and 157:11804. Use document coordinates even at #latest.
    await page.evaluate(()=>document.fonts.ready);
    const box = locator => locator.first().evaluate(el=>{
        const r=el.getBoundingClientRect();
        return [r.left,r.top+scrollY,r.width,r.height];
    });
    const checkBox = (actual,expected,label) => expected.forEach((v,i)=>{
        assert(Math.abs(actual[i]-v)<2,label+' bounds '+actual+' expected '+expected);
    });
    checkBox(await box(page.locator('.news-tools .tab-strip')),mobile?[16,570,343,60]:[70,804,803,60],'Tabs');
    checkBox(await box(sort),mobile?[95,662,137,48]:[1233,810,137,48],'Sort');
    const firstCard=await box(list.locator('.news-story'));
    checkBox(firstCard,mobile?[16,742,343,384]:[70,912,412,430],'Article');
    if (mobile) {
        checkBox(await box(list.locator('.pagination')),[16,3220,343,48],'Pagination');
        assert.equal(await list.locator('.pagination a').first().evaluate(a=>getComputedStyle(a).borderRadius),'8px');
    }
    const first = await list.locator('h3').first().textContent();
    const oldEvents = await page.locator('#events').elementHandle();
    const eventsTop = () => page.locator('#events').evaluate(el=>el.offsetTop);
    const top = await eventsTop();

    // Hold a real response until the skeleton is visible, then change sort before it arrives.
    let release;
    const stalled = new Promise(resolve=>{release=resolve;});
    await page.route(fragment, async route => {
        await stalled;
        await route.continue();
    }, {times:1});
    await click(tab('Trend articles'));
    await page.locator('.news-skeleton').waitFor();
    checkBox(await box(page.locator('.news-skeleton > div')),firstCard,'Skeleton');
    assert.equal(await page.locator('.news-skeleton .ss-story-image').count(),storyCount);
    assert.equal(await eventsTop(),top,'no jump while loading');
    assert.equal(await list.isVisible(),false);
    if (process.env.SSUP_BLOG_SHOTS) {
        await page.screenshot({path:process.env.SSUP_BLOG_SHOTS+'/skeleton-'+page.viewportSize().width+'.png'});
    }
    await sort.selectOption('oldest');
    await ready('?topic=trend-article&order_by=oldest',1,'Trend articles','oldest');
    release();
    assert.equal(requests.length,2);
    await click(tab('All'));
    await ready('?order_by=oldest',storyCount,'All','oldest');
    assert.notEqual(await list.locator('h3').first().textContent(),first);
    await page.goBack();
    await ready('?topic=trend-article&order_by=oldest',1,'Trend articles','oldest');
    await page.goForward();
    await ready('?order_by=oldest',storyCount,'All','oldest');
    if (mobile) {
        await click(list.locator('.pagination a').last());
        await ready('?order_by=oldest&pg=2',1,'All','oldest');
        assert.equal(await list.locator('.pagination a[aria-current]').textContent(),'2');
        assert.equal(await page.evaluate(()=>document.activeElement.tagName),'H2');
        assert((await page.locator('#latest').boundingBox()).y>=63);
    }
    await sort.selectOption('newest');
    await ready('',storyCount,'All');
    assert.equal(await list.locator('h3').first().textContent(),first);
    // A failed request must leave the previous articles available and allow a retry.
    await page.route(fragment,route=>route.fulfill({status:503,body:'Unavailable'}),{times:1});
    await click(tab('Trend articles'));
    await page.locator('#news-status.news-error').waitFor();
    await ready('',storyCount,'All');
    await click(tab('Trend articles'));
    await ready('?topic=trend-article',1,'Trend articles');
    const active = await page.locator('.news-tools a[aria-current]').boundingBox();
    assert(active.x>=0 && active.x+active.width<=page.viewportSize().width);
    if (mobile) {
        // Exercise the large-screen pagination controls using the same six-per-page device.
        await page.setViewportSize({width:1440,height:900});
        await click(tab('All'));
        await ready('',6,'All');
        await click(list.locator('.pagination a').last());
        await ready('?pg=2',1,'All');
        await page.goBack();
        await ready('',6,'All');
        await page.setViewportSize(phone.viewport);
        await click(page.locator('#events .ss-actions a'));
        await page.waitForURL(site+'?topic=events-trade-shows#latest');
        await page.locator('.news-body[aria-busy=false]').waitFor();
        assert.equal(await page.locator('.news-tools a[aria-current]').getAttribute('href'),page.url());
        assert.deepEqual(documents,[]);
    }
    assert(await oldEvents.evaluate(el=>el===document.querySelector('#events')));
    assert.deepEqual(errors,[]);
    console.log(page.viewportSize().width,'category, sort, history, rapid changes, skeleton, retry and stable document passed');
    await page.close();
}

(async()=>{
    const safari=process.env.SSUP_WEBKIT;
    const browser=await (safari?webkit:chromium).launch({executablePath:safari || process.env.SSUP_CHROMIUM});
    try {
        for (const mobile of [false,true]) await check(browser,mobile);
        const basic=await browser.newPage({...phone,javaScriptEnabled:false,reducedMotion:'reduce'});
        basic.setDefaultTimeout(6500);
        await basic.goto(site);
        await basic.locator('#latest .pagination a').last().click();
        await basic.waitForURL(site+'?pg=2#latest');
        await basic.locator('.news-tools a[href*="topic=trend-article"]').click();
        await basic.locator('.news-sort select').selectOption('oldest');
        await basic.locator('.news-sort button').click();
        await basic.waitForURL(site+'?topic=trend-article&order_by=oldest#latest');
        assert.equal(await basic.locator('.news-story').count(),1);
        console.log('No-JS pagination, category and GET sort passed');
    } finally {await browser.close();}
})();
