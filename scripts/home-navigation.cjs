/** Local checks for the Feedback menu, button states and small-screen layout. */
const { chromium, webkit } = require('playwright-core');
const assert = require('node:assert/strict');
const path = require('node:path');
const home = 'http://ssup.local/';
const preview = process.argv[2];
const safari = process.env.SSUP_WEBKIT;
const errors = [];
async function load(browser,width,mobile) {
  const page = await browser.newPage({
    viewport:{width,height:850}, reducedMotion:mobile?'no-preference':'reduce',
    hasTouch:mobile, isMobile:mobile
  });
  page.setDefaultTimeout(6000);
  page.on('pageerror',e=>errors.push(e.message));
  page.on('response',r=>{if(r.status()>=400) errors.push(r.status()+' '+r.url())});
  await page.route('**/*',r=>new URL(r.request().url()).hostname==='ssup.local'?r.continue():r.abort());
  await page.goto(home);
  await page.evaluate(()=>document.fonts.ready);
  return page;
}
async function capture(page,name,height) {
  if(!preview) return;
  const width=page.viewportSize().width;
  await page.screenshot({path:path.join(preview,name+'.png'),clip:{x:0,y:0,width,height},animations:'disabled'});
}
async function search(browser,mobile) {
  const page=await load(browser,mobile?320:1440,mobile);
  const form=page.locator('form.ss-search'), input=form.locator('input');
  const settle=()=>form.evaluate(el=>Promise.allSettled(el.getAnimations({subtree:true}).map(a=>a.finished)));
  assert.equal(await input.getAttribute('autocomplete'),'off');
  const open=async()=>{
    const icon=await form.boundingBox();
    if (mobile) await page.touchscreen.tap(icon.x+12,icon.y+12);
    else await page.mouse.click(icon.x+12,icon.y+12);
    assert(await input.evaluate(el=>el===document.activeElement));
    await settle();
    const box=await input.boundingBox();
    const right=await page.locator(mobile?'.ss-toggle':'.ss-tools .ss-languages').boundingBox();
    assert(box.x>=15 && box.x+box.width<right.x && box.height>=44 && box.width>240);
  };
  await open();
  await input.fill('Orchid');
  await input.press('Escape');
  await settle();
  assert.equal(await input.inputValue(),'');
  assert(!await form.evaluate(el=>el.matches(':focus-within')));
  // Focus a sticky search after scrolling, then simulate the keyboard reducing the viewport.
  const viewport=page.viewportSize();
  const padding=await page.evaluate(()=>getComputedStyle(document.documentElement).scrollPaddingTop);
  await page.evaluate(()=>scrollTo({top:1600,behavior:'instant'}));
  const checkPosition=async()=>{
    const position=await page.evaluate(async()=>{
      await new Promise(done=>requestAnimationFrame(()=>requestAnimationFrame(done)));
      return scrollY;
    });
    assert.equal(position,1600,'Header search moved the page');
  };
  await open();
  await checkPosition();
  await page.setViewportSize({...viewport,height:mobile?430:720});
  await page.keyboard.type('Orchid');
  await checkPosition();
  if (mobile) {
    const point=await page.evaluate(()=>{
      for (let y=90;y<innerHeight;y+=20) {
        if (!document.elementFromPoint(8,y).closest('a,button,input,select,summary,label')) return y;
      }
    });
    assert(point,'Expected a non-interactive tap target outside the header');
    await page.touchscreen.tap(8,point);
    assert(!await form.evaluate(el=>el.matches(':focus-within')));
    assert.equal(await input.inputValue(),'Orchid');
  } else await page.keyboard.press('Escape');
  await page.setViewportSize(viewport);
  await settle();
  await checkPosition();
  assert.equal(await page.evaluate(()=>getComputedStyle(document.documentElement).scrollPaddingTop),padding);
  await page.evaluate(()=>scrollTo({top:0,behavior:'instant'}));
  await open();
  await input.fill('Orchid');
  await settle();
  await capture(page,mobile?'ssup-search-mobile':'ssup-search-desktop',mobile?64:148);
  if(mobile) await form.locator('button').tap();
  else await input.press('Enter');
  await page.waitForURL(url=>url.searchParams.get('s')==='Orchid');
  await page.close();
  console.log(mobile?'Mobile search tap passed':'Desktop search Enter passed');
}
async function desktop(browser) {
  const page = await load(browser,1440,false);
  const toggles=page.locator('.ss-disclosure');
  assert.equal(await toggles.count(),3);
  for (const [i,name] of ['ingredients','technology','news'].entries()) {
    const button = toggles.nth(i);
    const panel = page.locator('#'+await button.getAttribute('aria-controls'));
    const matchesLabel=()=>button.evaluate(el=>getComputedStyle(el,'::before').backgroundColor===getComputedStyle(el.previousElementSibling).color);
    assert(await matchesLabel(),'Closed + colour should match link');
    await button.hover();
    await panel.waitFor({state:'visible'});
    assert.equal(await button.getAttribute('aria-expanded'),'true');
    assert.equal(await page.locator('.ss-mega:visible').count(),1);
    const photo=panel.locator('img').first();
    await photo.hover();
    await photo.evaluate(el=>el.decode());
    assert(await matchesLabel(),'Open menu icon colour should match link');
    assert(await photo.evaluate(el=>getComputedStyle(el.closest('a')).textDecorationLine==='none' && el.getBoundingClientRect().width>el.offsetWidth),'Hover should only zoom the image');
    assert.equal(await photo.evaluate(el=>el.offsetWidth),420);
    await page.mouse.move(600,152);
    await capture(page,'ssup-menu-'+name,414);
    await page.mouse.move(880,615);
    await panel.waitFor({state:'hidden'});
    await button.focus();
    await page.keyboard.press('ArrowDown');
    assert(await panel.locator('a').first().evaluate(el=>el===document.activeElement));
    await page.keyboard.press('Escape');
    assert(await button.evaluate(el=>el===document.activeElement));
    assert.equal(await button.getAttribute('aria-expanded'),'false');
    await page.mouse.click(12,16);
  }
  for (const selector of ['.ss-hero .ss-button','.ss-science .ss-actions a','.ss-updates .ss-actions a','.ss-contact .ss-white','.ss-ingredients .card-footer .button']) {
    const button=page.locator(selector).first();
    await page.mouse.move(0,0);
    const fill=()=>button.evaluate(el=>getComputedStyle(el).backgroundColor);
    const initial=await fill();
    await button.hover();
    assert.notEqual(await fill(),initial,selector+' hover should change fill');
  }
  await toggles.nth(1).press('Enter');
  await page.locator('.ss-mega-links a[href$="/technology/skin-science/"]').click();
  await page.waitForURL(home+'technology/skin-science/');
  assert.equal(await page.locator('.tech-intro h1').innerText(),'Skin Science');
  await page.goto(home+'ingredient-finder/');
  await page.locator('.ss-disclosure').nth(1).hover();
  await page.locator('.ss-mega-links a[href$="/technology/skin-science/"]').click();
  await page.waitForURL(home+'technology/skin-science/');
  assert.equal(await page.locator('.tech-intro h1').innerText(),'Skin Science');
  await page.close();
  console.log('Desktop hover, keyboard, Escape, Science links from Home and Finder passed');
}
async function mobile(browser) {
  const page=await load(browser,375,true);
  const menu=page.locator('.ss-toggle'), nav=page.locator('.ss-nav'), triggers=page.locator('.ss-disclosure');
  // Use the visible touch point. Locator.tap auto-centres the sticky control before input.
  const tapMenu=async()=>{
    const rect=await menu.boundingBox();
    await page.touchscreen.tap(rect.x+rect.width/2,rect.y+rect.height/2);
  };
  const expand=async i=>{
    await triggers.nth(i).tap();
    await page.waitForFunction(()=>document.querySelectorAll('.ss-disclosure[aria-expanded=true]').length===1);
    await nav.evaluate(el=>Promise.allSettled(el.getAnimations({subtree:true}).map(a=>a.finished)));
    assert.equal(await triggers.nth(i).getAttribute('aria-expanded'),'true');
    assert.equal(await nav.locator('.ss-mega:visible').count(),1);
  };
  await page.locator('.ss-ingredients').evaluate(el=>el.scrollIntoView({behavior:'instant'}));
  const scroll=await page.evaluate(()=>scrollY);
  await tapMenu();
  await nav.waitFor({state:'visible'});
  await nav.evaluate(el=>Promise.allSettled(el.getAnimations({subtree:true}).map(a=>a.finished)));
  await expand(0);
  assert.equal(await nav.locator('.ss-mega-tiles img:visible').count(),0);
  await capture(page,'ssup-menu-mobile',797);
  await expand(1);
  await expand(2);
  await tapMenu();
  await nav.waitFor({state:'hidden'});
  assert.equal(await page.evaluate(()=>scrollY),scroll);
  await page.emulateMedia({reducedMotion:'reduce'});
  await tapMenu();
  await expand(2);
  await nav.locator('[href$="#events"]').tap();
  await nav.waitFor({state:'hidden'});
  await page.waitForFunction(()=>Math.abs(document.querySelector('#events').getBoundingClientRect().top-64)<2);
  await page.setViewportSize({width:320,height:500});
  await tapMenu();
  await expand(0);
  await nav.locator('.ss-contact-link').scrollIntoViewIfNeeded();
  await page.waitForFunction(()=>document.querySelector('.ss-nav').scrollTop>0);
  await page.setViewportSize({width:1024,height:720});
  await page.waitForFunction(()=>!document.documentElement.classList.contains('ss-menu-open'));
  assert.equal(await nav.locator('.ss-mega:visible').count(),0);
  console.log('Mobile animation, open/close, scroll position, accordion, event link and resize passed');
  await page.goto(home);
  for(const width of [320,360,375,390,440]) {
    await page.setViewportSize({width,height:960});
    await page.waitForFunction(()=>document.querySelector('.ss-ingredients .swiper').swiper.width===innerWidth-32);
    const slider=page.locator('.ss-ingredients .swiper');
    await slider.evaluate(el=>el.swiper.slideTo(0,0));
    const second=await slider.locator('.swiper-slide').nth(1).boundingBox();
    assert(width-second.x>30 && width-second.x<90, 'visible next card at '+width);
    const label=await page.locator('.ss-functions strong').boundingBox();
    assert(label.x+label.width+8<(await page.locator('.ss-chips').boundingBox()).x);
    assert(await page.locator('.ss-faq summary').evaluateAll(rows=>rows.every(el=>(el.clientHeight-36)%22===0 && el.clientHeight>=58)));
    assert(await page.locator('.ss-ingredients .card-footer').evaluateAll(rows=>rows.every(el=>el.scrollWidth<=el.clientWidth)));
    if(width===375) {
      await page.locator('#ingredients').evaluate(el=>el.scrollIntoView());
      await page.waitForLoadState('networkidle');
      await page.waitForFunction(()=>[...document.querySelectorAll('.ss-ingredients .ingredient-image')].slice(0,2).every(el=>el.complete && el.naturalWidth));
      await capture(page,'ssup-ingredients-mobile',960);
      await slider.locator('.swiper-pagination-bullet').nth(1).tap();
      assert.equal(await slider.evaluate(el=>el.swiper.activeIndex),1);
      const box = await slider.boundingBox();
      await page.mouse.move(box.x+240,box.y+96);
      await page.mouse.down();
      await page.mouse.move(box.x+40,box.y+96,{steps:12});
      await page.mouse.up();
      await page.waitForFunction(()=>document.querySelector('.ss-ingredients .swiper').swiper.activeIndex===2);
      await page.locator('#faq').evaluate(el=>el.scrollIntoView());
      await capture(page,'ssup-faq-mobile',705);
      const faq=page.locator('.ss-faq summary');
      await faq.first().tap();
      await faq.nth(1).tap();
      assert.equal(await page.locator('.ss-faq details[open]').count(),1);
      await faq.nth(1).tap();
    }
  }
  await page.close();
  console.log('Mobile next card, dots, link spacing, FAQ spacing and toggles passed');
}
(async()=>{
  const browser=await (safari?webkit:chromium).launch(safari?{headless:true,executablePath:safari}:{headless:true,executablePath:process.env.SSUP_CHROMIUM});
  try {
    await search(browser,false);
    await search(browser,true);
    await desktop(browser);
    await mobile(browser);
    assert.deepEqual(errors,[]);
  } finally {await browser.close();}
})().catch(err=>{ console.error(err); process.exitCode=1; });
