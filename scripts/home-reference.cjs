/** Geometry of the approved Feedback frames with the local example content, in CSS pixels.
 * Optional arguments: folder with Homepage.png and Mb_Homepage.png, then a review output folder.
 * Run separately from home-previews.cjs as editorial changes may change heights and line breaks.
 */
const { chromium } = require('playwright-core');
const sharp = require('sharp');
const path = require('node:path');
const fs = require('node:fs');
const assert = require('node:assert/strict');

const [source, output] = process.argv.slice(2);
const sections = ['hero','stats','awards','banner','ingredients','science','research','sustainability','updates','partners','faq','events','contact'];
const figmaStarts = {
    1440: [0,840,1020,1830,2550,3535,4631,5522,6090,6900,7360,8124,8624,8942,9644],
    375: [64,694,1022,2064,2564,3513,4556,5051,5748,6419,6949,7784,8836,9204,10587]
};
// On small screens, show the next ingredient and let FAQ rows fit their text.
// The draft Formulation Concepts page also removes one 20px link and 16px gap.
const hiddenFooterRow = 20 + 16;
// Align subsequent comparisons at their own section starts, without stretching either image.
const starts = {
    1440: figmaStarts[1440],
    375: [64,694,1022,2064,2564,3487,4530,5025,5722,6393,6923,7564,8616,8984,10367-hiddenFooterRow]
};
// Each array contains x, y, width, height. An omitted frame is hidden on that breakpoint.
const boxes = [
    ['.ss-header',[0,0,1440,148],[0,0,375,64]],
    ['.ss-brand img',[70,8,128,64],[16,8,96,48]],
    ['.ss-tools',[1124,28,246,24],[295,16,64,32]],
    ['.ss-hero h1',[70,278,910,141],[16,256,343,88]],
    ['.ss-hero .ss-button',[70,535,214,48],[81,473,214,48]],
    ['.ss-awards .ss-heading',[70,1116,1300,114],[16,1086,343,107]],
    ['.ss-awards-media',[70,1230,526,600],[16,1673,343,391]],
    ...[0,1,2,3].map(i=>['.ss-honours li:nth-child('+(i+1)+') h3',[824,1358+i*92,546,28],[44,[1241,1348,1435,1542][i],315,23]]),
    ['.ss-banner .swiper-slide:first-child',[0,1830,1440,720],[0,2064,375,500]],
    ['.ss-banner .ss-dots .swiper-pagination-bullet:first-child',[630,2424,8,8],[168,2532,8,8]],
    ['.ss-ingredients .ss-heading',[70,2646,1300,90],[16,2628,343,85]],
    ['.ss-ingredients .ingredient-card',[70,2820,310,551],[16,2797,304,540]],
    ['.ss-ingredients .card-image-link',[86,2836,278,278],[32,2813,272,272]],
    ['.ss-ingredients .card-footer',[86,3295,278,60],[32,3261,272,60]],
    ['.ss-science .ss-actions .ss-button',[1129,3652,241,48],[67,4444,241,48]],
    ['.ss-lab-photo',[0,3769,720,766],[0,3725,375,399]],
    ['.ss-benefits',[784,4033,586,88]],
    ['.ss-related',[784,4229,586,242]],
    ['.ss-research .ss-heading',[70,4679,1300,114],[16,4604,343,142]],
    ['.ss-player',[200,4841,1040,585],[16,4794,343,193]],
    ['.ss-impact .ss-title',[70,5750,650,120],[16,5383,343,105]],
    ['.ss-impact aside',[1070,5806,300,220],[16,5115,343,220]],
    ['.ss-impact .ss-button',[70,5978,301,48],[16,5636,301,48]],
    ['.ss-updates .ss-actions .ss-button',[1263,6204,107,48],[134,6307,107,48]],
    ...[0,1,2,3].map(i=>['.ss-updates article:nth-child('+(i+1)+') .ss-story-image',[70+444*i,6318,412,275],[16+336*i,5901,320,213]]),
    ['.ss-updates h3',[70,6647,412,55],[16,6168,320,55]],
    ['.ss-updates time',[70,6714,412,18]],
    ['.ss-updates .swiper-pagination-bullet:first-child',[700,6796,8,8],[168,6267,8,8]],
    ['.ss-partners .ss-title',[70,6996,1300,20],[16,6467,343,20]],
    ['.ss-logos',[220,7064,1000,200],[16,6511,343,390]],
    ['.ss-faq-grid>div+div',[270,7648,900,380],[16,7152,343,390]],
    ['.ss-events-grid',[70,8328,1300,200],[16,7915,343,777]],
    ['.ss-contact .ss-title',[70,8688,1300,60],[24,8900,327,70]],
    ['.ss-contact .ss-white',[531,8828,185,50],[24,9090,159,50]],
    ['.ss-contact .ss-outline',[724,8828,185,50],[191,9090,160,50]],
    ['.ss-news-form',[990,8990,380,94],[16,9354,343,109]],
    ['.ss-footer-brand',[70,9180,310,296],[16,9527,310,296]],
    ['.ss-legal',[70,9572,1300,24],[16,10459-hiddenFooterRow,343,80]]
];
async function check(page,width) {
    const positions=starts[width];
    const reference=figmaStarts[width];
    const relativeBox=box=>{
        if(!box) return box;
        const [x,y,w,h]=box;
        const section=reference.findLastIndex(value=>value<=y);
        return [x,section<0 ? y : positions[section]+y-reference[section],w,h];
    };
    await page.goto('http://ssup.local/', {waitUntil:'load'});
    await page.evaluate(async()=>{
        await document.fonts.ready;
        for(const img of document.images) {img.loading='eager';img.decoding='sync';}
        await new Promise(ok=>requestAnimationFrame(()=>requestAnimationFrame(ok)));
        await Promise.all(Array.from(document.images,img=>img.decode()));
    });
    await page.waitForLoadState('networkidle');
    const checks = [...boxes.map(row=>[row[0],relativeBox(row[width===1440?1:2])]),
        ...sections.concat('footer').map((name,i)=>['.ss-'+name,[0,positions[i],width,positions[i+1]-positions[i]]])];
    const actual=await page.evaluate(selectors=>selectors.map(selector=>{
        const el=document.querySelector(selector);
        if(!el) return 'missing';
        const r=el.getBoundingClientRect();
        return r.width ? [r.x,r.y,r.width,r.height] : null;
    }),checks.map(([s])=>s));
    const mismatches=[];
    let max=0;
    for (const [i,[selector,expected]] of checks.entries()) {
        const rect=actual[i];
        if (!expected && rect===null) continue;
        const err=expected && Array.isArray(rect) ? Math.max(...expected.map((n,j)=>Math.abs(n-rect[j]))) : Infinity;
        if(err>1) mismatches.push({selector,expected,rect});
        max=Math.max(max,err);
    }
    console.log(width,checks.length,'bounds, max error',max.toFixed(2),'CSS px');
    assert.deepEqual(mismatches,[]);
    if(!source) return;
    const png=await page.screenshot({fullPage:true,animations:'disabled'});
    const fig=path.resolve(source,width===1440?'Homepage.png':'Mb_Homepage.png');
    const data=await Promise.all([fig,png].map(f=>sharp(f).removeAlpha().raw().toBuffer()));
    assert.equal(data[0].length,reference.at(-1)*width*3);
    assert.equal(data[1].length,positions.at(-1)*width*3);
    const names=['header',...sections,'footer'];
    const edges=[0,...positions],design=[0,...reference];
    edges[1]=design[1]=width===1440?148:64;
    const score=names.map((name,i)=>{
        let sum=0;
        const height=edges[i+1]-edges[i],figmaHeight=design[i+1]-design[i];
        const size=Math.min(height,figmaHeight)*width*3;
        const a=design[i]*width*3,b=edges[i]*width*3;
        for(let j=0;j<size;j++)sum+=Math.abs(data[0][a+j]-data[1][b+j]);
        return {name,y:edges[i],height,figmaY:design[i],figmaHeight,meanChannelError:+(sum/size).toFixed(2)};
    });
    console.log(score.map(q=>q.name+' '+q.meanChannelError).join(' | '));
    if(!output) return;
    fs.mkdirSync(output,{recursive:true});
    for (const [index,label] of ['figma','local'].entries()) {
        const height=index===0?reference.at(-1):positions.at(-1);
        await sharp(data[index],{raw:{width,height,channels:3}}).webp({lossless:true}).toFile(path.join(output,label+'-'+width+'.webp'));
    }
    return score;
}
(async()=>{
    const browser=await chromium.launch({executablePath:process.env.SSUP_CHROMIUM,headless:true});
    try {
        const report={};
        for(const width of [1440,375]) {
            const page=await browser.newPage({viewport:{width,height:900},reducedMotion:'reduce'});
            await page.route('**/*',r=>new URL(r.request().url()).hostname==='ssup.local'?r.continue():r.abort());
            report[width]=await check(page,width);
            await page.close();
        }
        if(output) fs.writeFileSync(path.join(output,'regions.js'),'const regions = '+JSON.stringify(report,null,2)+';\n');
    } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
