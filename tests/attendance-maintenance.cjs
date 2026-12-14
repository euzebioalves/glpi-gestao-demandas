const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const {spawnSync}=require('node:child_process');const {randomBytes}=require('node:crypto');const assert=require('node:assert/strict');
const base='http://127.0.0.1:8386';
function fixture(file,input){const r=spawnSync('docker',['exec','-i','demandas-test-021-glpi','php','/tmp/'+file],{input:JSON.stringify(input),encoding:'utf8'});assert.equal(r.status,0,r.stdout+r.stderr);return JSON.parse(r.stdout);}
(async()=>{
 const password=randomBytes(24).toString('hex');fixture('security-stage1-fixture.php',{mode:'seed',password});
 const ui=fixture('schedule-ui-fixture.php',{password,legacy_punch:true});
 const browser=await chromium.launch({channel:process.env.PLAYWRIGHT_CHANNEL||'msedge',headless:true});
 async function login(name){const c=await browser.newContext(),p=await c.newPage();await p.goto(base);await p.locator('[name=login_name]').fill(name);await p.locator('[name=login_password]').fill(password);await Promise.all([p.waitForNavigation(),p.locator('[name=submit]').click()]);return {c,p};}
 try {
  const {c,p}=await login(ui.login);const errors=[];p.on('pageerror',e=>errors.push(e.message));
  const url=base+'/plugins/demandas/front/timeclock.php?year=2026&month=12';
  await p.goto(url);assert((await p.locator('[data-tm-date="2026-12-09"]').innerText()).includes('-8h00min'));
  await p.locator('[data-tm-date="2026-12-14"]').click();assert(await p.locator('#tm-add').isDisabled());assert(await p.locator('#tmDay .modal-footer .btn-primary').isEnabled());
  await p.locator('#tm-records [name$="[time]"]').fill('08:04');
  await Promise.all([p.waitForNavigation(),p.locator('#tmDay .modal-footer .btn-primary').click()]);
  await p.goto(url);await p.locator('[data-tm-date="2026-12-14"]').click();assert.equal(await p.locator('#tm-records [name$="[time]"]').inputValue(),'08:04');
  for(const theme of ['light','dark'])for(const width of [390,1366]){await p.setViewportSize({width,height:768});await p.goto(url);await p.locator('html').evaluate((el,t)=>{el.setAttribute('data-glpi-theme',t==='dark'?'auror_dark':'auror');el.setAttribute('data-glpi-theme-dark',t==='dark'?'1':'0');},theme);await p.locator('[data-tm-date="2026-12-14"]').click();await p.waitForFunction(()=>{const el=document.querySelector('#tmDay');return el.classList.contains('show')&&getComputedStyle(el).opacity==='1'&&getComputedStyle(el.querySelector('.modal-dialog')).transform==='none';});assert(await p.locator('#tmDay .modal-footer .btn-primary').isVisible());const footer=await p.locator('#tmDay .modal-footer .btn-primary').boundingBox();assert(footer.y>=0&&footer.y+footer.height<=768,'Footer inside viewport');await p.screenshot({path:`dist/maintenance-${theme}-${width}.png`,fullPage:false});}
  await p.locator('#tm-records .tm-remove').click();await Promise.all([p.waitForNavigation(),p.locator('#tmDay .modal-footer .btn-primary').click()]);
  await p.locator('[data-tm-date="2026-12-14"]').click();assert.equal(await p.locator('#tm-records .tm-record').count(),0);assert(await p.locator('#tmDay .modal-footer .btn-primary').isDisabled());
  const csrf=await p.locator('#tmDay [name=_glpi_csrf_token]').inputValue();
  const denied=await c.request.post(base+'/plugins/demandas/front/punch.form.php',{form:{_glpi_csrf_token:csrf,users_id:ui.id,punch_date:'2026-12-14','records[0][time]':'08:05'}});assert((await denied.text()).includes('PONTO BLOQUEADO'));
  await p.goto(url);await p.locator('[data-bs-target="#tmSettings"]').click();const form=p.locator('#tmSettings form');
  await form.locator('[name=work_start]').fill('08:00');await form.locator('[name=work_end]').fill('18:00');await form.locator('[name=lunch_minutes]').fill('120');await form.locator('[name=effective_from]').fill('2026-12-14');await form.locator('[name=schedule_reason]').fill('QA nova jornada após manutenção');
  await Promise.all([p.waitForNavigation(),form.getByRole('button',{name:'Salvar jornada',exact:true}).click()]);
  await p.locator('[data-tm-date="2026-12-14"]').click();assert(await p.locator('#tm-add').isEnabled());await p.locator('#tm-records [name$="[time]"]').fill('08:03');await Promise.all([p.waitForNavigation(),p.locator('#tmDay .modal-footer .btn-primary').click()]);
  const admin=await login('security-admin');await admin.p.goto(url+'&users_id='+ui.id);await admin.p.locator('[data-tm-date="2026-12-14"]').click();await admin.p.locator('#tm-records .tm-remove').click();await Promise.all([admin.p.waitForNavigation(),admin.p.locator('#tmDay .modal-footer .btn-primary').click()]);assert(!(await admin.p.locator('[data-tm-date="2026-12-14"]').innerText()).includes('08:03'));
  const noCsrf=await c.request.post(base+'/plugins/demandas/front/punch.form.php',{form:{users_id:ui.id,punch_date:'2026-12-14'}});assert.equal(noCsrf.status(),403);
  assert.deepEqual(errors,[]);console.log('PASS: edição/exclusão próprias, transição, relançamento, exclusão administrativa, débito visível, CSRF e layouts claro/escuro');
 } finally {await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
