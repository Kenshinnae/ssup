/** Local ssup.local Feedback fixtures. Add "docs" to update the previews and page proofs. */
const {chromium,webkit} = require('playwright-core');
const assert = require('node:assert/strict');
const path = require('node:path');
const home = 'http://ssup.local/';
const url = home+'about/';
const docs = process.argv[2];
const safari = process.env.SSUP_WEBKIT;
const errors = [];
// Six awards on desktop, three stacked awards and a Load More button on phones.
const positions = {
  1440: [0,840,1274,2084,3368,4568,5442,5902,6220],
  375: [64,694,1056,1267,2796,4125,5072,5602,5970],
};
const closeTo = (actual,expected,label,delta=2) => assert(Math.abs(actual-expected)<=delta,label+' expected '+expected+' got '+actual);
async function tab(browser,options={}) {
  const page = await browser.newPage({reducedMotion:'reduce',...options});
  page.setDefaultTimeout(12000);
  page.on('pageerror',e=>errors.push(e.message));
  page.on('response',r=>{if(r.status()>=400) errors.push(r.status()+' '+r.url());});
  await page.route('**/*',r=>new URL(r.request().url()).hostname==='ssup.local'?r.continue():r.abort());
  return page;
}
async function measure(page,width) {
  await page.evaluate(async()=>{
    await document.fonts.ready;
    await Promise.all([...document.querySelectorAll('main img')].map(el=>{el.loading='eager';return el.decode();}));
  });
  const sections = await page.locator('main>section,.ss-footer').evaluateAll(els=>els.map(el=>{
    const {top,height} = el.getBoundingClientRect();
    return {key:el.dataset.section||el.id||'footer',top:Math.round(top+scrollY),height:Math.round(height)};
  }));
  console.log(width,sections.map(s=>s.top).join(', '));
  assert.equal(sections.length,9);
  sections.forEach(({key,top},i)=>closeTo(top,positions[width][i],key));
  const boxes = async selector=>page.locator(selector).evaluateAll(els=>els.map(el=>{
    const r=el.getBoundingClientRect();return [r.left,r.top+scrollY,r.width,r.height];
  }));
  const desktop = width===1440;
  const [title] = await boxes('main h1');
  closeTo(title[0],desktop?70:16,'Title left');
  closeTo(title[1],desktop?359:344,'Title top');
  closeTo(title[3],desktop?141:88,'Title lines');
  const prizes = await boxes('main .catalog-prizes article:not([hidden]) .prize-logo');
  assert.equal(prizes.length,desktop?6:3);
  assert.equal(await page.locator('#awards .prize-rail, #awards .swiper').count(),0);
  const more=page.getByRole('button',{name:'Load More'});
  assert.equal(await more.isVisible(),!desktop);
  if(!desktop) {
    const box=await more.boundingBox();
    closeTo(box.x+box.width/2,width/2,'Button center');
    closeTo(box.width,185,'Button width');
    closeTo(box.height,50,'Button height');
  }
  assert.equal(new Set(await page.locator('.catalog-prizes p').allTextContents()).size,6);
  prizes.forEach(([x,y,w,h],i)=>{
    closeTo(x,desktop?247+348*(i%3):87.5,'Medallion left');
    closeTo(y,desktop?2342+489*Math.floor(i/3):1486+392*i,'Medallion top');
    closeTo(w,desktop?250:200,'Medallion width');
    closeTo(w,h,'Round medallion');
  });
  const teams = await boxes('.team-grid article');
  assert.equal(teams.length,7);
  teams.forEach(([x,y,w,h],i)=>{
    closeTo(x,desktop?((i+1)%4)*360:0,'Team left');
    closeTo(y,desktop?3936+Math.floor((i+1)/4)*316:i?teams[i-1][1]+teams[i-1][3]:3445,'Team top');
    closeTo(w,desktop?360:375,'Team width');
    closeTo(h,desktop?316:i===0?196:i===2?84:80,'Team height');
  });
  assert.equal(await page.locator('.team-icon').count(),7);
  assert.equal(await page.locator('.ss-logos img').count(),5);
  const photos=await boxes('.history-photo img');
  assert.equal(photos.length,4);
  // Inspect the underlying file (naturalWidth on a srcset image is density corrected).
  const pixels=await page.locator('.history-photo img').evaluateAll(images=>Promise.all(images.map(async el=>{
    const file=new Image();
    file.src=el.currentSrc;
    await file.decode();
    return [Math.min(file.naturalWidth,file.naturalHeight), el.offsetWidth*devicePixelRatio];
  })));
  pixels.forEach(([shortEdge,diameter])=>assert(shortEdge>=diameter,'Timeline source too small for the circle'));
  photos.forEach(([x,y,w,h],i)=>{
    closeTo(w,h,'Circular photo');
    closeTo(x,desktop?[180,490,750,1010][i]:246,'Photo left');
    closeTo(y,desktop?4843+(i===0||i===3?0:253):4448+145*i,'Photo top');
  });
  if (!docs) return;
  const sharp=require('sharp');
  await page.setViewportSize({width,height:10000});
  await page.waitForLoadState('networkidle');
  const png=await page.screenshot();
  const footer=sections.at(-1);
  await sharp(png).extract({left:0,top:0,width,height:footer.top+footer.height})
    .jpeg({quality:90}).toFile(path.join(docs,'ssup-about-'+width+'.jpg'));
  if (desktop) {
    for (const s of sections.filter(s=>s.key.startsWith('about_'))) {
      const top=Math.max(s.top,148);
      await sharp(png).extract({left:0,top,width,height:s.top+s.height-top}).resize(900)
        .webp({quality:85}).toFile('app/public/wp-content/themes/ssup-innovation/assets/examples/'+s.key+'.webp');
    }
  }
  await page.setViewportSize({width,height:850});
}
async function layout(browser,width) {
  const touch=width===375;
  const page=await tab(browser,{viewport:{width,height:850},hasTouch:touch,isMobile:touch});
  await page.goto(home);
  if(touch) await page.locator('.ss-toggle').tap();
  const link=page.locator('.ss-header a[href="'+url+'"]').first();
  if(touch) await link.tap(); else await link.click();
  await page.waitForURL(url);
  assert.equal(await page.locator('.ss-footer a[href="'+url+'"]').count(),2);
  await measure(page,width);
  const video=page.locator('.about-film video[data-background]');
  await video.scrollIntoViewIfNeeded();
  assert(await video.evaluate(v=>v.paused&&!v.src),'Reduced motion should keep poster');
  if(!touch) {
    const swatches=['#453c49','#3e4a36','#334f57','#1f8276','#724b4c','#8a5c44','#62573e'];
    for(const [index,hex] of swatches.entries()) {
      const team=page.locator('.team-grid article').nth(index);
      await team.hover();
      const rgb=hex.slice(1).match(/../g).map(c=>parseInt(c,16)).join(', ');
      assert.equal(await team.evaluate(el=>getComputedStyle(el).backgroundColor),'rgb('+rgb+')');
      assert(await team.locator('.ss-cover, .ss-cover img').evaluateAll(els=>els.every(el=>Number(getComputedStyle(el).opacity)>0)),'Team backgrounds stay visible on hover');
    }
  }
  if(touch) {
    const more=page.getByRole('button',{name:'Load More'});
    await more.tap();
    assert.equal(await page.locator('.catalog-prizes article:visible').count(),6);
    assert(await more.isHidden());
    assert.equal(page.url(),url);
    const buttons=page.locator('.team-heading button');
    assert.equal(await buttons.first().getAttribute('aria-expanded'),'true');
    const panel=page.locator('.team-description').nth(2);
    assert.equal((await panel.boundingBox()).height,0);
    await buttons.nth(2).tap();
    assert.equal(await buttons.nth(2).getAttribute('aria-expanded'),'true');
    assert((await panel.boundingBox()).height>80);
    await buttons.nth(2).tap();
    assert.equal((await panel.boundingBox()).height,0);
    assert(await page.locator('.history-heading').isVisible());
  } else {
    await page.locator('.history-photo').nth(1).hover();
    assert.equal(await page.locator('.history-year').innerText(),'2013-14');
    assert((await page.locator('.history-year').boundingBox()).width<=width,'Date range should fit');
  }
  assert.equal(new Set(await page.locator('.catalog-prizes h3').allTextContents()).size,4);
  const photo=page.locator('.history-photo').nth(2);
  assert.equal(await page.locator('.history-track :is(a,button,[aria-haspopup]), .history-lightbox').count(),0);
  assert.equal(await photo.evaluate(el=>getComputedStyle(el,'::before').content),'none');
  if(touch) await photo.tap(); else await photo.click();
  assert.equal(page.url(),url);
  assert.equal(await page.locator('dialog[open]').count(),0);
  if(!touch) {
    assert.equal(await page.locator('.history-year').innerText(),'2017');
    await page.mouse.move(0,0);
    assert.equal(await page.locator('.history-year').innerText(),'1984');
  }
  for(const w of [320,360,375,390,430,600,700,701,768,960,961,1024,1120,1121,1200,1280,1440,1480,1504,1512,1548,1600,1920]){
    await page.setViewportSize({width:w,height:850});
    await page.locator('.ss-hero img').evaluate(img=>img.decode());
    await page.waitForFunction(count=>document.querySelectorAll('#awards article:not([hidden])').length===count,touch||w>700?6:3);
    const report=await page.evaluate(()=>{
      const medals=[...document.querySelectorAll('#awards article:not([hidden])')].map(el=>el.getBoundingClientRect());
      if(innerWidth<=700 && medals.some(({left,right,top},i)=>Math.abs(left+right-innerWidth)>1||(i&&top<medals[i-1].bottom)))return ['Awards misaligned'];
      const wide=[...document.querySelectorAll('main h1,main h2,main h3,.team-copy,.history-caption')].filter(el=>el.scrollWidth>el.clientWidth+1);
      for(const el of document.querySelectorAll('.team-grid h2,.team-grid .ss-lead')) {
        if(innerWidth>=1121 && el.getBoundingClientRect().height>parseFloat(getComputedStyle(el).lineHeight)+1) return ['Wrapped team heading',el.textContent];
      }
      const steps=[...document.querySelectorAll('.history-track li')].map(el=>el.getBoundingClientRect());
      if(steps.some(({left,right,top},i)=>left<0||right>innerWidth||(innerWidth<=1200&&i&&top<steps[i-1].bottom-1)))return ['Timeline overflow or overlap'];
      if(innerWidth<=1200){
        const track=document.querySelector('.history-track');
        const center=(el,pseudo)=>{
          const style=getComputedStyle(el,pseudo);
          const border=style.boxSizing==='border-box'?0:parseFloat(style.borderLeftWidth);
          const translate=style.transform==='none'?0:new DOMMatrix(style.transform).m41;
          return el.getBoundingClientRect().left+parseFloat(style.left)+parseFloat(style.width)/2+border+translate;
        };
        const axis=center(track,'::before');
        const points=[center(track,'::after'),...[...track.children].map(el=>center(el,'::before'))];
        if(points.some(x=>Math.abs(x-axis)>.1))return ['Timeline off center',axis,...points];
      }
      return [document.documentElement.scrollWidth-innerWidth,...wide.map(el=>el.innerText.slice(0,32))];
    });
    assert.deepEqual(report,[0],'Overflow at '+w+' '+report.join(','));
  }
  assert.equal(await page.locator('.catalog-prizes article:visible').count(),6);
  assert.equal(await page.locator('.team-description[inert]').count(),0);
  await page.setViewportSize({width:375,height:800});
  await page.waitForFunction(count=>document.querySelectorAll('#awards article:not([hidden])').length===count,touch?6:3);
  assert.equal(await page.locator('.about-awards-more').isVisible(),!touch);
  await page.close();
}
async function videoCheck(browser){
  const page=await tab(browser,{reducedMotion:'no-preference'});
  await page.goto(url);
  const video=page.locator('.about-film video[data-background]');
  const toggle=page.locator('.about-film button');
  await video.scrollIntoViewIfNeeded();
  await page.waitForFunction(()=>document.querySelector('.about-film video').currentTime>0);
  await toggle.click();
  assert(await video.evaluate(v=>v.paused));
  await toggle.click();
  await page.waitForFunction(()=>!document.querySelector('.about-film video').paused);
  await page.locator('.about-team').scrollIntoViewIfNeeded();
  await page.waitForFunction(()=>document.querySelector('.about-film video').paused);
  const team=page.locator('.team-grid article:has(.ss-cover)').first();
  const photo=team.locator('.ss-cover img');
  await team.hover();
  await page.waitForFunction(()=>{
    const img=document.querySelector('.team-grid article .ss-cover img');
    const scale=getComputedStyle(img).transform;
    return scale!=='none' && new DOMMatrix(scale).m11>1.04;
  });
  assert(await photo.evaluate(img=>getComputedStyle(img).opacity>0 && getComputedStyle(img.parentElement).opacity>0));
  await page.setViewportSize({width:390,height:710});
  await page.locator('.history-track li').nth(1).evaluate(el=>el.scrollIntoView({block:'center',behavior:'instant'}));
  await page.waitForFunction(()=>document.querySelectorAll('.history-track .reached').length===2);
  await page.locator('.history-track li').last().evaluate(el=>el.scrollIntoView({block:'center',behavior:'instant'}));
  await page.waitForFunction(()=>document.querySelectorAll('.history-track .reached').length===4);
  assert(await page.locator('.history-track').evaluate(el=>el.style.getPropertyValue('--filled')===el.style.getPropertyValue('--length')));
  await page.close();
}
async function awardBatches(browser,width) {
  const page=await tab(browser,{viewport:{width,height:815},reducedMotion:'no-preference'});
  // Extend the local fixture to 13 awards before the theme mounts, without changing ACF.
  await page.addInitScript(()=>{
    document.addEventListener('readystatechange',()=>{
      if(document.readyState!=='interactive')return;
      const grid=document.querySelector('#awards .catalog-prizes');
      for(let i=7;i<=13;i++){
        const item=grid.firstElementChild.cloneNode(true);
        item.querySelector('h3').textContent='Test award '+i;
        grid.append(item);
      }
    });
  });
  await page.goto(url);
  const more=page.getByRole('button',{name:'Load More'});
  const all=await page.locator('#awards article h3').allTextContents();
  assert.equal(all.length,13);
  const step=width<=700?3:6;
  for(let count=step;count<13;count+=step){
    assert.deepEqual(await page.locator('#awards article:visible h3').allTextContents(),all.slice(0,count));
    await more.press('Enter');
    assert(await page.locator('#awards article').nth(count).evaluate(el=>el===document.activeElement));
  }
  assert.deepEqual(await page.locator('#awards article:visible h3').allTextContents(),all);
  assert(await more.isHidden());
  await page.close();
}
(async()=>{
  const browser=await (safari?webkit:chromium).launch({executablePath:safari||process.env.SSUP_CHROMIUM});
  try {
    for(const width of [1440,375])await layout(browser,width);
    await videoCheck(browser);
    for(const width of [1440,390])await awardBatches(browser,width);
    const plain=await tab(browser,{javaScriptEnabled:false,viewport:{width:375,height:800}});
    await plain.goto(url);
    assert.equal(await plain.locator('.catalog-prizes article:visible').count(),6);
    assert(await plain.locator('.about-film video[controls]').isVisible());
    assert.equal(await plain.locator('.catalog-awards button:visible').count(),0);
    assert.equal(await plain.locator('.team-description:visible').count(),7);
    assert(await plain.locator('.catalog-prizes').evaluate(el=>el.scrollWidth===el.clientWidth));
    assert.deepEqual(errors,[]);
    console.log('About desktop, mobile, responsive widths, navigation, video, awards, history and no-JS passed.');
  } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
