/** Shared checks for the mobile medallions. Run with reduced motion enabled. */
const assert = require('node:assert/strict');

module.exports = async function assertAwards(page) {
  const rail = page.locator('.prize-rail');
  const slides = rail.locator('article');
  const width = page.viewportSize().width;
  assert.equal(await rail.count(),1);
  assert.equal(await page.locator('.catalog-awards button:visible').count(),0);
  assert(await slides.first().evaluate(el=>{
    const css = getComputedStyle(el);
    return css.backgroundColor==='rgba(0, 0, 0, 0)' && css.borderTopWidth==='0px' && css.boxShadow==='none';
  }), 'Award should have no card frame');
  const medals = rail.locator('.prize-logo');
  const first = await medals.first().boundingBox();
  const next = await medals.nth(1).boundingBox();
  assert(Math.abs(first.x+first.width/2-width/2)<1 && Math.abs(first.y-next.y)<1);
  assert(width-next.x>=30 && width-next.x<=55,'Expose the next medal');
  assert.equal(await slides.nth(1).locator('h3').evaluate(el=>getComputedStyle(el).opacity),'0');
  const selected = async i => {
    await slides.nth(i).locator('h3').evaluate(el=> {
      if (getComputedStyle(el).opacity!=='1') throw new Error('Active award text is hidden');
    });
    const medal = await medals.nth(i).boundingBox();
    assert(Math.abs(medal.x+medal.width/2-width/2)<1,'Center award '+i);
  };
  await rail.press('ArrowRight');
  await selected(1);
  await rail.press('ArrowLeft');
  await selected(0);
};
