// Browser check of the main navigation and skip link. Usage: start the app on :8099, then  node tools/check-nav.js <screenshot-dir>
const { chromium } = require('playwright');
(async () => {
  const b = await chromium.launch();
  const out = [];
  const ok = (n, c, d='') => out.push((c ? 'PASS ' : 'FAIL ') + n + (d ? ' ' + d : ''));
  // Desktop
  let p = await b.newPage({ viewport: { width: 1366, height: 800 } });
  const errs = []; p.on('console', m => { if (m.type()==='error') errs.push(m.text()); });
  await p.goto('http://localhost:8099/');
  // skip link
  await p.keyboard.press('Tab');
  const skip = await p.evaluate(() => { const a=document.activeElement; const r=a.getBoundingClientRect(); return {t:a.textContent, x:r.x, y:r.y, w:r.width}; });
  ok('skip link first in tab order, visible on focus', /Skip/.test(skip.t) && skip.x >= 0 && skip.y >= 0 && skip.w > 50, JSON.stringify(skip));
  await p.keyboard.press('Enter');
  ok('skip link moves focus to main', await p.evaluate(() => document.activeElement.id === 'main'));
  // nav buttons
  const btns = await p.$$eval('.nav button.top', e => e.map(x => [x.textContent.trim(), x.getAttribute('aria-expanded')]));
  ok('four top-level items', btns.length === 4, JSON.stringify(btns));
  ok('empty .dd removed', await p.$$eval('.nav .dd', e => e.every(x => x.children.length > 0)));
  await p.goto('http://localhost:8099/');
  // tab: skip, logo, then first menu button
  await p.keyboard.press('Tab'); await p.keyboard.press('Tab'); await p.keyboard.press('Tab');
  let f = await p.evaluate(() => document.activeElement.textContent.trim());
  ok('Tab reaches first menu button after logo', /About SAYMHA/.test(f), f);
  // roving: only one top button tabbable
  ok('roving tabindex (one tabbable top button)', (await p.$$eval('.nav button.top', e => e.filter(x => x.tabIndex === 0).length)) === 1);
  await p.keyboard.press('ArrowRight');
  f = await p.evaluate(() => document.activeElement.textContent.trim());
  ok('ArrowRight moves to next top item', /Our Work/.test(f), f);
  await p.keyboard.press('ArrowDown');
  const st = await p.evaluate(() => ({ex: document.activeElement.closest('.dd').querySelector('button.top').getAttribute('aria-expanded'), a: document.activeElement.textContent.trim().slice(0,30)}));
  ok('ArrowDown opens and focuses first panel link', st.ex === 'true' && /Five/.test(st.a), JSON.stringify(st));
  await p.keyboard.press('ArrowDown');
  f = await p.evaluate(() => document.activeElement.textContent.trim().slice(0,20));
  ok('ArrowDown moves within panel', /Programmes/.test(f), f);
  await p.keyboard.press('Escape');
  const st2 = await p.evaluate(() => ({ex: document.querySelectorAll('.dd.open').length, f: document.activeElement.textContent.trim()}));
  ok('Escape closes and returns focus to button', st2.ex === 0 && /Our Work/.test(st2.f), JSON.stringify(st2));
  await p.keyboard.press('Enter');
  ok('Enter opens (aria-expanded=true)', (await p.$eval('.nav .dd:nth-child(2) button.top', e => e.getAttribute('aria-expanded'))) === 'true');
  await p.keyboard.press('Tab');
  f = await p.evaluate(() => document.activeElement.textContent.trim().slice(0,20));
  ok('Tab from open button goes into its panel', /Five/.test(f), f);
  await p.keyboard.press('Tab'); await p.keyboard.press('Tab'); await p.keyboard.press('Tab');
  f = await p.evaluate(() => document.activeElement.textContent.trim().slice(0,20));
  const closed = await p.evaluate(() => document.querySelectorAll('.dd.open').length);
  ok('Tab out of panel closes it and moves on', closed === 0 && /Log in/.test(f), f + ' open=' + closed);
  // Panel visible on hover
  await p.hover('.nav .dd:nth-child(3) button.top');
  ok('hover opens panel with aria-expanded', (await p.$eval('.nav .dd:nth-child(3) button.top', e => e.getAttribute('aria-expanded'))) === 'true' && await p.isVisible('#mn-learn'));
  await p.screenshot({ path: process.argv[2] + '/desk-nav.png' });
  await p.goto('http://localhost:8099/');
  await p.screenshot({ path: process.argv[2] + '/desk-home.png' });
  // Mobile
  const m = await b.newPage({ viewport: { width: 390, height: 844 } });
  await m.goto('http://localhost:8099/');
  await m.click('.menu-btn');
  ok('mobile menu opens', await m.isVisible('#nav'));
  ok('mobile: sub-menus collapsed (accordion)', (await m.$$eval('.nav .panel', e => e.filter(x => getComputedStyle(x).display !== 'none').length)) === 0);
  await m.click('.nav .dd:nth-child(4) button.top');
  ok('mobile: tapping opens only that section', (await m.$$eval('.nav .panel', e => e.filter(x => getComputedStyle(x).display !== 'none').length)) === 1);
  await m.screenshot({ path: process.argv[2] + '/mob-nav.png' });
  ok('mobile: no horizontal overflow', await m.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1));
  await m.keyboard.press('Escape'); await m.keyboard.press('Escape');
  ok('mobile: Escape closes menu', !(await m.isVisible('#nav')));
  await m.goto('http://localhost:8099/');
  await m.screenshot({ path: process.argv[2] + '/mob-home.png', fullPage: false });
  // photos
  const pics = await p.goto('http://localhost:8099/').then(() => p.evaluate(() => [...document.querySelectorAll('picture')].length));
  ok('pictures rendered', pics > 0, String(pics));
  const net = []; p.on('response', r => { if (/\/photos\//.test(r.url())) net.push(r.url().split('/').pop() + ' ' + r.headers()['content-type']); });
  await p.goto('http://localhost:8099/'); await p.waitForTimeout(800);
  ok('hero served as avif', net.some(n => /hero\..*avif image\/avif/.test(n)), net.filter(n=>/hero/.test(n)).join(','));
  ok('no console errors', errs.length === 0, errs.slice(0,3).join(' | '));
  console.log(out.join('\n'));
  await b.close();
})();
