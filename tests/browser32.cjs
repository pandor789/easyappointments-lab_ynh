const {chromium}=require('playwright-core'), assert=require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROME,headless:true});
 const page=await browser.newPage({viewport:{width:1440,height:910}});
 const errors=[];
 page.setDefaultTimeout(7500);
 page.on('pageerror',e=>{errors.push(e.message);console.log(String(e.stack).slice(0,320))});
 page.on('response',r=>{if(r.status()>=400)console.log(r.status(),new URL(r.url()).pathname)});
 page.on("response",async r=>{if(r.url().includes("check_provider_conflict")) console.log("SLOTS_CHECK", (await r.text()).slice(0,420))});
 const base='http://127.0.0.1:8082/index.php/';
 try{
  await page.goto(base+'calendar');await page.fill('#username','administrator');await page.fill('#password','administrator');
  await Promise.all([page.waitForURL(/calendar/),page.click('#login')]);
  for(const w of [1440,820,390]){
   await page.setViewportSize({width:w,height:900});
   await page.goto(base+'calendar');
   await page.waitForSelector('.fc-dayGridMonth-view');
   const {slot,reply}=await page.evaluate(async()=>{
    const slot=await (await fetch('/test-slot.json')).json();
    const reply=await new Promise((ok,fail)=>App.Http.Calendar.checkProviderConflict(slot,ok,fail));
    return {slot,reply};
   });
   assert(reply.conflict && reply.suggestions.length===3);
   assert(reply.suggestions[0].start>=slot.start_datetime.slice(0,10)+' 11:00:00');
   assert(reply.suggestions.every(s=>Date.parse(s.end.replace(' ','T')+'Z')-Date.parse(s.start.replace(' ','T')+'Z')===1800000));
   console.log('BUSY_ALTERNATIVES_OK',w);
   if(new Date(slot.start_datetime.slice(0,10)+'T12:00:00').getMonth()!==new Date().getMonth()) await page.click('.fc-next-button');
   await page.click('#rdv-unverified summary');
   const busy=page.locator('#rdv-unverified li button').first();
   assert.equal(await busy.innerText(),'Libérer');
   await busy.click();
   await page.waitForSelector('#rdv-unverified li button:has-text("Rétablir")');
   const getConflict=()=>page.evaluate(slot=>new Promise((ok,fail)=>App.Http.Calendar.checkProviderConflict(slot,ok,fail)),slot);
   assert.equal((await getConflict()).conflict,false);
   await busy.click();
   await page.waitForSelector('#rdv-unverified li button:has-text("Libérer")');
   assert.equal((await getConflict()).conflict,true);
   assert(!(await page.locator('#rdv-unverified').innerText()).includes('NOT_PUBLIC'));
   console.log('ONE_CLICK_RELEASE_RESTORE_OK',w);
   await page.click('.fc-rdvTwoMonths-button');
   await page.waitForSelector('.fc-multimonth-month');
   assert.equal(await page.locator('.fc-multimonth-month').count(),2);
   await page.click('.fc-timeGridDay-button');
   await page.waitForSelector('.fc-timegrid-slot');
   assert.equal(await page.locator('.fc-timegrid-slot-label').first().innerText(),'00:00');
   await page.evaluate(()=>document.querySelector('#insert-appointment').click());
   await page.waitForSelector('#rdv-find');
   await page.click('#rdv-find');
   await page.waitForFunction(()=>document.querySelector('#rdv-slots button')!==null);
   assert.equal(await page.locator('#rdv-slots button').count(),3);
   await page.locator('#rdv-slots button').first().click();console.log('CHOSEN',await page.inputValue('#start-datetime'));
   assert(!/am|pm/i.test(await page.inputValue('#start-datetime')));
   console.log('CALENDAR_SLOTS_OK',w);
   await page.goto(base+'providers');
   assert(!await page.isVisible('#filter-providers .key'));
   await page.locator('#filter-providers .results .provider-row').first().click();
   await page.click('[href="#working-plan"]');
   await page.waitForSelector('.working-plan tr:has(input:checked) .work-start:enabled');
   const field=page.locator('.working-plan tr:has(input:checked) .work-start:enabled').first();
   assert(!/am|pm/i.test(await field.inputValue()));
   await field.click();
   await page.waitForSelector('body>.flatpickr-calendar.open');
   assert(await page.evaluate(()=>{const t=document.querySelector('.working-plan').parentElement,r=document.querySelector('body>.flatpickr-calendar.open').getBoundingClientRect();return t.scrollWidth<=t.clientWidth+1&&r.left>=-1&&r.right<=innerWidth+1}));
   console.log('PLAN_OK',w);
   await page.goto(base+'booking_settings');
   assert(!await page.locator('#rdv-custom-fields').evaluate(e=>e.open));
   await page.click('#rdv-custom-fields summary');
   await page.waitForSelector('#custom-field-1');
   await page.check('#display-custom-field-1');
   await page.fill('#custom-field-1','Organisation');
   await page.click('#rdv-custom-fields summary');
   assert((await page.innerText('#rdv-field-names')).includes('Organisation'));
   assert(!/^0 /.test(await page.innerText('#rdv-field-count')));
   console.log('FIELD_SUMMARY_OK',w);
   await page.goto(base+'caldav_settings');await page.waitForSelector('#baikal-provider');
   assert.equal(await page.locator('#rdv-dav2').count(),0);
   await page.goto(base+'outlook_settings');await page.waitForSelector('#outlook-ics-url');
   assert.equal(await page.locator('[href*="slot=dav2"]').count(),0);
   await page.goto(base+'outlook_settings?slot=outlook2');await page.waitForSelector('#outlook-ics-url');
   console.log('SOURCE_FORMS_OK',w);
   await page.goto(base+'legal_settings');
   await page.waitForSelector('#save-settings:enabled');
   const contents=page.locator('.legal-sheet .trumbowyg-editor');
   assert.equal(await contents.count(),3);
   assert(await page.evaluate(()=>[...document.querySelectorAll('.legal-sections section')].every(sheet=>{
     const edit=sheet.querySelector('.trumbowyg-editor').getBoundingClientRect();
     const label=sheet.querySelector('.form-label').getBoundingClientRect();
     return label.bottom<=edit.top && edit.width>sheet.clientWidth*.75 && edit.left>=0 && edit.right<=innerWidth+1;
   })));
   if(w===1440){
     await contents.first().fill('Essai technique 34');
     await page.check('#display-cookie-notice');
     const [answer]=await Promise.all([page.waitForResponse(r=>r.url().includes('legal_settings/save')),page.click('#save-settings')]);
     assert(answer.ok());
     await page.reload();
   }
   await page.waitForSelector('#save-settings:enabled');
   assert((await contents.first().innerText()).includes('Essai technique 34'));
   assert(await page.isChecked('#display-cookie-notice'));
   console.log('LEGAL_EDITOR_OK',w);
  }
  assert.deepEqual(errors,[]);
 }catch(e){console.error(e.message.slice(0,420),page.url(),await page.locator('#rdv-slots').allTextContents(),(await page.locator('body').innerText()).slice(0,540));process.exitCode=1}
 finally{await browser.close()}
})();
