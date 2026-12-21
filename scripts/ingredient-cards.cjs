/** Run against the sample content on ssup.local. Pass a folder to save review screenshots. */
const { chromium, webkit } = require('playwright-core');
const assert = require('node:assert/strict');
const path = require('node:path');
const output = process.argv[2];
const home = 'http://ssup.local/';
const finder = home+'ingredient-finder/';
const errors = [];
const engine = process.env.SSUP_WEBKIT ? webkit : chromium;

async function open(browser, mobile=false, javaScriptEnabled=true) {
  const p = await browser.newPage({
    viewport:{width:mobile?375:1440,height:900}, isMobile:mobile, hasTouch:mobile,
    reducedMotion:mobile?'reduce':'no-preference', javaScriptEnabled
  });
  p.on('pageerror', e=>errors.push(e.message));
  p.setDefaultTimeout(4500);
  await p.route('**/*',r=>new URL(r.request().url()).hostname==='ssup.local'?r.continue():r.abort());
  return p;
}
const center = el=>el.evaluate(node=>node.scrollIntoView({behavior:'instant',block:'center'}));
async function preview(p,card,name) {
  if (!output) return;
  const r=await card.boundingBox();
  const width=p.viewportSize().width;
  const height=Math.ceil(r.height)+42;
  await p.screenshot({path:path.join(output,name+'.png'),clip:{x:0,y:Math.floor(r.y)-20,width,height}});
}
async function tooltip(p,card,below=false) {
  const panel=card.locator('.badge-popover');
  await panel.waitFor({state:'visible'});
  await p.waitForFunction(()=>document.querySelector('.badge-popover:popover-open'));
  await card.evaluate(el=>Promise.allSettled(el.getAnimations({subtree:true}).map(a=>a.finished)));
  const actual=await panel.evaluate(el=>{
    const trigger=el.previousElementSibling.getBoundingClientRect();
    const bounds=el.closest('.card-badges').getBoundingClientRect();
    const badge=getComputedStyle(el.closest('.card-badges').querySelector('.badge'));
    const item=getComputedStyle(el.querySelector('li'));
    const r=el.getBoundingClientRect();
    return {
      white:getComputedStyle(el).backgroundColor==='rgb(255, 255, 255)',
      matching:item.backgroundColor===badge.backgroundColor && item.color===badge.color,
      aligned:Math.abs(r.left+parseFloat(el.style.getPropertyValue('--tip-x'))-trigger.left-trigger.width/2)<1,
      contained:r.left>=bounds.left-1 && r.right<=bounds.right+1 && r.bottom<=innerHeight && r.top>=document.querySelector('.ss-header').getBoundingClientRect().bottom,
      below:r.top>trigger.bottom,
      wraps:el.querySelector('ul').scrollWidth<=el.querySelector('ul').clientWidth,
      complete:el.querySelectorAll('li').length===Number(el.previousElementSibling.innerText)
    };
  });
  assert.deepEqual(actual,{white:true,matching:true,aligned:true,contained:true,below,wraps:true,complete:true});
  assert.equal(await p.locator('.badge-popover:visible').count(),1);
}
async function desktop(browser) {
  const p=await open(browser);
  for (const url of [home,finder]) {
    await p.goto(url);
    await p.evaluate(async()=>{await document.fonts.ready;for(const img of document.images)img.loading='eager'});
    const card=p.locator('.ingredient-card').first();
    const summary=card.locator('.badge-overflow summary');
    await center(card);
    await p.waitForLoadState('networkidle');
    await p.waitForFunction(()=>![...document.querySelectorAll('.ingredient-card')].some(el=>el.getAnimations().length));
    await summary.hover();
    await tooltip(p,card);
    const hover=await card.evaluate(el=>[getComputedStyle(el).translate, getComputedStyle(el.querySelector('img')).scale]);
    assert.deepEqual(hover,['0px -4px','1.045']);
    if(url===home) await preview(p,card,'ssup-ingredient-hover');
    const pop = await card.locator('.badge-list').boundingBox();
    await p.mouse.move(pop.x+pop.width/2,pop.y+pop.height/2,{steps:10});
    assert(await card.locator('details[open]').count());
    await p.mouse.move(4,300);
    await card.locator('.badge-popover').waitFor({state:'hidden'});
    // Locator.hover can scroll a moving card to the sticky header during its return transition.
    const trigger=await summary.boundingBox();
    await p.mouse.move(trigger.x+trigger.width/2,trigger.y+trigger.height/2);
    await tooltip(p,card);
    await summary.click();
    await p.mouse.move(4,300);
    await p.waitForTimeout(190);
    assert.equal(await card.locator('details[open]').count(),1);
    await p.mouse.click(5,305);
    await card.locator('.badge-popover').waitFor({state:'hidden'});
    await summary.focus();
    await p.keyboard.press('Enter');
    await tooltip(p,card);
    await p.keyboard.press('Escape');
    await card.locator('.badge-popover').waitFor({state:'hidden'});
    for(const sel of ['.ss-search input','.ss-disclosure','.ss-contact-link','.badge-overflow summary','.card-footer .button',url===home?'.ss-faq summary':'.filter-option input:not(:disabled)']) {
      const el=p.locator(sel).first();
      await el.focus();
      assert.equal(await el.evaluate(n=>getComputedStyle(n).outlineStyle),'none',sel);
    }
    console.log(url,'hover, pin, dismiss, keyboard and outline checks passed');
  }
  await p.emulateMedia({reducedMotion:'reduce'});
  await p.locator('#finder-form [value=brightening]').check();
  await p.waitForFunction(()=>location.search.includes('brightening') && document.querySelector('.finder-layout').ariaBusy==='false');
  const fresh=p.locator('.ingredient-card').first();
  await center(fresh);
  await fresh.locator('summary').hover();
  await tooltip(p,fresh);
  assert.equal(await fresh.evaluate(el=>getComputedStyle(el).translate),'none');
  await p.close();
  console.log('Finder after AJAX update and reduced motion passed');
}
async function mobile(browser) {
  const p=await open(browser,true);
  for(const [url,width] of [[home,375],[finder,320]]) {
    await p.setViewportSize({width,height:850});
    await p.goto(url);
    const card=p.locator('.ingredient-card').first(), button=card.locator('.badge-overflow summary');
    await center(card);
    await p.waitForLoadState('networkidle');
    await button.tap();
    await tooltip(p,card);
    if(url===home) await preview(p,card,'ssup-ingredient-tip-mobile');
    await button.tap();
    await card.locator('.badge-popover').waitFor({state:'hidden'});
    await button.evaluate(el=>scrollBy({top:el.getBoundingClientRect().top-92,behavior:'instant'}));
    const rect=await button.boundingBox();
    await p.touchscreen.tap(rect.x+15,rect.y+15);
    await tooltip(p,card,true);
    await p.touchscreen.tap(5,400);
    await card.locator('.badge-popover').waitFor({state:'hidden'});
  }
  await p.close();
  const basic=await open(browser,true,false);
  await basic.goto(finder);
  await basic.locator('.badge-overflow summary').first().tap();
  assert(await basic.locator('.badge-list').first().isVisible());
  await basic.close();
  console.log('Touch, narrow screens, popover flip near sticky header and no-JS fallback passed');
}
(async()=>{
  const b=await engine.launch({headless:true,executablePath:process.env.SSUP_WEBKIT||process.env.SSUP_CHROMIUM});
  try {await desktop(b);await mobile(b);assert.deepEqual(errors,[]);}
  finally {await b.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
