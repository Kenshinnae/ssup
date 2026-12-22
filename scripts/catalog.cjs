/** Local visual and navigation checks against the Feedback fixtures. Pass docs to refresh the editor thumbnails. */
const {chromium,webkit}=require('playwright-core');
const assert=require('node:assert/strict');
const assertAwards=require('./assert-awards.cjs');
const sharp=require('sharp');
const path=require('node:path');
const site='http://ssup.local/';
const routes={catalog:'our-ingredients/',profile:'our-ingredients/oriental-orchid-pdrn/',finder:'ingredient-finder/'};
const preview=process.argv[2];
const examples='app/public/wp-content/themes/ssup-innovation/assets/examples/';
const errors=[];
(async()=>{
 const safari=process.env.SSUP_WEBKIT;
 const browser=await (safari?webkit:chromium).launch({headless:true,executablePath:safari||process.env.SSUP_CHROMIUM});
 try {
 const p=await browser.newPage({reducedMotion:'reduce'});
 p.setDefaultTimeout(5000);
 p.on('pageerror',e=>errors.push(e.message));
 p.on('response',r=>{if(r.status()>=400)errors.push(r.url()+' '+r.status())});
 await p.route('**/*',r=>new URL(r.request().url()).hostname==='ssup.local'?r.continue():r.abort());
 for(const [name,url] of Object.entries(routes)){
  await p.setViewportSize({width:1440,height:900});
  await p.goto(site+url);
  await p.evaluate(async()=>{await document.fonts.ready;for(const img of document.images){img.decoding='sync';img.loading='eager'}});
  await p.waitForLoadState('networkidle');
  assert.equal(await p.locator('main h1').count(),1);
  assert.equal(await p.locator('main .ingredient-card').count(),name==='profile'?3:4);
  if(name==='profile') {
    assert.equal(await p.locator('.catalog-facts dt').first().innerText(),'<65 kDa');
    assert.equal(await p.locator('.catalog-prizes article').count(),2);
    assert(!await p.locator('.catalog-related .card-title-row a').evaluateAll(links=>links.some(a=>a.href===location.href)));
    await p.locator('a.catalog-photo').click();
    await p.locator('.catalog-lightbox img').waitFor();
    await p.keyboard.press('Escape');
    await p.locator('.catalog-lightbox').waitFor({state:'hidden'});
    await p.mouse.click(3,3);
    await p.evaluate(()=>scrollTo({top:0,behavior:'instant'}));
  }
  for (const width of [1440,375,320,390,600,768,961,1024,1140,1280,1600]){
   await p.setViewportSize({width,height:900});
   await p.evaluate(async()=>{await new Promise(ok=>requestAnimationFrame(()=>requestAnimationFrame(ok)));await Promise.all([...document.images].map(img=>img.decode()))});
   const issues=await p.evaluate(()=>[...document.querySelectorAll('html,main .card-footer,.catalog-copy,.catalog-summary-copy,.ss-header .ss-main-menu,.catalog-tags,.catalog-prizes:not(.swiper-wrapper),.finder-results,.catalog-hero .ss-wrap')].filter(el=>el.clientWidth && el.scrollWidth>el.clientWidth+1).map(el=>el.className+' '+el.scrollWidth+'/'+el.clientWidth));
   if(issues.length)errors.push([name,width,issues]);
   if(![1440,375].includes(width))continue;
   if(width===375 && name!=='finder') await assertAwards(p);
   const metrics=await p.evaluate(()=>[...document.querySelectorAll('main [data-section],.ss-contact,.ss-footer')].map(el=>{
    let {x,y,width,height}=el.getBoundingClientRect();
    return [el.dataset.section||el.className,Math.round(x),Math.round(y+scrollY),Math.round(width),Math.round(height)];
   }));
   console.log(name,width,metrics.map(m=>m.slice(-1)[0]).join('/'));
   if(preview){
    // Force off-screen layers to paint before capturing the long page.
    await p.evaluate(async()=>{
     const paint=()=>new Promise(ok=>requestAnimationFrame(()=>requestAnimationFrame(ok)));
     for(let y=0;y<document.body.scrollHeight;y+=innerHeight){scrollTo({top:y,behavior:'instant'});await paint()}
     scrollTo({top:0,behavior:'instant'});await paint();
    });
    await p.waitForLoadState('networkidle');
    const screen=await p.screenshot({fullPage:true,animations:'disabled'});
    await sharp(screen).jpeg({quality:86}).toFile(path.join(preview,'ssup-'+name+'-'+width+'.jpg'));
    if(width===1440 && name!=='finder'){
      for(const [key,x,y,w,h] of metrics)if(/^(catalog|detail)_/.test(key)){
        await sharp(screen).extract({left:x,top:y,width:w,height:h}).resize(800).webp({quality:82}).toFile(examples+key+'.webp');
      }
    }
   }
  }
 }
 for(const width of [375,1440]){
  await p.setViewportSize({width,height:900});
  await p.goto(site+routes.catalog);
  const banner=p.locator('.catalog-browse .ss-wrap');
  const finder=p.locator('.catalog-finder-link');
  assert.equal(await finder.evaluate(link=>link.href),site+routes.finder);
  await banner.scrollIntoViewIfNeeded();
  const box=await banner.boundingBox();
  await p.mouse.click(box.x+box.width-36,box.y+box.height/2);
  await p.waitForURL(site+routes.finder);
  assert.equal(await p.locator('.finder-hero .ss-cover').evaluate(el=>getComputedStyle(el).opacity),'1');
  await p.goto(site+routes.catalog);
  await finder.focus();
  await p.keyboard.press('Enter');
  await p.waitForURL(site+routes.finder);
  await p.goto(site+routes.catalog);
  await p.locator('.catalog-paths a').first().click();
  await p.waitForURL('**/ingredient-finder/#ssup_function');
  await p.goto(site+routes.catalog);
  await p.locator('.catalog-paths a').last().click();
  await p.waitForURL('**/ingredient-finder/#ssup_technology');
  assert(await p.locator('#ssup_technology').isVisible());
  if(width===375){
   await p.locator('.filter-close').click();
   await p.waitForFunction(()=>!history.state?.finderDialog);
  }
  await p.locator('#finder-order').selectOption('desc');
  await p.waitForFunction(()=>location.search.includes('desc'));
  assert(await p.locator('.ingredient-card h3').first().innerText().then(t=>t.includes('PDRN')));
  if(width===375){
   await p.locator('#finder-toggle').click();
  }
  await p.locator('#ssup_function [value=brightening]').check();
  if(width===375) await p.locator('.filter-apply').click();
  await p.waitForFunction(()=>location.search.includes('brightening') && !document.querySelector('.finder-layout[aria-busy=true]'));
  assert.equal(await p.locator('#finder-order').inputValue(),'desc');
  await p.goBack();
  await p.waitForFunction(()=>document.querySelector('.finder-layout').dataset.resultCount==='4');
  await p.goto(site+routes.catalog);
  await p.locator('.catalog-cards .card-footer .button').first().click();
  await p.waitForSelector('.catalog-summary');
  await p.locator('a.catalog-photo').click();
  await p.locator('.catalog-lightbox button').click();
  assert.equal(await p.locator('dialog[open]').count(),0);
  await p.locator('.catalog-tags a').first().click();
  await p.waitForSelector('.active-chip');
  console.log('Navigation, category shortcut, sorting, filtering, history and detail link passed',width);
 }
 await p.goto(site+'our-ingredients/?filters[ssup_function][]=brightening');
 assert.equal(new URL(p.url()).pathname,'/ingredient-finder/');
 assert.equal(await p.locator('.active-chip').count(),1);
 for(const slug of ['fairlumino','hydraplus-ricepga']){
  await p.goto(site+'our-ingredients/'+slug+'/');
  await p.waitForSelector('.catalog-summary');
  assert.equal(await p.locator('.catalog-facts').count(),0);
 }
 await p.goto(site+routes.profile);
 const panels=p.locator('.catalog-stack .catalog-split');
 assert.equal(await panels.count(),3);
 const positions=()=>panels.evaluateAll(els=>els.map(el=>getComputedStyle(el).position));
 for (const width of [1440,375]) {
  await p.setViewportSize({width,height:812});
  assert(!(await positions()).includes('sticky'),'Reduced motion should disable pinning at '+width);
 }
 await p.emulateMedia({reducedMotion:'no-preference'});
 // Switching motion back on activates the page entrance. Measure the settled stack.
 await p.locator('#main-content').evaluate(main=>Promise.all(main.getAnimations().map(a=>a.finished)));
 for (const [width,height] of [[1440,1050],[1510,728],[1024,768],[701,480],[700,480],[430,932],[375,812],[320,568]]) {
  await p.setViewportSize({width,height});
  await p.evaluate(async()=>{await document.fonts.ready;await new Promise(ok=>requestAnimationFrame(()=>requestAnimationFrame(ok)))});
  if (width <= 700) {
   assert.deepEqual(await positions(),['relative','relative','relative']);
   await panels.nth(1).evaluate(el=>el.scrollIntoView({block:'center',behavior:'instant'}));
   const cards=await panels.evaluateAll(els=>els.map(el=>el.getBoundingClientRect().toJSON()));
   for (let i=1;i<cards.length;i++) assert(cards[i].top>=cards[i-1].bottom-1,'Overlapping mobile sections');
   continue;
  }
  assert.deepEqual(await positions(),['sticky','sticky','relative']);
  const stack=await p.locator('.catalog-stack').boundingBox();
  const start=stack.y+await p.evaluate(()=>scrollY);
  const [overview,benefits]=await panels.evaluateAll(els=>els.map(el=>el.offsetHeight));
  const header=(await p.locator('.ss-header').boundingBox()).height;
  // Sample both scroll directions. Check the topmost panel at the overlap, not just its CSS.
  for (const [index,step] of [0,1,0].entries()) {
   const current=step?benefits:overview;
   const pin=Math.min(header,height-current);
   const pinAt=start+step*overview-pin;
   if (pin<header && index<2) {
    // A tall card must keep scrolling until its bottom enters the viewport.
    await p.evaluate(y=>scrollTo({top:y,behavior:'instant'}),pinAt-24);
    const before=await panels.nth(step).boundingBox();
    assert(Math.abs(before.y+before.height-height-24)<2,'Tall card pinned too early');
   }
   const offset=pinAt+Math.min(current,height-header)*.32;
   const [top,next,visible]=await p.evaluate(async({offset,step})=>{
    scrollTo({top:offset,behavior:'instant'});
    await new Promise(ok=>requestAnimationFrame(()=>requestAnimationFrame(ok)));
    const cards=[...document.querySelectorAll('.catalog-stack .catalog-split')];
    const top=cards[step].getBoundingClientRect().top;
    const next=cards[step+1].getBoundingClientRect().top;
    return [top,next,document.elementFromPoint(innerWidth*.8,next+24)?.closest('.catalog-split')?.dataset.section];
   },{offset,step});
   assert(Math.abs(top-pin)<2,'Unexpected sticky offset '+top);
   assert(next>header && next<top+current);
   assert.equal(visible,step?'detail_technology':'detail_benefits');
   if(preview && (width===1440 || width===375) && index<2){
    await p.waitForFunction(()=>[...document.querySelectorAll('.catalog-copy')].every(el=>!el.style.opacity));
    await p.evaluate(async()=>{
     await Promise.all([...document.querySelectorAll('.catalog-split img')].map(img=>img.decode()));
     await Promise.all(document.querySelector('.catalog-stack').getAnimations({subtree:true}).map(a=>a.finished));
    });
    const prefix='ssup-stack-';
    await p.screenshot({path:path.join(preview,prefix+(step+1)+'.jpg'),quality:90});
   }
  }
  await p.locator('.catalog-applications').evaluate(el=>el.scrollIntoView({block:'start',behavior:'instant'}));
  assert((await panels.nth(1).boundingBox()).y+benefits<=header+2);
  console.log('Stack overlap, reverse and release passed',width,height);
 }
 assert.deepEqual(errors,[]);
 console.log('Checked all four products, both old and new routes and 11 widths.');
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
