const { chromium } = require('playwright');
const fs = require('fs');
const pass = fs.readFileSync(process.env.CREDS || 'storage/app/private/demo-credentials.txt', 'utf8').split('\n')[1].split(': ')[1].trim();
const base = 'http://127.0.0.1:8000';
const out = process.env.SHOTS || 'shots';
(async () => {
  const browser = await chromium.launch();
  const problems = [];
  async function session(label, email, steps, vp = { width: 1280, height: 900 }) {
    const ctx = await browser.newContext({ viewport: vp, locale: 'ar-SA' });
    const page = await ctx.newPage();
    page.on('console', m => { if (['error'].includes(m.type())) problems.push(`[${label}] console: ${m.text().slice(0, 200)}`); });
    page.on('pageerror', e => problems.push(`[${label}] pageerror: ${e.message.slice(0, 200)}`));
    page.on('response', r => { if (r.status() >= 500) problems.push(`[${label}] ${r.status()} ${r.url()}`); });
    if (email) {
      await page.goto(base + '/login');
      await page.fill('input[type=email]', email);
      await page.fill('input[type=password]', pass);
      await page.click('button[type=submit]');
      await page.waitForURL(u => !u.pathname.includes('/login'), { timeout: 15000 });
    }
    await steps(page);
    await ctx.close();
  }
  const shot = (page, n) => page.screenshot({ path: `${out}/${n}.png`, fullPage: true });
  await session('public', null, async (p) => {
    await p.goto(base + '/'); await p.waitForSelector('h1'); await shot(p, '01-home-desktop');
    const dir = await p.evaluate(() => [document.documentElement.dir, getComputedStyle(document.body).fontFamily]); console.log('dir/font:', dir);
    await p.goto(base + '/tracks'); await shot(p, '02-tracks');
    await p.goto(base + '/methodology'); await shot(p, '03-methodology');
  });
  await session('mobile', null, async (p) => { await p.goto(base + '/'); await p.waitForSelector('h1'); await shot(p, '04-home-mobile');
    const overflow = await p.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 2); console.log('mobile horizontal overflow:', overflow); }, { width: 390, height: 844 });
  await session('team', 'team@demo.makamin.test', async (p) => {
    await p.goto(base + '/journey'); await p.waitForSelector('h1'); await shot(p, '05-journey-team');
    for (const path of ['/report', '/certificates', '/trials', '/plan', '/learn', '/tasks', '/evidence', '/competitions']) { await p.goto(base + path); await p.waitForSelector('h1'); }
    await p.goto(base + '/report'); await shot(p, '06-report');
    await p.goto(base + '/certificates'); await shot(p, '07-certificates');
  });
  await session('leader', 'leader@demo.makamin.test', async (p) => {
    await p.goto(base + '/journey'); await shot(p, '08-journey-leader');
    await p.goto(base + '/learn/four-areas'); await p.waitForSelector('h1'); await shot(p, '09-unit');
  });
  await session('minor-instrument', 'minor@demo.makamin.test', async (p) => {
    await p.goto(base + '/journey'); await p.waitForSelector('h1'); await shot(p, '10-journey-minor-locked');
  }, { width: 390, height: 844 });
  await session('manager', 'manager@demo.makamin.test', async (p) => {
    await p.goto(base + '/club'); await p.waitForSelector('h1'); await shot(p, '11-club-home');
    await p.goto(base + '/club/roles'); await p.waitForSelector('h1'); await shot(p, '12-club-roles');
    await p.goto(base + '/club/registrations'); await p.waitForSelector('h1'); await shot(p, '13-club-registrations');
  });
  await session('mentor', 'mentor@demo.makamin.test', async (p) => {
    await p.goto(base + '/mentor'); await p.waitForSelector('h1');
    const href = await p.getAttribute('a[href^="/mentor/cases/"]', 'href'); await p.goto(base + href); await p.waitForSelector('h1'); await shot(p, '14-mentor-case');
  });
  await session('admin', 'admin@demo.makamin.test', async (p) => {
    await p.goto(base + '/admin'); await p.waitForSelector('h1'); await shot(p, '15-admin-home');
    await p.goto(base + '/admin/forms'); const href = await p.getAttribute('a[href^="/admin/forms/"]', 'href'); await p.goto(base + href); await p.waitForSelector('h1'); await shot(p, '16-form-builder');
    await p.goto(base + '/admin/tracks'); const th = await p.getAttribute('a[href^="/admin/tracks/"]', 'href'); await p.goto(base + th); await p.waitForSelector('h1'); await shot(p, '17-track-editor');
    await p.goto(base + '/admin/r/units'); await p.waitForSelector('h1'); await shot(p, '18-resource-units');
    await p.goto(base + '/admin/health'); await p.waitForSelector('h1'); await shot(p, '19-health');
    await p.goto(base + '/admin/instruments'); await p.waitForSelector('h1'); await shot(p, '20-instruments');
  });
  const cert = fs.readFileSync(process.env.CREDS || 'storage/app/private/demo-credentials.txt', 'utf8');
  await browser.close();
  console.log('PROBLEMS:', problems.length ? '\n' + problems.join('\n') : 'none');
})().catch(e => { console.error('FATAL', e.message); process.exit(1); });
