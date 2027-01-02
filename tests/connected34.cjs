const {chromium}=require('playwright-core'), assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROME,headless:true});
 const page=await browser.newPage({viewport:{width:1440,height:910}});
 const errors=[];
 page.setDefaultTimeout(7500);
 page.on('pageerror',e=>{errors.push(e.message);console.log(String(e.stack).slice(0,320))});
 page.on('response',r=>{if(r.status()>=400)console.log(r.status(),new URL(r.url()).pathname)});
 const base='http://127.0.0.1:8082/index.php/';
 try{
  await page.goto(base+'calendar');await page.fill('#username','administrator');await page.fill('#password','administrator');
  await Promise.all([page.waitForURL(/calendar/),page.click('#login')]);
  await page.evaluate(()=>{
    localStorage.setItem('EasyAppointments.SelectFilterItem','all');
    localStorage.setItem('EasyAppointments.CalendarLayers.v1',JSON.stringify({easyappointments:false,baikal:false,outlook:false,dav2:true}));
    localStorage.removeItem('rdv.filter.v2');
  });
  await page.goto(base+'calendar');
  await page.waitForSelector('.fc-dayGridMonth-view');
  await page.waitForSelector('#trigger-sync');
  await page.click('.fc-rdvTwoMonths-button');
  await page.waitForSelector('.fc-layer-baikal');
  await page.waitForSelector('#rdv-hints:not([hidden])');
  await page.waitForSelector('.fc-bg-event.rdv-hint');
  assert.match(await page.textContent('#rdv-hints'),/Conges · Non bloquant/);
  assert(!((await page.content()).includes('PRIVATE_TITLE')));
  assert.equal(await page.locator('.fc-bg-event.rdv-hint').first().evaluate(el=>getComputedStyle(el).pointerEvents),'none');
  console.log('NONBLOCKING_HINT_AND_PRIVACY_OK');
  assert.equal(await page.locator('#rdv-unverified').isVisible(),false);
  assert(await page.isChecked('#calendar-layer-baikal'));
  const [sync]=await Promise.all([page.waitForResponse(r=>r.url().includes('caldav/sync')),page.click('#trigger-sync')]);
  assert.equal((await sync.json()).success,true);
  await page.waitForSelector('.fc-layer-baikal');
  assert.equal(await page.locator('#rdv-calendar-loading').count(),0);
  await page.goto(base+'caldav_settings');
  await page.waitForSelector('#baikal-worker');
  assert.match(await page.innerText('#baikal-worker'),/activée|enabled/);
  assert.notEqual(await page.innerText('#baikal-last-success'),'—');
  assert.notEqual(await page.innerText('#baikal-tick'),'');
  await page.waitForSelector('#calendar-title-format:enabled');
  assert.equal(await page.inputValue('#calendar-title-format'),'service');
  assert.equal(await page.locator('#calendar-title-format option[value=prefixed]').count(),1);
  console.log('THUNDERBIRD_TITLE_PREFERENCE_OK');
  await page.goto(base+'calendar_health');
  const box=page.locator('article[id$="-main"] .rdv-keywords');
  await box.locator('summary').click();
  assert.equal(await box.locator('textarea').inputValue(),'Conges');
  await box.locator('textarea').fill('Congés\nRTT');
  await box.locator('button[value=preview]').click();
  await page.waitForSelector('.rdv-evaluation:has-text("Aperçu sans modification")');
  assert.match(await box.innerText(),/1 occurrence/);
  assert(!((await page.content()).includes('PRIVATE_TITLE')));
  await box.locator('button[value=apply]').click();
  await page.waitForSelector('.rdv-evaluation:has-text("Règles enregistrées")');
  await page.reload();
  assert.equal(await box.locator('textarea').inputValue(),'Congés\nRTT');
  console.log('ADMIN_KEYWORD_PREVIEW_AND_SAVE_OK');
  const maintenance=[];
  page.on('request',req=>{
    const route=new URL(req.url()).pathname.split('/data_maintenance/')[1];
    if(route) maintenance.push(route);
  });
  await page.goto(base+'calendar?view=list');
  if(!await page.inputValue('#rdv-provider')) await page.selectOption('#rdv-provider',{index:1});
  await page.waitForSelector('#rdv-results .rdv-row');
  await page.waitForSelector('#rdv-clear:enabled',{state:'attached'});
  const footer=page.locator('#rdv-pages + details#rdv-danger'), summary=footer.locator('summary');
  for(const width of [1440,820,390]){
    await page.setViewportSize({width,height:840});
    await summary.waitFor();
    assert(await footer.evaluate(el=>!el.open && el.offsetHeight<=50 &&
      el.getBoundingClientRect().top>=document.querySelector('#rdv-results').getBoundingClientRect().bottom));
    assert(!await page.isVisible('#rdv-clear'));
    await summary.press('Enter');
    assert(await page.isVisible('#rdv-clear'));
    for(const hash of ['customer-archive','ea-reset']) assert(await footer.locator('a[href$="#'+hash+'"]').isVisible());
    assert(await footer.evaluate(el=>el.scrollWidth<=el.clientWidth+1 && el.getBoundingClientRect().right<=innerWidth+1));
    if(width===1440){
      await page.click('#rdv-clear');
      await page.waitForSelector('#rdv-review[open]');
      assert(await page.isDisabled('#rdv-apply'));
      await page.click('#rdv-dismiss');
      await page.waitForSelector('#rdv-review',{state:'hidden'});
    }
    await summary.click();
    assert(!await page.isVisible('#rdv-clear'));
    console.log('COMPACT_DANGER_FOOTER_OK',width);
  }
  await summary.click();
  await page.selectOption('#rdv-provider','');
  assert(await footer.evaluate(el=>el.hidden && !el.open));
  assert.deepEqual(maintenance,['preview']);
  await page.goto(base+'integrations');
  assert.equal(await page.locator('#other-integrations #client-sms-integration').count(),1);
  assert.equal(await page.locator('#client-sms-integration a').count(),0);
  await page.click('#free-sms-integration a');
  await page.waitForSelector('#sms-settings');
  assert.equal(await page.isChecked('[name=enabled]'),false);
  await page.fill('[name=free_user]','12345678');
  await page.fill('[name=free_key]','fake-private-token');
  await page.fill('[name=second_delay]','15');
  await page.click('#sms-settings button');
  await page.waitForSelector('#rdv-sms [role=status]:has-text("enregistrés")');
  assert(!(await page.content()).includes('fake-private-token'));
  assert.equal(await page.inputValue('[name=free_key]'),'');
  assert.equal(await page.inputValue('[name=second_delay]'),'15');
  for(const width of [1440,820,390]){
    await page.setViewportSize({width,height:840});
    assert(await page.locator('#sms-settings').evaluate(el=>el.scrollWidth<=el.clientWidth+1));
  }
  await page.goto(base+'integrations');
  const sms=page.locator('#free-sms-integration');
  assert.match(await sms.innerText(),/Configuré/);
  assert.match(await sms.innerText(),/Rappels désactivés/);
  await sms.locator('a').click();
  assert.match(await page.innerText('#sms-settings'),/••••••78/);
  await page.check('[name=enabled]');
  await page.click('#sms-settings button');
  await page.waitForSelector('#rdv-sms [role=status]:has-text("enregistrés")');
  await page.reload();
  assert(await page.isChecked('[name=enabled]'));
  assert.equal(await page.inputValue('[name=second_delay]'),'15');
  await page.goto(base+'integrations');
  assert.match(await sms.innerText(),/Rappels activés|Notifications en pause/);
  await sms.locator('a').click();
  console.log('FREE_MOBILE_CONFIGURED_DISABLED_ENABLED_OK');
  await page.click('#rdv-sms details summary');
  await page.check('#rdv-sms [name=confirm]');
  await page.click('#rdv-sms details button');
  await page.waitForSelector('#rdv-sms [role=status]:has-text("retiré")');
  console.log('FREE_MOBILE_ADMIN_AND_PLACEHOLDER_OK');
  assert.deepEqual(errors,[]);
  console.log('CONNECTED_VIEW_AND_SYNC_BUTTON_OK');
 }catch(e){console.error(e.message.slice(0,400),page.url(),(await page.locator('body').innerText()).slice(0,610));process.exitCode=1}
 finally{await browser.close()}
})();
