const {chromium}=require(process.env.PLAYWRIGHT_MODULE||'playwright');
const {spawnSync}=require('node:child_process'),{randomBytes}=require('node:crypto'),assert=require('node:assert/strict');
const base='http://127.0.0.1:8386';
function fixture(file,input){const r=spawnSync('docker',['exec','-i','demandas-test-021-glpi','php','/tmp/'+file],{input:JSON.stringify(input),encoding:'utf8'});assert.equal(r.status,0,r.stdout+r.stderr);return JSON.parse(r.stdout);}
(async()=>{
 const password=randomBytes(24).toString('hex'),seed=fixture('security-stage1-fixture.php',{mode:'seed',password});
 const ui=fixture('schedule-ui-fixture.php',{password,profile_role:'internal',schedule_from:'2026-12-15',historic_punch:true});
 const old=ui.schedules.find(r=>r.from==='1000-01-01').id,current=ui.schedules.find(r=>r.from==='2026-12-15').id;
 const browser=await chromium.launch({channel:process.env.PLAYWRIGHT_CHANNEL||'msedge',headless:true});
 async function login(name){const c=await browser.newContext(),p=await c.newPage();await p.goto(base);await p.locator('[name=login_name]').fill(name);await p.locator('[name=login_password]').fill(password);await Promise.all([p.waitForNavigation(),p.locator('[name=submit]').click()]);return {c,p};}
 try{
  const {c,p}=await login(ui.login),errors=[];p.on('pageerror',e=>errors.push(e.message));
  const clock=base+'/plugins/demandas/front/timeclock.php?year=2026&month=12',manager=base+'/plugins/demandas/front/schedules.php?users_id='+ui.id;
  async function form(id,operation='edit'){const modal=p.locator(`.schedule-edit[data-schedule-id="${id}"]`);if(!await modal.isVisible())await p.locator(`.schedule-grid tr[data-schedule-id="${id}"] [data-schedule-operation="${operation}"]`).click();await modal.waitFor({state:'visible'});await p.waitForFunction(el=>getComputedStyle(el).opacity==='1',await modal.elementHandle());return modal.locator('form');}
  async function submit(id,operation,values={}){const f=await form(id,operation);for(const [name,value]of Object.entries(values))await f.locator(`[name="${name}"]`).fill(value);await f.locator('[name=schedule_reason]').fill('QA '+operation+' <b>histórico</b>');await Promise.all([p.waitForNavigation(),f.locator(`[name=schedule_operation][value="${operation}"]`).click()]);}
  await p.goto(clock);await p.locator('[data-tm-date="2026-12-14"]').click();assert(await p.locator('#tmDay .modal-footer .btn-primary').isEnabled());await Promise.all([p.waitForNavigation(),p.locator('#tmDay .modal-footer .btn-primary').click()]);
  await p.locator('#tm-schedule-manager').click();assert.equal(p.url(),manager);
  await submit(current,'edit',{effective_from:'2026-12-14'});assert((await p.locator('.schedule-history').textContent()).includes('13/12/2026'));assert.equal(await p.locator('.schedule-history b').count(),0);
  await p.goto(clock);await p.locator('[data-tm-date="2026-12-14"]').click();assert(await p.locator('#tm-add').isEnabled());await p.locator('#tm-records [name$="[time]"]').fill('08:00');await Promise.all([p.waitForNavigation(),p.locator('#tmDay .modal-footer .btn-primary').click()]);
  await p.locator('[data-tm-date="2026-12-14"]').click();await p.locator('#tm-records .tm-remove').click();assert(await p.locator('#tmDay .modal-footer .btn-primary').isEnabled());await Promise.all([p.waitForNavigation(),p.locator('#tmDay .modal-footer .btn-primary').click()]);
  await p.locator('[data-tm-date="2026-12-14"]').click();assert.equal(await p.locator('#tm-records [name$="[id]"][value="0"]').count(),1);assert(await p.locator('#tmDay .modal-footer .btn-primary').isEnabled());
  const today=await p.locator('#tm-new').getAttribute('data-date'),todayToken=await p.locator('#tmDay [name=_glpi_csrf_token]').inputValue();
  await c.request.post(base+'/plugins/demandas/front/punch.form.php',{form:{_glpi_csrf_token:todayToken,users_id:ui.id,punch_date:today,'records[0][time]':'08:30',absence_action:'keep'}});
  await p.goto(base+'/plugins/demandas/front/timeclock.php?year=2026&month=11');await p.locator('#tm-new').click();assert.equal(await p.locator('#tm-date').inputValue(),today);assert.equal(await p.locator('#tm-records [name$="[time]"]').inputValue(),'08:30');
  await p.locator('#tm-records .tm-remove').click();await Promise.all([p.waitForNavigation(),p.locator('#tmDay .modal-footer .btn-primary').click()]);
  await p.goto(clock);await p.locator('[data-tm-date="2026-12-11"]').click();assert(await p.locator('#tm-records .tm-remove').isDisabled());const csrf=await p.locator('#tmDay [name=_glpi_csrf_token]').inputValue();
  const blocked=await c.request.post(base+'/plugins/demandas/front/punch.form.php',{form:{_glpi_csrf_token:csrf,users_id:ui.id,punch_date:'2026-12-11',absence_action:'keep'}});assert((await blocked.text()).includes('vigência ativa hoje'));
  await p.goto(manager);await submit(old,'edit',{lunch_minutes:'120'});assert((await p.locator('body').innerText()).includes('Existem marcações'));
  await p.goto(manager);await submit(current,'deactivate');await submit(old,'activate');
  assert((await p.locator('.schedule-active-summary').innerText()).includes('Nenhuma vigência ativa hoje'));
  assert((await p.locator('body').innerText()).includes('não está vigente hoje'));
  const reactivate=await form(old,'activate');assert(await reactivate.locator('.schedule-period-warning').isVisible());
  await reactivate.locator('.schedule-clear-end').click();assert.equal(await reactivate.locator('[name=effective_to]').inputValue(),'');
  assert(await reactivate.locator('.schedule-period-warning').isHidden());await submit(old,'activate');
  assert((await p.locator('.schedule-active-summary').innerText()).includes('Jornada ativa salva'));assert((await p.locator('.schedule-history').textContent()).includes('Desativada'));
  await p.goto(clock);await p.locator('[data-tm-date="2026-12-11"]').click();assert(await p.locator('#tm-records .tm-remove').isEnabled());
  await p.goto(manager);await submit(old,'edit',{effective_to:'2026-12-14'});assert((await p.locator('.schedule-active-summary').innerText()).includes('Nenhuma vigência ativa hoje'));
  await submit(current,'remove');assert((await p.locator('.schedule-history').textContent()).includes('Removida'));
  for(const theme of ['light','dark'])for(const width of [390,1366]){await p.setViewportSize({width,height:900});await p.goto(manager);await p.locator('html').evaluate((el,t)=>{el.setAttribute('data-glpi-theme',t==='dark'?'auror_dark':'auror');el.setAttribute('data-glpi-theme-dark',t==='dark'?'1':'0');},theme);assert.equal(await p.locator('.schedule-grid thead th').last().textContent(),'Ações');await p.screenshot({path:`dist/schedule-grid-${theme}-${width}.png`,fullPage:true});const f=await form(old,'activate');assert(await f.locator('[name=effective_to]').isVisible());assert(await f.locator('[value=activate]').isVisible());assert(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+2));await p.screenshot({path:`dist/schedule-manager-${theme}-${width}.png`,fullPage:true});}
  await p.goto(clock);await p.locator('[data-tm-date="2026-12-15"]').click();assert(await p.locator('#tm-add').isDisabled());const token=await p.locator('#tmDay [name=_glpi_csrf_token]').inputValue();
  const afterEnd=await c.request.post(base+'/plugins/demandas/front/punch.form.php',{form:{_glpi_csrf_token:token,users_id:ui.id,punch_date:'2026-12-15','records[0][time]':'08:00',absence_action:'keep'}});assert((await afterEnd.text()).includes('PONTO BLOQUEADO'));
  const bad=await c.request.post(base+'/plugins/demandas/front/schedules.form.php',{form:{users_id:ui.id,schedule_id:old,schedule_operation:'activate'}});assert.equal(bad.status(),403);
  for(const role of ['internal','client']){const x=await login('security-'+role);assert.equal((await x.p.goto(manager)).status(),403);await x.p.goto(base+'/front/preference.php');const ct=await x.p.locator('[name=_glpi_csrf_token]').first().inputValue();assert.equal((await x.c.request.post(base+'/plugins/demandas/front/schedules.form.php',{form:{_glpi_csrf_token:ct,users_id:ui.id,schedule_id:old,schedule_operation:'activate',schedule_reason:'QA indevido'}})).status(),403);await x.c.close();}
  const admin=await login('security-admin');assert.equal((await admin.p.goto(manager)).status(),200);assert.equal((await admin.p.goto(base+'/plugins/demandas/front/schedules.php?users_id='+seed.users.foreign)).status(),403);await admin.c.close();
  assert.deepEqual(errors,[]);console.log('PASS: início 15 -> 14, salvar última exclusão, gestão própria sem perfil admin, ativar/desativar/remover, datas, CSRF, escopo e layouts');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
