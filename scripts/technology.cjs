/** Local Feedback fixtures. Pass docs to refresh the screenshots and ACF section examples. */
const {chromium,webkit}=require('playwright-core');
const assert=require('node:assert/strict');
const assertAwards=require('./assert-awards.cjs');
const path=require('node:path');
const base='http://ssup.local/technology/';
const sample='double-biofermentation/';
const safari=process.env.SSUP_WEBKIT;
const docs=process.argv[2];
const layouts={
  '':{1440:[0,840,1020,1882,3242,4105],375:[64,694,1022,1701,3985,4836]},
  [sample]:{1440:[148,868,1825,2475,3358],375:[64,728,1344,2174,2969]}
};
const errors=[];
async function open(page,slug) {
  const response=await page.goto(base+slug);
  assert.equal(response.status(),200);
  assert.equal(page.url(),base+slug);
  await page.evaluate(async()=>{
    await document.fonts.ready;
    await Promise.all([...document.querySelectorAll('main img')].map(img=>{
      img.loading='eager'; img.decoding='sync'; return img.decode();
    }));
  });
  assert.equal(await page.locator('main h1').count(),1);
  assert.equal(await page.locator('main .ss-contact').count(),1);
}
async function resize(page,width,height=850) {
  await page.setViewportSize({width,height});
  await page.evaluate(()=>new Promise(r=>requestAnimationFrame(()=>requestAnimationFrame(()=>requestAnimationFrame(r)))));
  const overflow=await page.evaluate(()=>{
    const wide=[...document.querySelectorAll('main h1,main h2,main h3,.ss-science-info,.ss-benefits>div,.card-footer,.ss-related a')].filter(el=>el.scrollWidth>el.clientWidth+1);
    return [document.documentElement.scrollWidth-innerWidth,...wide.map(el=>el.innerText.slice(0,32))];
  });
  assert.deepEqual(overflow,[0],page.url()+' overflow '+width+' '+JSON.stringify(overflow));
}
async function measure(page,slug,width) {
  const sections=await page.locator('main>section').evaluateAll(els=>els.map(el=>({
    key:el.dataset.section,top:Math.round(el.getBoundingClientRect().top+scrollY),height:Math.round(el.getBoundingClientRect().height)
  })));
  const ys=sections.map(s=>s.top);
  console.log(slug||'index',width,ys.join(', '));
  const target=layouts[slug][width];
  assert.equal(ys.length,target.length);
  ys.forEach((y,i)=>assert(Math.abs(y-target[i])<=3,sections[i].key+' at '+width+' expected '+target[i]+' got '+y));
  if(!docs) return;
  const sharp=require('sharp');
  await resize(page,width,8100);
  await page.waitForLoadState('networkidle');
  const pixels=await page.screenshot();
  const height=Math.round(await page.locator('.ss-footer').evaluate(el=>el.getBoundingClientRect().bottom));
  const prefix=slug?'ssup-technology-detail-':'ssup-technology-';
  await sharp(pixels).extract({left:0,top:0,width,height}).jpeg({quality:89}).toFile(path.join(docs,prefix+width+'.jpg'));
  if(width===1440) {
    for(const s of sections) {
      if(!s.key || s.key==='tech_intro')continue;
      const top=Math.max(148,s.top);
      await sharp(pixels).extract({left:0,top,width,height:s.top+s.height-top}).resize(900).webp({quality:82})
        .toFile('app/public/wp-content/themes/ssup-innovation/assets/examples/'+s.key+'.webp');
    }
  }
}
async function listing(page) {
  const slider=page.locator('[data-slider=science]');
  assert.equal(await slider.locator('.swiper-slide').count(),2);
  assert.equal(await page.locator('.tech-grid article').count(),4);
  assert.equal(await page.locator('.catalog-prizes article').count(),4);
  assert.deepEqual(await page.locator('.ss-science-info h3 a,.tech-grid h2 a').evaluateAll(els=>els.map(e=>e.href)),
    [sample,'phytosync-technology/','skin-science/','delivery-systems/','green-technology/','white-technology/'].map(s=>base+s));
  const active=slider.locator('.swiper-slide-active');
  for(const width of [320,375,390,430,700,768,960,961,1024,1250,1280,1440,1920,375]) {
    await resize(page,width);
    const bounds=await slider.boundingBox();
    const photo=await active.locator('.ss-lab-photo').boundingBox();
    const arrow=await slider.locator('[data-next]').boundingBox();
    if(width<=960)assert(Math.abs(arrow.y+24-photo.y-photo.height)<=1,'mobile arrow at '+width);
    assert((await active.boundingBox()).height<=bounds.height+1,'clipped slide at '+width);
    assert.equal(await active.locator('.ss-related').isVisible(),width>960);
    if(width===1440)assert(Math.abs(bounds.width-1300)<1&&Math.abs(bounds.height-766)<1);
  }
  await slider.locator('[data-next]').click();
  await page.waitForFunction(()=>document.querySelector('[data-slider=science]').swiper.activeIndex===1);
  assert.equal(await active.locator('h3 a').getAttribute('href'),base+'phytosync-technology/');
  await slider.press('ArrowLeft');
  assert.equal(await active.locator('h3 a').getAttribute('href'),base+sample);
  await active.locator('.ss-text').first().click();
  await page.waitForURL(base+sample);
}
async function profile(page) {
  const slider=page.locator('[data-slider=ingredients]');
  assert.equal(await slider.locator('.ingredient-card').count(),4);
  assert.equal(await page.locator('.tech-strengths li').count(),3);
  for(const width of [320,360,390,430,609,610,700,768,960,961,1024,1190,1280,1440,1920,375]) {
    await resize(page,width);
    const box=await page.locator('.ss-player').boundingBox();
    assert(Math.abs(box.width*9/16-box.height)<1);
  }
  await slider.locator('.swiper-pagination-bullet').nth(1).click();
  assert.equal(await slider.evaluate(el=>el.swiper.activeIndex),1);
  await slider.press('ArrowLeft');
  assert.equal(await slider.evaluate(el=>el.swiper.activeIndex),0);
  await slider.locator('.badge-overflow summary').first().click();
  assert.equal(await slider.locator('.badge-overflow[open]').count(),1);
  await slider.press('ArrowRight');
  assert.equal(await slider.locator('.badge-overflow[open]').count(),0);
  await page.locator('.ss-player button').click();
  await page.locator('.ss-player video[controls]').waitFor();
  await page.waitForFunction(()=>document.querySelector('.ss-player video').currentTime>0);
}
async function mobile(browser) {
  const phone=await browser.newPage({isMobile:true,hasTouch:true,viewport:{width:375,height:812},reducedMotion:'no-preference'});
  phone.setDefaultTimeout(8000);
  phone.on('pageerror',e=>errors.push(e.message));
  await phone.route('**/*',r=>new URL(r.request().url()).hostname==='ssup.local'?r.continue():r.abort());
  await phone.goto('http://ssup.local/');
  await phone.locator('.ss-toggle').tap();
  await phone.locator('.ss-disclosure').nth(1).tap();
  await phone.locator('.ss-mega a[href$="/technology/"]').tap();
  await phone.waitForURL(base);
  const slides=phone.locator('[data-slider=science]');
  await slides.locator('[data-next]').tap();
  await phone.waitForFunction(()=>{const s=document.querySelector('[data-slider=science]').swiper;return s.activeIndex===1&&!s.animating});
  await slides.locator('.swiper-slide-active .ss-text').first().tap();
  await phone.waitForURL(base+'phytosync-technology/');
  await phone.goBack();
  await phone.locator('.tech-grid a.tech-image').first().tap();
  await phone.waitForURL(base+'skin-science/');
  await phone.goto(base+sample);
  const cards=phone.locator('[data-slider=ingredients]');
  await cards.locator('.swiper-pagination-bullet').nth(1).tap();
  await phone.waitForFunction(()=>{const s=document.querySelector('[data-slider=ingredients]').swiper;return s.activeIndex===1&&!s.animating});
  await cards.locator('.swiper-slide-active .card-image-link').tap();
  await phone.waitForURL(/\/our-ingredients\/[^/]+\//);
  await phone.close();
  console.log('Mobile touch navigation, slide buttons, cards and links passed');
}
(async()=>{
  const browser=await (safari?webkit:chromium).launch({executablePath:safari||process.env.SSUP_CHROMIUM});
  try{
    const page=await browser.newPage({reducedMotion:'reduce'});
    page.setDefaultTimeout(7000);
    page.on('pageerror',e=>errors.push(e.message));
    page.on('response',r=>{if(r.status()>=400)errors.push(r.url()+' '+r.status())});
    await page.route('**/*',r=>new URL(r.request().url()).hostname==='ssup.local'?r.continue():r.abort());
    for(const slug of ['',sample]){
      for(const width of [1440,375]){
        await page.setViewportSize({width,height:850});
        await open(page,slug);
        await measure(page,slug,width);
        if(!slug && width===375) await assertAwards(page);
      }
      if(slug) await profile(page); else await listing(page);
    }
    for(const slug of ['phytosync-technology','greenphyto-extraction-technology','skin-science','delivery-systems','green-technology','white-technology']){
      await open(page,slug+'/');
      assert.equal(await page.locator('.tech-detail .tech-intro .ss-title').count(),1);
      assert.equal(await page.locator('.tech-detail > .tech-strengths').count(),1);
      for(const width of [320,375,768,960,961,1024,1440]) {
        await resize(page,width);
        const wrap=await page.locator('.tech-strengths .ss-wrap').boundingBox();
        const list=await page.locator('.tech-strengths ul').boundingBox();
        assert(Math.abs(list.x+list.width-wrap.x-wrap.width)<1,slug+' strengths right edge at '+width);
        assert(width>960 ? list.x>width/2 : Math.abs(list.x-wrap.x)<1,slug+' strengths column at '+width);
      }
    }
    await page.emulateMedia({reducedMotion:'no-preference'});
    await open(page,'');
    await page.waitForFunction(()=>document.querySelector('video[data-background]').currentTime>0);
    await page.locator('.ss-hero .ss-motion').click();
    assert(await page.locator('.ss-hero video').evaluate(el=>el.paused));
    await mobile(browser);
    assert.deepEqual(errors,[]);
    console.log('Technology listing, 7 profiles, navigation, motion, video, responsive layouts passed');
  }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1});
